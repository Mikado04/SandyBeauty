<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    /**
     * Les commandes du client authentifié, la plus récente en tête.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $commandes = $request->user()->orders()
            ->withCount('items')
            ->paginate(15)
            ->withQueryString();

        return OrderResource::collection($commandes);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->verifierLAcces($request, $order);

        return OrderResource::make($order->load('items'));
    }

    public function store(OrderRequest $request, PlaceOrder $passerCommande): JsonResponse
    {
        $commande = $passerCommande->handle(
            $request->user(),
            $request->safe()->except('items'),
            $request->validated('items')
        );

        return OrderResource::make($commande)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Une commande n'est lisible que par son client, ou par un administrateur.
     *
     * On répond 404 et non 403 à un tiers : confirmer l'existence d'une commande
     * qu'on n'a pas le droit de voir laisserait énumérer les identifiants et
     * déduire le volume d'activité de la boutique.
     */
    private function verifierLAcces(Request $request, Order $order): void
    {
        $client = $request->user();

        abort_unless($order->estAuClient($client) || $client->isAdmin(), 404);
    }
}
