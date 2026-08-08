import { lazy, Suspense } from 'react'
import { BrowserRouter, Link, Route, Routes } from 'react-router-dom'
import { FournisseurPanier } from '@/contexts/carrito'
import { FournisseurAuth } from '@/contexts/auth'
import RetourEnHaut from '@/components/layout/retour-en-haut'
import PageAccueil from '@/pages/home'

/**
 * Racine du routage.
 *
 * L'accueil est charge d'emblee : c'est la page d'entree, la differer
 * ajouterait un aller-retour reseau devant le LCP. Tout le reste est en
 * `lazy` : la cible reseau (Guinee Equatoriale, 3G/4G instables) ne pardonne
 * pas les kilo-octets telecharges pour rien.
 *
 * Ordre des fournisseurs : l'authentification enveloppe le panier, parce que
 * le passage de commande a besoin des deux et que l'identite conditionne
 * l'acces, pas l'inverse.
 */

const PageTienda = lazy(() => import('@/pages/tienda'))
const PageProducto = lazy(() => import('@/pages/producto'))
const PageCarrito = lazy(() => import('@/pages/carrito'))
const PagePago = lazy(() => import('@/pages/pago'))
const PagePagoRetorno = lazy(() => import('@/pages/pago-retorno'))
const PageEntrar = lazy(() => import('@/pages/entrar'))
const PageRegistro = lazy(() => import('@/pages/registro'))
const PagePedidos = lazy(() => import('@/pages/pedidos'))
const PagePedido = lazy(() => import('@/pages/pedido'))

/**
 * Ecran d'attente pendant le chargement d'un morceau differe.
 * Volontairement muet : sur une connexion correcte il n'apparait pas, et un
 * texte qui clignote une demi-seconde est plus genant que du vide.
 */
function Attente() {
  return <div style={{ minHeight: '100svh', background: 'var(--color-creme)' }} />
}

/**
 * Route de repli.
 *
 * Sans elle, une URL inconnue ne fait correspondre AUCUNE route et React rend
 * une page entierement blanche : ni erreur, ni message, ni moyen de repartir.
 */
function PageIntrouvable() {
  return (
    <main
      style={{
        minHeight: '100svh',
        display: 'grid',
        placeItems: 'center',
        padding: 24,
        textAlign: 'center',
        background: 'var(--color-creme)',
        color: 'var(--color-emeraude)',
      }}
    >
      <div>
        <p style={{ fontFamily: 'var(--font-display)', fontSize: 34, margin: '0 0 12px' }}>
          Esta pagina no existe
        </p>
        <p style={{ margin: '0 0 28px', opacity: 0.7 }}>
          Puede que la hayamos movido, o que todavia no este lista.
        </p>
        <Link
          to="/"
          style={{
            display: 'inline-block',
            padding: '13px 24px',
            borderRadius: 999,
            background: 'var(--color-or)',
            color: 'var(--color-sur-or)',
            textDecoration: 'none',
            fontWeight: 600,
            letterSpacing: '0.08em',
            textTransform: 'uppercase',
            fontSize: 13,
          }}
        >
          Volver al inicio
        </Link>
      </div>
    </main>
  )
}

export default function App() {
  return (
    <BrowserRouter>
      {/* Doit vivre SOUS le routeur pour lire la route courante, et AU-DESSUS
          des pages pour agir avant qu'elles ne peignent. */}
      <RetourEnHaut />
      <FournisseurAuth>
        <FournisseurPanier>
          <Suspense fallback={<Attente />}>
            <Routes>
              <Route path="/" element={<PageAccueil />} />

              {/* Catalogue */}
              <Route path="/tienda" element={<PageTienda />} />
              {/* La route accepte l'identifiant OU le slug : le contrat traite
                  une valeur numerique comme un id et tout le reste comme un
                  slug. On passe donc le parametre tel quel. */}
              <Route path="/producto/:slug" element={<PageProducto />} />

              {/* Parcours d'achat */}
              <Route path="/carrito" element={<PageCarrito />} />
              <Route path="/pago" element={<PagePago />} />

              {/* Retours de l'agregateur de paiement.
                  Les deux pointent sur le meme ecran : c'est le SERVEUR qui dit
                  si le paiement a abouti, pas l'URL sur laquelle la cliente
                  atterrit. Un parcours "annule" peut tres bien correspondre a un
                  paiement finalement encaisse, et l'inverse aussi. */}
              <Route path="/pago/retorno" element={<PagePagoRetorno />} />
              <Route path="/pago/cancelado" element={<PagePagoRetorno />} />

              {/* Compte */}
              <Route path="/entrar" element={<PageEntrar />} />
              <Route path="/registro" element={<PageRegistro />} />
              <Route path="/pedidos" element={<PagePedidos />} />
              <Route path="/pedidos/:id" element={<PagePedido />} />

              <Route path="*" element={<PageIntrouvable />} />
            </Routes>
          </Suspense>
        </FournisseurPanier>
      </FournisseurAuth>
    </BrowserRouter>
  )
}
