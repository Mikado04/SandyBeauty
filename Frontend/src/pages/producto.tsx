import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import SiteHeader from '@/components/layout/site-header'
import { useRecurso } from '@/hooks/use-recurso'
import { usePanier } from '@/contexts/carrito-contexte'
import { lireProduit } from '@/lib/catalogo'
import { formaterFourchette, formaterPrixVente } from '@/lib/precio'
import type { Declinaison, ProduitDetaille } from '@/types/catalogue'
import '@/components/sections/sections.css'
import './pago.css'
import './tienda.css'

/**
 * Fiche produit.
 *
 * La route accepte l'identifiant OU le slug : le contrat traite une valeur
 * numerique comme un id et tout le reste comme un slug. On passe donc le
 * parametre d'URL tel quel, sans rien deviner.
 */
export default function PageProducto() {
  const { slug = '' } = useParams()
  const etat = useRecurso(() => lireProduit(slug), [slug])

  return (
    <>
      <SiteHeader />
      <main className="sb-page">
        {etat.phase === 'chargement' && (
          <div className="sb-fiche">
            <div className="sb-fiche-visuel" aria-hidden="true" />
            <div>
              <p className="sb-visuellement-cache" role="status">
                Cargando el producto
              </p>
            </div>
          </div>
        )}

        {etat.phase === 'erreur' && (
          <div className="sb-vide">
            <p className="sb-vide-titre">
              {etat.statut === 404 ? 'Este producto no existe' : 'No podemos mostrar el producto'}
            </p>
            <p className="sb-vide-corps">
              {etat.statut === 404
                ? 'Puede que lo hayamos retirado del catalogo.'
                : etat.message}
            </p>
            <div className="sb-vide-actions">
              <Link className="sb-bouton" to="/tienda">
                Ver la tienda
              </Link>
            </div>
          </div>
        )}

        {etat.phase === 'pret' && <Fiche produit={etat.donnees} />}
      </main>
    </>
  )
}

function Fiche({ produit }: { produit: ProduitDetaille }) {
  const { ajouter } = usePanier()
  const naviguer = useNavigate()

  /**
   * Declinaison choisie.
   *
   * On preselectionne la PREMIERE COMMANDABLE, pas la premiere tout court :
   * ouvrir une fiche sur une declinaison epuisee montre un bouton grise alors
   * que le produit est disponible dans une autre formulation. Si aucune n'est
   * commandable, on retombe sur la premiere pour que l'ecran reste coherent.
   */
  const [varianteId, setVarianteId] = useState<number | null>(() => {
    const commandable = produit.variants.find((v) => v.orderable)
    return (commandable ?? produit.variants[0])?.id ?? null
  })
  const [quantite, setQuantite] = useState(1)
  const [imageIndex, setImageIndex] = useState(0)

  const variante: Declinaison | undefined =
    produit.variants.find((v) => v.id === varianteId) ?? produit.variants[0]

  /**
   * `orderable` de la DECLINAISON quand il y en a, sinon celui du produit.
   *
   * Jamais recalcule a partir du prix et du stock : le contrat expose ce
   * booleen precisement pour que le front n'ait pas a rejouer la regle, et
   * une copie finirait par diverger.
   */
  const achetable = produit.variants.length > 0 ? Boolean(variante?.orderable) : produit.orderable

  const prixVente = variante ? formaterPrixVente(variante.price) : formaterPrixVente(produit.price)
  const fourchette = variante
    ? (formaterFourchette(variante.price) ?? formaterFourchette(produit.price))
    : formaterFourchette(produit.price)

  /* Le visuel suit la declinaison choisie quand une image lui est dediee
     (`variant_id` non nul), sinon on garde la selection manuelle. */
  const imagesPertinentes = produit.images.filter(
    (image) => image.variant_id === null || image.variant_id === varianteId,
  )
  const imageCourante = imagesPertinentes[imageIndex] ?? imagesPertinentes[0]

  function ajouterAuPanier() {
    ajouter({
      productId: produit.id,
      // Obligatoire des que le produit a des declinaisons : sans cette cle,
      // `POST /orders` refuse la ligne en 422.
      variantId: variante?.id ?? null,
      quantity: quantite,
      apercu: {
        nom: produit.name,
        variante: variante?.variant_name ?? null,
        prixUnitaire: variante?.price.current ?? produit.price.current,
        image: imageCourante?.url ?? null,
        slug: produit.slug,
      },
    })
    naviguer('/carrito')
  }

  return (
    <>
      <nav className="sb-fil" aria-label="Migas de pan">
        <Link to="/tienda">Tienda</Link>
        <span aria-hidden="true"> · </span>
        <Link to={`/tienda?coleccion=${produit.collection.slug}`}>
          {produit.collection.name}
        </Link>
        <span aria-hidden="true"> · </span>
        <span>{produit.category.name}</span>
      </nav>

      <div className="sb-fiche">
        <div>
          <div className="sb-fiche-visuel">
            {imageCourante ? (
              <img
                src={imageCourante.url}
                alt={imageCourante.alt ?? produit.name}
                decoding="async"
              />
            ) : (
              <span className="sb-carte-repli" aria-hidden="true">
                <span className="sb-carte-repli-sigle">{produit.code}</span>
              </span>
            )}
          </div>

          {imagesPertinentes.length > 1 && (
            <div className="sb-fiche-vignettes">
              {imagesPertinentes.map((image, i) => (
                <button
                  type="button"
                  key={image.id}
                  className={`sb-vignette ${i === imageIndex ? 'is-actif' : ''}`}
                  onClick={() => setImageIndex(i)}
                  aria-label={`Ver la imagen ${i + 1}`}
                >
                  <img src={image.url} alt="" loading="lazy" decoding="async" />
                </button>
              ))}
            </div>
          )}
        </div>

        <div>
          <p className="sb-fiche-gamme">{produit.collection.name}</p>
          <h1 className="sb-fiche-nom">{produit.name}</h1>
          {produit.format && <p className="sb-fiche-format">{produit.format}</p>}

          <p className="sb-fiche-prix">
            {prixVente ?? fourchette ?? (
              <span className="sb-carte-sansprix">Precio a consultar</span>
            )}
          </p>
          {!achetable && (
            <p className="sb-mention">
              {produit.in_stock
                ? 'Todavia sin precio de venta en linea. Escribenos y te lo confirmamos.'
                : 'Agotado por el momento.'}
            </p>
          )}

          {/* `description` est `null` sur les 37 produits : on n'affiche donc
              que `positioning`, et rien du tout si les deux manquent. Reserver
              un bloc vide serait pire. */}
          {(produit.description || produit.positioning) && (
            <p className="sb-fiche-positionnement">
              {produit.description ?? produit.positioning}
            </p>
          )}

          {produit.variants.length > 0 && (
            <div className="sb-variantes">
              <p className="sb-variantes-titre">
                Formulacion ({produit.variants.length})
              </p>
              {produit.variants.map((v) => (
                <button
                  type="button"
                  key={v.id}
                  className={`sb-variante ${v.id === varianteId ? 'is-actif' : ''}`}
                  onClick={() => {
                    setVarianteId(v.id)
                    setImageIndex(0)
                  }}
                  aria-pressed={v.id === varianteId}
                >
                  <span>
                    <span className="sb-variante-nom">{v.variant_name}</span>
                    {v.formulation && (
                      <span className="sb-variante-formule">{v.formulation}</span>
                    )}
                  </span>
                  <span className="sb-variante-etat">
                    {formaterPrixVente(v.price) ??
                      formaterFourchette(v.price) ??
                      (v.in_stock ? 'A consultar' : 'Agotado')}
                  </span>
                </button>
              ))}
            </div>
          )}

          {/* `specs` est un dictionnaire OUVERT : affiche tel quel, sans
              interpreter ni filtrer les cles, qui peuvent evoluer en base. */}
          {variante && Object.keys(variante.specs).length > 0 && (
            <dl className="sb-specs">
              {Object.entries(variante.specs).map(([cle, valeur]) => (
                <div key={cle}>
                  <dt>{cle.replace(/_/g, ' ')}</dt>
                  <dd>{valeur}</dd>
                </div>
              ))}
            </dl>
          )}

          <div className="sb-fiche-achat">
            <label className="sb-visuellement-cache" htmlFor="cantidad">
              Cantidad
            </label>
            <input
              id="cantidad"
              className="sb-fiche-quantite"
              type="number"
              min={1}
              max={99}
              value={quantite}
              onChange={(e) => setQuantite(Math.max(1, Math.min(99, Number(e.target.value))))}
              disabled={!achetable}
            />
            <button
              type="button"
              className="sb-bouton"
              onClick={ajouterAuPanier}
              disabled={!achetable}
              title={achetable ? undefined : 'Este articulo no se puede pedir en linea'}
            >
              {achetable ? 'Anadir al carrito' : 'No disponible en linea'}
            </button>
            <a
              className="sb-bouton -fantome"
              href={`https://wa.me/240555971269?text=${encodeURIComponent(
                `Hola, me interesa ${produit.name}${
                  variante ? ` (${variante.variant_name})` : ''
                }.`,
              )}`}
              target="_blank"
              rel="noreferrer noopener"
            >
              Preguntar por WhatsApp
            </a>
          </div>

          {produit.pao_months !== null && (
            <p className="sb-mention" style={{ marginTop: 20 }}>
              Consumir preferentemente dentro de los {produit.pao_months} meses tras la
              apertura.
            </p>
          )}
        </div>
      </div>
    </>
  )
}
