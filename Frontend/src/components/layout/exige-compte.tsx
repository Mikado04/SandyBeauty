import type { ReactNode } from 'react'
import { Navigate, useLocation } from 'react-router-dom'
import { useAuth } from '@/contexts/auth-contexte'

/**
 * Garde d'acces : n'affiche ses enfants que si un compte est connecte.
 *
 * ---------------------------------------------------------------------------
 * Pourquoi l'etat `verification` compte
 * ---------------------------------------------------------------------------
 * Au premier rendu, un jeton peut exister dans `localStorage` sans qu'on sache
 * encore s'il est valide : `/auth/me` est en vol. Avec un simple booleen, cet
 * instant s'afficherait comme "deconnectee" et la garde redirigerait vers la
 * connexion une fraction de seconde avant de se raviser. La visiteuse verrait
 * un formulaire de connexion clignoter alors qu'elle est deja connectee.
 *
 * On attend donc explicitement la fin de la verification.
 *
 * ---------------------------------------------------------------------------
 * Et ce que cette garde n'est PAS
 * ---------------------------------------------------------------------------
 * Elle ne securise rien. Masquer un ecran cote client n'empeche personne
 * d'appeler l'API directement : c'est le serveur qui refuse en 401, et lui
 * seul fait autorite. Cette garde ne sert qu'a eviter d'afficher un ecran vide
 * ou une erreur brute a quelqu'un qui n'est pas connecte.
 */
export default function ExigeCompte({ children }: { children: ReactNode }) {
  const { etat } = useAuth()
  const emplacement = useLocation()

  if (etat === 'verification') {
    return <div style={{ minHeight: '100svh', background: 'var(--color-creme)' }} />
  }

  if (etat === 'anonyme') {
    // On transmet la provenance pour revenir ici apres la connexion : sans
    // ca, la visiteuse atterrit sur l'accueil et doit refaire son parcours.
    return (
      <Navigate
        to="/entrar"
        replace
        state={{ provenance: emplacement.pathname + emplacement.search }}
      />
    )
  }

  return <>{children}</>
}
