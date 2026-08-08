import { Link } from 'react-router-dom'
import { usePanier } from '@/contexts/carrito-contexte'
import { formaterMontant } from '@/lib/precio'
import SiteHeader from '@/components/layout/site-header'
import '@/components/sections/sections.css'
import './pago.css'

/**
 * Panier.
 *
 * Deux etats, et le vide est traite comme un ecran a part entiere : vu l'etat
 * du catalogue (aucun article commandable aujourd'hui), c'est l'ecran que la
 * cliente verra le plus souvent. Le batacler par un "carrito vacio" en gris
 * serait la laisser sans issue.
 */
export default function PageCarrito() {
  const { lignes, nombreArticles, totalIndicatif, changerQuantite, retirer } = usePanier()

  return (
    <>
      <SiteHeader />
      <main className="sb-page">
        <header className="sb-page-tete">
          <h1 className="sb-titre">Tu carrito</h1>
          {nombreArticles > 0 && (
            <p className="sb-chapeau">
              {nombreArticles} {nombreArticles > 1 ? 'articulos' : 'articulo'}
            </p>
          )}
        </header>

        {lignes.length === 0 ? (
          <div className="sb-vide">
            <p className="sb-vide-titre">Tu carrito esta vacio</p>
            <p className="sb-vide-corps">
              Los precios de venta se estan cargando en el catalogo. Mientras tanto, puedes
              pedir cualquier producto por WhatsApp y te confirmamos en menos de una hora.
            </p>
            <div className="sb-vide-actions">
              <Link className="sb-bouton" to="/">
                Ver el catalogo
              </Link>
              <a
                className="sb-bouton -fantome"
                href="https://wa.me/240555971269"
                target="_blank"
                rel="noreferrer noopener"
              >
                Escribir por WhatsApp
              </a>
            </div>
          </div>
        ) : (
          <div className="sb-carrito">
            <ul className="sb-carrito-lignes">
              {lignes.map((ligne) => (
                <li className="sb-carrito-ligne" key={`${ligne.productId}-${ligne.variantId}`}>
                  <div className="sb-carrito-visuel">
                    {ligne.apercu.image ? (
                      <img src={ligne.apercu.image} alt="" loading="lazy" decoding="async" />
                    ) : (
                      <span className="sb-carrito-repli" aria-hidden="true" />
                    )}
                  </div>

                  <div className="sb-carrito-infos">
                    <Link className="sb-carrito-nom" to={`/producto/${ligne.apercu.slug}`}>
                      {ligne.apercu.nom}
                    </Link>
                    {ligne.apercu.variante && (
                      <p className="sb-carrito-variante">{ligne.apercu.variante}</p>
                    )}
                    <button
                      type="button"
                      className="sb-lien-discret"
                      onClick={() => retirer(ligne.productId, ligne.variantId)}
                    >
                      Quitar
                    </button>
                  </div>

                  <div className="sb-carrito-quantite">
                    <label className="sb-visuellement-cache" htmlFor={`q-${ligne.productId}`}>
                      Cantidad de {ligne.apercu.nom}
                    </label>
                    <input
                      id={`q-${ligne.productId}`}
                      className="sb-champ -compact"
                      type="number"
                      min={1}
                      max={99}
                      value={ligne.quantity}
                      onChange={(evenement) =>
                        changerQuantite(
                          ligne.productId,
                          ligne.variantId,
                          Number(evenement.target.value),
                        )
                      }
                    />
                  </div>

                  <div className="sb-carrito-prix">
                    {ligne.apercu.prixUnitaire === null ? (
                      /* `null` ne se remplace pas par la fourchette : l'article
                         n'a pas de prix de vente, donc il n'est pas vendable. */
                      <span className="sb-carrito-sansprix">Precio a consultar</span>
                    ) : (
                      formaterMontant(ligne.apercu.prixUnitaire * ligne.quantity)
                    )}
                  </div>
                </li>
              ))}
            </ul>

            <aside className="sb-recap">
              <h2 className="sb-etiquette">Resumen</h2>
              <div className="sb-recap-ligne">
                <span>Subtotal</span>
                <span className="sb-recap-montant">{formaterMontant(totalIndicatif)}</span>
              </div>
              <div className="sb-recap-ligne">
                <span>Entrega</span>
                <span className="sb-recap-montant">Al confirmar</span>
              </div>

              {/* Le total affiche ici est calcule sur l'instantane du panier.
                  Le montant qui fait foi est celui que le serveur renverra a la
                  creation de la commande, apres relecture des prix en base. */}
              <p className="sb-mention">
                Importe indicativo. El total definitivo se calcula en el servidor al confirmar
                el pedido.
              </p>

              <Link className="sb-bouton sb-recap-cta" to="/pago">
                Continuar
              </Link>
            </aside>
          </div>
        )}
      </main>
    </>
  )
}
