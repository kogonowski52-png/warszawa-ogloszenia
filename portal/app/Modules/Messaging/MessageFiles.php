<?php

namespace App\Modules\Messaging;

use App\Modules\Security\SafeImageEncoder;
use App\Modules\Users\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class MessageFiles
{
    private const SIZES = [240, 1280];

    public function __construct(private Conversations $conversations, private SafeImageEncoder $images) {}

    public function store(stdClass $thread, User $actor, UploadedFile $file, string $key): string
    {
        $original = $file->getRealPath();
        $name = $file->getClientOriginalName();
        if (! is_string($original) || ! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
            || preg_match('/\.(?:php[0-9]*|phtml|html?|svg|phar)(?:\.|$)/i', $name)) {
            throw ValidationException::withMessages(['image' => 'Wybierz zdjęcie JPG, PNG lub WebP.']);
        }
        $digest = hash_file('sha256', $original);
        if (! is_string($digest)) {
            throw ValidationException::withMessages(['image' => 'Nie udało się odczytać zdjęcia.']);
        }
        $keys = ['thread_id' => $thread->id, 'user_id' => $actor->id, 'upload_key' => $key];
        if ($existing = DB::table('message_attachments')->where($keys)->first()) {
            return $this->replay($existing, $digest);
        }
        $peer = Conversations::peer($thread, $actor->id);
        $this->conversations->assertUnblocked($actor->id, $peer);
        $image = $this->images->encode($original, $file->getMimeType(), self::directory(), self::SIZES, 4500, 9_000_000, 81);
        try {
            $publicId = DB::transaction(function () use ($thread, $actor, $peer, $keys, $image, $digest): ?string {
                $this->conversations->lockPair($actor->id, $peer);
                $this->conversations->lockThread($thread->id);
                $this->conversations->assertUnblocked($actor->id, $peer);
                if (DB::table('message_attachments')->where($keys)->exists()) {
                    return null;
                }
                $owned = DB::table('message_attachments')->where('user_id', $actor->id);
                $pending = (clone $owned)->where('thread_id', $thread->id)->whereNull('message_id')->count();
                if ($pending >= CommunicationSettings::get('files_per_message') || $owned->sum('bytes') + $image['bytes'] > CommunicationSettings::get('storage_mib') * 1048576) {
                    throw ValidationException::withMessages(['image' => 'Osiągnięto limit plików lub zajętego miejsca.']);
                }
                $id = (string) Str::ulid();
                DB::table('message_attachments')->insert($keys + ['public_id' => $id, 'file_key' => $image['file_key'],
                    'bytes' => $image['bytes'], 'digest' => $digest, 'created_at' => now()]);

                return $id;
            }, 3);
        } catch (\Throwable $error) {
            $this->remove($image['file_key']);
            throw $error;
        }
        if ($publicId === null) {
            $this->remove($image['file_key']);
            $existing = DB::table('message_attachments')->where($keys)->first();
            abort_unless($existing !== null, 409);

            return $this->replay($existing, $digest);
        }

        return $publicId;
    }

    public function delivery(stdClass $thread, User $actor, string $publicId, string $variant): BinaryFileResponse
    {
        $attachment = DB::table('message_attachments')->where(['thread_id' => $thread->id, 'public_id' => $publicId])->first();
        abort_unless($attachment && ($attachment->message_id !== null || $attachment->user_id === $actor->id), 404);

        return $this->respond($attachment->file_key, $variant);
    }

    public function respond(string $key, string $variant): BinaryFileResponse
    {
        $path = $this->path($key, $variant === 'miniatura' ? 240 : 1280);
        abort_unless(is_file($path), 404);
        $headers = ['Content-Type' => 'image/webp', 'Cache-Control' => 'private,no-store'];

        return $variant === 'pobierz' ? response()->download($path, 'zdjecie.webp', $headers) : response()->file($path, $headers);
    }

    public function discard(stdClass $thread, User $actor, string $publicId): void
    {
        $key = DB::transaction(function () use ($thread, $actor, $publicId): string {
            $this->conversations->lockThread($thread->id);
            $query = DB::table('message_attachments')->where(['thread_id' => $thread->id, 'user_id' => $actor->id, 'public_id' => $publicId])->whereNull('message_id');
            $key = (clone $query)->value('file_key');
            abort_unless(is_string($key), 404);
            $query->delete();

            return $key;
        });
        $this->remove($key);
    }

    public function remove(string $key): void
    {
        if (preg_match('/\A[0-9a-f]{32}\z/D', $key)) {
            foreach (self::SIZES as $size) {
                File::delete($this->path($key, $size));
            }
        }
    }

    public static function directory(): string
    {
        return storage_path('app/private/message-images');
    }

    private function path(string $key, int $size): string
    {
        abort_unless(preg_match('/\A[0-9a-f]{32}\z/D', $key), 404);

        return self::directory().'/'.substr($key, 0, 2)."/$key-$size.webp";
    }

    private function replay(stdClass $attachment, string $digest): string
    {
        abort_unless(hash_equals($attachment->digest, $digest), 409, 'Ta próba dotyczy innego zdjęcia.');

        return $attachment->public_id;
    }
}
