# Contrat d'API — Sandy Beauty

**Base URL** · dev : `http://127.0.0.1:8000/api` — prod : `https://<api.domaine>/api`
**Format** : JSON uniquement · **Auth** : jeton Bearer (Sanctum)
**Marché** : Guinée Équatoriale · **Langues** : espagnol (principale), français
**Autorité** : ce fichier. Toute modification passe par une PR validée par @Mikado04 et @Cephas-67.

## Langues

Le catalogue est bilingue : **espagnol principal**, français secondaire.

**La forme du contrat ne change pas.** `name`, `description`, `positioning`, `specs`…
gardent le type qu'ils avaient : c'est le serveur qui choisit la langue. Le front n'a
rien à réécrire, il ajoute seulement un paramètre.

| Choix de la langue | Priorité |
|---|---|
| `?lang=es` ou `?lang=fr` | 1 — l'emporte sur tout |
| En-tête `Accept-Language` | 2 |
| Défaut | 3 — **espagnol** |

Une valeur inconnue (`?lang=en`) n'est **pas** une erreur : elle retombe sur l'espagnol.
Renvoyer 422 casserait la navigation pour une faute de frappe.

Chaque réponse porte `Content-Language` et `Vary: Accept-Language`. Changer de langue
côté front implique de **recharger** les données — c'est le prix de la simplicité du
contrat, négligeable pour un catalogue de 37 produits.

⚠️ **Repli automatique.** Aucun produit n'a encore de traduction espagnole. Tant que
c'est le cas, l'API sert le **français** à la place — servir une fiche sans nom serait
pire. Le repli joue dans les deux sens et disparaîtra à mesure que les traductions
arrivent. Une traduction faite uniquement d'espaces est traitée comme absente.

Champs traduits : `name`, `positioning`, `description` (produits) · `variant_name`,
`formulation`, `specs` (déclinaisons) · `name` (catégories) · `name`, `positioning`,
`packaging`, `price_positioning` (collections) · `alt` (images) · `tagline`,
`copyright` (société). `format` ne l'est pas — « 50 ml » ne dépend pas de la langue.

**La recherche `?q=` couvre les deux langues** quelle que soit celle demandée : tant que
les traductions sont incomplètes, un mot français doit trouver la fiche même en espagnol.

**Une commande fige le libellé dans la langue où elle a été passée.** Une cliente ayant
commandé en espagnol relit sa commande en espagnol, même si la fiche est ensuite
consultée en français.

## Conventions

- Toute réponse de collection est enveloppée dans `data`, avec `meta` pour la pagination.
- Les prix ont **trois composantes** :
  `{ "min": 12000, "max": 15000, "current": 12000, "currency": "FCFA" }`.
  - `min` / `max` : **fourchette d'affichage** du catalogue. Si `min === max`, afficher une
    valeur unique.
  - `current` : **prix unitaire de vente**, le seul qui part au panier. `null` signifie
    « pas vendable en ligne » — ne jamais se rabattre sur `min`.
  Le FCFA s'affiche **sans décimales**, séparateur de milliers par espace : `12 000 FCFA`.
- `orderable` (booléen) dit si l'article peut être mis au panier : prix de vente présent
  **et** disponible. **S'y fier plutôt que de recalculer la règle** — une logique dupliquée
  côté front finirait par diverger, et un bouton s'activerait sur un article que l'API refuse.
- Les **quantités de stock ne sont pas publiques**. `stock_quantity` n'apparaît que pour un
  jeton administrateur ; publier son inventaire renseignerait la concurrence.
- Les dates sont en ISO 8601 UTC (`2026-07-31T14:22:05Z`).
- Tri par défaut : `sort_order` croissant, puis `name`.
- Les images sont toujours des **URL absolues**, directement utilisables dans `src`.
  Le stockage (serveur ou CDN) est un détail d'implémentation, invisible du front :
  il peut changer sans aucun impact sur ce contrat.
- `image` (singulier) = visuel principal, `null` si absent. `images` (pluriel,
  fiche produit uniquement) = tous les visuels, le `is_primary` en premier.
- ⚠️ Voir **État réel des données** ci-dessous : plusieurs champs du contrat sont
  actuellement `null` pour la quasi-totalité du catalogue.

## État réel des données

Audit du 6 août 2026 sur la base `sandy_beauty` (lecture seule). **À lire avant de
concevoir les écrans** : ces états ne sont pas des cas limites, c'est la majorité.

| Champ | Rempli | Ce que le front doit prévoir |
|---|---|---|
| `positioning` `format` `pao_months` | **37 / 37** | rien à prévoir |
| `category` `collection` | **37 / 37** | rien à prévoir |
| `price.min` / `price.max` | ⚠️ **5 / 37** | fourchette à `null` pour 32 produits — prévoir un état « prix sur demande » ou masquer le bloc |
| fourchette des variantes | ⚠️ **0 / 158** | aucune variante n'a de fourchette ; ne pas espérer la dériver |
| **`price.current`** | 🚫 **0 / 37** et **0 / 158** | **prix de vente jamais renseigné : `orderable` vaut `false` partout, aucun article n'est commandable.** Le parcours d'achat est fonctionnel mais n'a rien à vendre tant que les tarifs ne sont pas saisis. |
| `description` | ⚠️ **0 / 37** | toujours `null` — ne pas réserver d'espace vide sur la fiche |
| `image` / `images[]` | ⚠️ **0** | `image` vaut `null`, `images[]` est vide : placeholder obligatoire |
| `slug` | ✅ **37 / 37** | généré le 6 août — voir ci-dessous |

Les prix et les descriptions sont un **manque de contenu**, pas un défaut technique :
ils devront être saisis.

Les `slug` ont été **générés le 6 août 2026** (`php artisan catalog:backfill-slugs`,
option `--dry-run` pour simuler). Les deux gammes portant les **mêmes noms de produits**
(14 doublons), les homonymes sont suffixés par leur gamme —
`gel-facial-bella-ecuatoguineana` et `gel-facial-sandy-natur` — pour qu'aucune des deux
ne rafle le slug court par simple effet d'ordre d'insertion.

## Monter la base en local

Le catalogue réel est versionné dans `db/catalog-data.json` : un instantané portable de
208 lignes, **rejouable sur SQLite comme sur MySQL**.

```bash
cd Backend
composer install
cp .env.example .env                 # déjà réglé sur SQLite
php artisan key:generate
touch database/database.sqlite       # ou New-Item sous PowerShell
php artisan migrate --seed           # 2 collections · 10 catégories · 37 produits · 158 variantes
php artisan storage:link             # sinon les images renvoient 404
php artisan serve                    # http://127.0.0.1:8000
```

Côté front : `VITE_API_URL=http://127.0.0.1:8000/api`. Le CORS autorise toutes les
origines en développement.

⚠️ **Utiliser `127.0.0.1`, pas `localhost`.** Sous Windows, `localhost` se résout
d'abord en IPv6 (`::1`) alors que `php artisan serve` n'écoute qu'en IPv4 : on obtient
un « connexion impossible » alors que le serveur tourne parfaitement.

Un banc d'essai complet des 33 routes est fourni dans **`docs/api.http`** (extension
VS Code « REST Client ») : connexions, catalogue, administration, commandes et cas
d'erreur, avec récupération automatique des jetons.

**Aucun serveur MySQL n'est nécessaire** pour développer ni pour lancer les tests : un
fichier SQLite suffit. C'est le moyen le plus rapide de disposer des vraies données.

### Comptes semés en local

| Compte | Mot de passe | Rôle |
|---|---|---|
| `admin@sandybeauty.local` | `password` | admin — les 20 routes d'écriture |
| `test@example.com` | `password` | client — commandes |

### ⚠️ Rendre un article commandable en local

Aucun produit n'a de prix de vente, donc `orderable` vaut `false` partout et le parcours
d'achat n'a rien à vendre. Pour l'exercer, se connecter en admin et poser un prix :

```
PUT /api/admin/products/1   { "price": 15000, "stock_quantity": 10 }
PUT /api/admin/variants/1   { "price": 18000, "stock_quantity": 4 }
```

Le produit devient alors `orderable` côté public et le panier fonctionne. Ces valeurs sont
locales : elles ne concernent pas les données réelles.

Après saisie de contenu en base, régénérer l'instantané avec `php artisan catalog:export`
et le commiter. L'instantané ne contient **jamais** de comptes utilisateurs.

`db/catalog-data.sql` est conservé à titre d'archive mais n'est plus lu : c'était un dump
MySQL, injouable sur SQLite.

⚠️ **Une différence entre moteurs** : le filtre `?q=` s'appuie sur `LIKE`. La collation
MySQL `utf8mb4_general_ci` ignore les accents, donc `?q=serum` trouve « Sérum ». SQLite
ne replie pas les accents et ne renvoie rien. La production tournant sur MySQL, le
comportement de référence est l'insensibilité aux accents — mais un test de recherche
lancé sur SQLite ne le reproduira pas.

Ce qui est **conforme** sur les données réelles : pagination (37 produits, 2 pages),
`categories_count` et `products_count` exacts, somme des `products_count` = 37,
devise `FCFA` partout, `in_stock` toujours booléen, filtres `collection` / `category` /
`q` fonctionnels, `per_page=200` refusé en 422, et les `specs` des 158 variantes sont
**toutes** des dictionnaires clé → chaîne (17 clés distinctes, `benefice_cle` et
`type_peau` les plus fréquentes).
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

### GET /products/{id ou slug}

Accepte **l'identifiant ou le slug** : `/products/12` et
`/products/gel-facial-sandy-natur` renvoient exactement le même objet. Une valeur
numérique est traitée comme un id, tout le reste comme un slug. Les routes
d'administration acceptent les deux formes également.

Contenu identique à un élément de la liste, plus `images` et `variants` :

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

## Panier et commandes

**Le panier vit côté front.** Aucune table de panier côté serveur : la sélection reste en
`localStorage`, et seul le passage de commande est une opération serveur. Pas de panier
invité à nettoyer, pas de ligne abandonnée en base.

**Aucun montant envoyé par le client n'est cru.** La requête ne porte que des identifiants
et des quantités ; prix unitaires, totaux de ligne et total général sont relus en base et
recalculés. Envoyer un `unit_price` ou un `total` est sans effet.

| Méthode | Route | Protégée | Effet |
|---|---|---|---|
| POST | `/orders` | compte | passe commande → **201** |
| GET | `/orders` | compte | ses propres commandes, paginées, la plus récente en tête |
| GET | `/orders/{id}` | compte | une commande — **404** si elle est à quelqu'un d'autre |
| GET | `/admin/orders` | admin | toutes · filtres `status`, `q`, `per_page` |
| GET | `/admin/orders/{id}` | admin | une commande |
| PUT | `/admin/orders/{id}` | admin | change **le statut, et rien d'autre** |

Commander **exige un compte**. Le paiement n'est pas intégré : une commande naît en
`pending`, à confirmer hors ligne (WhatsApp, téléphone).

### POST /orders

```json
{
  "items": [
    { "product_id": 12, "product_variant_id": 41, "quantity": 2 },
    { "product_id": 15, "quantity": 1 }
  ],
  "customer_phone": "+229 01 02 03 04",
  "delivery_address": "Rue 12, Cotonou",
  "customer_name": "…",
  "customer_email": "…",
  "notes": "…"
}
```

- `customer_phone` et `delivery_address` sont **obligatoires** : ils ne figurent pas sur le
  compte et la livraison en dépend. `customer_name` et `customer_email` sont repris du
  compte s'ils sont omis.
- `product_variant_id` est **obligatoire dès que le produit a des déclinaisons** — c'est le
  cas des 37 produits du catalogue. Sinon 422.
- `quantity` entre 1 et 99 · au plus 50 lignes.
- Deux lignes du même article sont **fusionnées** avant contrôle du stock, puis ne forment
  qu'une seule ligne dans la commande.

Refus possibles, tous en `422` avec le message dans `errors.items.{n}.quantity` :
article sans prix de vente, article en rupture, quantité supérieure au stock suivi.
**Aucun stock n'est décrémenté si la commande échoue** — tout ou rien.

### Forme d'une commande

```json
{ "data": {
  "id": 1, "reference": "SB-2026-000001",
  "status": "pending", "status_label": "En attente de confirmation", "is_final": false,
  "total": 24000, "currency": "FCFA",
  "customer": { "name": "…", "phone": "…", "email": "…" },
  "delivery_address": "…", "notes": null,
  "items": [ { "id": 1, "product_name": "Sérum Éclat", "product_code": "BEF-003",
               "variant_name": "Peau sèche", "unit_price": 12000, "quantity": 2,
               "line_total": 24000, "product_id": 12, "variant_id": 41,
               "still_in_catalogue": true } ],
  "items_count": 1,
  "placed_at": "2026-08-06T09:12:44Z", "confirmed_at": null, "cancelled_at": null } }
```

Chaque ligne porte un **instantané** : `product_name`, `product_code`, `variant_name` et
`unit_price` sont ceux du moment de la commande. Un produit renommé, réétiqueté, dont le
prix change ou qui est retiré du catalogue **ne réécrit pas** une commande passée.
`still_in_catalogue` dit si un lien vers la fiche produit est encore possible.

`status_label` est fourni par le serveur : ne pas maintenir de table de traduction côté
front, elle divergerait.

### Cycle de vie

```
pending ──► confirmed ──► shipped ──► delivered
   │            │
   └────────────┴──► cancelled
```

À sens unique, sauf l'annulation. Une commande `delivered` ou `cancelled` **n'évolue plus**
(`is_final: true`) : un retour en arrière rendrait l'historique incompréhensible et
fausserait la reprise de stock. Une transition interdite renvoie `422`. Réappliquer le
statut courant renvoie `200` sans rien changer — un double clic n'est pas une erreur.

Annuler **rend le stock** aux références qui le suivent. Un stock non suivi
(`stock_quantity` à `null`) n'est jamais crédité, et un article retiré du catalogue non plus.

## Administration (écriture)

Toutes ces routes exigent `Authorization: Bearer <token>` **et** `role = admin`.
Sans jeton → 401. Avec un jeton de rôle `client` → 403.

| Méthode | Route | Effet |
|---|---|---|
| POST | `/admin/products` | crée un produit → **201** |
| PUT | `/admin/products/{id}` | modification partielle → 200 |
| DELETE | `/admin/products/{id}` | supprime le produit **et ses variantes** → 204 |
| POST | `/admin/categories` | → 201 |
| PUT | `/admin/categories/{id}` | → 200 |
| DELETE | `/admin/categories/{id}` | → 204 · **refusé en 422 si la catégorie contient des produits** |
| POST | `/admin/collections` | → 201 |
| PUT | `/admin/collections/{id}` | → 200 |
| DELETE | `/admin/collections/{id}` | → 204 · **refusé en 422 si la collection contient des catégories** |
| POST | `/admin/products/{id}/variants` | ajoute une variante → 201 |
| PUT | `/admin/variants/{id}` | → 200 |
| DELETE | `/admin/variants/{id}` | → 204 |
| POST | `/admin/products/{id}/images` | **multipart**, champ `image` → 201 |
| PUT | `/admin/images/{id}` | métadonnées seulement → 200 |
| DELETE | `/admin/images/{id}` | → 204, le fichier est retiré du disque |
| PUT | `/admin/company-info` | → **200 toujours**, y compris au premier enregistrement |

Les `204` sont renvoyés **sans corps de réponse**.

### Envoi d'images

Seule route en `multipart/form-data` — tout le reste est en JSON.

```
POST /admin/products/12/images
Content-Type: multipart/form-data

image=<fichier>  ·  alt="Sérum sur fond clair"  ·  is_primary=true
sort_order=0     ·  product_variant_id=41
```

- Formats acceptés : `jpg` `jpeg` `png` `webp` · **4 Mo maximum**.
- Aucun redimensionnement côté serveur : **envoyer des fichiers déjà optimisés**.
- Les objets image exposent désormais un **`id`**, nécessaire pour les cibler
  ensuite. `path` n'est jamais exposé : le stockage reste invisible du front.
- **Le fichier ne se remplace pas.** Un `PUT` contenant `image` est refusé en 422 ;
  pour changer un visuel, supprimer puis renvoyer.
- `product_variant_id` doit désigner une variante **du même produit**, sinon 422.
- **Un seul visuel principal par produit.** Marquer une image `is_primary` retire
  automatiquement le drapeau des autres.
- La **première** image d'un produit devient principale d'office. Supprimer la
  principale promeut la suivante par `sort_order`.
- Supprimer un produit supprime ses images **et leurs fichiers**.

### Conventions d'écriture

- Une création ou une modification renvoie **exactement le même objet que la lecture
  publique**, enveloppé dans `data`. Un `POST /admin/products` répond avec la même forme
  qu'un `GET /products/{id}` — mêmes clés, mêmes valeurs.
- `PUT` est **partiel** : seuls les champs envoyés sont modifiés, les autres sont intacts.
- Le `slug` est déduit du `name` **à la création uniquement**. Un renommage ne change
  jamais le slug, pour ne pas casser les URLs déjà en circulation. Pour le modifier,
  l'envoyer explicitement.
- Si le slug déduit est déjà pris (deux produits de même nom), la réponse est un 422 sur
  le champ `slug` — même s'il n'a pas été envoyé. Envoyer alors un slug explicite.
- `role`, `products_count` et `categories_count` ne sont **jamais** écrivables : envoyés,
  ils sont ignorés sans erreur. Les décomptes sont toujours calculés.
- **Traductions** : les champs espagnols s'écrivent avec le suffixe `_es`
  (`name_es`, `description_es`, `specs_es`…). Seule la version française est obligatoire
  à la création. Un jeton administrateur reçoit en plus un bloc **`translations`** portant
  les **valeurs brutes des deux langues, sans repli** — indispensable pour un formulaire
  d'édition : alimenté par les champs traduits, il afficherait le français là où
  l'espagnol manque et l'enregistrerait comme traduction espagnole au premier envoi.
- Aucune suppression n'efface un parent non vide en cascade silencieuse.

### Champs acceptés

| Ressource | Champs |
|---|---|
| `products` | `category_id`\* `code`\* `name`\* `slug` `format` `pao_months` (0→120) `price_min` `price_max` **`price`** `price_currency` `positioning` `description` `in_stock` **`stock_quantity`** `sort_order` |
| `categories` | `collection_id`\* `name`\* `slug` `icon` (10 car.) `sort_order` |
| `collections` | `name`\* `slug` `positioning` `packaging` `price_positioning` `sort_order` |
| `variants` | `variant_name`\* `variant_code` `formulation` `specs` `price_min` `price_max` **`price`** `in_stock` **`stock_quantity`** `sort_order` |
| `images` | `image`\* (fichier, création uniquement) `alt` `is_primary` `sort_order` `product_variant_id` |
| `company-info` | `name`\* `tagline` `phone_1` `phone_2` `email` `website` `address` `copyright` |

(\*) obligatoire à la création, optionnel en modification.

- `price_max` doit être ≥ `price_min` **quand les deux sont fournis** ; un prix plancher
  seul est accepté.
- `specs` est un dictionnaire clé → **chaîne**. Une valeur imbriquée est refusée en 422.
- Une variante n'a pas de devise propre : elle hérite du `price_currency` de son produit.
- **`price`** est le prix unitaire de vente, distinct de la fourchette `price_min` /
  `price_max`. Sans lui, l'article n'est pas commandable. Le `price` d'une déclinaison prime
  sur celui de son produit ; laissé à `null`, elle se vend au tarif du produit.
- **`stock_quantity`** à `null` signifie « stock non suivi » : seul `in_stock` décide alors.
  Renseigné, il est décrémenté à la commande et recrédité à l'annulation.
- `company-info` est un **singleton** : ni création ni suppression. Le premier `PUT` crée
  la ligne si la base est vierge, et `name` n'est obligatoire que dans ce cas.

## Erreurs

| Code | Corps |
|---|---|
| 401 | `{ "message": "Unauthenticated." }` |
| 403 | `{ "message": "This action is unauthorized." }` |
| 404 | `{ "message": "Not found." }` |
| 422 | `{ "message": "…", "errors": { "email": ["…"] } }` |
| 429 | `{ "message": "Too Many Attempts." }` |

### Limitation de débit

| Portée | Plafond | Compté par |
|---|---|---|
| Catalogue public (toutes les routes `GET`) | **120 / min** | adresse IP |
| Écritures `/admin/*` | **60 / min** | **compte** administrateur |
| `POST /auth/register` · `/auth/login` · `/auth/reset-password` | 6 / min | adresse IP |
| `POST /auth/forgot-password` | 3 / min | adresse IP |

Le plafond du catalogue est **partagé** entre toutes ses routes : marteler
`/collections` entame le quota de `/products`. Réglable via `RATE_LIMIT_CATALOGUE` et
`RATE_LIMIT_ADMIN` (voir `config/api.php`).

Les écritures sont comptées par compte et non par IP, pour que deux administrateurs
derrière la même sortie internet ne se pénalisent pas mutuellement.

Chaque réponse porte `X-RateLimit-Limit` et `X-RateLimit-Remaining`. Un dépassement
renvoie `429` avec en plus `Retry-After` (secondes) et `X-RateLimit-Reset` (horodatage) :
s'en servir plutôt que de deviner un délai.

## Points ouverts

- [x] **Images produit** — forme figée : URL absolues, `image` en liste et `images[]`
      en fiche. Stockage tranché : **disque local `storage/app/public`**, servi via le
      lien symbolique `public/storage`. Choix réversible sans toucher au contrat —
      `ProductImage::getUrlAttribute()` renvoie tel quel tout `path` commençant par
      `http`, donc un passage au CDN se fera par réécriture des `path` en base.
      ⚠️ **Deux points de déploiement** : `php artisan storage:link` doit être relancé
      à chaque déploiement (`public/storage` est dans `.gitignore`), et `APP_URL` doit
      valoir le vrai domaine — c'est cette variable qui construit **toutes** les URL
      d'images. Mal réglée, chaque visuel pointera vers localhost.
- [x] **Stock** — `in_stock` booléen sur `products` et `product_variants`.
- [x] **Description** — champ `description` ajouté, distinct de `positioning`
      (qui reste un texte de positionnement interne).
- [x] **Rôles** — `role` (`admin` / `client`) en base, avec `client` par défaut.
- [x] **Panier / commandes** — dans le périmètre v1. Panier côté front, commandes côté
      serveur (`orders`, `order_items`), instantané des prix, cycle de statuts, reprise de
      stock à l'annulation. Voir la section « Panier et commandes ».
- [ ] **Paiement** — non intégré, volontairement : il faut d'abord choisir un prestataire
      (Mobile Money, Kkiapay, FedaPay…) et obtenir des identifiants. Une commande naît en
      `pending` et se confirme hors ligne, ce qui correspond au fonctionnement actuel.
- [ ] **⚠️ Prix de vente à saisir** — bloquant pour la vente : `price` est renseigné sur
      **0 produit et 0 déclinaison**. Aucun article n'est donc commandable aujourd'hui, quelle
      que soit la qualité du code. C'est la seule chose qui manque pour ouvrir la boutique.
- [ ] **Commande invitée** — non implémentée : commander exige un compte. À rouvrir si le
      taux d'abandon à l'inscription le justifie.
- [x] **Application des droits admin** — middleware `admin`
      (`App\Http\Middleware\EnsureUserIsAdmin`), branché sur les 13 routes d'écriture.
- [x] **Upload d'images** — `POST /admin/products/{id}/images` en multipart, plus
      modification des métadonnées et suppression (fichier compris).
- [ ] **Optimisation des images** — aucun redimensionnement ni conversion WebP côté
      serveur, volontairement : `gd` est disponible mais pas `imagick`, et redimensionner
      sur un mutualisé est un risque mémoire. À rouvrir si l'administration envoie des
      fichiers trop lourds.

## Progression

| Endpoint | Backend | Testé | Utilisé par le front |
|---|---|---|---|
| GET /collections | ✅ | ✅ | ⬜ |
| GET /categories | ✅ | ✅ | ⬜ |
| GET /products | ✅ | ✅ | ⬜ |
| GET /products/{id} | ✅ | ✅ | ⬜ |
| GET /company-info | ✅ | ✅ | ⬜ |
| POST /auth/* | ✅ | ✅ | ⬜ |
| /admin/products | ✅ | ✅ | ⬜ |
| /admin/categories | ✅ | ✅ | ⬜ |
| /admin/collections | ✅ | ✅ | ⬜ |
| /admin/products/{id}/variants · /admin/variants/{id} | ✅ | ✅ | ⬜ |
| PUT /admin/company-info | ✅ | ✅ | ⬜ |
| /admin/products/{id}/images · /admin/images/{id} | ✅ | ✅ | ⬜ |
| POST /orders · GET /orders · GET /orders/{id} | ✅ | ✅ | ⬜ |
| /admin/orders · PUT /admin/orders/{id} | ✅ | ✅ | ⬜ |

Suite de tests : `php artisan test` — 201 tests sur SQLite en mémoire, ~11 s.
Elle couvre notamment un invariant structurel : **aucune route d'écriture ne peut être
exposée hors du groupe `admin`** sans faire échouer `AdminAccessTest`.

`POST /auth/register` → **201** (et non 200) · même corps que login
`GET /auth/me` → `{ "data": { … } }` — enveloppé, contrairement à login/register
 qui renvoient `{ "token": …, "user": { … } }` à plat

