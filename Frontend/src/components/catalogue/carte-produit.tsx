import { Link } from 'react-router-dom'
import { formaterFourchette } from '@/lib/precio'
import type { Produit } from '@/types/catalogue'

/**
 * Carte produit de la boutique.
 *
 * Trois regles du contrat sont appliquees ici, et aucune n'est negociable :
 *
 * 1. LE NOM SEUL N'IDENTIFIE PAS UN ARTICLE. Le catalogue nomme generiquement :
 *    "Creme Facial" existe deux fois, "Gel Douche" trois fois, quatorze
 *    homonymes au total. La carte porte donc toujours la gamme et le format.
 *
 * 2. `orderable` DECIDE SEUL. On n'ecrit nulle part "si prix et disponible" :
 *    une regle dupliquee finit par diverger, et un bouton s'activerait sur un
 *    article que le serveur refuse.
 *
 * 3. UNE FOURCHETTE ABSENTE N'EST PAS UN PRIX A ZERO. 32 produits sur 37 n'en
 *    ont pas : on affiche "precio a consultar", jamais un vide ni un 0.
 */
export default function CarteProduit({ produit }: { produit: Produit }) {
  const fourchette = formaterFourchette(produit.price)

  return (
    <article className="sb-carte">
      <Link className="sb-carte-lien" to={`/producto/${produit.slug}`}>
        <div className="sb-carte-visuel">
          {produit.image ? (
            <img
              src={produit.image.url}
              alt={produit.image.alt ?? produit.name}
              loading="lazy"
              decoding="async"
            />
          ) : (
            /* La table `product_images` est vide : ce repli est l'etat NORMAL
               du catalogue aujourd'hui, pas un cas d'erreur. Il doit donc etre
               presentable, pas gris. */
            <span className="sb-carte-repli" aria-hidden="true">
              <span className="sb-carte-repli-sigle">{produit.code}</span>
            </span>
          )}
          {!produit.in_stock && <span className="sb-carte-etiquette">Agotado</span>}
        </div>

        <div className="sb-carte-corps">
          <p className="sb-carte-gamme">{produit.collection.name}</p>
          <h3 className="sb-carte-nom">{produit.name}</h3>
          {produit.format && <p className="sb-carte-format">{produit.format}</p>}
          <p className="sb-carte-prix">
            {fourchette ?? <span className="sb-carte-sansprix">Precio a consultar</span>}
          </p>
          {produit.variants_count > 0 && (
            <p className="sb-carte-variantes">
              {produit.variants_count}{' '}
              {produit.variants_count > 1 ? 'formulaciones' : 'formulacion'}
            </p>
          )}
        </div>
      </Link>
    </article>
  )
}
