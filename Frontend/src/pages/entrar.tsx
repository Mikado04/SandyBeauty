import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import Logo from '@/components/layout/logo'
import { useAuth } from '@/contexts/auth-contexte'
import { ErreurApi } from '@/lib/api'
import '@/components/sections/sections.css'
import './auth.css'

/**
 * Connexion.
 *
 * ---------------------------------------------------------------------------
 * Le retour a la page d'origine
 * ---------------------------------------------------------------------------
 * Commander exige un compte. Une visiteuse qui remplit son panier et clique
 * sur "Pagar" est renvoyee ici. Si on la ramenait ensuite a l'accueil, elle
 * devrait refaire tout le parcours : le panier survit, mais l'elan non.
 *
 * L'ecran qui redirige transmet donc sa provenance dans `location.state`, et
 * on y revient apres la connexion.
 */
export default function PageEntrar() {
  const { etat, connexion } = useAuth()
  const naviguer = useNavigate()
  const emplacement = useLocation()

  const [email, setEmail] = useState('')
  const [motDePasse, setMotDePasse] = useState('')
  const [enCours, setEnCours] = useState(false)
  const [erreur, setErreur] = useState<string | null>(null)
  const [erreursChamps, setErreursChamps] = useState<Record<string, string[]>>({})

  const provenance = (emplacement.state as { provenance?: string } | null)?.provenance ?? '/'

  // Deja connectee : on ne l'oblige pas a se reconnecter. `replace` pour que le
  // bouton Retour ne la ramene pas sur un formulaire devenu inutile.
  if (etat === 'connecte') return <Navigate to={provenance} replace />

  async function soumettre(evenement: React.FormEvent) {
    evenement.preventDefault()
    setEnCours(true)
    setErreur(null)
    setErreursChamps({})
    try {
      await connexion(email, motDePasse)
      naviguer(provenance, { replace: true })
    } catch (cause) {
      if (cause instanceof ErreurApi) {
        if (cause.statut === 429) {
          // Le contrat plafonne la connexion a 6 tentatives par minute. On
          // affiche le delai REEL renvoye par le serveur plutot que d'en
          // inventer un : se tromper ferait se refaire jeter.
          const attente = cause.attendreSecondes ?? 60
          setErreur(`Demasiados intentos. Vuelve a probar en ${attente} segundos.`)
        } else if (cause.statut === 422 || cause.statut === 401) {
          setErreursChamps(cause.erreurs)
          setErreur('Correo o contrasena incorrectos.')
        } else {
          setErreur(cause.premierMessage)
        }
      } else {
        setErreur('No se pudo conectar.')
      }
    } finally {
      setEnCours(false)
    }
  }

  return (
    <div className="sb-auth">
      <div className="sb-auth-colonne">
        <Link className="sb-auth-retour" to="/">
          <span aria-hidden="true">&larr;</span> Volver a la tienda
        </Link>

        <div className="sb-auth-boite">
          <Link to="/" className="sb-auth-marque" aria-label="Sandy Beauty, inicio">
            <Logo hauteur={56} variante="lockup" />
          </Link>

          <h1 className="sb-auth-titre">Entrar</h1>
          <p className="sb-auth-bascule">
            No tienes cuenta ? <Link to="/registro">Crear una cuenta</Link>
          </p>

          <form onSubmit={soumettre} noValidate>
            <label className="sb-label" htmlFor="email">
              Correo electronico
            </label>
            <input
              id="email"
              className="sb-champ"
              type="email"
              autoComplete="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              aria-invalid={Boolean(erreursChamps.email)}
            />

            <label className="sb-label" htmlFor="password">
              Contrasena
            </label>
            <input
              id="password"
              className="sb-champ"
              type="password"
              autoComplete="current-password"
              required
              value={motDePasse}
              onChange={(e) => setMotDePasse(e.target.value)}
              aria-invalid={Boolean(erreursChamps.password)}
            />

            {erreur && (
              <p className="sb-erreur" role="alert" style={{ marginTop: 16 }}>
                {erreur}
              </p>
            )}

            <button className="sb-bouton" type="submit" disabled={enCours}>
              {enCours ? 'Entrando...' : 'Entrar'}
            </button>
          </form>
        </div>
      </div>

      <aside className="sb-auth-panneau">
        <h2>De la hoja a tu piel, sin intermediarios</h2>
        <p>
          Tu cuenta guarda tus pedidos y tus datos de entrega. Los precios y las
          existencias se confirman siempre en el servidor.
        </p>
        <div className="sb-auth-badges">
          <span className="sb-auth-badge">ISO 22716</span>
          <span className="sb-auth-badge">ISO 16128</span>
          <span className="sb-auth-badge">Entrega 24 h en Malabo</span>
          <span className="sb-auth-badge">Registro OAPI</span>
        </div>
      </aside>
    </div>
  )
}
