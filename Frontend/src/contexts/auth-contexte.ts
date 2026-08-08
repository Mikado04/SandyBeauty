import { createContext, useContext } from 'react'
import type { Utilisateur } from '@/types/pedido'

/**
 * Contexte d'authentification, isole du composant qui le fournit.
 *
 * Meme raison que pour le panier : le Fast Refresh de Vite ne rafraichit un
 * module que s'il n'exporte QUE des composants. Melanger le provider et le
 * hook fait recharger la page entiere a chaque frappe.
 */

export type EtatAuth =
  /** On ne sait pas encore : un jeton existe, `/auth/me` est en vol. */
  | 'verification'
  | 'connecte'
  | 'anonyme'

export type ValeurAuth = {
  etat: EtatAuth
  utilisateur: Utilisateur | null
  /** Raccourci de lecture, `utilisateur?.role === 'admin'`. */
  estAdmin: boolean
  connexion: (email: string, motDePasse: string) => Promise<void>
  inscription: (nom: string, email: string, motDePasse: string) => Promise<void>
  deconnexion: () => Promise<void>
}

export const ContexteAuth = createContext<ValeurAuth | null>(null)

export function useAuth(): ValeurAuth {
  const valeur = useContext(ContexteAuth)
  if (!valeur) {
    throw new Error('useAuth doit etre appele sous <FournisseurAuth>.')
  }
  return valeur
}
