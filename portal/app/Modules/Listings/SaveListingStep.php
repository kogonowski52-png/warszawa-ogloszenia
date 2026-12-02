<?php

namespace App\Modules\Listings;

use Illuminate\Foundation\Http\FormRequest;

final class SaveListingStep extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('listing'));
    }

    public function rules(): array
    {
        $listing = $this->route('listing');
        abort_unless($listing instanceof Listing, 404);

        return ['version' => ['required', 'integer', 'min:1'], ...app(ListingInput::class)->rules((int) $this->route('step'), $listing->working(), $this->user())];
    }
}
