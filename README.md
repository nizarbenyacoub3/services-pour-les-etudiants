# Services pour les étudiants

Plateforme web de services destinés aux étudiants, développée en **PHP**.

## Objectif du projet

Centraliser dans une seule application les services utiles aux étudiants :
consultation des informations, demandes en ligne, suivi des traitements, etc.

> Cette section sera complétée au fur et à mesure de l'avancement du cahier des charges.

## Équipe

| Nom | Rôle | Compte GitHub |
| --- | --- | --- |
| Nizar Benyaacoub | Chef de projet | @nizarbenyacoub3 |
| ... | Développeur | ... |

## Technologies

- **Langage** : PHP 8+
- **Base de données** : MySQL / MariaDB
- **Serveur local** : Apache (XAMPP / WAMP / Laragon)
- **Versionnement** : Git + GitHub

## Prérequis

- PHP >= 8.1
- MySQL / MariaDB
- Un serveur web local (Apache) ou `php -S localhost:8000`

## Installation

```bash
# 1. Cloner le dépôt
git clone https://github.com/nizarbenyacoub3/services-pour-les-etudiants.git
cd services-pour-les-etudiants

# 2. Copier le fichier de configuration
cp .env.example .env
# puis renseigner les identifiants de la base de données

# 3. Créer la base de données (script SQL à venir)

# 4. Lancer le serveur de développement
php -S localhost:8000
```

## Structure du projet

```
.
├── README.md
├── .gitignore
├── .env.example
├── index.php
└── docs/            # Documentation du projet (à venir)
```

## Organisation du travail (Git)

- La branche `main` contient la version stable.
- Chaque fonctionnalité se développe dans une branche dédiée :
  `feature/nom-fonctionnalite`, `fix/nom-du-bug`, `docs/...`.
- Toute modification passe par une **Pull Request** relue par un autre membre.
- Messages de commit clairs : `feat: ajout de l'authentification`,
  `fix: correction du formulaire d'inscription`, `docs: mise à jour du README`.

## Règles

- Ne jamais versionner les fichiers de configuration locale (`.env`),
  les identifiants, les mots de passe ou les dossiers générés (`vendor/`).
- Une seule fonctionnalité par branche / Pull Request.
