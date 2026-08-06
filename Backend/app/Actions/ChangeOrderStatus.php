<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fait avancer une commande dans son cycle de vie.
 *
 * Le cycle autorisé est décrit par OrderStatus, pas ici : la règle vit avec
 * l'énumération, un seul endroit à relire pour savoir ce qui est permis.
 */
class ChangeOrderStatus
{
    /**
     * @throws ValidationException
     */
    public function handle(Order $commande, OrderStatus $cible): Order
    {
        // Rejouer le même statut ne doit pas échouer : un double clic dans
        // l'interface d'administration est un cas normal, pas une erreur.
        if ($commande->status === $cible) {
            return $commande->load('items');
        }

        if (! $commande->status->peutPasserA($cible)) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'Une commande « %s » ne peut pas passer à « %s ».',
                    $commande->status->label(),
                    $cible->label()
                ),
            ]);
        }

        return DB::transaction(function () use ($commande, $cible) {
            if ($cible === OrderStatus::Cancelled) {
                $this->rendreLeStock($commande);
            }

            $attributs = ['status' => $cible];

            if ($cible === OrderStatus::Confirmed) {
                $attributs['confirmed_at'] = now();
            }

            if ($cible === OrderStatus::Cancelled) {
                $attributs['cancelled_at'] = now();
            }

            $commande->forceFill($attributs)->save();

            return $commande->load('items');
        });
    }

    /**
     * Rend au catalogue les unités réservées par la commande annulée.
     *
     * Deux réserves : on ne rend rien aux références dont le stock n'est pas suivi
     * (`stock_quantity` à null), et rien non plus si l'article a été retiré du
     * catalogue depuis — il n'y a plus de compteur à créditer.
     */
    private function rendreLeStock(Order $commande): void
    {
        $commande->load('items.variant', 'items.product');

        $commande->items->each(function (OrderItem $ligne): void {
            $vendable = $ligne->variant ?? $ligne->product;

            if ($vendable === null || $vendable->stock_quantity === null) {
                return;
            }

            $vendable->increment('stock_quantity', $ligne->quantity);
        });
    }
}
