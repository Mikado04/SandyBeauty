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

{ "data": [ { "id": 12, "code": "SB-001", "name": "…", "format": "30 ml",
              "pao_months": 6, "positioning": "…",
              "price": { "min": 12000, "max": 15000, "currency": "FCFA" },
              "category": { "id": 3, "name": "…", "slug": "…" },
              "collection": { "id": 1, "name": "…", "slug": "…" },
              "variants_count": 4 } ],
  "meta": { "current_page": 1, "per_page": 24, "last_page": 2, "total": 37 } }

### GET /products/{id}
Identique, plus `variants` :

"variants": [ { "id": 41, "variant_code": "…", "variant_name": "…",
                "formulation": "…",
                "specs": { "type_peau": "…", "benefice_cle": "…" },
                "price": { "min": 12000, "max": 12000, "currency": "FCFA" } } ]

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

## Points ouverts (à trancher avant développement front)

- [ ] **Images produit** — aucune colonne n'existe. À décider : `image_url` sur
      `products`, ou table `product_images` (plusieurs visuels + ordre) ?
      Sans réponse, le front ne peut pas maquetter les cartes produit.
- [ ] **Stock** — absent du schéma. Prévoir un état « rupture » ou non ?
- [ ] **Description produit** — seul `positioning` existe. Suffisant, ou ajouter
      un champ `description` long ?
- [ ] **Panier / commandes** — hors périmètre de la v1 ? Si non, tables à créer.

## Progression

| Endpoint | Backend | Utilisé par le front |
|---|---|---|
| GET /collections | ⬜ | ⬜ |
| GET /categories | ⬜ | ⬜ |
| GET /products | ⬜ | ⬜ |
| GET /products/{id} | ⬜ | ⬜ |
| GET /company-info | ⬜ | ⬜ |
| POST /auth/* | ⬜ | ⬜ |
