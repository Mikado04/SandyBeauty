import { useEffect, useState } from 'react'
import { ErreurApi } from '@/lib/api'

/**
 * Charge une ressource asynchrone et rend ses trois etats.
 *
 * ---------------------------------------------------------------------------
 * Les deux pieges qu'il resout
 * ---------------------------------------------------------------------------
 *
 * 1. LA COURSE ENTRE DEUX CHARGEMENTS. Si la visiteuse change de filtre pendant
 *    qu'une requete est en vol, deux reponses reviennent dans un ordre que rien
 *    ne garantit. La plus lente peut arriver en dernier et ecraser la plus
 *    recente : l'ecran affiche alors le resultat d'un filtre qui n'est plus
 *    selectionne. Le drapeau `annule` fait qu'une reponse perimee ne s'ecrit
 *    jamais dans l'etat.
 *
 * 2. LA MISE A JOUR APRES DEMONTAGE. Naviguer avant la fin d'une requete
 *    ferait appeler `setState` sur un composant disparu. Meme drapeau, meme
 *    protection.
 *
 * ---------------------------------------------------------------------------
 * Ce qu'il ne fait pas
 * ---------------------------------------------------------------------------
 * Ni cache, ni reessai, ni deduplication : le cache vit dans `lib/catalogo.ts`,
 * au plus pres des routes qui ont un quota a menager. Empiler une seconde
 * couche ici rendrait le comportement impossible a suivre.
 */

export type EtatRessource<T> =
  | { phase: 'chargement' }
  | { phase: 'pret'; donnees: T }
  | { phase: 'erreur'; message: string; statut: number }

export function useRecurso<T>(
  charger: () => Promise<T>,
  /**
   * Ce qui declenche un rechargement. Meme role que le tableau de dependances
   * d'un `useEffect` : y mettre TOUT ce que `charger` lit de l'exterieur.
   */
  dependances: unknown[],
): EtatRessource<T> {
  const [etat, setEtat] = useState<EtatRessource<T>>({ phase: 'chargement' })

  // Le linter ne voit pas de tableau de dependances litteral et suppose qu'il
  // n'y en a pas, donc un risque de boucle infinie. Il y en a bien un : c'est
  // `dependances`, fourni par l'appelant, exactement comme le fait `useMemo`
  // quand on lui passe une variable. L'analyse statique ne peut pas le savoir.
  // oxlint-disable-next-line react-hooks/exhaustive-deps
  useEffect(() => {
    let annule = false
    setEtat({ phase: 'chargement' })

    charger()
      .then((donnees) => {
        if (!annule) setEtat({ phase: 'pret', donnees })
      })
      .catch((cause) => {
        if (annule) return
        if (cause instanceof ErreurApi) {
          setEtat({ phase: 'erreur', message: cause.premierMessage, statut: cause.statut })
        } else {
          setEtat({ phase: 'erreur', message: 'No se pudo cargar el contenido.', statut: 0 })
        }
      })

    return () => {
      annule = true
    }
    // `charger` est volontairement absent : une fonction fleche redefinie a
    // chaque rendu relancerait la requete en boucle. Ce sont les dependances
    // fournies par l'appelant qui font foi.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, dependances)

  return etat
}
