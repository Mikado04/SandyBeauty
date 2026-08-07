<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Le middleware 'admin' a deja filtre l'acces: rien a reverifier ici.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     * Slug déduit du nom à la création uniquement — le régénérer à chaque
     * modification casserait les URLs publiques déjà en circulation.
     * @return array<string, ValidationRule|array<mixed>|string>
     */

    protected function prepareForValidation(): void
    {
        if($this->isMethod('POST') && $this->filled('name') && !$this->filled('slug')){
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }
    } 
    public function rules(): array
    {

    $product = $this->route('product');
    $required = $this->isMethod('POST') ? 'required' : 'sometimes';
        return [
            //
            'category_id'    => [$required, 'integer', 'exists:categories,id'],
            'code'           => [$required, 'string', 'max:50', Rule::unique('products', 'code')->ignore($product)],
            // `name` porte le francais, `name_es` l'espagnol. Seul le francais
            // est exige : le contenu espagnol se saisit au fil de la traduction.
            'name'           => [$required, 'string', 'max:255'],
            'name_es'        => ['nullable', 'string', 'max:255'],
            'positioning_es' => ['nullable', 'string'],
            'description_es' => ['nullable', 'string'],
            'slug'           => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product)],
            'format'         => ['nullable', 'string', 'max:255'],
            'pao_months'     => ['nullable', 'integer', 'min:0', 'max:120'],
            'price_min'      => ['nullable', 'numeric', 'min:0'],
            'price_max'      => ['nullable', 'numeric', 'min:0'],
            // Prix unitaire de vente, distinct de la fourchette d'affichage.
            // Sans lui, l'article n'est pas commandable : voir Product::estCommandable().
            'price'          => ['nullable', 'numeric', 'min:0'],
            'price_currency' => ['nullable', 'string', 'max:10'],
            'positioning'    => ['nullable', 'string'],
            'description'    => ['nullable', 'string'],
            'in_stock'       => ['nullable', 'boolean'],
            // null = stock non suivi, in_stock fait alors seul foi.
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'sort_order'     => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     *  `gte:price_min` ne convient pas : la règle casse quand price_min est absent ou null, ce qui est un cas légitime ici.
     * 
     * @return array<int, callable>
     */

    public function after(): array
    {
        return[
            function(Validator $validator){
                $min = $this->input('price_min');
                $max = $this->input('price_max');

                if($min !== null && $max !== null && (float)$max < (float)$min){
                    $validator->errors()->add('price_max', 'Le prix maximum doit être supérieur ou égal au prix minimum.');
                }
            },
        ];
    }
}
