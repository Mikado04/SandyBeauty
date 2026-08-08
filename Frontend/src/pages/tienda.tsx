import { useSearchParams } from 'react-router-dom'
import SiteHeader from '@/components/layout/site-header'
import CarteProduit from '@/components/catalogue/carte-produit'
import { useRecurso } from '@/hooks/use-recurso'
import { lireCategories, lireCollections, lireProduits } from '@/lib/catalogo'
import '@/components/sections/sections.css'
import './pago.css'
import './tienda.css'

/**
 * Boutique.
 *
 * ---------------------------------------------------------------------------
 * Pourquoi les filtres vivent dans l'URL et pas dans un `useState`
 * ---------------------------------------------------------------------------
 * Trois consequences concretes, toutes gagnees gratuitement :
 *   - la selection survit au rechargement et au bouton Retour ;
 *   - une recherche filtree se partage par simple copie de l'URL ;
 *   - aucun etat a synchroniser entre le formulaire et la requete, donc aucune
 *     occasion de les voir diverger.
 *
 * ---------------------------------------------------------------------------
 * Ce que le contrat impose ici
 * ---------------------------------------------------------------------------
 *   - `per_page` vaut 24 par defaut et 100 au maximum. 200 est refuse en 422.
 *   - `?q=` couvre les DEUX langues, quelle que soit celle demandee : tant que
 *     les traductions sont incompletes, un mot francais doit trouver la fiche
 *     meme en espagnol.
 *   - Le quota de 120 requetes par minute est PARTAGE entre toutes les routes
 *     du catalogue. D'ou le cache dans `lib/catalogo.ts` : sans lui, changer
 *     trois fois de filtre coute trois requetes de plus a chaque aller-retour.
 */
export default function PageTienda() {
  const [parametres, setParametres] = useSearchParams()

  const collection = parametres.get('coleccion') ?? undefined
  const categorie = parametres.get('categoria') ?? undefined
  const recherche = parametres.get('q') ?? ''
  const page = Number(parametres.get('page') ?? 1)

  const collections = useRecurso(() => lireCollections(), [])
  const categories = useRecurso(() => lireCategories(collection), [collection])
  const produits = useRecurso(
    () => lireProduits({ collection, category: categorie, q: recherche || undefined, page }),
    [collection, categorie, recherche, page],
  )

  /**
   * Ecrit un filtre dans l'URL.
   *
   * Toute modification de filtre REMET LA PAGINATION A 1. Sans ca, passer de
   * "tout le catalogue, page 2" a une categorie de six produits laisserait
   * `page=2` et afficherait une liste vide, alors que la categorie n'est pas
   * vide du tout.
   */
  function changerFiltre(cle: string, valeur: string | undefined) {
    const suivants = new URLSearchParams(parametres)
    if (valeur) suivants.set(cle, valeur)
    else suivants.delete(cle)
    if (cle !== 'page') suivants.delete('page')
    // Changer de collection invalide la categorie choisie : elle appartenait
    // a l'autre gamme et ne renverrait plus rien.
    if (cle === 'coleccion') suivants.delete('categoria')
    setParametres(suivants)
  }

  return (
    <>
      <SiteHeader />
      <main className="sb-page">
        <header className="sb-page-tete">
          <h1 className="sb-titre">La tienda</h1>
          {produits.phase === 'pret' && (
            <p className="sb-chapeau">
              {produits.donnees.meta.total} productos
              {produits.donnees.meta.last_page > 1 &&
                ` · pagina ${produits.donnees.meta.current_page} de ${produits.donnees.meta.last_page}`}
            </p>
          )}
        </header>

        {/* ---------- filtres ---------- */}
        <div className="sb-filtres">
          <form
            className="sb-recherche"
            onSubmit={(evenement) => {
              evenement.preventDefault()
              const champ = new FormData(evenement.currentTarget).get('q')
              changerFiltre('q', String(champ ?? '') || undefined)
            }}
          >
            <label className="sb-visuellement-cache" htmlFor="q">
              Buscar en el catalogo
            </label>
            <input
              id="q"
              name="q"
              className="sb-champ"
              type="search"
              placeholder="Buscar un producto o una formulacion"
              defaultValue={recherche}
              /* `key` force React a reconstruire le champ quand la recherche
                 change depuis l'exterieur (bouton Retour, lien partage) :
                 `defaultValue` seul ne se reapplique jamais apres le premier
                 rendu, et le champ garderait l'ancienne valeur. */
              key={recherche}
            />
            <button className="sb-bouton" type="submit">
              Buscar
            </button>
          </form>

          <div className="sb-jetons" role="group" aria-label="Filtrar por gama">
            <button
              type="button"
              className={`sb-jeton ${!collection ? 'is-actif' : ''}`}
              onClick={() => changerFiltre('coleccion', undefined)}
            >
              Todas las gamas
            </button>
            {collections.phase === 'pret' &&
              collections.donnees.map((c) => (
                <button
                  key={c.slug}
                  type="button"
                  className={`sb-jeton ${collection === c.slug ? 'is-actif' : ''}`}
                  onClick={() => changerFiltre('coleccion', c.slug)}
                >
                  {c.name}
                </button>
              ))}
          </div>

          {categories.phase === 'pret' && categories.donnees.length > 0 && (
            <div className="sb-jetons" role="group" aria-label="Filtrar por familia">
              <button
                type="button"
                className={`sb-jeton -fin ${!categorie ? 'is-actif' : ''}`}
                onClick={() => changerFiltre('categoria', undefined)}
              >
                Todas las familias
              </button>
              {categories.donnees.map((c) => (
                <button
                  key={c.slug}
                  type="button"
                  className={`sb-jeton -fin ${categorie === c.slug ? 'is-actif' : ''}`}
                  onClick={() => changerFiltre('categoria', c.slug)}
                >
                  {c.name}
                  <span className="sb-jeton-compte">{c.products_count}</span>
                </button>
              ))}
            </div>
          )}
        </div>

        {/* ---------- resultats ---------- */}
        {produits.phase === 'chargement' && (
          /* Squelettes plutot qu'un texte "cargando" : la grille garde sa
             hauteur, donc rien ne saute quand les cartes arrivent. */
          <div className="sb-grille">
            {Array.from({ length: 8 }, (_, i) => (
              <div className="sb-carte -squelette" key={i} aria-hidden="true" />
            ))}
            <p className="sb-visuellement-cache" role="status">
              Cargando el catalogo
            </p>
          </div>
        )}

        {produits.phase === 'erreur' && (
          <div className="sb-vide">
            <p className="sb-vide-titre">No podemos mostrar el catalogo</p>
            <p className="sb-vide-corps">
              {produits.statut === 429
                ? 'Demasiadas consultas seguidas. Espera un momento y vuelve a cargar.'
                : produits.message}
            </p>
          </div>
        )}

        {produits.phase === 'pret' && produits.donnees.data.length === 0 && (
          <div className="sb-vide">
            <p className="sb-vide-titre">Ningun producto coincide</p>
            <p className="sb-vide-corps">
              Prueba con otra formulacion, otra familia, o quita los filtros.
            </p>
            <div className="sb-vide-actions">
              <button className="sb-bouton" type="button" onClick={() => setParametres({})}>
                Quitar los filtros
              </button>
            </div>
          </div>
        )}

        {produits.phase === 'pret' && produits.donnees.data.length > 0 && (
          <>
            <div className="sb-grille">
              {produits.donnees.data.map((produit) => (
                <CarteProduit produit={produit} key={produit.id} />
              ))}
            </div>

            {produits.donnees.meta.last_page > 1 && (
              <nav className="sb-pagination" aria-label="Paginacion">
                <button
                  className="sb-bouton -fantome"
                  type="button"
                  disabled={page <= 1}
                  onClick={() => changerFiltre('page', String(page - 1))}
                >
                  Anterior
                </button>
                <span className="sb-pagination-etat">
                  {produits.donnees.meta.current_page} / {produits.donnees.meta.last_page}
                </span>
                <button
                  className="sb-bouton -fantome"
                  type="button"
                  disabled={page >= produits.donnees.meta.last_page}
                  onClick={() => changerFiltre('page', String(page + 1))}
                >
                  Siguiente
                </button>
              </nav>
            )}
          </>
        )}
      </main>
    </>
  )
}
