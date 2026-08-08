import { createContext, useContext } from 'react'

/**
 * Contexte du panier, isole du composant qui le fournit.
 *
 * Separer les deux n'est pas un gout d'architecture. Le Fast Refresh de Vite
 * ne sait rafraichir un module que s'il n'exporte QUE des composants : un
 * fichier qui exporte a la fois `FournisseurPanier` et `usePanier` force le
 * rechargement complet de la page a chaque frappe, et le panier en cours
 * d'edition est perdu. Le type et le hook vivent donc ici, le composant a
 * cote.
 */

export type LignePanier = {
  productId: number
  /** Obligatoire des que le produit a des declinaisons, donc pour les 37. */
  variantId: number | null
  quantity: number
  /** Instantane d'AFFICHAGE. Peut etre perime. Ne jamais l'envoyer au serveur. */
  apercu: {
    nom: string
    variante: string | null
    /** Prix unitaire connu au moment de l'ajout. `null` = pas de prix de vente. */
    prixUnitaire: number | null
    image: string | null
    slug: string
  }
}

export type ValeurPanier = {
  lignes: LignePanier[]
  nombreArticles: number
  /**
   * Total INDICATIF, calcule sur l'instantane. Il ne fait pas foi : seul le
   * total renvoye par le serveur a la creation de la commande compte.
   */
  totalIndicatif: number
  ajouter: (ligne: LignePanier) => void
  changerQuantite: (productId: number, variantId: number | null, quantite: number) => void
  retirer: (productId: number, variantId: number | null) => void
  vider: () => void
}

export const ContextePanier = createContext<ValeurPanier | null>(null)

export function usePanier(): ValeurPanier {
  const valeur = useContext(ContextePanier)
  if (!valeur) {
    // Erreur franche plutot qu'un panier vide silencieux : un composant monte
    // hors du fournisseur afficherait "carrito vacio" en permanence, et le
    // bug se chercherait pendant une heure.
    throw new Error('usePanier doit etre appele sous <FournisseurPanier>.')
  }
  return valeur
}
