<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Le nom et le courriel sont repris du compte quand ils ne sont pas fournis :
     * inutile de les redemander à chaque commande. Le téléphone et l'adresse, eux,
     * restent obligatoires — ils ne figurent pas sur le compte et la livraison en
     * dépend.
     */
    protected function prepareForValidation(): void
    {
        $client = $this->user();

        if ($client === null) {
            return;
        }

        $this->merge([
            'customer_name'  => $this->input('customer_name') ?: $client->name,
            'customer_email' => $this->input('customer_email') ?: $client->email,
        ]);
    }

    /**
     * Aucun champ monétaire n'est accepté.
     *
     * `unit_price`, `line_total` et `total` sont absents à dessein : la requête ne
     * porte que des identifiants et des quantités. Les montants sont relus en base
     * et recalculés par PlaceOrder — un client ne fixe pas ses propres prix.
     */
    public function rules(): array
    {
        return [
            'items'                        => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id'           => ['required', 'integer', 'exists:products,id'],
            'items.*.product_variant_id'   => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity'             => ['required', 'integer', 'min:1', 'max:99'],

            'customer_name'    => ['required', 'string', 'max:255'],
            'customer_phone'   => ['required', 'string', 'max:50'],
            'customer_email'   => ['nullable', 'email', 'max:255'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'notes'            => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items'            => 'sélection',
            'customer_phone'   => 'téléphone',
            'delivery_address' => 'adresse de livraison',
        ];
    }
}
