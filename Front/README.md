# PDAD_FRONTEND

Application web développée avec Next.js pour accompagner les scientifiques dans leurs projets de cohortes et faciliter la recherche en santé publique.

## Technologies utilisées

- Next.js
- React
- Axios
- React Query
- Ant Design
- Bootstrap

## Prérequis

- Node.js >= 18
- npm

## Installation

Cloner le projet :

```bash
git clone https://github.com/<repository-url>
```

Installer les dépendances :

```bash
npm install
```

Lancer le projet :

```bash
npm run dev
```

Puis ouvrir : http://localhost:3000

Build du projet :

```bash
npm run build
```

Configuration :

- Créer un fichier .env.local à la racine du projet :

```env
NEXT_API_URL=
NEXT_API_URL_PUBLIC=
NEXT_APP_ASSETS=
NEXT_APP_URL=
NEXT_PUBLIC_MATOMO_URL=
NEXT_PUBLIC_MATOMO_SITE_ID=
NEXT_PUBLIC_TURNSTILE_KEY=
NEXT_FRONT_URL=
```

Ne pas utiliser process.env dans le fichier .env.local
Ne jamais commit le fichier `.env.local`

## Scripts

- `npm run dev` → lancer en développement
- `npm run build` → build production
- `npm run start` → lancer en production
- `npm run lint` → vérifier le code

## Structure du projet

```md
## Structure

- /app → Routes Next.js (App Router)
- /components → composants React
- /Idev → Composants réutilisables internes
- /modules → Modules métier
- /services → appels API (Axios)
- /types → Types TypeScript
- /public/styles → css
```

## Architecture

- Pattern modulaire
- Séparation UI / logique / API

## Authentification

- JWT utilisé pour sécuriser les routes
- Stockage du token dans localStorage

## Gestion des données

- Utilisation de React Query pour la gestion du cache et des appels API
- Centralisation des appels via `/services`

## API

Le frontend consomme une API backend (Symfony).

Configurer l’URL via : NEXT_API_URL

## Fonctionnalités

```md
- Gestion des cohortes (ajout, modification)
- Filtrage avancé
- Pagination
- Formulaire dynamique
```

## Particularités techniques

- Génération dynamique de formulaires via JSON
- Rendu UI dynamique
- Validation par champ
- Gestion des repeater fields
- Uploads de fichiers
- Duplication de formulaires
- Payload structuré : { reference, fieldValue, fieldType }

## Auteurs

- ImpactHealthCare


