import { useEffect } from 'react'
import { useLocation } from 'react-router-dom'

/**
 * Remet la page en haut a chaque changement de route.
 *
 * ---------------------------------------------------------------------------
 * Le probleme
 * ---------------------------------------------------------------------------
 * Dans une application a page unique, changer de route ne recharge PAS le
 * document : React remplace le contenu, mais la position de defilement, elle,
 * ne bouge pas. Si on clique sur "Comprar" depuis le bas de la page d'accueil,
 * on arrive sur le formulaire de paiement... a la meme hauteur, donc au milieu
 * de nulle part. Il faut remonter a la main pour voir ce qu'on est venu
 * chercher. C'est exactement ce que Cephas a constate.
 *
 * Le navigateur ne le fait pas tout seul : il ne voit aucune navigation, juste
 * une URL reecrite par `history.pushState`.
 *
 * ---------------------------------------------------------------------------
 * Pourquoi ce n'est pas juste `window.scrollTo(0, 0)`
 * ---------------------------------------------------------------------------
 * Trois pieges, dans l'ordre ou ils se presentent :
 *
 * 1. LE NAVIGATEUR RESTAURE LA POSITION APRES NOUS. Chrome et Firefox
 *    memorisent le defilement et le reappliquent apres le rendu, y compris sur
 *    une navigation `pushState`. On remonte, le navigateur redescend. La seule
 *    facon de gagner est de lui retirer le travail : `history.scrollRestoration
 *    = 'manual'`.
 *
 * 2. UN SAUT INSTANTANE PENDANT QUE LENIS INTERPOLE. Lenis n'utilise pas le
 *    scroll natif : il maintient sa propre position et deplace la page. Ecrire
 *    directement dans `window.scrollY` le laisse croire qu'il est reste en bas,
 *    et le premier coup de molette rebondit violemment. Sur les routes du
 *    parcours d'achat, Lenis n'est pas monte (il vit dans le template de la
 *    vitrine), mais la remise a zero doit rester valable dans les deux cas :
 *    on utilise `behavior: 'instant'`, qui ne declenche aucune interpolation.
 *
 * 3. LES ANCRES. Une URL qui porte un `#section` ne doit PAS etre ramenee en
 *    haut : la cible, c'est justement la section. On ne touche a rien dans ce
 *    cas.
 */
export default function RetourEnHaut() {
  const { pathname, hash } = useLocation()

  useEffect(() => {
    // Retirer la restauration automatique AVANT de repositionner : sinon le
    // navigateur repasse derriere nous une fois le rendu termine.
    if ('scrollRestoration' in history) {
      history.scrollRestoration = 'manual'
    }

    // Une ancre est une intention explicite : on la laisse faire son travail.
    if (hash) return

    // 'instant' et non 'smooth' : au changement de page, un defilement anime
    // n'est pas une transition elegante, c'est un delai avant de pouvoir lire.
    window.scrollTo({ top: 0, left: 0, behavior: 'instant' })
  }, [pathname, hash])

  return null
}
