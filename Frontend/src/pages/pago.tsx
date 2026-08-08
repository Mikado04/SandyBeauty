import { useState } from 'react'
import { Link, Navigate, useLocation } from 'react-router-dom'
import SiteHeader from '@/components/layout/site-header'
import { usePanier } from '@/contexts/carrito-contexte'
import { useAuth } from '@/contexts/auth-contexte'
import { ErreurApi } from '@/lib/api'
import { passerCommande } from '@/lib/catalogo'
import { ouvrirPaiement, partirVersAgregateur, PAIEMENT_EN_LIGNE_ACTIF } from '@/lib/pago'
import { formaterMontant } from '@/lib/precio'
import type { Prestataire } from '@/types/pago'
import type { Commande } from '@/types/pedido'
import '@/components/sections/sections.css'
import './pago.css'

/**
 * Passage de commande, puis remise a l'agregateur de paiement.
 *
 * ---------------------------------------------------------------------------
 * Le parcours, dans l'ordre exact
 * ---------------------------------------------------------------------------
 *   1. La cliente saisit telephone et adresse. Les deux sont OBLIGATOIRES :
 *      ils ne figurent pas sur le compte et la livraison en depend.
 *   2. `POST /orders` cree la commande. On n'envoie que des identifiants et
 *      des quantites : prix et totaux sont relus en base par le serveur.
 *   3. `POST /payments/checkout` ouvre le paiement et rend l'URL de
 *      l'agregateur. CETTE ROUTE N'EXISTE PAS ENCORE.
 *   4. Redirection vers l'agregateur, qui renvoie ensuite sur `/pago/retorno`.
 *
 * L'ordre compte : la commande est creee AVANT le paiement, pas apres. Si le
 * paiement echoue, la commande existe deja en `pending` et reste rattrapable
 * par WhatsApp. Dans l'autre sens, un paiement encaisse sans commande en base
 * serait un encaissement sans trace.
 *
 * ---------------------------------------------------------------------------
 * Ce que cet ecran ne fait PAS
 * ---------------------------------------------------------------------------
 * Il ne simule aucun paiement. Tant que le module n'est pas deploye, l'etape 3
 * echoue franchement et l'interface propose la confirmation par WhatsApp, qui
 * est le fonctionnement reel de l'entreprise aujourd'hui.
 */

const PRESTATAIRES: { cle: Prestataire; libelle: string }[] = [
  { cle: 'bange', libelle: 'Bange Money' },
  { cle: 'muni', libelle: 'Muni Dinero' },
  { cle: 'tarjeta', libelle: 'Tarjeta bancaria' },
]

export default function PagePago() {
  const { lignes, totalIndicatif, vider } = usePanier()
  const { etat: etatAuth, utilisateur } = useAuth()
  const emplacement = useLocation()

  const [telephone, setTelephone] = useState('')
  const [adresse, setAdresse] = useState('')
  const [notes, setNotes] = useState('')
  const [prestataire, setPrestataire] = useState<Prestataire>('bange')

  const [enCours, setEnCours] = useState(false)
  const [erreur, setErreur] = useState<string | null>(null)
  const [erreursChamps, setErreursChamps] = useState<Record<string, string[]>>({})
  const [commandePassee, setCommandePassee] = useState<Commande | null>(null)

  /*
   * Commander exige un compte : c'est une regle du contrat, pas un choix
   * d'interface. Plutot que de laisser la visiteuse remplir telephone et
   * adresse pour se prendre un 401 a l'envoi, on l'envoie se connecter tout de
   * suite, en transmettant la provenance pour la ramener ici ensuite.
   *
   * On attend la fin de `verification` : rediriger pendant que `/auth/me` est
   * en vol ferait clignoter le formulaire de connexion devant quelqu'un de
   * deja connecte.
   */
  if (etatAuth === 'verification') {
    return <div style={{ minHeight: '100svh', background: 'var(--color-creme)' }} />
  }
  if (etatAuth === 'anonyme') {
    return (
      <Navigate
        to="/entrar"
        replace
        state={{ provenance: emplacement.pathname }}
      />
    )
  }

  async function soumettre(evenement: React.FormEvent) {
    evenement.preventDefault()
    setEnCours(true)
    setErreur(null)
    setErreursChamps({})

    try {
      // Etape 2 : creation de la commande. Aucun montant n'est transmis.
      const commande = await passerCommande({
        items: lignes.map((ligne) => ({
          product_id: ligne.productId,
          // Le contrat refuse en 422 une ligne sans declinaison des que le
          // produit en a. Les 37 produits en ont : la cle part toujours.
          product_variant_id: ligne.variantId,
          quantity: ligne.quantity,
        })),
        customer_phone: telephone,
        delivery_address: adresse,
        notes: notes || undefined,
      })

      setCommandePassee(commande)
      vider()

      // Etape 3 : ouverture du paiement.
      const ouverture = await ouvrirPaiement(commande.id, prestataire)
      partirVersAgregateur(ouverture.redirect_url)
    } catch (cause) {
      if (cause instanceof ErreurApi) {
        if (cause.message === 'PAIEMENT_NON_BRANCHE' || cause.statut === 501) {
          // La commande EST passee, seul le paiement en ligne manque. Le dire
          // exactement : effacer le succes de la commande parce que l'etape
          // suivante a echoue serait faire croire a un echec total.
          setErreur('PAIEMENT_NON_BRANCHE')
        } else if (cause.statut === 401) {
          setErreur('COMPTE_REQUIS')
        } else if (cause.statut === 429) {
          const attente = cause.attendreSecondes ?? 60
          setErreur(`Demasiados intentos. Vuelve a probar en ${attente} segundos.`)
        } else {
          setErreursChamps(cause.erreurs)
          setErreur(cause.premierMessage)
        }
      } else {
        setErreur('No se pudo completar la operacion.')
      }
    } finally {
      setEnCours(false)
    }
  }

  /* ---------- commande creee, paiement en ligne indisponible ---------- */
  if (commandePassee && erreur === 'PAIEMENT_NON_BRANCHE') {
    return (
      <>
        <SiteHeader />
        <main className="sb-page">
          <header className="sb-page-tete">
            <h1 className="sb-titre">Pedido registrado</h1>
            <p className="sb-chapeau">
              Referencia <strong>{commandePassee.reference}</strong> ·{' '}
              {commandePassee.status_label}
            </p>
          </header>
          <p className="sb-note">
            El pago en linea todavia no esta disponible. Tu pedido queda registrado y te
            contactamos por WhatsApp en menos de una hora para confirmarlo y acordar el pago.
          </p>
          <div className="sb-vide-actions">
            <a
              className="sb-bouton"
              href={`https://wa.me/240555971269?text=${encodeURIComponent(
                `Hola, acabo de hacer el pedido ${commandePassee.reference}.`,
              )}`}
              target="_blank"
              rel="noreferrer noopener"
            >
              Confirmar por WhatsApp
            </a>
            <Link className="sb-bouton -fantome" to="/pedidos">
              Ver mis pedidos
            </Link>
          </div>
        </main>
      </>
    )
  }

  /* ---------- panier vide ---------- */
  if (lignes.length === 0 && !commandePassee) {
    return (
      <>
        <SiteHeader />
        <main className="sb-page">
          <div className="sb-vide">
            <p className="sb-vide-titre">No hay nada que pagar</p>
            <p className="sb-vide-corps">Tu carrito esta vacio.</p>
            <div className="sb-vide-actions">
              <Link className="sb-bouton" to="/">
                Ver el catalogo
              </Link>
            </div>
          </div>
        </main>
      </>
    )
  }

  /* ---------- formulaire ---------- */
  return (
    <>
      <SiteHeader />
      <main className="sb-page">
        <header className="sb-page-tete">
          <h1 className="sb-titre">Finalizar pedido</h1>
        </header>

        <form className="sb-pago" onSubmit={soumettre} noValidate>
          <div className="sb-pago-colonne">
            <fieldset className="sb-groupe">
              <legend className="sb-etiquette">Entrega</legend>

              <label className="sb-label" htmlFor="telefono">
                Telefono WhatsApp
              </label>
              <input
                id="telefono"
                className="sb-champ"
                type="tel"
                inputMode="tel"
                autoComplete="tel"
                required
                value={telephone}
                onChange={(e) => setTelephone(e.target.value)}
                aria-invalid={Boolean(erreursChamps.customer_phone)}
                aria-describedby={erreursChamps.customer_phone ? 'err-telefono' : undefined}
                placeholder="+240 ..."
              />
              {erreursChamps.customer_phone && (
                <p className="sb-erreur" id="err-telefono">
                  {erreursChamps.customer_phone[0]}
                </p>
              )}

              <label className="sb-label" htmlFor="direccion">
                Direccion de entrega
              </label>
              <textarea
                id="direccion"
                className="sb-champ"
                rows={3}
                required
                value={adresse}
                onChange={(e) => setAdresse(e.target.value)}
                aria-invalid={Boolean(erreursChamps.delivery_address)}
                placeholder="Barrio, calle, referencia..."
              />
              {erreursChamps.delivery_address && (
                <p className="sb-erreur">{erreursChamps.delivery_address[0]}</p>
              )}

              {utilisateur && (
                <p className="sb-mention">
                  El pedido se registra a nombre de {utilisateur.name} ({utilisateur.email}).
                </p>
              )}

              <label className="sb-label" htmlFor="notas">
                Notas <span className="sb-optionnel">(opcional)</span>
              </label>
              <textarea
                id="notas"
                className="sb-champ"
                rows={2}
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
              />
            </fieldset>

            <fieldset className="sb-groupe">
              <legend className="sb-etiquette">Medio de pago</legend>
              <div className="sb-choix">
                {PRESTATAIRES.map((option) => (
                  <label className="sb-choix-option" key={option.cle}>
                    <input
                      type="radio"
                      name="prestataire"
                      value={option.cle}
                      checked={prestataire === option.cle}
                      onChange={() => setPrestataire(option.cle)}
                    />
                    <span>{option.libelle}</span>
                  </label>
                ))}
              </div>
              {!PAIEMENT_EN_LIGNE_ACTIF && (
                <p className="sb-note">
                  El pago en linea se esta integrando. Tu pedido se registra igualmente y lo
                  confirmamos por WhatsApp.
                </p>
              )}
            </fieldset>
          </div>

          <aside className="sb-recap">
            <h2 className="sb-etiquette">Tu pedido</h2>
            <ul className="sb-recap-articles">
              {lignes.map((ligne) => (
                <li key={`${ligne.productId}-${ligne.variantId}`}>
                  <span>
                    {ligne.apercu.nom}
                    {ligne.apercu.variante && ` · ${ligne.apercu.variante}`}
                    <span className="sb-recap-qte"> × {ligne.quantity}</span>
                  </span>
                  <span className="sb-recap-montant">
                    {ligne.apercu.prixUnitaire === null
                      ? '—'
                      : formaterMontant(ligne.apercu.prixUnitaire * ligne.quantity)}
                  </span>
                </li>
              ))}
            </ul>

            <div className="sb-recap-ligne">
              <span>Subtotal</span>
              <span className="sb-recap-montant">{formaterMontant(totalIndicatif)}</span>
            </div>
            <p className="sb-mention">
              Importe indicativo. El servidor recalcula el total al registrar el pedido.
            </p>

            {erreur && erreur !== 'PAIEMENT_NON_BRANCHE' && (
              <p className="sb-erreur" role="alert">
                {erreur === 'COMPTE_REQUIS'
                  ? 'Necesitas una cuenta para hacer un pedido.'
                  : erreur}
              </p>
            )}

            <button className="sb-bouton sb-recap-cta" type="submit" disabled={enCours}>
              {enCours ? 'Enviando...' : 'Pagar el pedido'}
            </button>
          </aside>
        </form>
      </main>
    </>
  )
}
