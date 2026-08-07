<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transforme une sélection en commande.
 *
 * Toute la logique de vente est ici et non dans le contrôleur : prix, stock,
 * instantané et total forment un seul acte, qui doit réussir ou échouer en bloc.
 *
 * Principe directeur : **rien de ce que le client envoie sur l'argent n'est cru**.
 * La requête ne porte que des identifiants et des quantités ; prix unitaires,
 * totaux de ligne et total général sont relus en base et recalculés.
 */
class PlaceOrder
{
    /**
     * @param  array<string, mixed>  $coordonnees
     * @param  array<int, array{product_id: int, product_variant_id?: int|null, quantity: int}>  $lignes
     *
     * @throws ValidationException
     */
    public function handle(User $client, array $coordonnees, array $lignes): Order
    {
        $lignes = $this->fusionnerLesDoublons($lignes);

        return DB::transaction(function () use ($client, $coordonnees, $lignes) {
            $commande = new Order($coordonnees);
            $commande->user_id = $client->id;
            $commande->forceFill(['total' => 0, 'status' => OrderStatus::Pending])->save();

            foreach ($lignes as $ligne) {
                $this->ajouterLigne($commande, $ligne);
            }

            $commande->forceFill(['total' => $commande->calculerTotal()])->save();
            $commande->attribuerReference();

            // refresh() indispensable : `currency` a sa valeur par défaut définie
            // en base, donc inconnue du modèle juste après l'insertion. Sans lui la
            // réponse de création renverrait `currency: null` alors qu'une
            // relecture ultérieure donnerait « FCFA ».
            return $commande->refresh()->load('items');
        });
    }

    /**
     * Additionne les quantités d'un même article envoyé plusieurs fois.
     *
     * Sans cette fusion, deux lignes de 3 unités sur la dernière poignée de stock
     * passeraient chacune le contrôle de disponibilité, et la commande dépasserait
     * le stock réel. On conserve l'indice de la première occurrence pour rattacher
     * une éventuelle erreur à la ligne que le client a réellement saisie.
     *
     * @param  array<int, array<string, mixed>>  $lignes
     * @return array<int, array<string, mixed>>
     */
    private function fusionnerLesDoublons(array $lignes): array
    {
        $fusionnees = [];

        foreach ($lignes as $index => $ligne) {
            $variante = isset($ligne['product_variant_id']) ? (int) $ligne['product_variant_id'] : null;
            $cle      = ((int) $ligne['product_id']) . ':' . ($variante ?? 0);

            if (isset($fusionnees[$cle])) {
                $fusionnees[$cle]['quantity'] += (int) $ligne['quantity'];

                continue;
            }

            $fusionnees[$cle] = [
                'index'              => $index,
                'product_id'         => (int) $ligne['product_id'],
                'product_variant_id' => $variante,
                'quantity'           => (int) $ligne['quantity'],
            ];
        }

        return array_values($fusionnees);
    }

    /**
     * @param  array<string, mixed>  $ligne
     *
     * @throws ValidationException
     */
    private function ajouterLigne(Order $commande, array $ligne): void
    {
        $champ = "items.{$ligne['index']}.quantity";

        // lockForUpdate : deux commandes simultanées sur la dernière unité doivent
        // s'exclure. Sans verrou, les deux liraient le même stock disponible, les
        // deux passeraient, et le stock deviendrait négatif.
        $produit = Product::whereKey($ligne['product_id'])->lockForUpdate()->first();

        if ($produit === null) {
            $this->refuser("items.{$ligne['index']}.product_id", 'Ce produit n\'existe plus.');
        }

        $variante = null;

        if ($ligne['product_variant_id'] !== null) {
            $variante = ProductVariant::whereKey($ligne['product_variant_id'])
                ->where('product_id', $produit->id)
                ->lockForUpdate()
                ->first();

            if ($variante === null) {
                $this->refuser(
                    "items.{$ligne['index']}.product_variant_id",
                    'Cette déclinaison n\'appartient pas au produit.'
                );
            }

            // Évite une requête de plus dans prixUnitaire(), qui remonte au produit.
            $variante->setRelation('product', $produit);
        }

        // Tous les produits du catalogue ont des déclinaisons : commander « le
        // produit » sans préciser laquelle serait ambigu à la préparation.
        if ($variante === null && $produit->variants()->exists()) {
            $this->refuser(
                "items.{$ligne['index']}.product_variant_id",
                sprintf('« %s » se commande par déclinaison : précisez laquelle.', $produit->name)
            );
        }

        $vendable = $variante ?? $produit;
        $prix     = $variante !== null ? $variante->prixUnitaire() : $produit->price;

        if ($prix === null) {
            $this->refuser($champ, sprintf(
                '« %s » n\'a pas de prix : cet article n\'est pas vendable en ligne.',
                $this->libelle($produit, $variante)
            ));
        }

        if (! $vendable->in_stock) {
            $this->refuser($champ, sprintf('« %s » est en rupture.', $this->libelle($produit, $variante)));
        }

        if ($vendable->stock_quantity !== null && $vendable->stock_quantity < $ligne['quantity']) {
            $this->refuser($champ, sprintf(
                'Il ne reste que %d unité(s) de « %s ».',
                $vendable->stock_quantity,
                $this->libelle($produit, $variante)
            ));
        }

        if ($vendable->stock_quantity !== null) {
            $vendable->decrement('stock_quantity', $ligne['quantity']);
        }

        $commande->items()->create([
            'product_id'         => $produit->id,
            'product_variant_id' => $variante?->id,

            // Instantané : ces valeurs ne doivent plus jamais bouger, même si le
            // produit est renommé, réétiqueté ou retiré du catalogue.
            //
            // Le libellé est figé dans la langue où la commande a été passée :
            // un client ayant commandé en espagnol doit relire sa commande en
            // espagnol, même si la fiche est ensuite consultée en français.
            'product_name'       => $produit->traduire('name'),
            'product_code'       => $produit->code,
            'variant_name'       => $variante?->traduire('variant_name'),

            'unit_price'         => $prix,
            'quantity'           => $ligne['quantity'],
            // bcmul plutôt qu'une multiplication de flottants : c'est de l'argent.
            'line_total'         => bcmul((string) $prix, (string) $ligne['quantity'], 2),
        ]);
    }

    private function libelle(Product $produit, ?ProductVariant $variante): string
    {
        return $variante === null
            ? $produit->name
            : $produit->name . ' — ' . $variante->variant_name;
    }

    /**
     * @throws ValidationException
     */
    private function refuser(string $champ, string $message): never
    {
        throw ValidationException::withMessages([$champ => $message]);
    }
}
