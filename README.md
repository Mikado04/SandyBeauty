# Sandy Beauty

Monorepo : API **Laravel 12** + front **React / Vite**.

## Structure

| Dossier | Contenu | Responsable |
|---|---|---|
| `Backend/` | API REST Laravel 12 (PHP 8.2) | @Mikado04 |
| `Frontend/` | SPA React + TypeScript (Vite) | @Cephas-67 |
| `db/` | Données de catalogue (`catalog-data.sql`) | @Mikado04 |
| `docs/api-contract.md` | **Contrat d'API — source de vérité** | les deux |

## Prérequis

PHP 8.2+ · Composer 2 · Node 22+ · MySQL 8 ou MariaDB 10.4+

## Installation — Backend

```bash
cd Backend
composer install
cp .env.example .env
php artisan key:generate
```

Créer la base, puis renseigner `DB_*` dans `.env` :

```sql
CREATE DATABASE sandy_beauty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan migrate --seed     # schéma + 37 produits, 158 variantes
php artisan serve              # http://localhost:8000
```

Comptes créés par le seed : `admin@sandybeauty.local` (admin) et
`test@example.com` (client). Mot de passe : `password`.

## Installation — Frontend

```bash
cd Frontend
npm install
npm run dev                    # http://localhost:5173
```

> ⚠️ `Frontend/` est le **template Vite par défaut, non configuré** : ni Tailwind,
> ni proxy `/api`. À mettre en place par le responsable du front. Pour éviter les
> problèmes de CORS en développement, ajouter dans `vite.config.ts` :
> `server.proxy = { '/api': { target: 'http://localhost:8000', changeOrigin: true } }`

## Travailler à deux

```
main   ← production, protégée, PR obligatoire
dev    ← intégration, branche par défaut
       ← feat/back-*  |  feat/front-*   (branches courtes)
```

1. Personne ne modifie le dossier de l'autre. Un besoin côté API → une issue.
2. Toute modification de `docs/api-contract.md` requiert l'accord des deux.
3. `git pull` sur `dev` avant chaque nouvelle branche.

## Déploiement

Front : Vercel · Back : o2switch (racine web sur `Backend/public`)
Auth : jetons Bearer (Sanctum) — front et back sur des domaines distincts.

## En attente de décision

- [ ] **Images produit** : la table `product_images` existe mais est vide. Stockage à définir avant que le front puisse maquetter les fiches.
- [ ] Panier / commandes dans la v1 ?
- [x] Colonne `role` sur `users` (admin / client) — fait.

