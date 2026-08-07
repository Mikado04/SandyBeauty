<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * `variant_code` n'a volontairement aucune règle d'unicité : la colonne n'en
     * a pas non plus en base. Ajouter la contrainte ici serait plus strict que le
     * schéma et rejetterait des données déjà présentes dans le catalogue réel.
     *
     * `specs.*` en `string` applique une règle du contrat d'API qui n'était
     * jusqu'ici écrite nulle part dans le code : specs est un dictionnaire
     * ouvert clé -> chaîne, affiché tel quel par le front.
     */
    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'variant_code' => ['nullable', 'string', 'max:50'],
            'variant_name'    => [$required, 'string', 'max:255'],
            'variant_name_es' => ['nullable', 'string', 'max:255'],
            'formulation'     => ['nullable', 'string', 'max:255'],
            'formulation_es'  => ['nullable', 'string', 'max:255'],
            'specs'           => ['nullable', 'array'],
            'specs.*'         => ['string'],
            'specs_es'        => ['nullable', 'array'],
            'specs_es.*'      => ['string'],
            'price_min'    => ['nullable', 'numeric', 'min:0'],
            'price_max'    => ['nullable', 'numeric', 'min:0'],
            // Prix unitaire de vente. Laissé à null, la déclinaison se vend au
            // tarif de son produit : voir ProductVariant::prixUnitaire().
            'price'        => ['nullable', 'numeric', 'min:0'],
            'in_stock'     => ['nullable', 'boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'sort_order'   => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Même raison que pour les produits : `gte:price_min` casse dès que
     * price_min est absent ou null, ce qui est un cas légitime.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $min = $this->input('price_min');
                $max = $this->input('price_max');

                if ($min !== null && $max !== null && (float) $max < (float) $min) {
                    $validator->errors()->add(
                        'price_max',
                        'Le prix maximum doit être supérieur ou égal au prix minimum.'
                    );
                }
            },
        ];
    }
}
