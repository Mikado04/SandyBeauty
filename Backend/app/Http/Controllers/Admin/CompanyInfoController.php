<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyInfoRequest;
use App\Http\Resources\CompanyInfoResource;
use App\Models\CompanyInfo;
use Illuminate\Http\JsonResponse;

class CompanyInfoController extends Controller
{
    /**
     * Singleton : ni POST ni DELETE, un seul PUT idempotent.
     *
     * firstOrNew() crée la ligne au premier appel sur une base fraîche, au lieu
     * de renvoyer 404 et d'obliger à la semer à la main.
     *
     * Le setStatusCode(200) est délibéré : renvoyée telle quelle, une ressource
     * dont le modèle porte wasRecentlyCreated fait répondre 201 à Laravel. Le
     * front recevrait donc 201 au tout premier enregistrement et 200 ensuite,
     * soit deux statuts pour une seule opération — et l'écart n'apparaîtrait
     * qu'une fois, à l'installation en production.
     */
    public function update(CompanyInfoRequest $request): JsonResponse
    {
        $infos = CompanyInfo::firstOrNew();
        $infos->fill($request->validated())->save();

        return CompanyInfoResource::make($infos->refresh())
            ->response()
            ->setStatusCode(200);
    }
}
