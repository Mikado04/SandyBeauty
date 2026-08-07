<?php

namespace App\Http\Requests;

use App\Models\CompanyInfo;
use Illuminate\Foundation\Http\FormRequest;

class CompanyInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Ressource singleton : il n'existe qu'une ligne, donc pas de création ni de
     * suppression, seulement un PUT.
     *
     * `name` est exigé uniquement quand aucune ligne n'existe encore — sur une
     * base fraîche, le premier PUT crée l'enregistrement et doit être complet.
     * Ensuite, les mises à jour partielles sont autorisées.
     */
    public function rules(): array
    {
        $existeDeja = CompanyInfo::query()->exists();

        return [
            'name'      => [$existeDeja ? 'sometimes' : 'required', 'string', 'max:255'],
            'tagline'      => ['nullable', 'string'],
            'tagline_es'   => ['nullable', 'string'],
            'copyright_es' => ['nullable', 'string'],
            'phone_1'   => ['nullable', 'string', 'max:50'],
            'phone_2'   => ['nullable', 'string', 'max:50'],
            'email'     => ['nullable', 'email', 'max:255'],
            'website'   => ['nullable', 'url', 'max:255'],
            'address'   => ['nullable', 'string', 'max:255'],
            'copyright' => ['nullable', 'string'],
        ];
    }
}
