<?php

namespace App\Modules\Listings;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ListingMediaController
{
    public function __construct(private ListingMedia $media) {}

    public function upload(Request $request, Listing $listing): JsonResponse|RedirectResponse
    {
        $owner = ListingWizardController::owner($request, $listing);
        $request->validate(['image' => ['required', 'file', 'max:'.config('listings.media.file_kib')]]);
        $file = $request->file('image');
        abort_unless($file instanceof UploadedFile, 422);
        $this->media->upload($listing, $owner, $file);

        return $request->expectsJson() ? response()->json(['saved' => true], 201) : back()->with('notice', 'Zapisano zdjęcie.');
    }

    public function reorder(Request $request, Listing $listing): RedirectResponse
    {
        $owner = ListingWizardController::owner($request, $listing);
        $form = $request->validate(['order' => ['required', 'array', 'max:30'], 'order.*' => ['required', 'integer', 'distinct']]);
        $this->media->reorder($listing, $owner, array_map('intval', $form['order']));

        return back()->with('notice', 'Zapisano kolejność zdjęć.');
    }

    public function change(Request $request, Listing $listing, int $image): RedirectResponse
    {
        $owner = ListingWizardController::owner($request, $listing);
        $action = $request->validate(['action' => ['required', Rule::in(['cover', 'rotate', 'remove'])]])['action'];
        $this->media->change($listing, $owner, $image, $action);

        return back()->with('notice', 'Zaktualizowano galerię.');
    }

    public function privateImage(Request $request, Listing $listing, int $image, int $size): BinaryFileResponse
    {
        ListingWizardController::owner($request, $listing);

        return $this->media->deliver($listing->images()->findOrFail($image), $size, false);
    }

    public function reviewImage(Listing $listing, int $image, int $size): BinaryFileResponse
    {
        $record = ListingImage::query()->where('listing_id', $listing->id)->findOrFail($image);

        return $this->media->deliver($record, $size, false);
    }

    public function publicImage(string $publicId, int $image, int $size): BinaryFileResponse
    {
        $visibleListing = Listing::publicCatalog(unlisted: true)->where('public_id', $publicId)->withoutEagerLoads()->select('id');
        $record = ListingImage::query()->whereIn('listing_id', $visibleListing)->whereNull('deleted_at')->findOrFail($image);

        return $this->media->deliver($record, $size, true);
    }
}
