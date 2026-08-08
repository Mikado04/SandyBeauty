import { useEffect, useRef, useState } from 'react'
import type { CSSProperties, ReactNode } from 'react'
import gsap from 'gsap'
import { useGSAP } from '@gsap/react'
import { ScrollTrigger } from 'gsap/ScrollTrigger'
import Lenis from 'lenis'
import { AnimatePresence, motion } from 'framer-motion'

gsap.registerPlugin(useGSAP, ScrollTrigger)

/**
 * Trouve QUI defile reellement.
 *
 * Dans une page normale, c'est la fenetre, et Lenis n'a besoin de rien.
 * Mais si le template est monte dans une coquille qui defile elle-meme
 * (un apercu en iframe, un dashboard, une modale plein ecran), la fenetre ne
 * bouge pas : c'est un element qui defile. Lenis piloterait alors la fenetre,
 * qui ne peut pas bouger, tout en avalant les evenements molette -> plus rien
 * ne defile du tout. On lui designe donc explicitement le bon conteneur.
 */
function trouverConteneurDefilement(): HTMLElement | null {
  const racine = document.documentElement
  if (racine.scrollHeight > racine.clientHeight) return null // la fenetre : cas normal
  if (document.body.scrollHeight > document.body.clientHeight) return document.body
  return null
}

/**
 * Defilement lisse Lenis, branche sur l'horloge de GSAP.
 *
 * Lenis n'utilise PAS le scroll natif : il interpole sa propre position et
 * deplace la page. ScrollTrigger doit donc etre prevenu a chaque frame, sinon
 * les animations liees au scroll se calent sur une position devenue fausse.
 * On fait tourner Lenis DANS le ticker GSAP plutot que dans son propre
 * requestAnimationFrame : une seule boucle pour les deux, donc aucun decalage
 * possible entre le defilement et ce qu'il pilote.
 */
function useLenis() {
  useEffect(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

    const conteneur = trouverConteneurDefilement()
    const lenis = new Lenis({
      ...(conteneur
        ? { wrapper: conteneur, content: conteneur.firstElementChild ?? conteneur }
        : {}),
      duration: 1.1,
      // Courbe exponentielle : depart franc, arrivee tres douce. C'est ce qui
      // donne la sensation "lourde" des sites de studio, sans flottement.
      easing: (t: number) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
      smoothWheel: true,
      // Le tactile garde le defilement natif : le smooth scroll sur mobile
      // casse le rebond de l'OS et donne une impression de lag. L'option
      // s'appelait `smoothTouch` avant Lenis 1.x, elle n'existe plus : c'est
      // desormais `syncTouch`, et `false` est deja son defaut. On l'ecrit
      // quand meme, pour que l'intention reste lisible.
      syncTouch: false,
      // On pilote nous-memes la boucle depuis le ticker GSAP.
      autoRaf: false,
    })

    // On enveloppe dans une fleche plutot que de passer `ScrollTrigger.update`
    // directement : Lenis emet son instance en argument, et la refiler telle
    // quelle a une fonction qui attend un booleen est une invitation au bug.
    const surDefilement = () => ScrollTrigger.update()
    lenis.on('scroll', surDefilement)

    const tick = (time: number) => lenis.raf(time * 1000) // GSAP en s, Lenis en ms
    gsap.ticker.add(tick)
    // lagSmoothing triche sur le temps ecoule pour masquer les frames perdues.
    // Combine a un scroll interpole, ca produit un saut visible : on coupe.
    gsap.ticker.lagSmoothing(0)

    return () => {
      lenis.off('scroll', surDefilement)
      gsap.ticker.remove(tick)
      gsap.ticker.lagSmoothing(500, 33) // valeurs par defaut de GSAP
      lenis.destroy()
    }
  }, [])
}

/*
 * Repartition des trois bibliotheques d'animation, pour qu'elles ne se
 * marchent pas dessus :
 *   Lenis          -> le defilement lui-meme (inertie, douceur)
 *   GSAP           -> tout ce qui est PILOTE par le scroll (tapis de talents,
 *                     reveals, titre lettre par lettre)
 *   framer-motion  -> tout ce qui est pilote par un ETAT React (apparition et
 *                     disparition du bloc "essay", micro-interactions au survol)
 *
 * La regle : une propriete n'est animee que par UNE seule des trois. Deux
 * moteurs qui ecrivent le meme transform se battent a chaque frame et
 * produisent des saccades impossibles a debugger.
 */

/**
 * Palette et polices du template.
 *
 * Les valeurs vivent dans des variables CSS posees sur la racine `.dt`, et non
 * interpolees dans la feuille de style : c'est ce qui permet de rehabiller le
 * template pour une autre marque en passant une prop `theme`, sans toucher a
 * une seule regle CSS. Les valeurs ci-dessous sont celles du template d'origine.
 */
export type ThemeTemplate = {
  bg: string
  ink: string
  accent: string
  line: string
  /** Famille du corps de texte et de l'interface. */
  font: string
  /** Famille des grands titres (hero, noms, sections). */
  display: string
}

const THEME_PAR_DEFAUT: ThemeTemplate = {
  bg: '#F1EBE0',
  ink: '#0A0A0A',
  accent: '#F5EE00',
  line: 'rgba(10,10,10,0.12)',
  font: '"Barlow", Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif',
  display: '"Barlow Condensed", "Oswald", "Impact", "Arial Narrow", sans-serif',
}

/* ---------- formes du contenu ---------- */

export type HeroTemplate = {
  /** Une ligne = une ligne du titre, revelee caractere par caractere. */
  lines: string[]
  caption: string
  cats: string
}

export type TalentTemplate = {
  name: string
  tag: string
  /** Teinte du degrade de repli, en degres, si `image` est absente. */
  hue?: number
  image?: string
  href?: string
}

export type ProjectTemplate = {
  title: string
  tag: string
  hue?: number
  image?: string
  href?: string
  /**
   * Ligne de meta sous le titre : format, prix, contenance.
   * Deja mise en forme par l'appelant, le template ne calcule rien.
   */
  meta?: string
  /**
   * Action posee SOUS la carte, hors du lien : bouton d'achat, ajout au
   * panier. Rendue par l'appelant, ce qui evite au template de dependre d'un
   * routeur.
   *
   * Hors du lien, et non dedans : un bouton imbrique dans une ancre est du
   * HTML invalide, la navigation au clavier n'en atteint qu'un des deux et
   * les lecteurs d'ecran annoncent n'importe quoi.
   */
  action?: ReactNode
}

export type ServiceTemplate = { title: string; body: string }
export type InsightTemplate = { date: string; title: string; href?: string }

export type FooterTemplate = {
  contactLabel: string
  email: string
  phone: string
  address: string[]
  socials: { label: string; href: string }[]
  legal: string[]
  /** Signature de la marque, affichee au-dessus des coordonnees. */
  tagline?: string
  /** Mention legale complete. A defaut, le template compose "© annee marque". */
  copyright?: string
}

export type HumanHomeProps = {
  brand?: string
  /** Remplace entierement la barre de navigation par la votre. */
  nav?: ReactNode
  navLinks?: { left: string[]; right: string[] }
  /** `null` retire l'encart flottant. */
  book?: { title: string; line: string } | null
  hero?: HeroTemplate
  talents?: { items: TalentTemplate[] }
  projects?: {
    label: string
    viewAllLabel?: string
    /** Sans destination, le lien "voir tout" n'est pas rendu du tout. */
    viewAllHref?: string
    items: ProjectTemplate[]
  }
  services?: { label: string; items: ServiceTemplate[] }
  insights?: { label: string; items: InsightTemplate[] }
  footer?: FooterTemplate
  theme?: Partial<ThemeTemplate>
  className?: string
  /**
   * Emplacements pour inserer des sections entre celles du template.
   *
   * La landing d'une marque a plus a raconter que hero / projets / services /
   * notes. Plutot que de gonfler ce fichier de sections propres a un seul
   * client, on ouvre quatre points d'insertion : le template garde sa
   * structure, la page compose la sienne.
   */
  apresHero?: ReactNode
  apresProjets?: ReactNode
  apresServices?: ReactNode
  avantPied?: ReactNode
}

const DEFAULT_HERO: HeroTemplate = {
  lines: ['MAKING', 'THINGS'],
  caption: 'Studio in Cotonou crafting immersive work for demanding clients.',
  cats: 'STUDIO. FILM. WEB. DESIGN.',
}

/*
 * Photos de demonstration : Unsplash, licence gratuite pour un usage
 * commercial, sans attribution obligatoire. Elles sont APPELEES PAR URL, pas
 * redistribuees dans le template : on remplace `image` par ses propres
 * visuels, et le repli en degrade (MediaFallback) reste la pour toute entree
 * sans photo. Les parametres w/q/fit servent des fichiers legers et deja
 * recadres, pour ne pas plomber le LCP.
 */
const photo = (id: string, w = 900) =>
  `https://images.unsplash.com/${id}?auto=format&fit=crop&w=${w}&q=80`

const talent = (name: string, tag: string, hue: number, id: string): TalentTemplate => ({
  name,
  tag,
  hue,
  image: photo(id, 700),
})

const DEFAULT_TALENTS = {
  items: [
    talent('Ada', 'Studio', 20, 'photo-1531123897727-8f129e1688ce'),
    talent('Basile', 'Photo', 200, 'photo-1605980776566-0486c3ac7617'),
    talent('Clemence', 'Direction', 350, 'photo-1530785602389-07594beb8b73'),
    talent('Danae', 'Film', 130, 'photo-1628682814595-a3f0816b25ff'),
    talent('Elio', 'Sound', 60, 'photo-1518882570151-157128e78fa1'),
    talent('Farrah', 'Motion', 280, 'photo-1669040084821-097235fe53ff'),
    talent('Gino', '3D', 40, 'photo-1643904524951-2a3a58856745'),
    talent('Hale', 'Photo', 170, 'photo-1593351799227-75df2026356b'),
    talent('Iris', 'Direction', 320, 'photo-1522938974444-f12497b69347'),
    talent('Julen', 'Film', 90, 'photo-1440451185281-11ff5853ce0a'),
    talent('Kai', 'Design', 240, 'photo-1659093728055-45f8275166d9'),
    talent('Lea', 'Motion', 8, 'photo-1556300219-2d2fdd6266d3'),
  ],
}

// 900 et non 1200 : les cartes projet font ~600 px de large sur un ecran de
// 1280, 900 couvre deja le rendu retina. Au-dela on decode des pixels que
// personne ne voit, et le decodage bloque le fil principal pendant le scroll.
const project = (title: string, tag: string, hue: number, id: string): ProjectTemplate => ({
  title,
  tag,
  hue,
  image: photo(id, 900),
})

const DEFAULT_PROJECTS = {
  label: 'Recent projects',
  items: [
    project('A portrait for a fashion week', 'Editorial', 20, 'photo-1568782517100-09bf22d88c2d'),
    project('A cinematic ad for a spirits brand', 'Film', 40, 'photo-1719314313652-d9835e0c52c3'),
    project('A digital lookbook for a maison', 'Web', 300, 'photo-1527201987695-67c06571957e'),
    project('A print campaign in three cities', 'Print', 200, 'photo-1648023199223-25d3622bcb13'),
    project('A short film about the sea', 'Film', 210, 'photo-1618828665011-0abd973f7bb8'),
    project('A studio product launch', 'Studio', 60, 'photo-1565884280295-98eb83e41c65'),
  ],
}

const DEFAULT_SERVICES = {
  label: 'Services',
  items: [
    {
      title: 'Studio production',
      body: 'In-house film and stills production, from casting to grade. Fully placeholder copy.',
    },
    {
      title: 'Direction and design',
      body: 'Art direction, brand direction and design systems, in placeholder form.',
    },
    {
      title: 'Web and immersive',
      body: 'Custom web experiences, 3D and interactive work, placeholder brief here.',
    },
  ],
}

const DEFAULT_INSIGHTS = {
  label: 'Insights',
  items: [
    { date: 'Feb 26', title: 'Placeholder note on how work stays honest at scale', href: '#' },
    { date: 'Jan 26', title: 'Placeholder essay about form, restraint and taste', href: '#' },
    { date: 'Nov 25', title: 'Placeholder reflection on process, drafts and dust', href: '#' },
  ],
}

const DEFAULT_FOOTER: FooterTemplate = {
  contactLabel: 'Get in touch',
  email: 'hola@sandybeauty.gq',
  phone: '+240 000 000 000',
  address: ['Malabo, Bioko Norte', 'Guinea Ecuatorial'],
  socials: [
    { label: 'Instagram', href: 'https://www.instagram.com/' },
    { label: 'WhatsApp', href: 'https://wa.me/' },
  ],
  legal: ['Privacy', 'Terms', 'Legal'],
}

/*
 * La feuille de style est STATIQUE : aucune valeur n'y est interpolee. Toutes
 * les couleurs et les polices passent par les variables `--dt-*`, posees en
 * style inline sur la racine. Consequence pratique : React n'a qu'une chaine
 * constante a injecter, elle ne change jamais entre deux rendus, et changer de
 * theme ne reecrit pas la feuille.
 */
const CSS = `
.dt {
  --dt-nav-h: 46px;
  --dt-pad: 24px;
  position: relative;
  background: var(--dt-bg);
  color: var(--dt-ink);
  font-family: var(--dt-font);
  overflow-x: clip;
  isolation: isolate;
}
.dt *, .dt *::before, .dt *::after { box-sizing: border-box; }
.dt a { color: inherit; text-decoration: none; }
.dt img { display: block; max-width: 100%; }

/* ---------- utilitaires ---------- */
.dt-caps {
  font-family: var(--dt-font);
  font-weight: 500;
  font-size: 12px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  line-height: 1;
}
.dt-tag {
  display: inline-block;
  font-family: var(--dt-font);
  font-weight: 600;
  font-size: 11px;
  letter-spacing: 0.02em;
  text-transform: uppercase;
  line-height: 1;
}
.dt-tag.-hl { background: var(--dt-accent); padding: 3px 6px 4px; }

/* ---------- NAV ---------- */
.dt-nav {
  position: fixed;
  top: 0; left: 0; right: 0;
  z-index: 60;
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: var(--dt-nav-h);
  padding: 0 var(--dt-pad);
  background: transparent;
  color: var(--dt-ink);
  mix-blend-mode: multiply;
}
.dt-nav-l, .dt-nav-r { display: flex; align-items: center; gap: 32px; }
.dt-nav-logo {
  display: inline-flex;
  width: 42px;
  height: 42px;
  color: var(--dt-ink);
}
.dt-nav-logo svg { width: 100%; height: 100%; }
.dt-nav a.dt-caps { position: relative; padding: 4px 0; }
.dt-nav a.dt-caps::after {
  content: "";
  position: absolute;
  left: 0; right: 0; bottom: 0;
  height: 1px;
  background: var(--dt-ink);
  transform: scaleX(0);
  transform-origin: right center;
  transition: transform 0.5s cubic-bezier(0.4, 0, 0, 1);
}
.dt-nav a.dt-caps:hover::after { transform: scaleX(1); transform-origin: left center; }

/* encart flottant optionnel */
.dt-book {
  position: fixed;
  top: 60px; right: 20px;
  z-index: 65;
  display: flex;
  gap: 10px;
  padding: 8px 30px 10px 10px;
  background: var(--dt-bg);
  border: 1px solid var(--dt-line);
  border-radius: 2px;
  font-size: 11px;
  line-height: 1.25;
  max-width: 200px;
}
.dt-book-thumb {
  width: 34px; height: 46px;
  background: var(--dt-ink);
  color: var(--dt-bg);
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: var(--dt-display);
  font-weight: 900;
  font-size: 20px;
  letter-spacing: -0.03em;
  flex-shrink: 0;
}
.dt-book-title { font-weight: 700; margin-bottom: 4px; }
.dt-book-close {
  position: absolute;
  top: 4px; right: 6px;
  background: none; border: none;
  cursor: pointer;
  color: var(--dt-ink);
  padding: 4px;
}

/* ---------- HERO (vit DANS le stage sticky, au-dessus du tapis) ---------- */
.dt-hero {
  position: relative;
  z-index: 2;
  padding: calc(var(--dt-nav-h) + 24px) var(--dt-pad) 0;
  pointer-events: none;
}
.dt-hero-title {
  margin: 0;
  font-family: var(--dt-display);
  font-weight: 900;
  text-transform: uppercase;
  line-height: 0.82;
  letter-spacing: -0.045em;
  color: var(--dt-ink);
  /* occupe ~la moitie gauche du viewport, le tapis vit a droite/dessous */
  font-size: clamp(64px, 11.5vw, 220px);
}
.dt-hero-title .dt-line {
  display: block;
  overflow: hidden;
}
.dt-hero-title .dt-line-inner { display: block; }
.dt-hero-title .dt-char { display: inline-block; will-change: transform; }
.dt-hero-caption {
  margin: 28px 0 0;
  max-width: 30ch;
  font-family: var(--dt-display);
  font-weight: 700;
  font-size: clamp(17px, 1.7vw, 27px);
  line-height: 1.04;
  letter-spacing: -0.01em;
  text-transform: uppercase;
  color: var(--dt-ink);
}
.dt-hero-cats {
  margin-top: 10px;
  font-family: var(--dt-display);
  font-weight: 700;
  font-size: clamp(12px, 1.1vw, 17px);
  letter-spacing: 0;
  text-transform: uppercase;
  color: var(--dt-ink);
}

/* ---------- HERO + TALENTS (tapis roulant scroll-driven) ----------
   Section haute (300vh) qui "pinne" un stage 100vh (hero inclus) pendant
   le scroll ; dans le stage, les items naissent en bas-gauche (petits),
   grandissent en glissant vers la droite - la plus grande carte atteint
   ~la hauteur du viewport pres du bord droit - puis sortent a droite et
   bouclent indefiniment. Controle par ScrollTrigger scrub. */
.dt-talents-scroller {
  position: relative;
  height: 300vh;
  background: var(--dt-bg);
}
.dt-talents {
  position: sticky;
  top: 0;
  height: 100vh;
  width: 100%;
  overflow: hidden;
}
.dt-talents-inner {
  position: absolute;
  inset: 0;
  z-index: 1;
  pointer-events: none;
}
.dt-talent {
  position: absolute;
  left: 0;
  bottom: 3vh;
  pointer-events: auto;
  transform-origin: bottom left;
  will-change: transform, opacity;
  width: clamp(180px, 17vw, 330px);
  opacity: 0;
}
@media (max-width: 768px) {
  .dt-talents-scroller { height: 220vh; }
  .dt-talent { width: clamp(130px, 38vw, 180px); bottom: 2vh; }
}
/* fallback reduced-motion : tapis remplace par une rangee scrollable */
.dt.dt-reduced .dt-talents-scroller { height: auto; }
.dt.dt-reduced .dt-talents { position: static; height: auto; }
.dt.dt-reduced .dt-talents-inner {
  position: static;
  display: flex;
  gap: 12px;
  overflow-x: auto;
  padding: 32px var(--dt-pad);
}
.dt.dt-reduced .dt-talent { position: static; opacity: 1; flex: 0 0 auto; }
.dt-talent-tag-wrap {
  overflow: hidden;
  padding-bottom: 4px;
}
.dt-talent-tag {
  display: block;
  transform-origin: bottom left;
  will-change: transform, opacity;
  transform: translateY(100%);
  opacity: 0;
  transition: transform 0.4s cubic-bezier(0.33, 1, 0.68, 1),
              opacity 0.4s cubic-bezier(0.33, 1, 0.68, 1);
  color: var(--dt-ink);
}
.dt-talent:hover .dt-talent-tag,
.dt-talent:focus-within .dt-talent-tag { transform: translateY(0); opacity: 1; }
.dt-talent-media {
  position: relative;
  width: 100%;
  aspect-ratio: 3 / 4;
  overflow: hidden;
  background: #111;
}
.dt-talent-media img,
.dt-talent-media video {
  width: 100%; height: 100%;
  object-fit: cover;
  transition: transform 1.2s cubic-bezier(0.33, 1, 0.68, 1);
}
.dt-talent:hover .dt-talent-media img { transform: scale(1.05); }
.dt-talent-name {
  position: absolute;
  left: 12px; bottom: 12px;
  z-index: 2;
  color: #fff;
  font-family: var(--dt-display);
  font-weight: 800;
  font-size: 22px;
  letter-spacing: -0.02em;
  text-transform: uppercase;
  line-height: 1;
  mix-blend-mode: difference;
}
.dt-talent-fallback {
  position: absolute; inset: 0;
}

/* ---------- PROJECTS ---------- */
.dt-projects {
  padding: 80px var(--dt-pad) 48px;
}
.dt-section-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 24px;
  border-bottom: 1px solid var(--dt-line);
  padding-bottom: 12px;
}
.dt-projects-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 20px 16px;
}
@media (min-width: 700px) { .dt-projects-grid { grid-template-columns: 1fr 1fr; } }
.dt-project {
  display: flex;
  flex-direction: column;
  position: relative;
}
.dt-project-lien { display: block; color: inherit; }
.dt-project-action { margin-top: 12px; }
.dt-project-media {
  position: relative;
  width: 100%;
  aspect-ratio: 4 / 3;
  overflow: hidden;
  background: #111;
}
.dt-project-media img, .dt-project-media video { width: 100%; height: 100%; object-fit: cover; }
.dt-project-fallback { position: absolute; inset: 0; }
.dt-project-meta {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 16px;
  margin-top: 10px;
}
.dt-project-title {
  margin: 0;
  font-family: var(--dt-font);
  font-weight: 600;
  font-size: 15px;
  line-height: 1.2;
  letter-spacing: -0.01em;
}

/* ---------- SERVICES ---------- */
.dt-services {
  padding: 48px var(--dt-pad);
}
.dt-services-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 32px;
}
@media (min-width: 900px) { .dt-services-grid { grid-template-columns: repeat(3, 1fr); gap: 24px; } }
.dt-service h3 {
  margin: 0 0 8px;
  font-family: var(--dt-display);
  font-weight: 900;
  font-size: 30px;
  letter-spacing: -0.02em;
  line-height: 0.98;
  text-transform: uppercase;
}
.dt-service p { margin: 0; font-size: 14px; line-height: 1.45; }

/* ---------- INSIGHTS ---------- */
.dt-insights { padding: 48px var(--dt-pad) 80px; }
.dt-insights ul { list-style: none; margin: 0; padding: 0; }
.dt-insights li {
  border-top: 1px solid var(--dt-line);
}
.dt-insights li:last-child { border-bottom: 1px solid var(--dt-line); }
.dt-insights a {
  display: grid;
  grid-template-columns: 80px 1fr auto;
  gap: 24px;
  padding: 16px 0;
  align-items: baseline;
}
@media (max-width: 700px) { .dt-insights a { grid-template-columns: 1fr; gap: 4px; padding: 14px 0; } }
.dt-insights .dt-caps { font-size: 11px; }
.dt-insights h4 {
  margin: 0;
  font-family: var(--dt-display);
  font-weight: 700;
  font-size: 22px;
  line-height: 1.05;
  letter-spacing: -0.02em;
  text-transform: uppercase;
  max-width: 40ch;
}
.dt-insights .dt-arrow { transition: transform 0.4s cubic-bezier(0.4, 0, 0, 1); font-size: 18px; }
.dt-insights a:hover .dt-arrow { transform: translateX(6px); }

/* ---------- FOOTER ---------- */
.dt-footer {
  padding: 48px var(--dt-pad) 24px;
  border-top: 1px solid var(--dt-line);
}
.dt-footer-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 32px;
}
@media (min-width: 700px) { .dt-footer-grid { grid-template-columns: 2fr 1fr 1fr; } }
.dt-footer h5 {
  margin: 0 0 10px;
  font-family: var(--dt-font);
  font-weight: 600;
  text-transform: uppercase;
  font-size: 11px;
  letter-spacing: 0.08em;
  opacity: 0.55;
}
.dt-footer-big {
  font-family: var(--dt-display);
  font-weight: 800;
  font-size: clamp(28px, 4vw, 44px);
  text-transform: uppercase;
  letter-spacing: -0.02em;
  line-height: 1;
}
.dt-footer-big a:hover { color: var(--dt-accent); }
.dt-footer-addr { font-style: normal; font-size: 14px; line-height: 1.4; }
.dt-footer-list { display: flex; flex-direction: column; gap: 6px; font-size: 14px; }
.dt-footer-list a { position: relative; display: inline-block; }
.dt-footer-list a::after {
  content: "";
  position: absolute;
  left: 0; right: 0; bottom: -2px;
  height: 1px;
  background: var(--dt-ink);
  transform: scaleX(0);
  transform-origin: right center;
  transition: transform 0.5s cubic-bezier(0.4, 0, 0, 1);
}
.dt-footer-list a:hover::after { transform: scaleX(1); transform-origin: left center; }
.dt-footer-bottom {
  margin-top: 48px;
  padding-top: 16px;
  border-top: 1px solid var(--dt-line);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  opacity: 0.55;
}
.dt-footer-legal { display: flex; gap: 18px; }

/* ---------- reveals ---------- */
.dt [data-dt-animate] { opacity: 0; transform: translateY(1.5rem); }
.dt.dt-reduced [data-dt-animate] { opacity: 1; transform: none; }
@media (prefers-reduced-motion: reduce) {
  .dt *, .dt *::before, .dt *::after { transition: none !important; animation: none !important; }
  .dt [data-dt-animate] { opacity: 1; transform: none; }
}
`

/* Logo par defaut, un cercle epais et un monogramme. Remplacable par la prop
   `nav` si la marque a son propre signe. */
function BrandMark() {
  return (
    <svg viewBox="0 0 100 100" fill="none" aria-hidden="true">
      <circle cx="50" cy="50" r="46" stroke="currentColor" strokeWidth="4" />
      <path
        d="M28 68 L28 32 L50 32 C64 32 72 42 72 50 C72 58 64 68 50 68 Z"
        fill="currentColor"
      />
      <circle cx="50" cy="50" r="8" fill="var(--dt-bg)" />
    </svg>
  )
}

/**
 * Rend un <a> quand il y a une VRAIE destination, un <div> sinon.
 *
 * C'est la correction d'un defaut de comportement du template : ses cartes
 * etaient toutes des ancres, avec `href="#"` en repli quand aucune destination
 * n'etait fournie. Or `href="#"` n'est pas un lien inerte : le navigateur le
 * comprend comme "l'ancre vide", c'est-a-dire le HAUT DU DOCUMENT. Cliquer sur
 * une carte projet renvoyait donc la visiteuse tout en haut de la page, sans
 * qu'aucun code ne l'ait demande.
 *
 * Le repli n'est pas d'ecrire `href="#!"` ni d'appeler `preventDefault` : un
 * element annonce comme un lien mais qui ne mene nulle part reste un mensonge
 * pour la navigation clavier et les lecteurs d'ecran. On retire donc le role de
 * lien tant qu'il n'y a rien a atteindre.
 */
function LienEventuel({
  href,
  className,
  children,
  ...reste
}: {
  href?: string
  className?: string
  children: ReactNode
} & Record<string, unknown>) {
  const destinationReelle = href && href !== '#' && href !== ''
  if (!destinationReelle) {
    return (
      <div className={className} {...reste}>
        {children}
      </div>
    )
  }
  return (
    <a className={className} href={href} {...reste}>
      {children}
    </a>
  )
}

function SplitLines({ lines }: { lines: string[] }) {
  return (
    <h1 className="dt-hero-title">
      {lines.map((line, li) => (
        <span key={li} className="dt-line" aria-label={line}>
          <span className="dt-line-inner">
            {line.split('').map((ch, ci) => (
              <span key={ci} className="dt-char" aria-hidden="true">
                {ch === ' ' ? ' ' : ch}
              </span>
            ))}
          </span>
        </span>
      ))}
    </h1>
  )
}

function MediaFallback({ hue }: { hue: number }) {
  return (
    <div
      className="dt-talent-fallback"
      style={{
        background: `
          radial-gradient(120% 130% at 20% 10%, hsl(${hue} 70% 60% / 0.55), transparent 55%),
          radial-gradient(140% 140% at 85% 90%, hsl(${(hue + 40) % 360} 80% 45% / 0.55), transparent 55%),
          #111
        `,
      }}
    />
  )
}

export default function HumanHomeTemplate({
  brand = 'sandy beauty',
  nav = null,
  navLinks = {
    left: ['Talents', 'Projects'],
    right: ['Services', 'Insights', 'Contact'],
  },
  book = {
    title: 'Our recent essay',
    line: 'A placeholder note on process and craft',
  },
  hero = DEFAULT_HERO,
  talents = DEFAULT_TALENTS,
  projects = DEFAULT_PROJECTS,
  services = DEFAULT_SERVICES,
  insights = DEFAULT_INSIGHTS,
  footer = DEFAULT_FOOTER,
  theme,
  className = '',
  apresHero = null,
  apresProjets = null,
  apresServices = null,
  avantPied = null,
}: HumanHomeProps) {
  const root = useRef<HTMLDivElement>(null)
  const talentsRef = useRef<HTMLElement>(null)
  const [reduced, setReduced] = useState(false)
  const [bookOpen, setBookOpen] = useState(true)
  const cleanupFns = useRef<Array<() => void>>([])

  useEffect(() => {
    setReduced(window.matchMedia('(prefers-reduced-motion: reduce)').matches)
    return () => {
      cleanupFns.current.forEach((fn) => fn())
      cleanupFns.current = []
    }
  }, [])

  useLenis()

  useGSAP(
    () => {
      const el = root.current
      if (!el) return
      const isReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches
      if (isReduced) return

      // revelation caractere par caractere du hero
      gsap.utils.toArray<HTMLElement>('.dt-line-inner', el).forEach((line) => {
        gsap.from(line.querySelectorAll('.dt-char'), {
          yPercent: 105,
          rotate: 3,
          duration: 1.1,
          ease: 'expo.out',
          stagger: 0.02,
          scrollTrigger: { trigger: line, start: 'top 92%' },
        })
      })

      // fade-up des blocs
      gsap.utils.toArray<HTMLElement>('[data-dt-animate]', el).forEach((node) => {
        gsap.to(node, {
          opacity: 1,
          y: 0,
          duration: 0.9,
          ease: 'expo.out',
          delay: (parseFloat(node.dataset.dtAnimate ?? '') || 0) / 1000,
          scrollTrigger: { trigger: node, start: 'top 90%' },
        })
      })

      // --- Talents : tapis roulant scroll-driven -----------------------
      // Modele "slots a largeur variable" : N slots pre-calcules. La scale
      // d'un slot depend de sa POSITION HORIZONTALE (pas de son index) :
      // scaleMin au bord gauche, scaleMax quand le bord gauche du slot
      // approche ~72% du viewport - la croissance se joue donc entierement
      // a l'ecran, et les cartes sortent a droite a leur taille maximale.
      // scaleMax est dynamique : la plus grande carte ~ 90% de la hauteur
      // du viewport (bornee par la largeur sur petits ecrans). Les slots
      // sont COLLES par construction (recurrence cumX[k+1] = cumX[k] +
      // itemW.scale(cumX[k])). Chaque carte i occupe un slot fractionnaire
      // (i + travel) mod N ; travel est pilote par le scroll, lisse par un
      // lerp sur gsap.ticker.
      const rail = talentsRef.current
      const wrap = rail?.closest('.dt-talents-scroller') as HTMLElement | null
      const items = rail ? [...rail.querySelectorAll<HTMLElement>('.dt-talent')] : []
      if (rail && wrap && items.length) {
        const N = items.length
        const laps = 1.2 // cycles complets du tapis pendant le pin
        const scaleMin = 0.32 // taille a la naissance (bas-gauche)
        const rampEnd = 0.72 // fraction du viewport ou scaleMax est atteinte
        const smoothstep = (x: number) => x * x * (3 - 2 * x)
        // Fraction du scroll reservee a l'ENTREE du tapis. Le tapis est une
        // boucle : a travel = 0 les cartes occupent deja tous les slots, donc
        // sans cette phase l'ecran d'accueil s'ouvre sur un mur de visages et
        // le titre n'a plus aucun silence autour de lui. Pendant l'intro le
        // tapis attend hors ecran a droite et glisse en place.
        const intro = 0.16

        let itemW = items[0].offsetWidth
        let vwCache = window.innerWidth // relu par render() pour l'entree du tapis
        const slotScale: number[] = new Array(N) // scale figee de chaque slot
        const cumX: number[] = new Array(N + 1) // cumX[k] = x du bord gauche du slot k

        const layout = () => {
          const vw = window.innerWidth
          vwCache = vw
          const vh = window.innerHeight
          itemW = items[0].offsetWidth
          const itemH = items[0].offsetHeight
          const scaleMax = Math.max(1, Math.min((vh * 0.9) / itemH, (vw * 0.86) / itemW))
          const scaleAtX = (x: number) =>
            scaleMin +
            smoothstep(gsap.utils.clamp(0, 1, x / (vw * rampEnd))) * (scaleMax - scaleMin)
          cumX[0] = 0
          for (let k = 0; k < N; k++) {
            slotScale[k] = scaleAtX(cumX[k])
            cumX[k + 1] = cumX[k] + itemW * slotScale[k]
          }
        }
        layout()

        const render = () => {
          // entree : 0 au repos (tapis hors ecran), 1 une fois l'intro passee
          const entree = smoothstep(gsap.utils.clamp(0, 1, state.rendered / intro))
          // Le defilement du tapis ne commence qu'APRES l'intro, sinon les
          // cartes avanceraient pendant qu'elles entrent et le mouvement
          // deviendrait illisible.
          const avance = Math.max(0, (state.rendered - intro) / (1 - intro))
          const decalageEntree = (1 - entree) * vwCache
          const travel = avance * N * laps
          for (let i = 0; i < N; i++) {
            // slot fractionnaire de la carte i (wrap dans [0, N))
            const raw = i + travel
            const p = ((raw % N) + N) % N
            const k = Math.floor(p)
            const frac = p - k
            const s0 = slotScale[k]
            // interpolation vers le slot suivant (plus grand -> la scale croit
            // continument) ; au dernier slot on fige la scale pour eviter une
            // decroissance vers le slot 0 pendant la sortie a droite
            const nextS = k + 1 < N ? slotScale[k + 1] : s0
            const scale = s0 * (1 - frac) + nextS * frac
            // x = bord gauche du slot k + fraction x largeur du slot k
            const x = cumX[k] + itemW * s0 * frac
            // opacite : fade-in rapide sur les 0.4 premiers slots (naissance
            // bas-gauche), pas de fade-out (la sortie droite se fait
            // naturellement hors ecran car beltLen > vw + largeur max)
            const opacity = gsap.utils.clamp(0, 1, p / 0.4)
            const node = items[i]
            node.style.transform = `translate3d(${x + decalageEntree}px, 0, 0) scale(${scale})`
            // fondu de l'entree en plus du fondu de naissance : au repos le
            // tapis est totalement invisible, pas seulement hors cadre
            node.style.opacity = String(opacity * entree)
          }
        }

        // Lissage : target suit ScrollTrigger, rendered rattrape avec lerp .09
        const state = { target: 0, rendered: 0 }
        const tick = () => {
          state.rendered += (state.target - state.rendered) * 0.09
          if (Math.abs(state.target - state.rendered) < 1e-5) state.rendered = state.target
          render()
        }
        gsap.ticker.add(tick)
        cleanupFns.current.push(() => gsap.ticker.remove(tick))

        render()

        const st = ScrollTrigger.create({
          trigger: wrap,
          start: 'top top',
          end: 'bottom bottom',
          onUpdate: (self) => {
            state.target = self.progress
          },
          invalidateOnRefresh: true,
        })

        const onResize = () => {
          layout()
          render()
        }
        window.addEventListener('resize', onResize)

        cleanupFns.current.push(() => {
          st.kill()
          window.removeEventListener('resize', onResize)
        })
      }
    },
    { scope: root },
  )

  const palette = { ...THEME_PAR_DEFAUT, ...theme }
  const variables = {
    '--dt-bg': palette.bg,
    '--dt-ink': palette.ink,
    '--dt-accent': palette.accent,
    '--dt-line': palette.line,
    '--dt-font': palette.font,
    '--dt-display': palette.display,
  } as CSSProperties

  return (
    <div
      className={`dt ${reduced ? 'dt-reduced' : ''} ${className}`}
      ref={root}
      style={variables}
    >
      <style>{CSS}</style>

      {nav || (
        <header className="dt-nav">
          <div className="dt-nav-l">
            <a href="#hero" className="dt-nav-logo" aria-label={brand}>
              <BrandMark />
            </a>
            {navLinks.left.map((l) => (
              <a key={l} href={`#${l.toLowerCase()}`} className="dt-caps">
                {l}
              </a>
            ))}
          </div>
          <div className="dt-nav-r">
            {navLinks.right.map((l) => (
              <a key={l} href={`#${l.toLowerCase()}`} className="dt-caps">
                {l}
              </a>
            ))}
          </div>
        </header>
      )}

      {/* AnimatePresence : sans lui, fermer ce bloc le fait disparaitre d'un
          coup, React demontant le noeud avant toute transition. framer-motion
          garde l'element monte le temps de jouer sa sortie. C'est exactement
          ce que GSAP ne peut pas faire ici, puisque le declencheur est un etat
          React et non le scroll. */}
      <AnimatePresence>
        {book && bookOpen && (
          <motion.aside
            className="dt-book"
            role="complementary"
            initial={{ opacity: 0, y: 24, scale: 0.96 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={{ opacity: 0, y: 16, scale: 0.96 }}
            transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
          >
            <div className="dt-book-thumb">{brand[0]?.toUpperCase()}</div>
            <div>
              <div className="dt-book-title">{book.title}</div>
              <div>{book.line}</div>
            </div>
            <motion.button
              className="dt-book-close"
              onClick={() => setBookOpen(false)}
              aria-label="Cerrar"
              whileHover={{ rotate: 90 }}
              whileTap={{ scale: 0.85 }}
              transition={{ duration: 0.25, ease: 'easeOut' }}
            >
              <svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true">
                <path d="M1 1 L9 9 M9 1 L1 9" stroke="currentColor" strokeWidth="1.5" />
              </svg>
            </motion.button>
          </motion.aside>
        )}
      </AnimatePresence>

      {/* HERO + TALENTS - stage sticky : le titre reste en place pendant que
          le tapis roulant traverse l'ecran (naissance bas-gauche, grossit en
          glissant vers la droite, sort a droite a taille max, puis boucle) */}
      <div className="dt-talents-scroller" id="talents">
        <section className="dt-talents" ref={talentsRef} aria-label="Talents">
          <div className="dt-hero" id="hero">
            <SplitLines lines={hero.lines} />
            <p className="dt-hero-caption" data-dt-animate="200">
              {brand.toUpperCase()} - {hero.caption}
            </p>
            <div className="dt-hero-cats" data-dt-animate="300">
              {hero.cats}
            </div>
          </div>
          <div className="dt-talents-inner">
            {talents.items.map((t, i) => (
              <LienEventuel key={i} className="dt-talent" href={t.href}>
                <span className="dt-talent-tag-wrap">
                  <span className="dt-tag dt-talent-tag">{t.tag}</span>
                </span>
                <div className="dt-talent-media">
                  {/* decoding="async" : sans lui le navigateur decode le JPEG
                      SUR le fil principal, et chaque decode bloque le scroll
                      le temps d'une image. Mesure : 28 -> 48 fps sur ce mur. */}
                  {t.image ? (
                    <img src={t.image} alt={t.name} decoding="async" />
                  ) : (
                    <MediaFallback hue={t.hue ?? 200} />
                  )}
                  <span className="dt-talent-name">{t.name}</span>
                </div>
              </LienEventuel>
            ))}
          </div>
        </section>
      </div>

      {apresHero}

      {/* PROJECTS */}
      <section className="dt-projects" id="projects">
        <div className="dt-section-head">
          <h2 className="dt-caps" data-dt-animate>
            {projects.label}
          </h2>
          {projects.viewAllHref && (
            <a className="dt-caps" href={projects.viewAllHref} data-dt-animate="80">
              {projects.viewAllLabel ?? 'View all'} &rarr;
            </a>
          )}
        </div>
        {/* GSAP possede l'opacite et le y de la carte (reveal au scroll),
            framer-motion ne touche QUE le media a l'interieur : deux moteurs,
            deux elements, aucune propriete en commun. */}
        <div className="dt-projects-grid">
          {projects.items.map((p, i) => (
            <div key={i} className="dt-project" data-dt-animate={i * 60}>
              <LienEventuel className="dt-project-lien" href={p.href}>
              <motion.div
                className="dt-project-media"
                initial="repos"
                whileHover="survol"
                whileTap={{ scale: 0.99 }}
                variants={{ repos: {}, survol: {} }}
                transition={{ duration: 0.6, ease: [0.22, 1, 0.36, 1] }}
              >
                {p.image ? (
                  <motion.img
                    src={p.image}
                    alt={p.title}
                    loading="lazy"
                    decoding="async"
                    variants={{ repos: { scale: 1 }, survol: { scale: 1.06 } }}
                    transition={{ duration: 0.7, ease: [0.22, 1, 0.36, 1] }}
                  />
                ) : (
                  <div
                    className="dt-project-fallback"
                    style={{
                      background: `
                        radial-gradient(120% 130% at 25% 15%, hsl(${p.hue ?? 200} 65% 55% / 0.6), transparent 55%),
                        radial-gradient(140% 140% at 80% 85%, hsl(${((p.hue ?? 200) + 60) % 360} 70% 40% / 0.5), transparent 55%),
                        #111
                      `,
                    }}
                  />
                )}
              </motion.div>
              <div className="dt-project-meta">
                <h3 className="dt-project-title">
                  {p.title}
                  {p.meta && <span className="dt-project-sub">{p.meta}</span>}
                </h3>
                <span className="dt-tag">{p.tag}</span>
              </div>
              </LienEventuel>
              {p.action && <div className="dt-project-action">{p.action}</div>}
            </div>
          ))}
        </div>
      </section>

      {apresProjets}

      {/* SERVICES */}
      <section className="dt-services" id="services">
        <div className="dt-section-head">
          <h2 className="dt-caps" data-dt-animate>
            {services.label}
          </h2>
        </div>
        <div className="dt-services-grid">
          {services.items.map((s, i) => (
            <div className="dt-service" key={i} data-dt-animate={i * 80}>
              <h3>{s.title}</h3>
              <p>{s.body}</p>
            </div>
          ))}
        </div>
      </section>

      {apresServices}

      {/* INSIGHTS */}
      <section className="dt-insights" id="insights">
        <div className="dt-section-head">
          <h2 className="dt-caps" data-dt-animate>
            {insights.label}
          </h2>
        </div>
        <ul>
          {insights.items.map((it, i) => (
            <li key={i} data-dt-animate={i * 50}>
              <LienEventuel href={it.href}>
                <span className="dt-caps">{it.date}</span>
                <h4>{it.title}</h4>
                {it.href && it.href !== '#' && <span className="dt-arrow">&rarr;</span>}
              </LienEventuel>
            </li>
          ))}
        </ul>
      </section>

      {avantPied}

      {/* FOOTER */}
      <footer className="dt-footer" id="contact">
        <div className="dt-footer-grid">
          <div>
            <h5>{footer.contactLabel}</h5>
            {footer.tagline && <p className="dt-footer-tagline">{footer.tagline}</p>}
            <div className="dt-footer-big">
              <a href={`mailto:${footer.email}`}>{footer.email}</a>
            </div>
            <div className="dt-footer-big" style={{ marginTop: 4 }}>
              <a href={`tel:${footer.phone.replace(/[^+\d]/g, '')}`}>{footer.phone}</a>
            </div>
            <address className="dt-footer-addr" style={{ marginTop: 12 }}>
              {footer.address.map((l, i) => (
                <div key={i}>{l}</div>
              ))}
            </address>
          </div>
          <div>
            <h5>Follow</h5>
            <div className="dt-footer-list">
              {footer.socials.map((s) => (
                <a key={s.label} href={s.href} target="_blank" rel="noreferrer">
                  {s.label}
                </a>
              ))}
            </div>
          </div>
          <div>
            <h5>Legal</h5>
            <div className="dt-footer-list">
              {/* Aucune de ces pages n'existe encore : on les affiche en texte,
                  pas en lien mort. Un lien qui ramene en haut de page est plus
                  desagreable que pas de lien du tout. */}
              {footer.legal.map((l) => (
                <span key={l}>{l}</span>
              ))}
            </div>
          </div>
        </div>
        <div className="dt-footer-bottom">
          <span>
            {footer.copyright ?? `© ${new Date().getFullYear()} ${brand}`}
          </span>
          <div className="dt-footer-legal">
            {footer.address.at(-1) && <span>{footer.address.at(-1)}</span>}
          </div>
        </div>
      </footer>
    </div>
  )
}
