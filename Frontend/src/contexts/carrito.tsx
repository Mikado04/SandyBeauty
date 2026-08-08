import { useCallback, useEffect, useMemo, useState } from 'react'
import type { ReactNode } from 'react'
import { ContextePanier } from './carrito-contexte'
import type { LignePanier, ValeurPanier } from './carrito-contexte'

/**
 * Panier.
 *
 * ---------------------------------------------------------------------------
 * Pourquoi il vit cote front
 * ---------------------------------------------------------------------------
 * Decision du contrat d'API : aucune table de panier cote serveur. La
 * selection reste dans `localStorage`, et seul le passage de commande est une
 * operation serveur. Consequence : pas de panier invite a nettoyer, pas de
 * ligne abandonnee qui pourrit la base.
 *
 * ---------------------------------------------------------------------------
 * Ce que le panier stocke, et ce qu'il n'envoie JAMAIS
 * ---------------------------------------------------------------------------
 * Il garde un instantane d'affichage (nom, prix, visuel) pour pouvoir dessiner
 * la page sans rappeler l'API a chaque montage. Mais au moment de commander,
 * SEULS `product_id`, `product_variant_id` et `quantity` partent. Les prix
 * sont relus en base par le serveur.
 *
 * Le corollaire compte : l'instantane peut VIEILLIR. Un prix modifie en
 * administration ne se propage pas tout seul dans un panier ouvert depuis
 * trois jours. Il faut donc rafraichir les lignes avant d'afficher le
 * recapitulatif de commande, jamais s'en remettre au montant memorise.
 */

const CLE = 'sandybeauty.carrito'
const QUANTITE_MAX = 99 // plafond du contrat
const LIGNES_MAX = 50 // plafond du contrat

function memeArticle(ligne: LignePanier, productId: number, variantId: number | null) {
  return ligne.productId === productId && ligne.variantId === variantId
}

function lireStockage(): LignePanier[] {
  try {
    const brut = localStorage.getItem(CLE)
    if (!brut) return []
    const donnees = JSON.parse(brut)
    // Le contenu de localStorage n'est pas de confiance : il a pu etre ecrit
    // par une version precedente du site, ou modifie a la main. On rejette
    // tout ce qui n'a pas la forme attendue plutot que de planter au rendu.
    if (!Array.isArray(donnees)) return []
    return donnees.filter(
      (l): l is LignePanier =>
        typeof l?.productId === 'number' && typeof l?.quantity === 'number' && l.quantity > 0,
    )
  } catch {
    return []
  }
}

export function FournisseurPanier({ children }: { children: ReactNode }) {
  const [lignes, setLignes] = useState<LignePanier[]>(lireStockage)

  useEffect(() => {
    try {
      localStorage.setItem(CLE, JSON.stringify(lignes))
    } catch {
      /* stockage plein ou bloque : le panier ne survivra pas au rechargement */
    }
  }, [lignes])

  const ajouter = useCallback((nouvelle: LignePanier) => {
    setLignes((actuelles) => {
      const index = actuelles.findIndex((l) => memeArticle(l, nouvelle.productId, nouvelle.variantId))
      // Fusionner plutot qu'empiler : le serveur fusionne de toute facon les
      // lignes identiques avant de controler le stock. Deux lignes du meme
      // article dans l'interface, une seule dans la commande, ce serait
      // incomprehensible.
      if (index >= 0) {
        const copie = [...actuelles]
        const cumul = Math.min(copie[index].quantity + nouvelle.quantity, QUANTITE_MAX)
        copie[index] = { ...copie[index], quantity: cumul, apercu: nouvelle.apercu }
        return copie
      }
      if (actuelles.length >= LIGNES_MAX) return actuelles
      return [...actuelles, { ...nouvelle, quantity: Math.min(nouvelle.quantity, QUANTITE_MAX) }]
    })
  }, [])

  const changerQuantite = useCallback(
    (productId: number, variantId: number | null, quantite: number) => {
      setLignes((actuelles) => {
        if (quantite <= 0) {
          return actuelles.filter((l) => !memeArticle(l, productId, variantId))
        }
        return actuelles.map((l) =>
          memeArticle(l, productId, variantId)
            ? { ...l, quantity: Math.min(quantite, QUANTITE_MAX) }
            : l,
        )
      })
    },
    [],
  )

  const retirer = useCallback((productId: number, variantId: number | null) => {
    setLignes((actuelles) => actuelles.filter((l) => !memeArticle(l, productId, variantId)))
  }, [])

  const vider = useCallback(() => setLignes([]), [])

  const valeur = useMemo<ValeurPanier>(
    () => ({
      lignes,
      nombreArticles: lignes.reduce((somme, l) => somme + l.quantity, 0),
      totalIndicatif: lignes.reduce(
        (somme, l) => somme + (l.apercu.prixUnitaire ?? 0) * l.quantity,
        0,
      ),
      ajouter,
      changerQuantite,
      retirer,
      vider,
    }),
    [lignes, ajouter, changerQuantite, retirer, vider],
  )

  return <ContextePanier.Provider value={valeur}>{children}</ContextePanier.Provider>
}
