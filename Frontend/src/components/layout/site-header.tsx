import { useState } from 'react'
import { AnimatePresence, motion, useMotionValueEvent, useScroll } from 'framer-motion'
import { Link } from 'react-router-dom'
import Logo from './logo'
import { usePanier } from '@/contexts/carrito-contexte'
import { useAuth } from '@/contexts/auth-contexte'
import { NAVIGATION, PANIER_LABEL } from '@/content/home.es'
import './site-header.css'

/**
 * Barre de navigation du site.
 *
 * ---------------------------------------------------------------------------
 * Le probleme qu'elle resout
 * ---------------------------------------------------------------------------
 * Le template d'origine posait une barre TRANSPARENTE en `position: fixed`,
 * avec `mix-blend-mode: multiply` pour rester lisible sur le fond clair. Ca
 * marche exactement tant que rien ne passe dessous. Des que le hero defile,
 * les grandes lettres du titre et les cartes du tapis passent DERRIERE les
 * liens : deux textes se superposent, et aucun des deux ne se lit.
 *
 * La correction n'est pas d'opacifier la barre en permanence, ce qui poserait
 * un bandeau mort en haut du hero des le chargement. Elle est de la laisser
 * transparente tant qu'on est en haut, puis de poser un voile floute des que
 * le contenu commence a passer dessous.
 *
 * ---------------------------------------------------------------------------
 * Pourquoi framer-motion et pas GSAP
 * ---------------------------------------------------------------------------
 * L'apparence de la barre depend d'un ETAT React (`compacte`), pas d'une
 * position de scroll continue. C'est le terrain de framer-motion, conformement
 * a la repartition posee dans CLAUDE.md. GSAP ne touche rien ici.
 *
 * `useScroll` lit le scroll natif, que Lenis pilote reellement : les deux
 * restent d'accord sans qu'on ait a les synchroniser a la main.
 */

/**
 * Seuil de bascule, en pixels.
 *
 * 24 et non 0 : a 0, le moindre rebond elastique du trackpad ferait clignoter
 * la barre entre ses deux etats a chaque frame. Le seuil cree une zone morte.
 */
const SEUIL = 24

export default function SiteHeader() {
  const { scrollY } = useScroll()
  const { nombreArticles } = usePanier()
  const { etat: etatAuth, utilisateur, deconnexion } = useAuth()
  const [compacte, setCompacte] = useState(false)
  const [menuOuvert, setMenuOuvert] = useState(false)

  useMotionValueEvent(scrollY, 'change', (y) => {
    const doitEtreCompacte = y > SEUIL
    // On ne reecrit l'etat que s'il change vraiment : sans ce test, chaque
    // frame de scroll declencherait un rendu React de toute la barre.
    setCompacte((actuel) => (actuel === doitEtreCompacte ? actuel : doitEtreCompacte))
  })

  return (
    <motion.header
      className={`sb-header ${compacte ? 'is-compacte' : ''}`}
      initial={false}
      animate={compacte ? 'compacte' : 'repos'}
      variants={{
        repos: { backgroundColor: 'rgba(245, 241, 235, 0)' },
        compacte: { backgroundColor: 'rgba(245, 241, 235, 0.72)' },
      }}
      transition={{ duration: 0.35, ease: [0.22, 1, 0.36, 1] }}
    >
      <div className="sb-header-inner">
        {/* Deux variantes rendues, une seule visible : c'est la CSS qui tranche
            selon la largeur. Un choix en JavaScript imposerait de lire la
            taille de la fenetre au premier rendu, donc d'afficher le mauvais
            logo une frame avant de le remplacer. */}
        <Link to="/" className="sb-header-marque" aria-label="Sandy Beauty, inicio">
          <span className="sb-logo-large">
            <Logo hauteur={compacte ? 68 : 80} variante="lockup" />
          </span>
          <span className="sb-logo-etroit">
            <Logo hauteur={compacte ? 56 : 64} variante="badge" />
          </span>
        </Link>

        <nav className="sb-header-nav" aria-label="Principal">
          <Link to="/tienda" className="sb-lien">
            Tienda
          </Link>
          {/* Les ancres ne fonctionnent que sur l'accueil : ailleurs, elles
              doivent d'abord y ramener. `/#talents` fait les deux. */}
          {NAVIGATION.filter((l) => l.libelle !== 'Tienda').map((lien) => (
            <a key={lien.ancre} href={`/${lien.ancre}`} className="sb-lien">
              {lien.libelle}
            </a>
          ))}
        </nav>

        <div className="sb-header-actions">
          {etatAuth === 'connecte' ? (
            <>
              <Link to="/pedidos" className="sb-lien sb-header-compte">
                {/* Prenom seulement : un nom complet fait deborder la barre
                    des qu'il depasse une quinzaine de caracteres. */}
                {utilisateur?.name.split(' ')[0]}
              </Link>
              <button type="button" className="sb-lien sb-header-compte" onClick={deconnexion}>
                Salir
              </button>
            </>
          ) : (
            etatAuth === 'anonyme' && (
              <Link to="/entrar" className="sb-lien sb-header-compte">
                Entrar
              </Link>
            )
          )}
          <Link to="/carrito" className="sb-lien sb-header-panier">
            {PANIER_LABEL}
            {/* Le compteur n'apparait que s'il y a quelque chose : un "(0)"
                permanent est du bruit. */}
            {nombreArticles > 0 && <span className="sb-pastille">{nombreArticles}</span>}
          </Link>
          <button
            type="button"
            className="sb-burger"
            aria-expanded={menuOuvert}
            aria-controls="menu-mobile"
            onClick={() => setMenuOuvert((ouvert) => !ouvert)}
          >
            <span className="sb-visuellement-cache">
              {menuOuvert ? 'Cerrar el menu' : 'Abrir el menu'}
            </span>
            <svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true">
              {menuOuvert ? (
                <path d="M4 4l12 12M16 4L4 16" stroke="currentColor" strokeWidth="1.5" />
              ) : (
                <path d="M3 6h14M3 13h14" stroke="currentColor" strokeWidth="1.5" />
              )}
            </svg>
          </button>
        </div>
      </div>

      {/* Le menu mobile est monte et demonte par un etat React : sans
          AnimatePresence, sa fermeture serait instantanee, React retirant le
          noeud avant qu'aucune transition ait pu jouer. */}
      <AnimatePresence>
        {menuOuvert && (
          <motion.nav
            id="menu-mobile"
            className="sb-menu-mobile"
            aria-label="Principal, movil"
            initial={{ opacity: 0, height: 0 }}
            animate={{ opacity: 1, height: 'auto' }}
            exit={{ opacity: 0, height: 0 }}
            transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
          >
            {NAVIGATION.filter((l) => l.libelle !== 'Tienda').map((lien) => (
              <a
                key={lien.ancre}
                href={`/${lien.ancre}`}
                className="sb-lien"
                onClick={() => setMenuOuvert(false)}
              >
                {lien.libelle}
              </a>
            ))}
            <Link to="/tienda" className="sb-lien" onClick={() => setMenuOuvert(false)}>
              Tienda
            </Link>
            <Link to="/carrito" className="sb-lien" onClick={() => setMenuOuvert(false)}>
              {PANIER_LABEL}
              {nombreArticles > 0 && <span className="sb-pastille">{nombreArticles}</span>}
            </Link>
            {etatAuth === 'connecte' ? (
              <Link to="/pedidos" className="sb-lien" onClick={() => setMenuOuvert(false)}>
                Mis pedidos
              </Link>
            ) : (
              <Link to="/entrar" className="sb-lien" onClick={() => setMenuOuvert(false)}>
                Entrar
              </Link>
            )}
          </motion.nav>
        )}
      </AnimatePresence>
    </motion.header>
  )
}
