# Digitalgardn API

Backend de l'application Digitalgardn, une plateforme de mise en relation entre des milliers de freelances et des clients du monde entier. Cette API est construite avec Laravel.

---

## Technologies utilisées

| Catégorie                | Technologie / Librairie |
| ------------------------ | ----------------------- |
| **Framework & Langage**  | Laravel, PHP            |
| **Base de données**      | MySQL                   |
| **Authentification**     | Laravel Sanctum         |
| **WebSocket / Realtime** | Laravel Reverb          |
| **Push Notifications**   | Pusher PHP Server       |

---

## Fonctionnalités Implémentées

- ✅ **API Standardisée et Robuste**
    - Réponses API cohérentes et gestionnaire d'exceptions global.
    - Utilisation de codes d'API personnalisés pour la communication avec le frontend.

- ✅ **Système d'Authentification Complet et Sécurisé**
    - Inscription, connexion, déconnexion et réinitialisation de mot de passe.
    - Protection des routes via des middlewares (auth, guest, role).

- ✅ **Validation Avancée et Gestion des Rôles**
    - Validation robuste des données via des Form Requests dédiés.
    - Middleware de gestion des rôles flexible pour protéger les ressources.

- ✅ **Gestion des Comptes et Profils**
    - CRUD complet pour les comptes utilisateurs et les profils freelances.
    - Synchronisation des compétences pour les profils.

- ✅ **Gestion des Services et Catalogue Public**
    - CRUD complet pour les services gérés par les freelances.
    - API publique pour l'affichage des catégories, services et compétences.

- ✅ **Système de Messagerie en Temps Réel**
    - Conversations bidirectionnelles entre utilisateurs.
    - Envoi et réception de messages avec synchronisation en temps réel via WebSocket (Reverb).
    - Broadcasting privé sur les canaux `conversations.{id}`.
    - Resources dédiés pour la normalisation des données de messagerie.
    - Validation robuste des messages et création de conversations.

- ✅ **Portefeuille & Finance**
    - Création automatique du portefeuille à l'inscription.
    - Controller, resources et routes pour la gestion du portefeuille.
    - Historique des transactions et recharge de solde.
    - Gestion des tables finance et migrations associées.

- ✅ **Système de Commandes Avancé**
    - API complète pour la création et la gestion des commandes.
    - Transitions de statuts avec validation et contrôle de rôle (vendeur/acheteur).
    - Remboursement automatique du portefeuille client en cas d'annulation.
    - Événement `CommandeStatusUpdated` pour le broadcast en temps réel.
    - Canal privé de notifications `commandes.{commandeId}`.
    - Création automatique d'une conversation liée à la commande.
    - Suivi des révisions utilisées (colonne et resource).

- ✅ **Système d'Avis**
    - CRUD complet pour les avis liés aux commandes terminées.
    - Relations User et Service vers les avis.
    - Route publique pour consulter les avis d'un service.
    - Exposition du nombre d'avis et des ventes dans la resource Service.
    - Liste et suppression des avis reçus par le freelance connecté.
    - Pagination des avis sur les pages de services et profils freelances.
    - Recalcul automatique des statistiques d'avis des services après création ou suppression.

- ✅ **Profils Freelances Publics**
    - FreelancerController et FreelancerResource pour la page publique d'un freelance.
    - Affichage du profil avec ses services publiés.

- ✅ **Organisation et Qualité du Code**
    - Utilisation de Traits PHP pour un code propre et réutilisable.
    - Structure de projet claire et code source commenté.
    - Constantes TableStates pour rôles, statuts et types (remplacement des chaînes hardcodées).
    - Trait HasSlug pour la génération automatique de slug sur Categorie et Competence.
    - Réorganisation de la structure des routes par domaine (auth, account, freelance/, public/, admin/).
    - Réorganisation des controllers par domaine (freelance/, admin/).
    - Simplification des imports de routes publiques et suppression des anciens fichiers de routes inutilisés.

- ✅ **Espace Administration**
    - AdminStatsController : Statistiques globales (utilisateurs, services, commandes).
    - AdminUserController : Liste et modification du statut des utilisateurs.
    - AdminServiceController : Liste, approbation et rejet des services.
    - AdminCommandeController : Liste des commandes avec détails.
    - AdminCategorieController : CRUD complet avec Form Requests (StoreCategorieRequest, UpdateCategorieRequest).
    - AdminCompetenceController : CRUD complet avec Form Requests (StoreCompetenceRequest, UpdateCompetenceRequest).
    - Controllers admin pour avis, portefeuilles, transactions et langues.
    - Endpoints admin de détail pour services, catégories, compétences et freelances.
    - AdminStatsController enrichi avec commandes par statut, avis, trésorerie, activité récente et tendances mensuelles.
    - Filtres `search`, `statut`, `status`, `role`, `type` et pagination dans les listes admin.
    - Seeder du compte administrateur initial.
    - Protection des routes via middleware `role:admin`.
    - Tri des utilisateurs par dernière activité et nombre de jours d'inactivité.
    - Activité récente admin enrichie avec les avis.

- ✅ **Catalogue Public Enrichi**
    - Endpoints show par slug pour catégories et compétences.
    - Endpoint public des meilleurs freelances actifs avec TopFreelancerResource.
    - Pagination des services et avis sur les profils freelances publics.
    - Paramètre `limit` optionnel sur catégories, compétences, services et freelances.
    - Filtrage des services publics par catégorie, compétence et langue.
    - Tri amélioré des services publics et pagination des avis associés.

- ✅ **Gestion des Langues**
    - Tables `langues` et `langue_user` avec modèle Langue.
    - Génération automatique des slugs de langues.
    - LangueResource et exposition des slugs dans les resources.
    - Synchronisation des langues pour les utilisateurs freelances.
    - CRUD admin complet des langues avec StoreLangueRequest et UpdateLangueRequest.
    - Seeder LangueSeeder et association des langues dans UserSeeder.

- ✅ **Finance Plateforme et Commission**
    - Configuration `owner_email` pour identifier le propriétaire de la plateforme.
    - Commission plateforme centralisée avec `PlatformConfig::COMMISSION_RATE`.
    - Ajout des champs `commission` et `montant_net` aux commandes.
    - Ajout du type de transaction `commission`.
    - Déblocage des gains freelance et commission plateforme lors de la finalisation d'une commande.
    - Remboursement client et annulation des montants en attente lors d'une commande annulée.
    - Exposition du marqueur `is_platform_owner` dans les transactions.

- ✅ **Fichiers, Images et Stockage**
    - Upload multipart des icônes catégories et compétences avec validation fichier.
    - Nettoyage des fichiers en cascade via les events des modèles User, Service, Categorie, Competence et ServiceFichier.
    - Messages avec fichiers joints, nom original et URL publique.
    - Synchronisation des fichiers de service avec réordonnancement, conservation des fichiers existants et suppression sélective.
    - Images par défaut en `avif` pour catégories, compétences et fichiers de service, avatar par défaut en `jpg`.

- ✅ **Hiérarchie, Triggers et Pagination**
    - Procédure SQL `ordered_hierarchy` pour ordonner catégories et compétences hiérarchiques.
    - Triggers de désactivation automatique des catégories et compétences parentes.
    - Intégration de la procédure dans les listes admin catégories et compétences.
    - Correction de recréation/suppression des procédures et triggers dans les migrations.

- ✅ **Sécurité et Middlewares**
    - Middleware `status` pour bloquer les comptes inactifs ou bannis sur les routes protégées.
    - Réorganisation des middlewares par rôle et statut dans les routes account et api.
    - Protection des routes messages par rôles client et freelance.
    - Conditions de sécurité ajustées pour activation, désactivation, suppression et protection du propriétaire plateforme.

- ✅ **Seeders et Factories**
    - Factories et seeders pour Avis, Commande, Portefeuille et Transaction.
    - Données de démo plus volumineuses pour alimenter les dashboards et la pagination.
    - Commandes seed avec conversations, messages et transactions associées.
    - Utilisation de `OWNER_EMAIL` dans UserSeeder pour l'administrateur propriétaire.
    - Génération automatique d'images de démonstration via SeedImageGenerator pour catégories, compétences, services et avatars.
    - Seeders réorganisés pour produire des utilisateurs, profils, services, commandes, avis et transactions plus cohérents.

---

## Installation et Lancement

Suivez ces étapes pour configurer et lancer le projet sur votre machine locale.

**Cloner le projet**

```bash
git clone https://github.com/yi3za/digitalgardn-backend.git
cd digitalgardn-backend
copy .env.example .env
composer install
php artisan key:generate
php artisan storage:link
php artisan migrate
php artisan db:seed
php artisan ser
```

**Démarrer le serveur WebSocket (Reverb)**

Pour les fonctionnalités en temps réel de l'application (messagerie, notifications et autres événements broadcast), démarrez le serveur Reverb dans un terminal distinct :

```bash
php artisan reverb:start
```

Le serveur Reverb fonctionnera sur `127.0.0.1:8080` par défaut.

Reverb est la couche WebSocket temps réel globale du projet, et ne se limite pas uniquement à la messagerie.

---

## Endpoints API

### Authentification

- `POST /api/auth/register` - Inscription
- `POST /api/auth/login` - Connexion
- `POST /api/auth/logout` - Déconnexion
- `POST /api/auth/forgot-password` - Réinitialisation du mot de passe

### Gestion du Compte

- `GET /api/me/account` - Récupérer les informations du compte
- `PATCH /api/me/account/info` - Mettre à jour les informations
- `PATCH /api/me/account/avatar` - Télécharger un avatar
- `PATCH /api/me/account/password` - Changer le mot de passe
- `PATCH /api/me/complete-onboarding` - Finaliser l'onboarding
- `PATCH /api/me/switch-to-freelance` - Passer en rôle freelance durant l'onboarding
- `PUT /api/me/competences` - Synchroniser les compétences du freelance
- `PUT /api/me/langues` - Synchroniser les langues du freelance
- `PATCH /api/me/account/activate` - Activer le compte freelance
- `PATCH /api/me/account/deactivate` - Désactiver le compte freelance
- `DELETE /api/me/account` - Supprimer le compte

### Profil Freelance

- `GET /api/me/profil` - Consulter le profil
- `PATCH /api/me/profil` - Mettre à jour le profil
- `POST /api/me/profil/competences` - Synchroniser les compétences
- `PUT /api/me/profil/langues` - Synchroniser les langues

### Dashboard Freelance

- `GET /api/me/dashboard/stats` - Récupérer les statistiques du freelance
- `GET /api/me/dashboard/commandes-recentes` - Récupérer les commandes récentes
- `GET /api/me/dashboard/avis-recentes` - Récupérer les avis récents
- `GET /api/me/dashboard/revenus-mensuels` - Récupérer les revenus mensuels

### Services (Freelance)

- `GET /api/me/services` - Lister les services
- `POST /api/me/services` - Créer un service
- `GET /api/me/services/{slug}` - Consulter un service
- `PATCH /api/me/services/{slug}` - Modifier un service
- `PATCH /api/me/services/{slug}/status` - Changer le statut d'un service
- `PUT /api/me/services/{slug}/categories` - Synchroniser les catégories d'un service
- `PUT /api/me/services/{slug}/competences` - Synchroniser les compétences d'un service
- `PUT /api/me/services/{slug}/fichiers` - Synchroniser les fichiers d'un service
- `DELETE /api/me/services/{slug}` - Supprimer un service

### Catalogue Public

- `GET /api/categories` - Lister les catégories
- `GET /api/categories/{categorie:slug}` - Consulter une catégorie
- `GET /api/categories/{categorie}/services` - Lister les services d'une catégorie
- `GET /api/services` - Lister tous les services publiés
- `GET /api/services/{slug}` - Consulter un service public
- `GET /api/services/{slug}/avis` - Lister les avis d'un service
- `GET /api/competences` - Lister les compétences
- `GET /api/competences/{competence:slug}` - Consulter une compétence
- `GET /api/competences/{competence}/services` - Lister les services d'une compétence
- `GET /api/langues` - Lister les langues
- `GET /api/freelancers` - Lister les meilleurs freelances actifs
- `GET /api/freelancers/{username}` - Consulter le profil public d'un freelance
- `GET /api/freelancers/{username}/avis` - Lister les avis reçus par un freelance

### Messagerie

- `GET /api/me/conversations` - Lister les conversations de l'utilisateur
- `POST /api/me/conversations` - Créer une nouvelle conversation
- `GET /api/me/conversations/{conversation}/messages` - Récupérer les messages d'une conversation
- `POST /api/me/conversations/{conversation}/messages` - Envoyer un message

### Portefeuille

- `GET /api/me/portefeuille` - Récupérer le portefeuille de l'utilisateur
- `GET /api/me/portefeuille/transactions` - Lister les transactions
- `POST /api/me/portefeuille/recharge` - Recharger le portefeuille

### Commandes

- `GET /api/me/commandes` - Lister les commandes de l'utilisateur
- `POST /api/me/commandes` - Créer une commande
- `GET /api/me/commandes/{commande}` - Consulter une commande
- `PATCH /api/me/commandes/{commande}/status` - Mettre à jour le statut d'une commande
- `POST /api/me/commandes/{commande}/avis` - Créer un avis pour une commande

### Avis Freelance

- `GET /api/me/avis` - Lister les avis reçus par le freelance connecté
- `DELETE /api/me/avis/{avis}` - Supprimer un avis reçu par le freelance connecté

### Administration

- `GET /api/admin/stats` - Statistiques globales
- `GET /api/admin/stats/activite` - Récupérer l'activité récente
- `GET /api/admin/stats/tendances` - Récupérer les tendances mensuelles
- `GET /api/admin/users` - Lister les utilisateurs
- `PATCH /api/admin/users/{user}/status` - Modifier le statut d'un utilisateur
- `GET /api/admin/freelancers/{username}` - Consulter un freelance
- `GET /api/admin/freelancers/{username}/avis` - Lister les avis d'un freelance
- `GET /api/admin/services` - Lister les services
- `GET /api/admin/services/{slug}` - Consulter un service
- `GET /api/admin/services/{slug}/avis` - Lister les avis d'un service
- `PATCH /api/admin/services/{service}/status` - Modifier le statut d'un service
- `GET /api/admin/commandes` - Lister les commandes
- `GET /api/admin/categories` - Lister les catégories
- `POST /api/admin/categories` - Créer une catégorie
- `GET /api/admin/categories/{slug}` - Consulter une catégorie
- `GET /api/admin/categories/{slug}/services` - Lister les services d'une catégorie
- `POST /api/admin/categories/{categorie}` - Modifier une catégorie avec support multipart
- `DELETE /api/admin/categories/{categorie}` - Supprimer une catégorie
- `GET /api/admin/competences` - Lister les compétences
- `POST /api/admin/competences` - Créer une compétence
- `GET /api/admin/competences/{slug}` - Consulter une compétence
- `GET /api/admin/competences/{slug}/services` - Lister les services d'une compétence
- `POST /api/admin/competences/{competence}` - Modifier une compétence avec support multipart
- `DELETE /api/admin/competences/{competence}` - Supprimer une compétence
- `GET /api/admin/langues` - Lister les langues côté admin
- `POST /api/admin/langues` - Créer une langue
- `GET /api/admin/langues/{langue}` - Consulter une langue
- `POST /api/admin/langues/{langue}` - Modifier une langue
- `DELETE /api/admin/langues/{langue}` - Supprimer une langue
- `GET /api/admin/portefeuilles` - Lister les portefeuilles
- `GET /api/admin/transactions` - Lister les transactions
- `GET /api/admin/avis` - Lister les avis
- `DELETE /api/admin/avis/{avis}` - Supprimer un avis
