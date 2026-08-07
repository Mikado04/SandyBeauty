<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Slug déduit du nom à la création seulement : le régénérer en
     * modification casserait les URLs publiques déjà en circulation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->isMethod('POST') && $this->filled('name') && ! $this->filled('slug')) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'collection_id' => [$required, 'integer', 'exists:collections,id'],
            'name'          => [$required, 'string', 'max:255'],
            'name_es'       => ['nullable', 'string', 'max:255'],
            'slug'          => ['nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($category)],
            'icon'          => ['nullable', 'string', 'max:10'],
            'sort_order'    => ['nullable', 'integer', 'min:0'],
        ];
    }
}
