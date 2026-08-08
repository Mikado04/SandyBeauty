/**
 * Client HTTP de l'API Sandy Beauty.
 *
 * Un seul point d'entree pour tout le front. Tout ce qui suit vient de
 * `docs/api-contract.md` et n'est pas negociable cote client.
 */

/**
 * En developpement, on passe par le proxy Vite (`/api`), ce qui evite le CORS.
 * En production, front et API sont sur des domaines distincts : l'URL complete
 * vient de l'environnement, jamais du code.
 */
export const BASE_API = import.meta.env.VITE_API_URL ?? '/api'

const CLE_JETON = 'sandybeauty.token'

export function lireJeton(): string | null {
  try {
    return localStorage.getItem(CLE_JETON)
  } catch {
    // Navigation privee ou stockage bloque : on degrade en "pas connecte"
    // plutot que de faire planter toute l'application au premier rendu.
    return null
  }
}

export function ecrireJeton(jeton: string | null) {
  try {
    if (jeton === null) localStorage.removeItem(CLE_JETON)
    else localStorage.setItem(CLE_JETON, jeton)
  } catch {
    /* stockage indisponible : la session ne survivra pas au rechargement */
  }
}

/**
 * Erreur d'API portant tout ce dont l'interface a besoin pour reagir.
 *
 * On garde `statut` ET `erreurs` : afficher un message global quand l'API a
 * indique le champ fautif oblige la cliente a chercher elle-meme ou est le
 * probleme.
 */
export class ErreurApi extends Error {
  statut: number
  /** Forme `{ email: ["..."] }` pour les 422. */
  erreurs: Record<string, string[]>
  /** Secondes a attendre, lu sur l'en-tete `Retry-After` d'un 429. */
  attendreSecondes: number | null

  constructor(
    message: string,
    statut: number,
    erreurs: Record<string, string[]> = {},
    attendreSecondes: number | null = null,
  ) {
    super(message)
    this.name = 'ErreurApi'
    this.statut = statut
    this.erreurs = erreurs
    this.attendreSecondes = attendreSecondes
  }

  /** Le premier message d'erreur de champ, sinon le message general. */
  get premierMessage(): string {
    const premier = Object.values(this.erreurs)[0]?.[0]
    return premier ?? this.message
  }
}

type Options = {
  methode?: 'GET' | 'POST' | 'PUT' | 'DELETE'
  corps?: unknown
  /** Langue demandee. Le serveur retombe sur l'espagnol si la valeur est inconnue. */
  langue?: 'es' | 'fr'
  signal?: AbortSignal
}

/**
 * Appel a l'API.
 *
 * Trois details qui evitent des bugs difficiles a diagnostiquer :
 *
 * 1. `Accept: application/json` est OBLIGATOIRE. Sans lui, Laravel renvoie une
 *    page HTML de redirection sur les 401 au lieu du JSON attendu, et le front
 *    echoue au `JSON.parse` sans jamais comprendre qu'il s'agissait d'un 401.
 * 2. Un 204 n'a PAS de corps. Tenter de le lire leve une exception.
 * 3. `Retry-After` est lu et remonte tel quel : deviner un delai apres un 429
 *    reviendrait a se refaire jeter.
 */
export async function appelApi<T>(chemin: string, options: Options = {}): Promise<T> {
  const { methode = 'GET', corps, langue, signal } = options

  const entetes: Record<string, string> = { Accept: 'application/json' }
  if (corps !== undefined) entetes['Content-Type'] = 'application/json'
  if (langue) entetes['Accept-Language'] = langue

  const jeton = lireJeton()
  if (jeton) entetes.Authorization = `Bearer ${jeton}`

  let reponse: Response
  try {
    reponse = await fetch(`${BASE_API}${chemin}`, {
      method: methode,
      headers: entetes,
      body: corps === undefined ? undefined : JSON.stringify(corps),
      signal,
    })
  } catch (cause) {
    // Coupure reseau, DNS, serveur eteint : `fetch` rejette sans reponse. On
    // le distingue d'une erreur applicative, la conduite a tenir n'est pas la
    // meme (reessayer, contre corriger un champ).
    if (cause instanceof DOMException && cause.name === 'AbortError') throw cause
    throw new ErreurApi('No se pudo contactar con el servidor.', 0)
  }

  if (reponse.status === 204) return undefined as T

  const contenu = await reponse.text()
  const donnees = contenu ? (JSON.parse(contenu) as Record<string, unknown>) : {}

  if (!reponse.ok) {
    const enTete = reponse.headers.get('Retry-After')
    throw new ErreurApi(
      typeof donnees.message === 'string' ? donnees.message : `Error ${reponse.status}`,
      reponse.status,
      (donnees.errors as Record<string, string[]>) ?? {},
      enTete ? Number(enTete) : null,
    )
  }

  return donnees as T
}
