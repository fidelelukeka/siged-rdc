# SIGED-RDC

### Système intégré de gestion des dossiers scolaires en République démocratique du Congo

**SIGED-RDC** est une plateforme numérique destinée à moderniser la gestion, le suivi et la sécurisation des dossiers scolaires en République démocratique du Congo (RDC).

Elle vise à centraliser les informations scolaires, améliorer la traçabilité administrative, faciliter les validations hiérarchiques et renforcer la gouvernance du système éducatif grâce à une architecture numérique sécurisée et évolutive.

> **Vision :** contribuer à la transformation numérique du système éducatif congolais grâce à une gestion intégrée, sécurisée, transparente et traçable des dossiers scolaires.

---

## 1. Objectifs du projet

SIGED-RDC poursuit les objectifs suivants :

- Centraliser et structurer les données des établissements scolaires.
- Améliorer la gestion administrative des élèves et de leurs dossiers.
- Organiser la gestion des utilisateurs et des responsabilités administratives.
- Faciliter la circulation des informations entre les différents niveaux de l'administration éducative.
- Mettre en place un système de validation hiérarchique.
- Garantir la traçabilité des opérations administratives.
- Renforcer la confidentialité et la protection des données scolaires.
- Réduire les risques d'accès non autorisé, de modification abusive et de perte d'informations.

## 2. Architecture fonctionnelle

La plateforme repose sur une organisation administrative hiérarchisée.

Les principaux niveaux fonctionnels sont :

1. Administration centrale
2. Administration provinciale
3. Sous-division
4. Direction d'établissement
5. Agent de vérification
6. Administration technique

L'accès aux informations dépend du rôle de l'utilisateur, de son périmètre administratif et des autorisations qui lui sont attribuées.

### Principes de gouvernance

- Moindre privilège : chaque utilisateur dispose uniquement des autorisations nécessaires à ses fonctions.
- Périmètre administratif : les accès sont limités aux entités autorisées.
- Validation hiérarchique : les opérations nécessitant une approbation suivent les responsabilités définies.
- Traçabilité : les opérations importantes sont consignées dans un journal d'audit.
- Protection des données : les informations scolaires ne doivent pas être exposées aux utilisateurs non autorisés.
- Conservation : les dossiers et historiques ne sont pas supprimés de manière permanente dans les opérations administratives ordinaires.

## 3. Technologies utilisées

| Composant           | Technologie             |
| ------------------- | ----------------------- |
| Backend             | PHP 8.5                 |
| Framework           | Laravel 13              |
| Interface dynamique | Livewire 4              |
| Base de données     | PostgreSQL 17           |
| Conteneurisation    | Docker                  |
| Orchestration       | Docker Compose          |
| Serveur web         | Nginx                   |
| Frontend            | JavaScript, CSS et Vite |
| Tests               | PHPUnit                 |

## 4. Modules fonctionnels

L'architecture prévoit notamment les modules suivants :

### Administration et utilisateurs

- Gestion des utilisateurs.
- Consultation des profils.
- Attribution et gestion des rôles.
- Gestion des affectations administratives.
- Gestion des responsabilités des utilisateurs.

### Référentiel administratif et scolaire

- Provinces.
- Entités éducatives provinciales.
- Sous-divisions.
- Territoires et entités administratives.
- Pools d'inspection.
- Établissements scolaires.
- Élèves.

### Sécurité et contrôle d'accès

- Authentification.
- Gestion des rôles et permissions.
- Contrôle des périmètres administratifs.
- Autorisation des opérations sensibles.
- Protection des dossiers scolaires.

### Journalisation et audit

- Historique des opérations.
- Identification de l'acteur.
- Catégorisation des événements.
- Conservation des anciennes et nouvelles valeurs lorsque nécessaire.
- Informations contextuelles sur les requêtes.
- Traçabilité des résultats des opérations.

### Rapports et suivi

Les fonctionnalités de reporting et de suivi sont destinées à évoluer en fonction des besoins des différents niveaux administratifs.

## 5. Rôles et responsabilités

| Rôle                         | Responsabilité principale                           |
| ---------------------------- | --------------------------------------------------- |
| `administration-centrale`    | Administration et supervision centrale              |
| `administration-provinciale` | Gestion du périmètre provincial                     |
| `sous-division`              | Administration du périmètre de la sous-division     |
| `direction-etablissement`    | Gestion du périmètre de l'établissement             |
| `agent-verification`         | Vérification des informations et dossiers autorisés |
| `admin-technique`            | Administration technique de la plateforme           |

L'administration technique est séparée de la consultation ordinaire des dossiers scolaires nominatifs.

## 6. Installation et démarrage

### Prérequis

- Git
- Docker
- Docker Compose
- Un environnement compatible avec PHP et Laravel pour le développement hors conteneurs.

### Récupération du projet

```bash
git clone https://github.com/fidelelukeka/siged-rdc.git
cd siged-rdc
```

### Configuration de l'environnement

```bash
cp .env.example .env
```

Configurer les paramètres de l'application et de la base de données dans le fichier `.env`.

Ne jamais publier ce fichier ou ses secrets dans le dépôt Git.

### Démarrage avec Docker

```bash
docker compose up -d --build
```

### Installation des dépendances

Si nécessaire, installer les dépendances dans le conteneur applicatif :

```bash
docker compose exec app composer install
```

### Génération de la clé Laravel

```bash
docker compose exec app php artisan key:generate
```

### Exécution des migrations

```bash
docker compose exec app php artisan migrate
```

### Compilation des ressources frontend

```bash
docker compose exec app npm install
docker compose exec app npm run build
```

L'accès à l'application dépend de la configuration des ports dans `compose.yaml`.

Dans l'environnement de développement actuel, l'application est accessible à :

[**http://localhost:8080**](http://localhost:8080)

Les outils de développement peuvent notamment utiliser Mailpit à l'adresse :

[**http://localhost:8025**](http://localhost:8025)

## 7. Tests

Exécuter les tests automatisés :

```bash
docker compose exec app php artisan test
```

Pour lancer les tests avec PHPUnit :

```bash
docker compose exec app ./vendor/bin/phpunit
```

Les tests permettent notamment de vérifier les règles métier, les autorisations, les opérations administratives et les mécanismes de sécurité.

## 8. Sécurité et protection des données

La sécurité constitue un principe fondamental de SIGED-RDC.

Les mesures de conception comprennent :

- Authentification des utilisateurs.
- Autorisations basées sur les rôles et permissions.
- Contrôle des accès selon les périmètres administratifs.
- Séparation des responsabilités.
- Journalisation des événements sensibles.
- Conservation des historiques d'audit.
- Limitation des opérations de suppression définitive.
- Protection des informations personnelles et scolaires.
- Séparation des privilèges techniques et administratifs.

### Bonnes pratiques

- Ne jamais versionner `.env`.
- Ne jamais publier des mots de passe, clés API ou tokens.
- Ne pas utiliser de données réelles d'élèves dans les environnements de démonstration.
- Vérifier les permissions avant toute nouvelle fonctionnalité.
- Tester les accès autorisés et refusés.
- Effectuer des sauvegardes régulières de la base de données.

## 9. Structure du projet

Le projet suit l'organisation conventionnelle de Laravel.

```text
siged-rdc/
├── app/
│   ├── Http/
│   ├── Models/
│   ├── Policies/
│   ├── Services/
│   └── ...
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── storage/
├── tests/
├── compose.yaml
├── Dockerfile
├── composer.json
├── package.json
└── README.md
```

Cette structure est indicative et peut évoluer avec les modules du projet.

## 10. Feuille de route

Les étapes de développement envisagées sont :

- [x] Mise en place de l'environnement Laravel et Docker.
- [x] Configuration de PostgreSQL.
- [x] Mise en place des rôles et permissions.
- [x] Définition des règles d'affectation des utilisateurs.
- [x] Mise en place du journal d'audit.
- [ ] Finalisation de l'administration des utilisateurs.
- [ ] Développement du référentiel administratif.
- [ ] Gestion des établissements scolaires.
- [ ] Gestion des élèves et de leurs dossiers.
- [ ] Renforcement des workflows de validation.
- [ ] Développement des rapports et tableaux de bord.
- [ ] Déploiement pilote et validation fonctionnelle.
- [ ] Développement du portail destiné aux parents, élèves et tuteurs.
- [ ] Extension progressive des fonctionnalités mobiles.

## 11. Contribution

Les contributions techniques et fonctionnelles peuvent participer à l'amélioration de SIGED-RDC.

Avant toute contribution :

1. Examiner les règles métier existantes.
2. Respecter les principes de sécurité et de moindre privilège.
3. Éviter les modifications qui compromettent la traçabilité.
4. Ajouter des tests pour les nouvelles fonctionnalités.
5. Documenter les changements importants.

## 12. Licence et utilisation

Le régime de licence et les conditions de distribution de SIGED-RDC doivent être définis explicitement par le responsable du projet avant toute redistribution.

## 13. Responsable du projet

**Fidèle LUKEKA KIBASOMBA**
Initiateur et développeur du projet SIGED-RDC.

**GitHub :** [https://github.com/fidelelukeka](https://github.com/fidelelukeka)

---

*SIGED-RDC — Innovation, sécurité et solution pour la transformation numérique du système éducatif en RDC.*
