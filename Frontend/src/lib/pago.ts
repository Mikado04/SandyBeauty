import { appelApi, ErreurApi } from './api'
import type {
  DemandePaiement,
  OuverturePaiement,
  Prestataire,
  StatutPaiement,
} from '@/types/pago'

/**
 * Ouverture et suivi d'un paiement.
 *
 * ---------------------------------------------------------------------------
 * Etat actuel : LES ROUTES N'EXISTENT PAS ENCORE.
 * ---------------------------------------------------------------------------
 * `docs/api-contract.md` le dit sans ambiguite : le paiement n'est pas
 * integre, le prestataire n'est pas choisi. Ce module appelle donc des routes
 * qui repondront 404 tant que @Mikado04 ne les aura pas ecrites.
 *
 * Il ne SIMULE rien. Aucun `setTimeout` qui rend un faux succes, aucun etat
 * "payé" fabrique cote client. Un front qui fait croire a un paiement abouti
 * fait expedier des colis qui ne seront jamais regles. L'echec est explicite,
 * et l'interface sait l'afficher.
 *
 * Le contrat propose est decrit dans `Frontend/PAIEMENT.md`.
 */

/** Le front est-il cense pouvoir payer en ligne aujourd'hui ? */
export const PAIEMENT_EN_LIGNE_ACTIF =
  import.meta.env.VITE_PAIEMENT_ACTIF === 'true'

/**
 * Construit les URL de retour a partir de l'origine courante.
 *
 * Calculees ici et non ecrites en dur : l'agregateur doit renvoyer sur
 * l'environnement d'ou est partie la cliente. Une URL de production figee
 * ferait atterrir chaque test local sur le site en ligne, avec une reference
 * de paiement que la production ne connait pas.
 */
export function urlsDeRetour() {
  const origine = window.location.origin
  return {
    return_url: `${origine}/pago/retorno`,
    cancel_url: `${origine}/pago/cancelado`,
  }
}

/**
 * Ouvre un paiement et rend l'URL de l'agregateur.
 *
 * Aucun montant n'est transmis : seul `order_id` part, et le serveur relit les
 * totaux en base. Un montant envoye par le navigateur est un montant que la
 * cliente peut reecrire dans ses outils de developpement.
 */
export async function ouvrirPaiement(
  orderId: number,
  provider: Prestataire,
): Promise<OuverturePaiement> {
  const demande: DemandePaiement = {
    order_id: orderId,
    provider,
    ...urlsDeRetour(),
  }

  try {
    const reponse = await appelApi<{ data: OuverturePaiement }>('/payments/checkout', {
      methode: 'POST',
      corps: demande,
    })
    return reponse.data
  } catch (cause) {
    // 404 sur cette route ne veut pas dire "commande introuvable" : il veut
    // dire que le module de paiement n'est pas deploye. Le distinguer evite
    // d'afficher "pedido no encontrado" pour une fonctionnalite absente.
    if (cause instanceof ErreurApi && cause.statut === 404) {
      throw new ErreurApi('PAIEMENT_NON_BRANCHE', 501)
    }
    throw cause
  }
}

/**
 * Relit l'etat d'un paiement apres le retour de l'agregateur.
 *
 * ---------------------------------------------------------------------------
 * REGLE DE SECURITE, la plus importante de tout le parcours.
 * ---------------------------------------------------------------------------
 * Les parametres de l'URL de retour ne prouvent RIEN. Ils transitent par le
 * navigateur de la cliente, qui peut les reecrire : n'importe qui pourrait
 * ouvrir `/pago/retorno?status=paid` et voir un ecran de confirmation.
 *
 * L'URL ne sert donc qu'a transporter la REFERENCE. L'etat, lui, est toujours
 * relu ici, aupres du serveur, qui l'a recu de l'agregateur par un canal
 * serveur-a-serveur que la cliente ne traverse pas.
 */
export async function lireStatutPaiement(reference: string): Promise<StatutPaiement> {
  const reponse = await appelApi<{ data: StatutPaiement }>(
    `/payments/${encodeURIComponent(reference)}`,
  )
  return reponse.data
}

/**
 * Redirection vers l'agregateur.
 *
 * `location.replace` et non `location.href` : la page de paiement ne doit pas
 * rester dans l'historique. Sinon un retour arriere depuis le site de
 * l'agregateur ramene sur une page de commande deja soumise, et la cliente
 * repasse commande sans le savoir.
 */
export function partirVersAgregateur(url: string) {
  window.location.replace(url)
}
