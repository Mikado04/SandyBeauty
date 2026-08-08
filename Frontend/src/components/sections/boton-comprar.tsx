import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { usePanier } from '@/contexts/carrito-contexte'
import type { CarteSelection } from '@/content/home.es'

/**
 * Bouton d'achat d'une carte de selection.
 *
 * Deux etats seulement, et le second n'est pas decoratif :
 *
 *   ACHETABLE      ajoute l'article au panier, puis mene au paiement.
 *   NON ACHETABLE  desactive, avec la raison. C'est le cas de 34 des 37
 *                  produits : `price` n'est renseigne nulle part en base.
 *
 * Pourquoi ne pas activer le bouton partout et laisser le serveur trancher :
 * la commande n'est refusee qu'au `POST /orders`, donc APRES que la cliente a
 * saisi son telephone et son adresse. Lui faire remplir un formulaire pour lui
 * annoncer ensuite que l'article n'est pas vendable est la pire sequence
 * possible. On le dit sur la carte.
 *
 * `aria-disabled` sur un <button disabled> : l'attribut natif suffit
 * fonctionnellement, mais un bouton `disabled` sort du parcours clavier et
 * devient invisible a la navigation. On garde donc `disabled` pour le
 * comportement et `title` pour la raison.
 */
export default function BotonComprar({ carte }: { carte: CarteSelection }) {
  const { ajouter } = usePanier()
  const naviguer = useNavigate()
  const [ajoute, setAjoute] = useState(false)

  if (!carte.achetable || carte.prixUnitaire === null) {
    return (
      <button
        type="button"
        className="sb-bouton -fantome"
        disabled
        title="Precio de venta pendiente de cargar en el catalogo"
      >
        Precio a consultar
      </button>
    )
  }

  function acheter() {
    ajouter({
      productId: carte.productId,
      // Obligatoire : les 37 produits ont des declinaisons, une ligne sans
      // `product_variant_id` est refusee en 422 par le contrat.
      variantId: carte.variantId,
      quantity: 1,
      apercu: {
        nom: carte.title,
        variante: carte.variante,
        prixUnitaire: carte.prixUnitaire,
        image: carte.imageUrl,
        slug: carte.slug,
      },
    })

    // Retour visuel avant de quitter la page : sans lui, le clic semble n'avoir
    // rien fait pendant le temps de chargement du morceau differe de `/pago`.
    setAjoute(true)
    setTimeout(() => naviguer('/pago'), 250)
  }

  return (
    <button type="button" className="sb-bouton" onClick={acheter} disabled={ajoute}>
      {ajoute ? 'Anadido' : 'Comprar'}
    </button>
  )
}
