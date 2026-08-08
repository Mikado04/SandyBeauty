import type { Prix } from '@/types/catalogue'

/**
 * Mise en forme des montants du catalogue.
 *
 * Un seul endroit dans tout le front. Un formatage recopie a la main dans
 * trois composants finit toujours par diverger : ici 12000, la 12.000, ailleurs
 * 12 000,00. Sur une page de vente, cette incoherence coute la confiance.
 *
 * Regles du contrat (`docs/api-contract.md`) :
 *   - FCFA, JAMAIS de decimales. Le franc CFA n'a pas de subdivision en usage.
 *   - Separateur de milliers : une espace.
 */

/**
 * Espace insecable ETROITE (U+202F) et non une espace ordinaire.
 *
 * Deux raisons, et la seconde est la vraie : une espace ordinaire autorise le
 * navigateur a couper "25 000" en fin de ligne, et un prix coupe en deux se
 * lit comme deux nombres. Insecable, la coupure devient impossible. Etroite,
 * parce qu'une espace pleine entre les milliers d'un montant court le fait
 * ressembler a deux montants colles.
 */
const ESPACE_FINE = ' '

function grouperMilliers(montant: number): string {
  return Math.round(montant)
    .toString()
    .replace(/\B(?=(\d{3})+(?!\d))/g, ESPACE_FINE)
}

/** `25000` -> `25 000 FCFA`. */
export function formaterMontant(montant: number, devise = 'FCFA'): string {
  return `${grouperMilliers(montant)}${ESPACE_FINE}${devise}`
}

/**
 * Fourchette d'affichage d'un produit.
 *
 * Rend `null` quand aucune borne n'est connue : c'est a l'APPELANT de decider
 * quoi afficher a la place ("prix a consulter", ou rien du tout). Renvoyer une
 * chaine vide obligerait chaque composant a la tester, et l'un d'eux
 * oublierait.
 *
 * ATTENTION : cette fourchette est un AFFICHAGE de catalogue. Elle n'est pas
 * le prix de vente, qui vit dans `prix.current`. Les confondre afficherait un
 * tarif auquel l'article n'est pas vendable.
 */
export function formaterFourchette(prix: Prix): string | null {
  const { min, max, currency } = prix
  if (min === null && max === null) return null
  if (min !== null && max !== null && min !== max) {
    // La devise n'apparait qu'une fois : "22 000 - 28 000 FCFA".
    return `${grouperMilliers(min)}${ESPACE_FINE}-${ESPACE_FINE}${formaterMontant(max, currency)}`
  }
  return formaterMontant((min ?? max) as number, currency)
}

/**
 * Prix de vente unitaire, celui qui part au panier.
 *
 * `null` en entree rend `null` en sortie : aucun repli sur la fourchette.
 * C'est la regle la plus importante de ce fichier.
 */
export function formaterPrixVente(prix: Prix): string | null {
  if (prix.current === null) return null
  return formaterMontant(prix.current, prix.currency)
}
