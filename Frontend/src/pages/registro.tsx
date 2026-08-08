import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import Logo from '@/components/layout/logo'
import { useAuth } from '@/contexts/auth-contexte'
import { ErreurApi } from '@/lib/api'
import '@/components/sections/sections.css'
import './auth.css'

/**
 * Creation de compte.
 *
 * `POST /auth/register` repond **201** et non 200, et renvoie le meme corps
 * que la connexion : `{ token, user }` a plat. Le compte est donc utilisable
 * immediatement, sans second appel.
 *
 * Le role est toujours `client` : il n'est jamais ecrivable depuis le front,
 * le contrat l'ignore s'il est envoye.
 */
export default function PageRegistro() {
  const { etat, inscription } = useAuth()
  const naviguer = useNavigate()
  const emplacement = useLocation()

  const [nom, setNom] = useState('')
  const [email, setEmail] = useState('')
  const [motDePasse, setMotDePasse] = useState('')
  const [enCours, setEnCours] = useState(false)
  const [erreur, setErreur] = useState<string | null>(null)
  const [erreursChamps, setErreursChamps] = useState<Record<string, string[]>>({})

  const provenance = (emplacement.state as { provenance?: string } | null)?.provenance ?? '/'

  if (etat === 'connecte') return <Navigate to={provenance} replace />

  async function soumettre(evenement: React.FormEvent) {
    evenement.preventDefault()
    setEnCours(true)
    setErreur(null)
    setErreursChamps({})
    try {
      await inscription(nom, email, motDePasse)
      naviguer(provenance, { replace: true })
    } catch (cause) {
      if (cause instanceof ErreurApi) {
        if (cause.statut === 429) {
          const attente = cause.attendreSecondes ?? 60
          setErreur(`Demasiados intentos. Vuelve a probar en ${attente} segundos.`)
        } else if (cause.statut === 422) {
          // Le serveur dit QUEL champ pose probleme. Afficher un message
          // global obligerait la visiteuse a chercher elle-meme, alors que
          // l'information est deja la.
          setErreursChamps(cause.erreurs)
          setErreur(cause.premierMessage)
        } else {
          setErreur(cause.premierMessage)
        }
      } else {
        setErreur('No se pudo crear la cuenta.')
      }
    } finally {
      setEnCours(false)
    }
  }

  const messageChamp = (champ: string) => erreursChamps[champ]?.[0]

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

          <h1 className="sb-auth-titre">Crear una cuenta</h1>
          <p className="sb-auth-bascule">
            Ya tienes una ? <Link to="/entrar">Entrar</Link>
          </p>

          <form onSubmit={soumettre} noValidate>
            <label className="sb-label" htmlFor="name">
              Nombre completo
            </label>
            <input
              id="name"
              className="sb-champ"
              type="text"
              autoComplete="name"
              required
              value={nom}
              onChange={(e) => setNom(e.target.value)}
              aria-invalid={Boolean(messageChamp('name'))}
            />
            {messageChamp('name') && <p className="sb-erreur">{messageChamp('name')}</p>}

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
              aria-invalid={Boolean(messageChamp('email'))}
            />
            {messageChamp('email') && <p className="sb-erreur">{messageChamp('email')}</p>}

            <label className="sb-label" htmlFor="password">
              Contrasena
            </label>
            <input
              id="password"
              className="sb-champ"
              type="password"
              autoComplete="new-password"
              required
              minLength={8}
              value={motDePasse}
              onChange={(e) => setMotDePasse(e.target.value)}
              aria-invalid={Boolean(messageChamp('password'))}
              aria-describedby="aide-password"
            />
            <p className="sb-mention" id="aide-password">
              Ocho caracteres como minimo.
            </p>
            {messageChamp('password') && (
              <p className="sb-erreur">{messageChamp('password')}</p>
            )}

            {erreur && !Object.keys(erreursChamps).length && (
              <p className="sb-erreur" role="alert" style={{ marginTop: 16 }}>
                {erreur}
              </p>
            )}

            <button className="sb-bouton" type="submit" disabled={enCours}>
              {enCours ? 'Creando...' : 'Crear la cuenta'}
            </button>
          </form>
        </div>
      </div>

      <aside className="sb-auth-panneau">
        <h2>Biocosmetica certificada, hecha en Malabo</h2>
        <p>
          Treinta y siete productos, ciento cincuenta y ocho formulaciones. Todo se
          transforma en la isla, del cultivo al frasco.
        </p>
        <div className="sb-auth-badges">
          <span className="sb-auth-badge">Bella Ecuatoguineana</span>
          <span className="sb-auth-badge">Sandy Natur</span>
          <span className="sb-auth-badge">Cabina Malabo</span>
        </div>
      </aside>
    </div>
  )
}
