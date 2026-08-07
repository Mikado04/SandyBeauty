<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Le produit concerné, qu'on arrive par la route imbriquée (création) ou par
     * l'identifiant de l'image (modification).
     */
    private function produit(): ?Product
    {
        $produit = $this->route('product');

        if ($produit instanceof Product) {
            return $produit;
        }

        $image = $this->route('image');

        return $image instanceof ProductImage ? $image->product : null;
    }

    /**
     * `image` est exigé à la création et `prohibited` en modification : remplacer
     * le fichier d'une image existante laisserait l'ancien orphelin sur le
     * disque. Pour changer un visuel, on supprime et on renvoie.
     *
     * La règle sur `product_variant_id` vérifie que la variante appartient bien
     * au **même produit** : sans elle, on pourrait rattacher une image du produit
     * A à une variante du produit B, et le front afficherait le mauvais visuel
     * en changeant de déclinaison.
     */
    public function rules(): array
    {
        $creation = $this->isMethod('POST');
        $produit  = $this->produit();

        return [
            'image' => $creation
                ? ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096']
                : ['prohibited'],

            'alt'                => ['nullable', 'string', 'max:255'],
            'alt_es'             => ['nullable', 'string', 'max:255'],
            'is_primary'         => ['nullable', 'boolean'],
            'sort_order'         => ['nullable', 'integer', 'min:0'],
            'product_variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->where('product_id', $produit?->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.prohibited'         => 'Le fichier ne se remplace pas : supprimez l\'image et renvoyez-la.',
            'product_variant_id.exists' => 'Cette déclinaison n\'appartient pas au produit.',
        ];
    }
}
