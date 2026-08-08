# Paiement en ligne, contrat proposé par le front

**Statut : proposition.** Rien de ce qui suit n'existe côté API à ce jour.
`docs/api-contract.md` est explicite : le paiement n'est volontairement pas
intégré, le prestataire n'est pas choisi, une commande naît en `pending` et se
confirme hors ligne.

Ce document décrit **ce dont le front a besoin** pour brancher un agrégateur.
Les écrans, les états et les redirections sont **déjà écrits et déployés** : il
ne manque que les trois routes ci-dessous.

> À transformer en **issue** pour @Mikado04. `docs/api-contract.md` ne doit pas
> être modifié sans accord des deux, conformément au README.

---

## Ce qui est déjà fait côté front

| Élément | Fichier |
|---|---|
| Types du contrat | `src/types/pago.ts` |
| Client de paiement | `src/lib/pago.ts` |
| Client HTTP (jeton, 401/422/429, `Retry-After`) | `src/lib/api.ts` |
| Panier (`localStorage`) | `src/contexts/carrito.tsx` |
| Écran panier | `src/pages/carrito.tsx` · route `/carrito` |
| Écran commande et paiement | `src/pages/pago.tsx` · route `/pago` |
| Écran de retour agrégateur | `src/pages/pago-retorno.tsx` · routes `/pago/retorno` et `/pago/cancelado` |

Tant que les routes n'existent pas, `POST /payments/checkout` répond 404, le
front le traduit en `PAIEMENT_NON_BRANCHE` et propose la confirmation WhatsApp.
**Aucun paiement n'est simulé** : un faux succès ferait expédier des colis
jamais réglés.

---

## Le parcours, dans l'ordre

```
1. POST /orders                    la commande est créée AVANT le paiement
2. POST /payments/checkout         ouvre le paiement, rend une URL
3. redirection navigateur          vers l'agrégateur
4. agrégateur -> serveur           webhook, canal serveur à serveur
5. agrégateur -> navigateur        retour sur /pago/retorno?ref=...
6. GET /payments/{ref}             le front relit l'état RÉEL
```

**Pourquoi la commande d'abord.** Si le paiement échoue, la commande existe
déjà en `pending` et reste rattrapable par WhatsApp. Dans l'autre sens, un
paiement encaissé sans commande en base serait un encaissement sans trace.

---

## Routes demandées

### `POST /api/payments/checkout` — protégée (compte)

Requête :

```json
{
  "order_id": 12,
  "provider": "bange",
  "return_url": "https://sandybeautyeg.com/pago/retorno",
  "cancel_url": "https://sandybeautyeg.com/pago/cancelado"
}
```

- **Aucun montant n'est transmis, et aucun ne doit être accepté.** Le total est
  relu en base à partir de `order_id`. Un montant envoyé par le navigateur est
  un montant que la cliente peut réécrire dans ses outils de développement.
- `provider` ∈ `bange` · `muni` · `tarjeta`. À ajuster selon l'agrégateur retenu.
- `return_url` / `cancel_url` sont calculées depuis `window.location.origin`
  pour que chaque environnement reçoive ses propres retours. **À valider côté
  serveur contre une liste blanche d'origines** : une URL de retour librement
  choisie par le client est une redirection ouverte.

Réponse `201` :

```json
{ "data": {
  "payment_reference": "PAY-2026-000031",
  "provider": "bange",
  "redirect_url": "https://...",
  "expires_at": "2026-08-08T12:40:00Z"
} }
```

- `payment_reference` est **distincte** de la référence de commande : une
  commande peut porter plusieurs tentatives de paiement.
- Le front se **rend** sur `redirect_url`, il ne l'affiche pas en iframe : une
  page de paiement en iframe casse le 3-D Secure.

Refus attendus : `422` si la commande n'est pas payable (déjà réglée, annulée,
article sans prix de vente), `403` si la commande appartient à quelqu'un
d'autre, `404` si elle n'existe pas.

### `GET /api/payments/{payment_reference}` — protégée (compte)

```json
{ "data": {
  "payment_reference": "PAY-2026-000031",
  "status": "paid",
  "status_label": "Pago recibido",
  "order_id": 12,
  "order_reference": "SB-2026-000012",
  "amount": 24000,
  "currency": "FCFA",
  "paid_at": "2026-08-08T12:31:07Z"
} }
```

`status` ∈ `pending` · `processing` · `paid` · `failed` · `cancelled` · `expired`.

- `status_label` est fourni **par le serveur**, comme `status_label` des
  commandes. Le front ne maintient aucune table de traduction : elle divergerait
  au premier statut ajouté.
- `amount` est relu en base, **jamais repris de l'agrégateur**.

### `POST /api/webhooks/payments/{provider}` — publique, signée

Appelée par l'agrégateur, **serveur à serveur**. C'est la seule source de
vérité sur l'issue d'un paiement.

- Signature à vérifier (HMAC ou équivalent selon le prestataire).
- **Idempotente** : les agrégateurs rejouent leurs webhooks. Recevoir deux fois
  le même événement ne doit pas décrémenter le stock deux fois.
- C'est ici, et nulle part ailleurs, que la commande passe de `pending` à
  `confirmed`.

---

## Deux règles qui ne se négocient pas

### 1. L'URL de retour ne prouve rien

Elle transite par le navigateur de la cliente, qui peut la réécrire. Sans
précaution, n'importe qui ouvre `/pago/retorno?status=paid` et voit un écran de
confirmation.

Le front applique déjà la règle : **l'URL ne transporte que la référence**,
l'état est toujours relu via `GET /payments/{ref}`. Le serveur ne doit donc
jamais tirer de conclusion des paramètres de retour non plus.

### 2. `processing` n'est pas un échec

En mobile money, l'agrégateur rend souvent la main **avant** que l'opérateur ait
confirmé. Afficher un échec à ce moment ferait payer deux fois la cliente. Le
front réinterroge cinq fois à trois secondes d'intervalle avant de conclure, et
n'interroge plus une fois l'état définitif atteint (le quota de 120 req/min est
partagé entre toutes les routes du catalogue).

---

## Rendre les trois articles commandables en local

Trois cartes de la page d'accueil portent les photos réelles et un **prix de
test** côté front (`src/content/home.es.ts`) : leur bouton « Comprar » est actif.

Mais le front ne fait qu'**afficher** un prix ; c'est le serveur qui décide. Sans
prix en base, `POST /orders` refuse l'article en `422` « sans prix de vente »
**après** que la cliente a saisi son téléphone et son adresse. Il faut donc poser
les mêmes montants côté API avant de tester.

Se connecter en administrateur (`admin@sandybeauty.local` / `password`), puis :

```http
### Gel de Ducha Sandy Limón — 8 000 FCFA
PUT {{base}}/admin/products/29
{ "price": 8000, "stock_quantity": 20 }

PUT {{base}}/admin/variants/131
{ "price": 8000, "stock_quantity": 20 }

### Jabón Corporal Sandy Kete-Kete — 3 500 FCFA
PUT {{base}}/admin/products/34
{ "price": 3500, "stock_quantity": 20 }

PUT {{base}}/admin/variants/155
{ "price": 3500, "stock_quantity": 20 }

### Crema Facial Sandy Carotone — 12 000 FCFA
PUT {{base}}/admin/products/25
{ "price": 12000, "stock_quantity": 20 }

PUT {{base}}/admin/variants/110
{ "price": 12000, "stock_quantity": 20 }
```

Les identifiants ci-dessus ont été **vérifiés un par un** contre
`db/catalog-data.json` : chaque `variant_id` appartient bien au `product_id`
indiqué. Une déclinaison rattachée à un autre produit renvoie `422`.

| Photo | Article | Produit | Déclinaison | Prix de test |
|---|---|---|---|---|
| `gamme-1.webp` | Gel de Ducha, 250 ml | 29 · SNC-001 | 131 · Sandy Limón | 8 000 FCFA |
| `gamme-2.webp` | Jabón Corporal, 150 g | 34 · SNJ-001 | 155 · Sandy Kete-Kete | 3 500 FCFA |
| `gamme-3.webp` | Crema Facial, 50 ml | 25 · SNF-002 | 110 · Sandy Carotone | 12 000 FCFA |

Trois produits distincts et trois montants distincts, volontairement : un panier
à trois lignes éprouve le calcul du total bien mieux que trois fois le même
article.

Ces valeurs sont **locales**. Elles ne concernent pas les données réelles, et
`php artisan catalog:export` ne doit pas être lancé après les avoir posées.

---

## Variable d'environnement

```
VITE_PAIEMENT_ACTIF=true
```

Bascule l'interface du mode « paiement en cours d'intégration » au mode normal.
Laissée à `false` (ou absente) tant que les routes ne sont pas déployées.

---

## Ce qui reste à décider, et qui n'est pas de mon ressort

- **Le prestataire.** Bange Money, Muni, Kkiapay, FedaPay ou autre. Le choix
  détermine la forme exacte du webhook et des identifiants.
- **Les frais de livraison.** Ils apparaissent sur la page d'accueil (Malabo
  1 500 FCFA, Bata 5 000 FCFA) mais ne figurent dans aucune route : le total
  d'une commande ne les inclut pas aujourd'hui. À trancher avant l'ouverture.
- **Le bloquant réel.** `price` est vide sur les 37 produits et les 158
  déclinaisons : `orderable` vaut `false` partout et **aucun article n'est
  commandable**, quel que soit l'état du module de paiement. C'est la seule
  chose qui manque vraiment pour ouvrir la boutique.
