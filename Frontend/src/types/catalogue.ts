/**
 * Types du catalogue, alignes sur `docs/api-contract.md`.
 *
 * Ces types decrivent ce que l'API RENVOIE, pas ce qu'on aimerait recevoir.
 * Deux points ou la tentation de simplifier serait une faute :
 *
 *  - `Prix.current` peut etre `null`, et `null` ne veut PAS dire "gratuit" ni
 *    "prends min a la place" : il veut dire "pas vendable en ligne".
 *  - `specs` est un dictionnaire OUVERT. Le contrat previent que les cles
 *    evoluent : le typer en union fermee casserait a la premiere cle ajoutee
 *    en base, sans qu'aucun deploiement front n'ait eu lieu.
 */

/** Devise du catalogue. Le contrat ne sert que du FCFA aujourd'hui. */
export type Devise = 'FCFA'

export type Prix = {
  /** Bas de la fourchette d'AFFICHAGE. `null` si non renseigne. */
  min: number | null
  /** Haut de la fourchette d'affichage. Si `min === max`, afficher une valeur unique. */
  max: number | null
  /**
   * Prix unitaire de VENTE, le seul qui part au panier.
   * `null` signifie "pas vendable en ligne". Ne jamais se rabattre sur `min`.
   */
  current: number | null
  currency: Devise
}

export type ImageProduit = {
  id: number
  url: string
  alt: string | null
  is_primary: boolean
  /** Non nul : l'image illustre cette declinaison precise. */
  variant_id: number | null
}

export type ReferenceCourte = {
  id: number
  name: string
  slug: string
}

export type Collection = {
  id: number
  name: string
  slug: string
  positioning: string | null
  packaging: string | null
  price_positioning: string | null
  categories_count: number
}

export type Categorie = {
  id: number
  collection_id: number
  name: string
  slug: string
  icon: string | null
  products_count: number
}

export type Declinaison = {
  id: number
  variant_code: string | null
  variant_name: string
  formulation: string | null
  in_stock: boolean
  /** Dictionnaire ouvert cle -> chaine. A afficher tel quel, sans interpretation. */
  specs: Record<string, string>
  price: Prix
  /** Fourni par l'API : ne jamais recalculer la regle cote front. */
  orderable: boolean
}

export type Produit = {
  id: number
  code: string
  slug: string
  name: string
  format: string | null
  /** Duree apres ouverture, en mois. */
  pao_months: number | null
  positioning: string | null
  description: string | null
  in_stock: boolean
  price: Prix
  /** Visuel principal, `null` si le produit n'en a aucun. */
  image: Pick<ImageProduit, 'url' | 'alt'> | null
  category: ReferenceCourte
  collection: ReferenceCourte
  variants_count: number
  /** Fourni par l'API. C'est LUI qui active le bouton panier, rien d'autre. */
  orderable: boolean
}

/** Fiche produit : tout ce qui precede, plus les visuels et les declinaisons. */
export type ProduitDetaille = Produit & {
  images: ImageProduit[]
  variants: Declinaison[]
}

export type InfosSociete = {
  name: string
  tagline: string | null
  phone_1: string | null
  phone_2: string | null
  email: string | null
  website: string | null
  address: string | null
  copyright: string | null
}

/** Enveloppe des collections paginees. */
export type Pagination = {
  current_page: number
  per_page: number
  last_page: number
  total: number
}

export type ReponseListe<T> = { data: T[]; meta: Pagination }
export type ReponseUnique<T> = { data: T }
