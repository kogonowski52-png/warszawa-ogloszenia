<?php

namespace App\Modules\Listings;

use App\Modules\Security\SafeImageEncoder;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Users\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ListingMedia
{
    public function __construct(private ListingDrafts $drafts, private CategoryRules $rules) {}

    public function upload(Listing $listing, User|GuestOwner $actor, UploadedFile $file): void
    {
        $this->drafts->assertEditable($listing);
        $path = $file->getRealPath();
        $name = $file->getClientOriginalName();
        $extensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (! is_string($path) || ! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $extensions, true)
            || preg_match('/\.(?:php[0-9]*|phtml|html?|svg|phar)(?:\.|$)/i', $name)) {
            throw $this->invalid();
        }
        $this->checkInputSize($listing, $actor, (int) $file->getSize());
        $digest = hash_file('sha256', $path);
        if (! is_string($digest)) {
            throw $this->invalid();
        }
        if ($listing->images()->where('digest', $digest)->exists()) {
            return;
        }
        $data = $this->encode($path, $file->getMimeType());
        try {
            ListingLocks::change($listing, $actor, function (Listing $current, User|GuestOwner $owner) use ($data, $digest, $file): void {
                $this->checkInputSize($current, $owner, (int) $file->getSize());
                $this->drafts->assertEditable($current);
                if ($current->images()->where('digest', $digest)->exists()) {
                    $this->removeFiles($data['file_key']);

                    return;
                }
                $this->checkLimits($current, $owner, $data['bytes']);
                $this->drafts->prepareEdit($current);
                $position = (int) $current->images()->reorder()->max('position') + 1;
                $image = ListingImage::forceCreate($data + ['listing_id' => $current->id, 'digest' => $digest, 'position' => $position, 'created_at' => now()]);
                $current->forceFill(['cover_image_id' => $current->cover_image_id ?? $image->id])->save();
            });
        } catch (\Throwable $error) {
            $this->removeFiles($data['file_key']);
            throw $error;
        }
    }

    /** @param list<int> $order */
    public function reorder(Listing $listing, User|GuestOwner $actor, array $order): void
    {
        ListingLocks::change($listing, $actor, function (Listing $current) use ($order): void {
            $this->drafts->assertEditable($current);
            $ids = $current->images()->pluck('id')->all();
            if (count($ids) !== count($order) || array_diff($ids, $order) !== [] || array_diff($order, $ids) !== []) {
                throw ValidationException::withMessages(['order' => 'Lista zdjęć zmieniła się. Odśwież formularz.']);
            }
            if ($order === $ids) {
                return;
            }
            $this->drafts->prepareEdit($current);
            foreach ($order as $position => $id) {
                $current->images()->whereKey($id)->update(['position' => $position + 1]);
            }
        });
    }

    public function change(Listing $listing, User|GuestOwner $actor, int $id, string $action): void
    {
        ListingLocks::change($listing, $actor, function (Listing $current, User|GuestOwner $owner) use ($id, $action): void {
            $this->drafts->assertEditable($current);
            $image = $current->images()->findOrFail($id);
            if ($action === 'cover' && $current->cover_image_id === $id) {
                return;
            }
            $this->drafts->prepareEdit($current);
            if ($action === 'cover') {
                $current->cover_image_id = $id;
            } elseif ($action === 'remove') {
                $image->deleted_at = now()->toDateTimeString();
                $image->save();
                $current->images()->reorder()->where('position', '>', $image->position)->decrement('position');
                if ($current->cover_image_id === $image->id) {
                    $current->cover_image_id = $current->images()->value('id');
                }
            } elseif ($action === 'rotate') {
                $data = $this->encode($this->path($image->file_key, $this->sizes()[2]), 'image/webp', rotate: true);
                try {
                    $this->checkLimits($current, $owner, $data['bytes'], $image->bytes);
                    $new = ListingImage::forceCreate($data + ['listing_id' => $current->id, 'digest' => $image->digest, 'position' => $image->position, 'created_at' => now()]);
                    $image->deleted_at = now()->toDateTimeString();
                    $image->save();
                    if ($current->cover_image_id === $id) {
                        $current->cover_image_id = $new->id;
                    }
                } catch (\Throwable $error) {
                    $this->removeFiles($data['file_key']);
                    throw $error;
                }
            } else {
                abort(404);
            }
            $current->save();
        });
    }

    public function deliver(ListingImage $image, int $size, bool $public): BinaryFileResponse
    {
        abort_unless(in_array($size, $this->sizes(), true), 404);
        $path = $this->path($image->file_key, $size);
        abort_unless(is_file($path), 404);

        return new BinaryFileResponse($path, headers: [
            'Content-Type' => 'image/webp',
            'Cache-Control' => $public ? 'private, max-age=0, must-revalidate' : 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], public: false);
    }

    public function removeFiles(string $key): void
    {
        foreach ($this->sizes() as $size) {
            File::delete($this->path($key, $size));
        }
    }

    public function prune(int|float $deadline = PHP_INT_MAX): void
    {
        if (hrtime(true) >= $deadline) {
            return;
        }
        $old = ListingImage::query()->where('deleted_at', '<', now()->subDays(7))->orderBy('id')->limit(20)->get();
        foreach ($old as $image) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            $this->removeFiles($image->file_key);
            $image->delete();
        }
        // Scan one shard per five-minute slot so this does not walk the whole storage tree.
        $shard = str_pad(dechex(intdiv(now()->timestamp, 300) % 256), 2, '0', STR_PAD_LEFT);
        $folder = storage_path('app/private/listing-images/'.$shard);
        if (! is_dir($folder)) {
            return;
        }
        $cursor = 'listing-media-scan:'.$shard;
        $offset = (int) Cache::get($cursor, 0);
        $entries = new \DirectoryIterator($folder);
        try {
            $entries->seek($offset);
        } catch (\OutOfBoundsException) {
            $entries->rewind();
            $offset = 0;
        }
        $keys = [];
        $threshold = now()->subDay()->timestamp;
        $visited = 0;
        for (; $entries->valid() && $visited < 750 && hrtime(true) < $deadline; $entries->next(), $visited++) {
            if ($entries->isFile() && $entries->getMTime() < $threshold
                && preg_match('/\A([0-9a-f]{32})-[0-9]+\.webp\z/D', $entries->getFilename(), $match)) {
                $keys[$match[1]] = true;
            }
        }
        Cache::put($cursor, $entries->valid() ? $offset + $visited : 0, now()->addDays(3));
        $known = ListingImage::query()->whereIn('file_key', array_keys($keys))->pluck('file_key')->all();
        foreach (array_slice(array_diff(array_keys($keys), $known), 0, 20) as $key) {
            $this->removeFiles($key);
        }
    }

    private function checkInputSize(Listing $listing, User|GuestOwner $owner, int $bytes): void
    {
        $data = $listing->working();
        $policy = $this->rules->forListing($listing, $owner);
        if ($bytes <= 0 || $bytes > min((int) config('listings.media.file_kib'), (int) ($policy['file_kib'] ?? PHP_INT_MAX)) * 1024) {
            throw ValidationException::withMessages(['image' => 'Plik przekracza limit rozmiaru dla tej oferty.']);
        }
    }

    private function checkLimits(Listing $listing, User|GuestOwner $owner, int $newBytes, int $replacement = 0): void
    {
        $data = $listing->working();
        $policy = $this->rules->forListing($listing, $owner, true);
        if (($replacement === 0 && $listing->images()->count() >= $policy['photos'])
            || $listing->images()->sum('bytes') - $replacement + $newBytes > $policy['max_bytes']) {
            throw ValidationException::withMessages(['image' => 'Osiągnięto limit zdjęć lub rozmiar galerii tej oferty.']);
        }
        $usage = DB::table('listing_images')->join('listings', 'listings.id', '=', 'listing_images.listing_id')
            ->where(GuestOwner::key($owner))->sum('listing_images.bytes');
        if ($usage + $newBytes > (int) ($policy['user_bytes'] ?? config('listings.media.user_bytes'))) {
            throw ValidationException::withMessages(['image' => 'Osiągnięto limit przestrzeni konta.']);
        }
    }

    /** @return array{file_key:string,bytes:int,width:int,height:int} */
    private function encode(string $path, ?string $mime, bool $rotate = false): array
    {
        return app(SafeImageEncoder::class)->encode($path, $mime, storage_path('app/private/listing-images'),
            $this->sizes(), (int) config('listings.media.edge'), (int) config('listings.media.pixels'),
            (int) config('listings.media.quality'), $rotate);
    }

    /** @return list<int> */
    private function sizes(): array
    {
        return config('listings.media.sizes');
    }

    private function path(string $key, int $size): string
    {
        abort_unless(preg_match('/\A[0-9a-f]{32}\z/D', $key), 404);

        return storage_path('app/private/listing-images/'.substr($key, 0, 2).'/'.$key.'-'.$size.'.webp');
    }

    private function invalid(): ValidationException
    {
        return ValidationException::withMessages(['image' => 'Prześlij czytelne zdjęcie JPG, PNG lub WebP w granicach limitu rozmiaru i rozdzielczości.']);
    }
}
