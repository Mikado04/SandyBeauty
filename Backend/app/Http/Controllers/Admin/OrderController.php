<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtres = $request->validate([
            'status'   => ['nullable', Rule::enum(OrderStatus::class)],
            'q'        => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $commandes = Order::query()
            ->withCount('items')
            ->when(
                $filtres['status'] ?? null,
                fn ($requete, string $statut) => $requete->where('status', $statut)
            )
            // Recherche sur la référence, le nom ou le téléphone : ce sont les
            // trois éléments dont on dispose quand un client appelle.
            ->when($filtres['q'] ?? null, fn ($requete, string $terme) => $requete->where(
                fn ($sous) => $sous
                    ->where('reference', 'like', "%{$terme}%")
                    ->orWhere('customer_name', 'like', "%{$terme}%")
                    ->orWhere('customer_phone', 'like', "%{$terme}%")
            ))
            ->latest('id')
            ->paginate($filtres['per_page'] ?? 25)
            ->withQueryString();

        return OrderResource::collection($commandes);
    }

    public function show(Order $order): OrderResource
    {
        return OrderResource::make($order->load('items'));
    }

    /**
     * Seul le statut est modifiable.
     *
     * Ni les lignes, ni les montants, ni les coordonnées : une commande acceptée
     * est un engagement entre deux parties. La corriger reviendrait à réécrire ce
     * qui a été convenu — on annule et on recommande.
     */
    public function update(Request $request, Order $order, ChangeOrderStatus $changerStatut): JsonResponse
    {
        $valide = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $commande = $changerStatut->handle($order, OrderStatus::from($valide['status']));

        return OrderResource::make($commande)->response()->setStatusCode(200);
    }
}
