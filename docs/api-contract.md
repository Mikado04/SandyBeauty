# Contrat d'API — Sandy Beauty

**Base URL** · dev : `http://localhost:8000/api` — prod : `https://<api.domaine>/api`
**Format** : JSON uniquement · **Auth** : jeton Bearer (Sanctum)
**Autorité** : ce fichier. Toute modification passe par une PR validée par @Mikado04 et @Cephas-67.

## Conventions

- Toute réponse de collection est enveloppée dans `data`, avec `meta` pour la pagination.
- Les prix sont des **fourchettes** : `{ "min": 12000, "max": 15000, "currency": "FCFA" }`.
  Si `min === max`, afficher une valeur unique. Le FCFA s'affiche **sans décimales**,
  séparateur de milliers par espace : `12 000 FCFA`.
- Les dates sont en ISO 8601 UTC (`2026-07-31T14:22:05Z`).
- Tri par défaut : `sort_order` croissant, puis `name`.
- Les images sont toujours des **URL absolues**, directement utilisables dans `src`.
  Le stockage (serveur ou CDN) est un détail d'implémentation, invisible du front :
  il peut changer sans aucun impact sur ce contrat.
- `image` (singulier) = visuel principal, `null` si absent. `images` (pluriel,
  fiche produit uniquement) = tous les visuels, le `is_primary` en premier.
- ⚠️ **Aucune image n'est encore en base.** `image` vaut `null` pour les 37 produits :
  prévoir un placeholder dès maintenant, c'est l'état normal pendant plusieurs semaines.
- `in_stock` est un booléen simple — pas de quantité, pas de gestion de stock.


## Authentification

Header sur toute route protégée : `Authorization: Bearer <token>`

| Méthode | Route | Protégée | Rôle |
|---|---|---|---|
| POST | `/auth/register` | non | crée un compte client, renvoie un jeton |
| POST | `/auth/login` | non | renvoie un jeton |
| POST | `/auth/logout` | oui | révoque le jeton courant |
| GET | `/auth/me` | oui | utilisateur courant |
| POST | `/auth/forgot-password` | non | envoie le lien de réinitialisation |
| POST | `/auth/reset-password` | non | `token`, `email`, `password` |

`POST /auth/login` → 200
{ "token": "1|abc…", "user": { "id": 1, "name": "…", "email": "…", "role": "client" } }

`role` vaut `client` ou `admin`. Les routes d'écriture du catalogue exigent `admin`.

## Catalogue (lecture publique)

### GET /collections
{ "data": [ { "id": 1, "name": "…", "slug": "…", "positioning": "…",
              "packaging": "…", "price_positioning": "…", "categories_count": 4 } ] }

### GET /categories?collection=<slug>
{ "data": [ { "id": 3, "collection_id": 1, "name": "…", "slug": "…",
              "icon": "🧴", "products_count": 12 } ] }

### GET /products
Query : `collection=<slug>` `category=<slug>` `q=<recherche>` `page=1` `per_page=24` (max 100)

{ "data": [ { "id": 12, "code": "SB-001", "slug": "serum-hydratant", "name": "…",
              "format": "30 ml", "pao_months": 6,
              "positioning": "…", "description": "…",
              "in_stock": true,
              "price": { "min": 12000, "max": 15000, "currency": "FCFA" },
              "image": { "url": "https://…/serum-01.webp", "alt": "…" },
              "category": { "id": 3, "name": "…", "slug": "…" },
              "collection": { "id": 1, "name": "…", "slug": "…" },
              "variants_count": 4 } ],
  "meta": { "current_page": 1, "per_page": 24, "last_page": 2, "total": 37 } }

### GET /products/{id}

Identique à un élément de la liste, plus `images` et `variants` :

"images": [ { "url": "https://…/serum-01.webp", "alt": "…",
              "is_primary": true, "variant_id": null } ]

"variants": [ { "id": 41, "variant_code": "…", "variant_name": "…",
                "formulation": "…", "in_stock": true,
                "specs": { "type_peau": "…", "benefice_cle": "…" },
                "price": { "min": 12000, "max": 12000, "currency": "FCFA" } } ]

`variant_id` non nul signifie que l'image illustre cette variante précise —
utile pour changer le visuel quand l'utilisateur sélectionne une déclinaison.

`specs` est un dictionnaire **ouvert** clé→chaîne, à afficher tel quel sous forme
de liste. Ne pas le typer strictement : les clés peuvent évoluer.

### GET /company-info
{ "data": { "name": "…", "tagline": "…", "phone_1": "…", "phone_2": "…",
            "email": "…", "website": "…", "address": "…", "copyright": "…" } }

## Erreurs

| Code | Corps |
|---|---|
| 401 | `{ "message": "Unauthenticated." }` |
| 403 | `{ "message": "This action is unauthorized." }` |
| 404 | `{ "message": "Not found." }` |
| 422 | `{ "message": "…", "errors": { "email": ["…"] } }` |
| 429 | `{ "message": "Too Many Attempts." }` |

## Points ouverts

- [x] **Images produit** — forme figée : URL absolues, `image` en liste et `images[]`
      en fiche. Table `product_images` créée (vide). Le **stockage** (o2switch
      `storage/` ou CDN) reste à décider, sans impact sur le front.
- [x] **Stock** — `in_stock` booléen sur `products` et `product_variants`.
- [x] **Description** — champ `description` ajouté, distinct de `positioning`
      (qui reste un texte de positionnement interne).
- [x] **Rôles** — `role` (`admin` / `client`) en base, avec `client` par défaut.
- [ ] **Panier / commandes** — hors périmètre v1 ? Si non, tables à créer.
- [x] **Application des droits admin** — middleware `admin`
      (`App\Http\Middleware\EnsureUserIsAdmin`), alias déclaré dans `bootstrap/app.php`.
      Aucune route ne l'utilise encore : à brancher sur les futures routes d'administration.

## Progression

| Endpoint | Backend | Utilisé par le front |
|---|---|---|
| GET /collections | ✅ | ⬜ |
| GET /categories | ✅ | ⬜ |
| GET /products | ✅ | ⬜ |
| GET /products/{id} | ✅ | ⬜ |
| GET /company-info | ✅ | ⬜ |
| POST /auth/* | ✅ | ⬜ |

`POST /auth/register` → **201** (et non 200) · même corps que login
`GET /auth/me` → `{ "data": { … } }` — enveloppé, contrairement à login/register
 qui renvoient `{ "token": …, "user": { … } }` à plat

