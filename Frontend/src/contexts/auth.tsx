import { useCallback, useEffect, useMemo, useState } from 'react'
import type { ReactNode } from 'react'
import { appelApi, ecrireJeton, lireJeton } from '@/lib/api'
import { ContexteAuth } from './auth-contexte'
import type { EtatAuth, ValeurAuth } from './auth-contexte'
import type { Utilisateur } from '@/types/pedido'

/**
 * Identite de la visiteuse.
 *
 * ---------------------------------------------------------------------------
 * Un piege du contrat, a ne pas rater
 * ---------------------------------------------------------------------------
 * Les reponses n'ont pas toutes la meme forme :
 *
 *   POST /auth/login     -> { token, user }        A PLAT
 *   POST /auth/register  -> { token, user }        A PLAT, et statut 201
 *   GET  /auth/me        -> { data: { ... } }      ENVELOPPE
 *
 * Lire `reponse.data` apres un login rendrait `undefined` sans lever d'erreur,
 * et l'interface afficherait un utilisateur vide en se croyant connectee.
 *
 * ---------------------------------------------------------------------------
 * Pourquoi trois etats et pas un booleen
 * ---------------------------------------------------------------------------
 * Au premier rendu, un jeton peut exister dans `localStorage` sans qu'on sache
 * encore s'il est valide. Avec un simple `connecte: boolean`, cet instant
 * s'affiche comme "deconnecte" : la page de commande redirigerait vers la
 * connexion une fraction de seconde avant de se raviser. L'etat
 * `verification` existe pour que les ecrans sachent attendre.
 */
export function FournisseurAuth({ children }: { children: ReactNode }) {
  const [utilisateur, setUtilisateur] = useState<Utilisateur | null>(null)
  const [etat, setEtat] = useState<EtatAuth>(() =>
    lireJeton() ? 'verification' : 'anonyme',
  )

  // Au montage, on valide le jeton memorise. Un jeton revoque cote serveur
  // reste dans le navigateur : seule cette requete dit s'il vaut encore.
  useEffect(() => {
    if (!lireJeton()) return
    let annule = false

    appelApi<{ data: Utilisateur }>('/auth/me')
      .then((reponse) => {
        if (annule) return
        setUtilisateur(reponse.data)
        setEtat('connecte')
      })
      .catch(() => {
        if (annule) return
        // Jeton perime ou revoque : on le retire plutot que de le retenter a
        // chaque appel, ce qui entamerait le quota pour rien.
        ecrireJeton(null)
        setUtilisateur(null)
        setEtat('anonyme')
      })

    return () => {
      annule = true
    }
  }, [])

  const connexion = useCallback(async (email: string, motDePasse: string) => {
    const reponse = await appelApi<{ token: string; user: Utilisateur }>('/auth/login', {
      methode: 'POST',
      corps: { email, password: motDePasse },
    })
    ecrireJeton(reponse.token)
    setUtilisateur(reponse.user)
    setEtat('connecte')
  }, [])

  const inscription = useCallback(
    async (nom: string, email: string, motDePasse: string) => {
      const reponse = await appelApi<{ token: string; user: Utilisateur }>(
        '/auth/register',
        {
          methode: 'POST',
          corps: {
            name: nom,
            email,
            password: motDePasse,
            password_confirmation: motDePasse,
          },
        },
      )
      ecrireJeton(reponse.token)
      setUtilisateur(reponse.user)
      setEtat('connecte')
    },
    [],
  )

  const deconnexion = useCallback(async () => {
    try {
      await appelApi('/auth/logout', { methode: 'POST' })
    } catch {
      // Le serveur peut refuser (jeton deja revoque, reseau coupe). Ce n'est
      // pas une raison de laisser la visiteuse connectee dans l'interface :
      // on nettoie localement dans tous les cas.
    }
    ecrireJeton(null)
    setUtilisateur(null)
    setEtat('anonyme')
  }, [])

  const valeur = useMemo<ValeurAuth>(
    () => ({
      etat,
      utilisateur,
      estAdmin: utilisateur?.role === 'admin',
      connexion,
      inscription,
      deconnexion,
    }),
    [etat, utilisateur, connexion, inscription, deconnexion],
  )

  return <ContexteAuth.Provider value={valeur}>{children}</ContexteAuth.Provider>
}
