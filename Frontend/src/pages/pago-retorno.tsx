import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import SiteHeader from '@/components/layout/site-header'
import { lireStatutPaiement } from '@/lib/pago'
import { formaterMontant } from '@/lib/precio'
import type { EtatPaiement, StatutPaiement } from '@/types/pago'
import '@/components/sections/sections.css'
import './pago.css'

/**
 * Retour depuis l'agregateur de paiement.
 *
 * ---------------------------------------------------------------------------
 * LA REGLE QUI FAIT TOUT CET ECRAN
 * ---------------------------------------------------------------------------
 * L'URL de retour ne prouve rien. Elle passe par le navigateur de la cliente,
 * qui peut la reecrire : sans cette precaution, n'importe qui ouvrirait
 * `/pago/retorno?status=paid` et verrait un ecran de confirmation.
 *
 * L'URL ne sert donc qu'a transporter la REFERENCE. L'etat reel est toujours
 * relu aupres du serveur, qui l'a recu de l'agregateur par un canal
 * serveur-a-serveur que la cliente ne traverse pas.
 *
 * ---------------------------------------------------------------------------
 * Pourquoi `processing` n'est pas un echec
 * ---------------------------------------------------------------------------
 * En mobile money, l'agregateur rend souvent la main AVANT que l'operateur
 * ait confirme. Afficher un echec a ce moment-la ferait payer deux fois la
 * cliente. Cet ecran interroge donc a nouveau, quelques fois, avant de
 * conclure quoi que ce soit.
 */

const RELANCES_MAX = 5
const DELAI_RELANCE = 3000

type Etat =
  | { phase: 'chargement' }
  | { phase: 'connu'; statut: StatutPaiement }
  | { phase: 'indisponible' }
  | { phase: 'sans-reference' }

const MESSAGES: Record<EtatPaiement, { titre: string; corps: string }> = {
  pending: {
    titre: 'Pago pendiente',
    corps: 'Todavia no hemos recibido la confirmacion. Tu pedido sigue registrado.',
  },
  processing: {
    titre: 'Confirmando el pago',
    corps: 'El operador esta validando la operacion. Puede tardar unos minutos.',
  },
  paid: {
    titre: 'Pago recibido',
    corps: 'Gracias. Preparamos tu pedido y te avisamos por WhatsApp al enviarlo.',
  },
  failed: {
    titre: 'El pago no se completo',
    corps: 'No se ha cobrado nada. Tu pedido sigue registrado y puedes reintentarlo.',
  },
  cancelled: {
    titre: 'Pago cancelado',
    corps: 'No se ha cobrado nada. Tu pedido sigue registrado.',
  },
  expired: {
    titre: 'El enlace de pago ha caducado',
    corps: 'Vuelve a iniciar el pago desde tu pedido, o escribenos por WhatsApp.',
  },
}

export default function PagePagoRetorno() {
  const [parametres] = useSearchParams()
  const reference = parametres.get('ref')
  const [etat, setEtat] = useState<Etat>({ phase: 'chargement' })

  useEffect(() => {
    if (!reference) {
      setEtat({ phase: 'sans-reference' })
      return
    }

    let annule = false
    let relances = 0

    async function interroger() {
      try {
        const statut = await lireStatutPaiement(reference as string)
        if (annule) return
        setEtat({ phase: 'connu', statut })

        // On ne relance QUE sur les etats transitoires. Relancer sur `paid`
        // ou `failed` serait marteler le serveur pour une reponse figee, et
        // le quota du catalogue est partage entre toutes les routes.
        const transitoire = statut.status === 'pending' || statut.status === 'processing'
        if (transitoire && relances < RELANCES_MAX) {
          relances += 1
          setTimeout(interroger, DELAI_RELANCE)
        }
      } catch {
        if (!annule) setEtat({ phase: 'indisponible' })
      }
    }

    interroger()
    return () => {
      annule = true
    }
  }, [reference])

  return (
    <>
      <SiteHeader />
      <main className="sb-page">
        {etat.phase === 'chargement' && (
          <div className="sb-vide">
            <p className="sb-vide-titre">Comprobando el pago...</p>
            <p className="sb-vide-corps">No cierres esta pagina.</p>
          </div>
        )}

        {etat.phase === 'sans-reference' && (
          <div className="sb-vide">
            <p className="sb-vide-titre">Falta la referencia del pago</p>
            <p className="sb-vide-corps">
              Este enlace deberia incluir la referencia de tu operacion. Consulta tus pedidos
              o escribenos por WhatsApp.
            </p>
            <div className="sb-vide-actions">
              <Link className="sb-bouton" to="/">
                Volver al inicio
              </Link>
            </div>
          </div>
        )}

        {etat.phase === 'indisponible' && (
          <div className="sb-vide">
            <p className="sb-vide-titre">No podemos comprobar el pago ahora mismo</p>
            <p className="sb-vide-corps">
              Si has pagado, no vuelvas a intentarlo : escribenos por WhatsApp con tu
              referencia y lo verificamos manualmente.
            </p>
            <div className="sb-vide-actions">
              <a
                className="sb-bouton"
                href="https://wa.me/240555971269"
                target="_blank"
                rel="noreferrer noopener"
              >
                Escribir por WhatsApp
              </a>
            </div>
          </div>
        )}

        {etat.phase === 'connu' && (
          <div className="sb-resultat">
            <h1 className="sb-titre">{MESSAGES[etat.statut.status].titre}</h1>
            <p className="sb-chapeau">{MESSAGES[etat.statut.status].corps}</p>

            <dl className="sb-resultat-details">
              <div>
                <dt>Pedido</dt>
                <dd>{etat.statut.order_reference}</dd>
              </div>
              <div>
                <dt>Importe</dt>
                <dd className="sb-recap-montant">
                  {formaterMontant(etat.statut.amount, etat.statut.currency)}
                </dd>
              </div>
              <div>
                <dt>Estado</dt>
                {/* `status_label` vient du serveur : maintenir une table de
                    traduction cote front la ferait diverger au premier statut
                    ajoute en base. */}
                <dd>{etat.statut.status_label}</dd>
              </div>
            </dl>

            <div className="sb-vide-actions">
              <Link className="sb-bouton" to="/">
                Volver al inicio
              </Link>
              {(etat.statut.status === 'failed' || etat.statut.status === 'expired') && (
                <Link className="sb-bouton -fantome" to="/pago">
                  Reintentar el pago
                </Link>
              )}
            </div>
          </div>
        )}
      </main>
    </>
  )
}
