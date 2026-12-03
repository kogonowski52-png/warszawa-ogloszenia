<?php

namespace App\Modules\Companies;

use Illuminate\Foundation\Http\FormRequest;

final class CompanyReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string,list<string>> */
    public function rules(): array
    {
        return ['rating' => ['required', 'integer', 'between:1,5'], 'body' => ['required', 'string', 'min:20', 'max:2500'],
            'scores' => ['nullable', 'array:quality,communication,timing,value'], 'scores.*' => ['nullable', 'integer', 'between:1,5'],
            'experience' => ['accepted', 'required']];
    }
}
