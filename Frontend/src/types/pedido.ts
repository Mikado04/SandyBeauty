import type { Devise } from './catalogue'

/**
 * Commandes, alignees sur `docs/api-contract.md`.
 *
 * Deux principes structurent ces types, et les ignorer casserait l'historique :
 *
 * 1. CHAQUE LIGNE EST UN INSTANTANE. `product_name`, `product_code`,
 *    `variant_name` et `unit_price` sont ceux du MOMENT de la commande. Un
 *    produit renomme, reetiquete, dont le prix change ou qui disparait du
 *    catalogue ne reecrit pas une commande passee. C'est pourquoi ces champs
 *    sont des valeurs, pas des references a resoudre.
 *
 * 2. LES LIBELLES VIENNENT DU SERVEUR. `status_label` est fourni tel quel.
 *    Maintenir une table de traduction des statuts cote front la ferait
 *    diverger au premier statut ajoute en base.
 */

export type StatutCommande = 'pending' | 'confirmed' | 'shipped' | 'delivered' | 'cancelled'

export type LigneCommande = {
  id: number
  /** Instantane du nom au moment de la commande. */
  product_name: string
  product_code: string
  variant_name: string | null
  /** Instantane du prix unitaire. Ne jamais le recalculer. */
  unit_price: number
  quantity: number
  line_total: number
  product_id: number
  variant_id: number | null
  /** Dit si un lien vers la fiche produit est encore possible. */
  still_in_catalogue: boolean
}

export type Commande = {
  id: number
  reference: string
  status: StatutCommande
  /** Deja traduit par le serveur. Ne pas le reconstruire. */
  status_label: string
  /** `true` pour `delivered` et `cancelled` : la commande n'evolue plus. */
  is_final: boolean
  total: number
  currency: Devise
  customer: { name: string; phone: string; email: string }
  delivery_address: string
  notes: string | null
  items: LigneCommande[]
  items_count: number
  placed_at: string
  confirmed_at: string | null
  cancelled_at: string | null
}

/** Ce qui part au serveur. Aucun montant : ils sont relus en base. */
export type DemandeCommande = {
  items: { product_id: number; product_variant_id: number | null; quantity: number }[]
  customer_phone: string
  delivery_address: string
  customer_name?: string
  customer_email?: string
  notes?: string
}

export type Utilisateur = {
  id: number
  name: string
  email: string
  role: 'client' | 'admin'
}
