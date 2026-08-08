import HumanHomeTemplate from '@/components/templates/human-home'
import { useRecurso } from '@/hooks/use-recurso'
import { lireInfosSociete } from '@/lib/catalogo'
import SiteHeader from '@/components/layout/site-header'
import BotonComprar from '@/components/sections/boton-comprar'
import {
  Boletin,
  Cabina,
  Certificaciones,
  EntregaPago,
  Familias,
  Fundadora,
  Proceso,
} from '@/components/sections'
import {
  CASA,
  ENCART,
  FORMULAS,
  GAMAS,
  HERO,
  MARQUE,
  PIE,
  SELECCION,
  THEME_SANDY,
} from '@/content/home.es'
import './home.css'

/**
 * Page d'accueil de la vitrine.
 *
 * Le template porte le hero anime, la grille de selection, les gammes et les
 * notes. Les sections propres a Sandy Beauty (certifications, familles,
 * procede, fondatrice, cabine, livraison, infolettre) s'inserent entre elles
 * par les quatre emplacements que le template expose.
 *
 * Ordre retenu, et pourquoi :
 *   hero + formules       ce que la marque est
 *   certifications        pourquoi on peut la croire, tout de suite apres
 *   selection + achat     ce qu'elle vend
 *   familles              l'etendue du catalogue, une fois l'envie creee
 *   procede               comment c'est fait
 *   gammes                les deux registres
 *   fondatrice            qui le fait
 *   cabine                l'autre facon de l'essayer
 *   notes + livraison     l'actualite, puis le concret avant de partir
 *   infolettre + pied
 */
export default function PageAccueil() {
  /*
   * Coordonnees du pied de page.
   *
   * Elles viennent de `GET /company-info` des que l'API repond, et retombent
   * sur les valeurs figees de `home.es.ts` sinon. Ce repli n'est pas un
   * confort : sans lui, une API eteinte afficherait un pied de page sans
   * telephone ni adresse, c'est-a-dire un site sans moyen de commander.
   *
   * Le jour ou la cliente corrige son numero depuis l'administration, le site
   * suit sans redeploiement.
   */
  const societe = useRecurso(() => lireInfosSociete(), [])

  const pied =
    societe.phase === 'pret'
      ? {
          ...PIE,
          tagline: societe.donnees.tagline ?? PIE.tagline,
          email: societe.donnees.email ?? PIE.email,
          phone: societe.donnees.phone_1 ?? PIE.phone,
          // L'API sert l'adresse en une seule chaine, le template attend des
          // lignes. On coupe sur la virgule plutot que d'imposer un format a
          // la saisie : la cliente ecrit son adresse comme elle veut.
          address: societe.donnees.address
            ? societe.donnees.address.split(',').map((l) => l.trim())
            : PIE.address,
          copyright: societe.donnees.copyright ?? PIE.copyright,
        }
      : PIE

  /*
   * Chaque carte recoit son bouton d'achat, rendu ici et non dans le template :
   * il a besoin du panier et du routeur, dont le template n'a pas a dependre.
   *
   * Trois cartes sur six sont achetables aujourd'hui, celles qui portent les
   * photos reelles et un prix de test. Les trois autres restent desactivees,
   * ce qui est l'etat vrai du catalogue.
   */
  const seleccion = SELECCION.map((carte) => ({
    ...carte,
    action: <BotonComprar carte={carte} />,
  }))

  return (
    <>
      {/* La barre vit HORS du template : elle doit rester en place sur toutes
          les pages du site, pas seulement sur l'accueil. Le template recoit
          donc `nav={null}` plutot que de dessiner la sienne. */}
      <SiteHeader />

      <HumanHomeTemplate
        className="sandy-home"
        brand={MARQUE}
        theme={THEME_SANDY}
        nav={<></>}
        book={ENCART}
        hero={HERO}
        talents={{ items: FORMULAS }}
        /* Pas de `viewAllHref` : `/tienda` n'existe pas encore, donc le lien
           "voir tout" n'est pas rendu du tout plutot que de mener au vide. */
        projects={{ label: 'Seleccion', items: seleccion }}
        services={{ label: 'Nuestras gamas', items: GAMAS }}
        insights={{ label: 'La casa', items: CASA }}
        footer={pied}
        apresHero={<Certificaciones />}
        apresProjets={<Familias />}
        apresServices={
          <>
            <Proceso />
            <Fundadora />
            <Cabina />
          </>
        }
        avantPied={
          <>
            <EntregaPago />
            <Boletin />
          </>
        }
      />
    </>
  )
}
