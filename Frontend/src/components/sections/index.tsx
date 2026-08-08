import { Link } from 'react-router-dom'
import {
  BOLETIN,
  CABINA,
  CERTIFICACIONES,
  ENTREGA,
  FAMILIAS,
  FUNDADORA,
  PROCESO,
} from '@/content/secciones.es'
import './sections.css'

/**
 * Sections ajoutees a la page d'accueil, au-dela du template.
 *
 * Elles sont toutes STATIQUES : aucune n'anime quoi que ce soit au scroll.
 * C'est volontaire. Le hero et son tapis roulant portent deja tout le
 * mouvement de la page ; empiler des reveals sur les huit sections suivantes
 * transformerait la lecture en attente permanente. Le seul mouvement ajoute
 * ici est le bandeau de certifications, une keyframe CSS qu'aucun etat ne
 * pilote.
 */

/* ------------------------------------------------------------------ */

export function Certificaciones() {
  // La piste est dupliquee : c'est ce qui rend la boucle invisible, la CSS
  // translatant de -50% exactement. Ne pas retirer le second exemplaire.
  const piste = [...CERTIFICACIONES, ...CERTIFICACIONES]

  return (
    <section className="sb-certifs" aria-label="Certificaciones">
      <div className="sb-certifs-piste">
        {piste.map((certif, i) => (
          <div
            className="sb-certif"
            key={`${certif.sigle}-${i}`}
            // Le second exemplaire est un doublon visuel : le cacher aux
            // lecteurs d'ecran evite d'enoncer la liste deux fois.
            aria-hidden={i >= CERTIFICACIONES.length}
          >
            <span className="sb-certif-sigle">{certif.sigle}</span>
            <span className="sb-certif-libelle">{certif.libelle}</span>
          </div>
        ))}
      </div>
    </section>
  )
}

/* ------------------------------------------------------------------ */

export function Familias() {
  const gammes = ['Bella Ecuatoguineana', 'Sandy Natur'] as const

  return (
    <section className="sb-section" id="familias">
      <div className="sb-section-tete">
        <h2 className="sb-etiquette">Familias</h2>
        <span className="sb-etiquette">37 productos · 158 variantes</span>
      </div>

      {gammes.map((gamme) => {
        const familles = FAMILIAS.filter((f) => f.gamme === gamme)
        const total = familles.reduce((somme, f) => somme + f.produits, 0)

        return (
          <div className="sb-familias-gamme" key={gamme}>
            <h3 className="sb-familias-nom">{gamme}</h3>
            <p className="sb-familias-note">
              {familles.length} familias · {total} productos
            </p>
            <div className="sb-familias-grille">
              {familles.map((famille) => (
                <Link
                  className="sb-familia"
                  key={famille.slug}
                  // Le lien pointe deja vers la future route de la boutique :
                  // le jour ou elle existe, rien a rechercher dans le code.
                  to={`/tienda?categoria=${famille.slug}`}
                >
                  <span className="sb-familia-tete">
                    <span className="sb-familia-nom">{famille.nom}</span>
                    <span className="sb-familia-compte">
                      {famille.produits} {famille.produits > 1 ? 'productos' : 'producto'}
                    </span>
                  </span>
                  <span className="sb-familia-exemple">{famille.exemple}</span>
                </Link>
              ))}
            </div>
          </div>
        )
      })}
    </section>
  )
}

/* ------------------------------------------------------------------ */

export function Proceso() {
  return (
    <section className="sb-section -sombre" id="proceso">
      <div className="sb-section-tete">
        <h2 className="sb-etiquette">El proceso</h2>
      </div>
      <h3 className="sb-titre">{PROCESO.titre}</h3>
      <p className="sb-chapeau">{PROCESO.chapeau}</p>

      <ol className="sb-proceso-liste">
        {PROCESO.etapes.map((etape) => (
          <li className="sb-etape" key={etape.numero}>
            <span className="sb-etape-numero">{etape.numero}</span>
            <h4 className="sb-etape-titre">{etape.titre}</h4>
            <p className="sb-etape-corps">{etape.corps}</p>
          </li>
        ))}
      </ol>
    </section>
  )
}

/* ------------------------------------------------------------------ */

export function Fundadora() {
  const initiales = FUNDADORA.nom
    .split(' ')
    .slice(0, 2)
    .map((mot) => mot[0])
    .join('')

  return (
    <section className="sb-section" id="fundadora">
      <div className="sb-section-tete">
        <h2 className="sb-etiquette">{FUNDADORA.intitule}</h2>
      </div>

      <div className="sb-fundadora">
        <div className="sb-fundadora-portrait">
          {FUNDADORA.portrait ? (
            <img src={FUNDADORA.portrait} alt={FUNDADORA.nom} loading="lazy" decoding="async" />
          ) : (
            /* aria-hidden : les initiales sont un repli graphique, pas une
               information. Le nom est juste en dessous, en toutes lettres. */
            <span className="sb-fundadora-initiales" aria-hidden="true">
              {initiales}
            </span>
          )}
        </div>

        <div>
          <blockquote className="sb-fundadora-citation">« {FUNDADORA.citation} »</blockquote>
          <div className="sb-fundadora-corps">
            {FUNDADORA.corps.map((paragraphe, i) => (
              <p key={i}>{paragraphe}</p>
            ))}
          </div>
          <div className="sb-fundadora-signature">
            <p className="sb-fundadora-nom">{FUNDADORA.nom}</p>
            <p className="sb-fundadora-role">{FUNDADORA.role}</p>
          </div>
        </div>
      </div>
    </section>
  )
}

/* ------------------------------------------------------------------ */

export function Cabina() {
  return (
    <section className="sb-section -sombre" id="cabina">
      <div className="sb-section-tete">
        <h2 className="sb-etiquette">Servicio</h2>
      </div>
      <h3 className="sb-titre">{CABINA.intitule}</h3>
      <p className="sb-chapeau">{CABINA.chapeau}</p>

      <div className="sb-rituales">
        {CABINA.rituels.map((rituel) => (
          <article className="sb-ritual" key={rituel.nom}>
            <div className="sb-ritual-tete">
              <h4 className="sb-ritual-nom">{rituel.nom}</h4>
              <span className="sb-ritual-duree">{rituel.duree}</span>
            </div>
            <p className="sb-ritual-corps">{rituel.corps}</p>
          </article>
        ))}
      </div>

      <div className="sb-cabina-pied">
        <a
          className="sb-bouton"
          href={CABINA.ctaLien}
          target="_blank"
          rel="noreferrer noopener"
        >
          {CABINA.ctaLibelle}
        </a>
        <span className="sb-cabina-horaires">{CABINA.horaires}</span>
      </div>
    </section>
  )
}

/* ------------------------------------------------------------------ */

export function EntregaPago() {
  return (
    <section className="sb-section" id="entrega">
      <div className="sb-section-tete">
        <h2 className="sb-etiquette">{ENTREGA.intitule}</h2>
      </div>

      <div className="sb-entrega">
        <div>
          <ul className="sb-entrega-liste">
            {ENTREGA.livraisons.map((livraison) => (
              <li key={livraison.zone}>
                <span className="sb-entrega-zone">{livraison.zone}</span>
                <span className="sb-entrega-tarif">{livraison.tarif}</span>
                <span className="sb-entrega-delai">{livraison.delai}</span>
              </li>
            ))}
          </ul>
        </div>

        <div>
          <h3 className="sb-etiquette">Medios de pago</h3>
          <ul className="sb-moyens">
            {ENTREGA.moyens.map((moyen) => (
              <li className="sb-moyen" key={moyen}>
                {moyen}
              </li>
            ))}
          </ul>
          <p className="sb-note">{ENTREGA.mentionPaiement}</p>
        </div>
      </div>
    </section>
  )
}

/* ------------------------------------------------------------------ */

export function Boletin() {
  return (
    <section className="sb-section -sombre" id="boletin">
      <div className="sb-boletin">
        <div>
          <h2 className="sb-titre">{BOLETIN.intitule}</h2>
          <p className="sb-chapeau">{BOLETIN.corps}</p>
        </div>

        {/* Le formulaire est INERTE : aucune route de l'API ne recoit
            d'inscription. Plutot que de simuler un envoi, on le desactive et
            on le dit. Un champ qui avale une adresse sans rien en faire est
            pire que pas de champ du tout. */}
        <form
          className="sb-boletin-form"
          onSubmit={(evenement) => evenement.preventDefault()}
          aria-describedby="boletin-mention"
        >
          <label className="sb-visuellement-cache" htmlFor="boletin-email">
            {BOLETIN.champLibelle}
          </label>
          <input
            className="sb-champ"
            id="boletin-email"
            type="email"
            name="email"
            placeholder={BOLETIN.champLibelle}
            autoComplete="email"
            disabled
          />
          <button className="sb-bouton" type="submit" disabled>
            {BOLETIN.bouton}
          </button>
          <p className="sb-mention" id="boletin-mention">
            {BOLETIN.mentionInactive}
          </p>
        </form>
      </div>
    </section>
  )
}
