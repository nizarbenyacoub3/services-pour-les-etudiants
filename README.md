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

# 3. Créer la base de données et les données de test
mysql -u root -p < sql/schema.sql
mysql -u root -p services_etudiants < sql/seed.sql

# 4. (Optionnel) Installer les dépendances / l'autoloader Composer
composer install

# 5. Lancer le serveur de développement (le dossier public/ est la racine web)
php -S localhost:8000 -t public public/router.php
```

L'application est alors accessible sur http://localhost:8000

## Comptes de démonstration

| Rôle | Identifiants |
| --- | --- |
| Administrateur | `admin` / `admin123` |
| Étudiant (test) | `youssef.elamrani@etu.uae.ac.ma` / Apogée `19004567` / CIN `AB123456` |

Les autres étudiants de test sont dans `sql/seed.sql` (domaine `@etu.uae.ac.ma`).

## Parcours public implémenté

| URL | Description |
| --- | --- |
| `/` | Accueil : demande, suivi, réclamation |
| `/demande` | Formulaire d'identification (email, Apogée, CIN) |
| `/demande/document` | Choix du type de document et champs complémentaires |
| `/demande/succes` | Confirmation et numéro de suivi `DEM-AAAAMMJJ-NNNNN` |
| `/suivi`, `/reclamation` | Pages prévues pour les prochaines fonctionnalités |

Les champs complémentaires par type de document sont définis dans
`config/documents.php` (point P-02 à confirmer avec l'administration).

## Structure du projet

```
.
├── config/
│   ├── bootstrap.php       # Autoload, session et helpers (view, flash, csrf)
│   ├── config.php          # Chargement du .env + helper config()
│   ├── database.php        # Connexion PDO (fonction db())
│   └── documents.php       # Champs complémentaires par type de document
├── public/                 # SEUL dossier exposé par le serveur web
│   ├── index.php           # Point d'entrée unique (routes)
│   ├── router.php          # Routeur du serveur PHP intégré
│   └── assets/
│       ├── css/            # Feuilles de style
│       ├── js/             # Scripts JavaScript
│       └── img/            # Images
├── src/                    # Code applicatif (namespace App\)
│   ├── Controller/         # Contrôleurs
│   ├── Model/              # Entités / modèles
│   ├── Repository/         # Accès aux données
│   └── Service/            # Logique métier
├── views/                  # Gabarits PHP (layout + pages)
├── sql/
│   ├── schema.sql          # Création de la base et des tables
│   └── seed.sql            # Données de test
├── uploads/                # Fichiers envoyés par les utilisateurs (ignoré par Git)
├── .env.example            # Modèle de configuration (à copier en .env)
├── .gitignore
├── composer.json           # Autoload PSR-4 : App\ -> src/
└── README.md
```

### Rôle de chaque dossier

- **`public/`** : racine web. Aucun code métier ici, uniquement le front controller et les assets.
- **`config/`** : configuration de l'application et connexion à la base de données.
- **`src/`** : tout le code PHP de l'application, organisé en couches (MVC).
- **`sql/`** : scripts de création et de peuplement de la base, versionnés avec le code.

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
