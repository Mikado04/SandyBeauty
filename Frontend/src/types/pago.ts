/**
 * Types du parcours de paiement.
 *
 * ---------------------------------------------------------------------------
 * ATTENTION : ces types decrivent un contrat PROPOSE, pas encore implemente.
 * ---------------------------------------------------------------------------
 * `docs/api-contract.md` est explicite : le paiement n'est volontairement pas
 * integre, le prestataire n'est pas choisi, et une commande naît en `pending`
 * pour etre confirmee hors ligne.
 *
 * Ce fichier existe pour que le jour ou l'agregateur est retenu, le front
 * n'ait rien a redessiner : les ecrans, les etats et les redirections sont
 * deja la. La forme exacte des routes est decrite dans `Frontend/PAIEMENT.md`,
 * a transformer en issue pour @Mikado04.
 *
 * Tant que ces routes n'existent pas, `src/lib/pago.ts` renvoie une erreur
 * franche `PAIEMENT_NON_BRANCHE`. Il ne simule rien : un faux succes de
 * paiement est la pire chose qu'un front puisse afficher.
 */

/** Prestataires envisages pour la Guinee Equatoriale. */
export type Prestataire = 'bange' | 'muni' | 'tarjeta'

/**
 * Etat d'un paiement, tel que le SERVEUR le voit.
 *
 * Volontairement distinct du statut de commande (`pending`, `confirmed`,
 * `shipped`...). Un paiement reussi ne confirme pas mecaniquement la commande :
 * c'est au backend d'appliquer cette regle, pas au front de la supposer.
 */
export type EtatPaiement =
  /** Cree, la cliente n'a pas encore paye chez l'agregateur. */
  | 'pending'
  /** L'agregateur a rendu la main mais n'a pas encore confirme. Etat NORMAL,
   *  frequent en mobile money : ne jamais l'afficher comme un echec. */
  | 'processing'
  | 'paid'
  | 'failed'
  | 'cancelled'
  | 'expired'

/**
 * Ce que le front envoie pour ouvrir un paiement.
 *
 * Aucun montant. C'est le point le plus important de tout ce fichier : les
 * totaux sont relus en base a partir de `order_id`. Un montant envoye par le
 * navigateur est un montant que la cliente peut reecrire.
 */
export type DemandePaiement = {
  order_id: number
  provider: Prestataire
  /** Ou l'agregateur renvoie la cliente apres l'operation. */
  return_url: string
  /** Ou il la renvoie si elle abandonne. */
  cancel_url: string
}

/** Reponse attendue : de quoi rediriger, et de quoi retrouver le paiement. */
export type OuverturePaiement = {
  /** Reference du PAIEMENT, distincte de la reference de commande. */
  payment_reference: string
  provider: Prestataire
  /** URL hebergee par l'agregateur. Le front s'y rend, il ne l'affiche pas
   *  dans une iframe : une page de paiement en iframe casse le 3-D Secure. */
  redirect_url: string
  /** ISO 8601 UTC. Passe ce delai, l'URL de redirection ne vaut plus rien. */
  expires_at: string
}

/** Etat consulte apres le retour de l'agregateur. */
export type StatutPaiement = {
  payment_reference: string
  status: EtatPaiement
  /** Fourni par le serveur, deja traduit. Ne pas maintenir de table cote front. */
  status_label: string
  order_id: number
  order_reference: string
  /** Relu en base, jamais repris de l'agregateur. */
  amount: number
  currency: 'FCFA'
  paid_at: string | null
}

/** Motifs d'echec que le front sait presenter distinctement. */
export type EchecPaiement =
  /** Les routes n'existent pas encore. Cas actuel. */
  | 'PAIEMENT_NON_BRANCHE'
  /** L'article n'a pas de prix de vente ou n'est plus disponible. */
  | 'ARTICLE_NON_COMMANDABLE'
  /** 401 : il faut un compte pour commander (regle du contrat). */
  | 'COMPTE_REQUIS'
  /** L'agregateur n'a pas repondu. */
  | 'PRESTATAIRE_INDISPONIBLE'
  | 'ERREUR_RESEAU'
