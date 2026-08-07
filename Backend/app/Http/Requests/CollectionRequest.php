<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->isMethod('POST') && $this->filled('name') && ! $this->filled('slug')) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        $collection = $this->route('collection');
        $required   = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name'                 => [$required, 'string', 'max:255'],
            'name_es'              => ['nullable', 'string', 'max:255'],
            'positioning_es'       => ['nullable', 'string'],
            'packaging_es'         => ['nullable', 'string', 'max:255'],
            'price_positioning_es' => ['nullable', 'string', 'max:255'],
            'slug'              => ['nullable', 'string', 'max:255', Rule::unique('collections', 'slug')->ignore($collection)],
            'positioning'       => ['nullable', 'string'],
            'packaging'         => ['nullable', 'string', 'max:255'],
            'price_positioning' => ['nullable', 'string', 'max:255'],
            'sort_order'        => ['nullable', 'integer', 'min:0'],
        ];
    }
}
