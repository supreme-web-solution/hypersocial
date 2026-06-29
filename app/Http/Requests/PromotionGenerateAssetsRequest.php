<?php

namespace App\Http\Requests;

use App\Models\PromotionPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromotionGenerateAssetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->has('types') && ! is_array($this->input('types'))) {
            $normalized['types'] = [];
        }

        if ($this->has('wait_for_video')) {
            $normalized['wait_for_video'] = filter_var($this->input('wait_for_video'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        return [
            'types' => ['required', 'array', 'min:1', 'max:3'],
            'types.*' => [
                'string',
                Rule::in([
                    PromotionPost::TYPE_TEXT,
                    PromotionPost::TYPE_IMAGE,
                    PromotionPost::TYPE_VIDEO,
                    PromotionPost::TYPE_EMAIL,
                ]),
            ],
            'wait_for_video' => ['nullable', 'boolean'],
        ];
    }
}
