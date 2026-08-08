/**
 * Signe de la marque.
 *
 * Deux fichiers, deux usages, et le choix n'est pas cosmetique :
 *
 *   logo.webp   le lockup complet (medaillon + "SANDY BEAUTY / BIOCOSMETICA
 *               S.L.U"). Rapport 4:1. Sous 150 px de large, la seconde ligne
 *               devient une trainee grise : on ne le sert donc qu'a partir du
 *               format bureau.
 *   badge.webp  le medaillon seul, carre. C'est lui qui passe sur mobile et
 *               dans la barre compacte, ou le lockup n'aurait plus la place.
 *
 * Les deux sont derives de `Logo.png` (6336x1564, 737 ko), fourni a la racine
 * du depot. Trois transformations ont ete appliquees :
 *
 *   1. FOND RENDU TRANSPARENT. Le PNG d'origine est en mode palette, sans
 *      canal alpha : son fond est un aplat blanc. Pose tel quel sur la creme
 *      #F5F1EB, il aurait dessine un rectangle blanc autour du logo.
 *      La transparence a ete propagee depuis les COINS, pas en filtrant tout
 *      le blanc de l'image : le medaillon contient un anneau blanc entre ses
 *      deux cercles, qu'un filtre global aurait perfore.
 *   2. Redimensionnement a 760 px de large (retina 4x pour un affichage a
 *      190 px). Servir 6336 px oblige le navigateur a decoder 10 millions de
 *      pixels pour en afficher 36 000.
 *   3. Conversion en webp : 737 ko -> 54 ko, soit un logo qui ne coute plus
 *      une seconde de chargement sur la 3G de Malabo.
 *
 * Si le logo change, remplacer les deux fichiers de `public/marque/` en
 * gardant les memes noms. Aucun code a toucher.
 *
 * `alt=""` volontaire : le nom de la marque est deja dans le logo ET porte par
 * le `aria-label` du lien parent. Le decrire une troisieme fois ferait repeter
 * "Sandy Beauty" a un lecteur d'ecran.
 */

type Props = {
  /**
   * Hauteur du signe, en pixels.
   * Les fichiers sont servis a 1520x375 et 512x512, soit deux fois la hauteur
   * affichee au maximum : c'est ce qui garde le trace net sur ecran retina.
   */
  hauteur?: number
  /**
   * `lockup` : medaillon + nom, rapport 4:1, a partir du format bureau.
   * `badge` : medaillon seul, carre, pour les espaces etroits.
   */
  variante?: 'lockup' | 'badge'
  className?: string
}

/** Rapport du lockup, mesure sur le fichier : 1520 x 375. */
const RAPPORT_LOCKUP = 1520 / 375

export default function Logo({ hauteur = 72, variante = 'lockup', className = '' }: Props) {
  const badge = variante === 'badge'

  return (
    <img
      className={`sb-logo ${className}`}
      src={badge ? '/marque/badge.webp' : '/marque/logo.webp'}
      alt=""
      /* width et height explicites, meme si la hauteur est pilotee en CSS :
         sans eux le navigateur ne connait pas le rapport avant d'avoir
         telecharge le fichier, et la barre de navigation sursaute au moment ou
         le logo arrive. */
      width={badge ? hauteur : Math.round(hauteur * RAPPORT_LOCKUP)}
      height={hauteur}
      style={{ height: hauteur, width: 'auto' }}
      /* Le logo est dans le premier ecran : ni lazy, ni async. Il fait partie
         de ce qu'on veut voir en premier. */
      decoding="sync"
    />
  )
}
