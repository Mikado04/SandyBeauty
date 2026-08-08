import { Link } from 'react-router-dom'
import SiteHeader from '@/components/layout/site-header'
import ExigeCompte from '@/components/layout/exige-compte'
import { useRecurso } from '@/hooks/use-recurso'
import { lireMesCommandes } from '@/lib/catalogo'
import { formaterMontant } from '@/lib/precio'
import '@/components/sections/sections.css'
import './pago.css'
import './tienda.css'

/**
 * Historique des commandes.
 *
 * Les libelles de statut viennent du serveur (`status_label`) : maintenir une
 * table de traduction cote front la ferait diverger au premier statut ajoute
 * en base.
 */
export default function PagePedidos() {
  return (
    <ExigeCompte>
      <SiteHeader />
      <main className="sb-page">
        <header className="sb-page-tete">
          <h1 className="sb-titre">Mis pedidos</h1>
        </header>
        <Liste />
      </main>
    </ExigeCompte>
  )
}

function Liste() {
  const etat = useRecurso(() => lireMesCommandes(1), [])

  if (etat.phase === 'chargement') {
    return (
      <p className="sb-chapeau" role="status">
        Cargando tus pedidos...
      </p>
    )
  }

  if (etat.phase === 'erreur') {
    return (
      <div className="sb-vide">
        <p className="sb-vide-titre">No podemos mostrar tus pedidos</p>
        <p className="sb-vide-corps">{etat.message}</p>
      </div>
    )
  }

  if (etat.donnees.data.length === 0) {
    return (
      <div className="sb-vide">
        <p className="sb-vide-titre">Todavia no has hecho ningun pedido</p>
        <p className="sb-vide-corps">
          Cuando hagas uno, lo encontraras aqui con su referencia y su estado.
        </p>
        <div className="sb-vide-actions">
          <Link className="sb-bouton" to="/tienda">
            Ver la tienda
          </Link>
        </div>
      </div>
    )
  }

  return (
    <ul className="sb-pedidos">
      {etat.donnees.data.map((commande) => (
        <li key={commande.id}>
          <Link className="sb-pedido" to={`/pedidos/${commande.id}`}>
            <span className="sb-pedido-ref">{commande.reference}</span>
            <span className="sb-pedido-date">
              {new Date(commande.placed_at).toLocaleDateString('es', {
                day: '2-digit',
                month: 'long',
                year: 'numeric',
              })}
            </span>
            <span className="sb-pedido-articles">
              {commande.items_count} {commande.items_count > 1 ? 'articulos' : 'articulo'}
            </span>
            {/* Libelle fourni par le serveur, jamais reconstruit ici. */}
            <span className={`sb-etat -${commande.status}`}>{commande.status_label}</span>
            <span className="sb-pedido-total">
              {formaterMontant(commande.total, commande.currency)}
            </span>
          </Link>
        </li>
      ))}
    </ul>
  )
}
