# PDAD_BACKEND

APIs développées avec Symfony pour accompagner les scientifiques dans la gestion de leurs projets de cohortes et des formulaires dynamiques en santé publique.

## Prérequis

PHP = 8.3.27
symfony 6.4
Composer
MySQL

## Installation

Cloner le projet :

```bash
git clone https://github.com/<repository-url>
```

Installer les dépendances :

```bash
composer install
```

Configuration

```bash
cp .env .env.local
```

Ne jamais commit le fichier `.env.local`

Génération des clés JWT

```bash
mkdir -p config/jwt
php bin/console lexik:jwt:generate-keypair
```

configuration base de données
DATABASE_URL=

```bash
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
```

Lancer le projet

```bash
Lancer le projet
symfony server:start
```

## Architecture

Le projet repose sur une architecture MVC basée sur Symfony, avec une séparation claire des responsabilités entre présentation, logique métier et infrastructure.

La couche API s’appuie sur le pattern State Provider / Processor pour gérer les traitements de lecture et d’écriture de manière découplée.

L’API repose sur le pattern State Provider / Processor :

Provider : récupération et transformation des données (GET)
Processor : gestion des opérations d’écriture (POST / PUT / DELETE)

## Sécurité

Le projet utilise :

- Authentification basée sur JWT via LexikJWTAuthenticationBundle :

Login /api/login
Token JWT généré côté serveur
Token envoyé dans Authorization: Bearer

- Gestion des profils utilisateurs(table user_profile) : l'utilisateur peut avoir plus qu'un profil
- séparation des accès par couche métier

## Fonctionnalités

- Gestion des demandes (ajout, modification, archivage)
  POST api/application/upsert

- Gestion des cohortes (ajout, modification, archivage)
- Gestion des administrateurs
- Gestion des opérateurs
- Gestion des documents
- Gestion des types de documents
- Gestion des structures de rattachements

## Particularités techniques

- Génération dynamique de formulaire de la demande via JSON avec pré-remplissage de certaines données depuis la base de données
  (emplacement /var/uploads/json/formulaire.json)

## Auteur

Impact-Healthcare
