import { Link, useParams } from 'react-router-dom'
import SiteHeader from '@/components/layout/site-header'
import ExigeCompte from '@/components/layout/exige-compte'
import { useRecurso } from '@/hooks/use-recurso'
import { lireCommande } from '@/lib/catalogo'
import { formaterMontant } from '@/lib/precio'
import '@/components/sections/sections.css'
import './pago.css'
import './tienda.css'

/**
 * Detail d'une commande.
 *
 * Chaque ligne est un INSTANTANE : `product_name`, `variant_name` et
 * `unit_price` sont ceux du moment de la commande. Un produit renomme ou dont
 * le prix a change ne reecrit pas cet historique. `still_in_catalogue` dit si
 * un lien vers la fiche est encore possible : sans ce test, on proposerait un
 * lien vers un 404.
 *
 * Une commande qui appartient a quelqu'un d'autre repond 404, jamais 403 : le
 * contrat evite ainsi de confirmer l'existence d'une reference qui n'est pas
 * la votre.
 */
export default function PagePedido() {
  const { id = '' } = useParams()

  return (
    <ExigeCompte>
      <SiteHeader />
      <main className="sb-page">
        <Detail id={id} />
      </main>
    </ExigeCompte>
  )
}

function Detail({ id }: { id: string }) {
  const etat = useRecurso(() => lireCommande(id), [id])

  if (etat.phase === 'chargement') {
    return (
      <p className="sb-chapeau" role="status">
        Cargando el pedido...
      </p>
    )
  }

  if (etat.phase === 'erreur') {
    return (
      <div className="sb-vide">
        <p className="sb-vide-titre">
          {etat.statut === 404 ? 'Este pedido no existe' : 'No podemos mostrar el pedido'}
        </p>
        <p className="sb-vide-corps">
          {etat.statut === 404
            ? 'Comprueba la referencia, o vuelve a tu lista de pedidos.'
            : etat.message}
        </p>
        <div className="sb-vide-actions">
          <Link className="sb-bouton" to="/pedidos">
            Mis pedidos
          </Link>
        </div>
      </div>
    )
  }

  const commande = etat.donnees

  return (
    <>
      <nav className="sb-fil" aria-label="Migas de pan">
        <Link to="/pedidos">Mis pedidos</Link>
        <span aria-hidden="true"> · </span>
        <span>{commande.reference}</span>
      </nav>

      <header className="sb-page-tete">
        <h1 className="sb-titre">{commande.reference}</h1>
        <p className="sb-chapeau">
          <span className={`sb-etat -${commande.status}`}>{commande.status_label}</span>
          {commande.is_final && ' · Este pedido ya no cambia de estado.'}
        </p>
      </header>

      <div className="sb-carrito">
        <ul className="sb-carrito-lignes">
          {commande.items.map((ligne) => (
            <li className="sb-carrito-ligne" key={ligne.id}>
              <div className="sb-carrito-visuel">
                <span className="sb-carrito-repli" aria-hidden="true" />
              </div>
              <div className="sb-carrito-infos">
                {/* Lien seulement si l'article est encore au catalogue :
                    sinon on enverrait sur un 404. */}
                {ligne.still_in_catalogue ? (
                  <Link className="sb-carrito-nom" to={`/producto/${ligne.product_id}`}>
                    {ligne.product_name}
                  </Link>
                ) : (
                  <span className="sb-carrito-nom">{ligne.product_name}</span>
                )}
                <p className="sb-carrito-variante">
                  {ligne.product_code}
                  {ligne.variant_name && ` · ${ligne.variant_name}`}
                </p>
              </div>
              <div className="sb-carrito-quantite">x {ligne.quantity}</div>
              <div className="sb-carrito-prix">
                {formaterMontant(ligne.line_total, commande.currency)}
              </div>
            </li>
          ))}
        </ul>

        <aside className="sb-recap">
          <h2 className="sb-etiquette">Resumen</h2>
          <div className="sb-recap-ligne">
            <span>Total</span>
            <span className="sb-recap-montant">
              {formaterMontant(commande.total, commande.currency)}
            </span>
          </div>

          <h3 className="sb-etiquette" style={{ marginTop: 24 }}>
            Entrega
          </h3>
          <p className="sb-mention" style={{ fontSize: 14, opacity: 0.8 }}>
            {commande.customer.name}
            <br />
            {commande.customer.phone}
            <br />
            {commande.delivery_address}
          </p>
          {commande.notes && <p className="sb-mention">Notas : {commande.notes}</p>}

          {commande.status === 'pending' && (
            <a
              className="sb-bouton sb-recap-cta"
              href={`https://wa.me/240555971269?text=${encodeURIComponent(
                `Hola, quiero confirmar mi pedido ${commande.reference}.`,
              )}`}
              target="_blank"
              rel="noreferrer noopener"
            >
              Confirmar por WhatsApp
            </a>
          )}
        </aside>
      </div>
    </>
  )
}
