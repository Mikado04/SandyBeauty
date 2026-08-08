import { appelApi } from './api'
import type {
  Categorie,
  Collection,
  InfosSociete,
  Pagination,
  Produit,
  ProduitDetaille,
} from '@/types/catalogue'
import type { Commande, DemandeCommande } from '@/types/pedido'

/**
 * Acces au catalogue.
 *
 * ---------------------------------------------------------------------------
 * Pourquoi il y a un cache ici, et pourquoi il est indispensable
 * ---------------------------------------------------------------------------
 * Le contrat plafonne le catalogue public a **120 requetes par minute, par IP,
 * et ce quota est PARTAGE entre toutes ses routes** : marteler `/collections`
 * entame celui de `/products`.
 *
 * Sans cache, chaque montage de composant refetche. Une visiteuse qui navigue
 * entre la boutique et trois fiches produit epuiserait son quota en une
 * minute, et se retrouverait devant un 429 sur un site qu'elle n'a fait que
 * consulter normalement.
 *
 * Le cache est volontairement basique : une Map en memoire, videe au
 * rechargement de la page. Pas de duree de vie, pas d'invalidation fine. Pour
 * un catalogue de 37 produits qui bouge une fois par mois, tout le reste
 * serait de la complexite gratuite.
 */

const cache = new Map<string, unknown>()

/** Vide le cache. A appeler apres une ecriture d'administration. */
export function viderCacheCatalogue() {
  cache.clear()
}

async function enCache<T>(cle: string, charger: () => Promise<T>): Promise<T> {
  const memorise = cache.get(cle)
  if (memorise !== undefined) return memorise as T
  const valeur = await charger()
  cache.set(cle, valeur)
  return valeur
}

/**
 * Construit une chaine de requete en ignorant les valeurs vides.
 *
 * `?category=&page=1` n'est pas equivalent a `?page=1` : le premier envoie un
 * filtre vide que le serveur doit interpreter, et fabrique surtout une CLE DE
 * CACHE differente pour un resultat identique.
 */
function requete(parametres: Record<string, string | number | undefined>): string {
  const utiles = Object.entries(parametres).filter(
    ([, v]) => v !== undefined && v !== '' && v !== null,
  )
  if (!utiles.length) return ''
  return '?' + utiles.map(([c, v]) => `${c}=${encodeURIComponent(String(v))}`).join('&')
}

/* ------------------------------------------------------------------ */
/* Lecture publique                                                    */
/* ------------------------------------------------------------------ */

export function lireCollections() {
  return enCache('collections', () =>
    appelApi<{ data: Collection[] }>('/collections').then((r) => r.data),
  )
}

export function lireCategories(collection?: string) {
  const q = requete({ collection })
  return enCache(`categories${q}`, () =>
    appelApi<{ data: Categorie[] }>(`/categories${q}`).then((r) => r.data),
  )
}

export type FiltresProduits = {
  collection?: string
  category?: string
  q?: string
  page?: number
  /** 24 par defaut, 100 au maximum. 200 est refuse en 422. */
  per_page?: number
}

export function lireProduits(filtres: FiltresProduits = {}) {
  const q = requete({ ...filtres })
  return enCache(`products${q}`, () =>
    appelApi<{ data: Produit[]; meta: Pagination }>(`/products${q}`),
  )
}

/** Accepte l'identifiant OU le slug : le contrat traite les deux. */
export function lireProduit(identifiant: string) {
  return enCache(`product:${identifiant}`, () =>
    appelApi<{ data: ProduitDetaille }>(
      `/products/${encodeURIComponent(identifiant)}`,
    ).then((r) => r.data),
  )
}

export function lireInfosSociete() {
  return enCache('company-info', () =>
    appelApi<{ data: InfosSociete }>('/company-info').then((r) => r.data),
  )
}

/* ------------------------------------------------------------------ */
/* Commandes, protegees par un compte                                  */
/* ------------------------------------------------------------------ */

/**
 * Passe commande.
 *
 * N'envoie que des identifiants et des quantites. Aucun montant : prix
 * unitaires, totaux de ligne et total general sont relus en base par le
 * serveur. Envoyer un `unit_price` serait sans effet, et le croire serait une
 * faille.
 *
 * Volontairement HORS cache : une commande n'est jamais idempotente.
 */
export function passerCommande(demande: DemandeCommande) {
  return appelApi<{ data: Commande }>('/orders', {
    methode: 'POST',
    corps: demande,
  }).then((r) => r.data)
}

/** Les commandes du compte courant, la plus recente en tete. */
export function lireMesCommandes(page = 1) {
  return appelApi<{ data: Commande[]; meta: Pagination }>(`/orders${requete({ page })}`)
}

/** 404 si la commande appartient a quelqu'un d'autre : c'est voulu. */
export function lireCommande(id: number | string) {
  return appelApi<{ data: Commande }>(`/orders/${id}`).then((r) => r.data)
}
