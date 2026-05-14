# Digitalgardn API

Backend de l'application Digitalgardn, une plateforme de mise en relation entre des milliers de freelances et des clients du monde entier. Cette API est construite avec Laravel.

---

## Technologies utilisees

| Categorie                | Technologie / Librairie |
| ------------------------ | ----------------------- |
| **Framework & Langage**  | Laravel, PHP            |
| **Base de donnees**      | MySQL                   |
| **Authentification**     | Laravel Sanctum         |
| **WebSocket / Realtime** | Laravel Reverb          |
| **Push Notifications**   | Pusher PHP Server       |

---

## Fonctionnalites Implementees

- ✅ **API Standardisee et Robuste**
    - Reponses API coherentes et gestionnaire d'exceptions global.
    - Utilisation de codes d'API personnalises pour la communication avec le frontend.

- ✅ **Systeme d'Authentification Complet et Securise**
    - Inscription, connexion, deconnexion et reinitialisation de mot de passe.
    - Protection des routes via des middlewares (auth, guest, role).

- ✅ **Validation Avancee et Gestion des Roles**
    - Validation robuste des donnees via des Form Requests dedies.
    - Middleware de gestion des roles flexible pour proteger les ressources.

- ✅ **Gestion des Comptes et Profils**
    - CRUD complet pour les comptes utilisateurs et les profils freelances.
    - Synchronisation des competences pour les profils.

- ✅ **Gestion des Services et Catalogue Public**
    - CRUD complet pour les services geres par les freelances.
    - API publique pour l'affichage des categories, services et competences.

- ✅ **Systeme de Messagerie en Temps Reel**
    - Conversations bidirectionnelles entre utilisateurs.
    - Envoi et reception de messages avec synchronisation en temps reel via WebSocket (Reverb).
    - Broadcasting prive sur les canaux `conversations.{id}`.
    - Resources dedies pour la normalisation des donnees de messagerie.
    - Validation robuste des messages et creation de conversations.

- ✅ **Portefeuille & Finance**
    - Creation automatique du portefeuille a l'inscription.
    - Controller, resources et routes pour la gestion du portefeuille.
    - Historique des transactions et recharge de solde.
    - Gestion des tables finance et migrations associees.

- ✅ **Systeme de Commandes Avance**
    - API complète pour la creation et la gestion des commandes.
    - Transitions de statuts avec validation et controle de role (vendeur/acheteur).
    - Remboursement automatique du portefeuille client en cas d'annulation.
    - Evenement `CommandeStatusUpdated` pour le broadcast en temps reel.
    - Canal prive de notifications `commandes.{commandeId}`.
    - Creation automatique d'une conversation liee a la commande.
    - Suivi des revisions utilisees (colonne et resource).

- ✅ **Systeme d'Avis**
    - CRUD complet pour les avis lies aux commandes terminees.
    - Relations User et Service vers les avis.
    - Route publique pour consulter les avis d'un service.
    - Exposition du nombre d'avis et des ventes dans la resource Service.
    - Liste et suppression des avis recus par le freelance connecte.
    - Pagination des avis sur les pages de services et profils freelances.
    - Recalcul automatique des statistiques d'avis des services apres creation ou suppression.

- ✅ **Profils Freelances Publics**
    - FreelancerController et FreelancerResource pour la page publique d'un freelance.
    - Affichage du profil avec ses services publies.

- ✅ **Organisation et Qualite du Code**
    - Utilisation de Traits PHP pour un code propre et reutilisable.
    - Structure de projet claire et code source commente.
    - Constantes TableStates pour roles, statuts et types (remplacement des chaines hardcodees).
    - Trait HasSlug pour la generation automatique de slug sur Categorie et Competence.
    - Reorganisation de la structure des routes par domaine (auth, account, freelance/, public/, admin/).
    - Reorganisation des controllers par domaine (freelance/, admin/).
    - Simplification des imports de routes publiques et suppression des anciens fichiers de routes inutilises.

- ✅ **Espace Administration**
    - AdminStatsController : Statistiques globales (utilisateurs, services, commandes).
    - AdminUserController : Liste et modification du statut des utilisateurs.
    - AdminServiceController : Liste, approbation et rejet des services.
    - AdminCommandeController : Liste des commandes avec details.
    - AdminCategorieController : CRUD complet avec Form Requests (StoreCategorieRequest, UpdateCategorieRequest).
    - AdminCompetenceController : CRUD complet avec Form Requests (StoreCompetenceRequest, UpdateCompetenceRequest).
    - Controllers admin pour avis, portefeuilles, transactions et langues.
    - Endpoints admin de detail pour services, categories, competences et freelances.
    - AdminStatsController enrichi avec commandes par statut, avis, tresorerie, activite recente et tendances mensuelles.
    - Filtres `search`, `statut`, `status`, `role`, `type` et pagination dans les listes admin.
    - Seeder du compte administrateur initial.
    - Protection des routes via middleware `role:admin`.
    - Tri des utilisateurs par derniere activite et nombre de jours d'inactivite.
    - Activite recente admin enrichie avec les avis.

- ✅ **Catalogue Public Enrichi**
    - Endpoints show par slug pour categories et competences.
    - Endpoint public des meilleurs freelances actifs avec TopFreelancerResource.
    - Pagination des services et avis sur les profils freelances publics.
    - Parametre `limit` optionnel sur categories, competences, services et freelances.
    - Filtrage des services publics par categorie, competence et langue.
    - Tri ameliore des services publics et pagination des avis associes.

- ✅ **Gestion des Langues**
    - Tables `langues` et `langue_user` avec modele Langue.
    - Generation automatique des slugs de langues.
    - LangueResource et exposition des slugs dans les resources.
    - Synchronisation des langues pour les utilisateurs freelances.
    - CRUD admin complet des langues avec StoreLangueRequest et UpdateLangueRequest.
    - Seeder LangueSeeder et association des langues dans UserSeeder.

- ✅ **Finance Plateforme et Commission**
    - Configuration `owner_email` pour identifier le proprietaire de la plateforme.
    - Commission plateforme centralisee avec `PlatformConfig::COMMISSION_RATE`.
    - Ajout des champs `commission` et `montant_net` aux commandes.
    - Ajout du type de transaction `commission`.
    - Deblocage des gains freelance et commission plateforme lors de la finalisation d'une commande.
    - Remboursement client et annulation des montants en attente lors d'une commande annulee.
    - Exposition du marqueur `is_platform_owner` dans les transactions.

- ✅ **Fichiers, Images et Stockage**
    - Upload multipart des icones categories et competences avec validation fichier.
    - Nettoyage des fichiers en cascade via les events des modeles User, Service, Categorie, Competence et ServiceFichier.
    - Messages avec fichiers joints, nom original et URL publique.
    - Synchronisation des fichiers de service avec reordonnancement, conservation des fichiers existants et suppression selective.
    - Images par defaut en `avif` pour categories, competences et fichiers de service, avatar par defaut en `jpg`.

- ✅ **Hierarchie, Triggers et Pagination**
    - Procedure SQL `ordered_hierarchy` pour ordonner categories et competences hierarchiques.
    - Triggers de desactivation automatique des categories et competences parentes.
    - Integration de la procedure dans les listes admin categories et competences.
    - Correction de recreation/suppression des procedures et triggers dans les migrations.

- ✅ **Securite et Middlewares**
    - Middleware `status` pour bloquer les comptes inactifs ou bannis sur les routes protegees.
    - Reorganisation des middlewares par role et statut dans les routes account et api.
    - Protection des routes messages par roles client et freelance.
    - Conditions de securite ajustees pour activation, desactivation, suppression et protection du proprietaire plateforme.

- ✅ **Seeders et Factories**
    - Factories et seeders pour Avis, Commande, Portefeuille et Transaction.
    - Donnees de demo plus volumineuses pour alimenter les dashboards et la pagination.
    - Commandes seed avec conversations, messages et transactions associees.
    - Utilisation de `OWNER_EMAIL` dans UserSeeder pour l'administrateur proprietaire.
    - Generation automatique d'images de demonstration via SeedImageGenerator pour categories, competences, services et avatars.
    - Seeders reorganises pour produire des utilisateurs, profils, services, commandes, avis et transactions plus coherents.

---

## Installation et Lancement

Suivez ces etapes pour configurer et lancer le projet sur votre machine locale.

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

**Demarrer le serveur WebSocket (Reverb)**

Pour les fonctionnalites en temps reel de l'application (messagerie, notifications et autres evenements broadcast), demarrez le serveur Reverb dans un terminal distinct :

```bash
php artisan reverb:start
```

Le serveur Reverb fonctionnera sur `127.0.0.1:8080` par defaut.

Reverb est la couche WebSocket temps reel globale du projet, et ne se limite pas uniquement a la messagerie.

---

## Endpoints API

### Authentification

- `POST /api/auth/register` - Inscription
- `POST /api/auth/login` - Connexion
- `POST /api/auth/logout` - Deconnexion
- `POST /api/auth/forgot-password` - Reinitialisation du mot de passe

### Gestion du Compte

- `GET /api/me/account` - Recuperer les informations du compte
- `PATCH /api/me/account/info` - Mettre a jour les informations
- `PATCH /api/me/account/avatar` - Telecharger un avatar
- `PATCH /api/me/account/password` - Changer le mot de passe
- `PATCH /api/me/complete-onboarding` - Finaliser l'onboarding
- `PATCH /api/me/switch-to-freelance` - Passer en role freelance durant l'onboarding
- `PUT /api/me/competences` - Synchroniser les competences du freelance
- `PUT /api/me/langues` - Synchroniser les langues du freelance
- `PATCH /api/me/account/activate` - Activer le compte freelance
- `PATCH /api/me/account/deactivate` - Desactiver le compte freelance
- `DELETE /api/me/account` - Supprimer le compte

### Profil Freelance

- `GET /api/me/profil` - Consulter le profil
- `PATCH /api/me/profil` - Mettre a jour le profil
- `POST /api/me/profil/competences` - Synchroniser les competences
- `PUT /api/me/profil/langues` - Synchroniser les langues

### Dashboard Freelance

- `GET /api/me/dashboard/stats` - Recuperer les statistiques du freelance
- `GET /api/me/dashboard/commandes-recentes` - Recuperer les commandes recentes
- `GET /api/me/dashboard/avis-recentes` - Recuperer les avis recents
- `GET /api/me/dashboard/revenus-mensuels` - Recuperer les revenus mensuels

### Services (Freelance)

- `GET /api/me/services` - Lister les services
- `POST /api/me/services` - Creer un service
- `GET /api/me/services/{slug}` - Consulter un service
- `PATCH /api/me/services/{slug}` - Modifier un service
- `PATCH /api/me/services/{slug}/status` - Changer le statut d'un service
- `PUT /api/me/services/{slug}/categories` - Synchroniser les categories d'un service
- `PUT /api/me/services/{slug}/competences` - Synchroniser les competences d'un service
- `PUT /api/me/services/{slug}/fichiers` - Synchroniser les fichiers d'un service
- `DELETE /api/me/services/{slug}` - Supprimer un service

### Catalogue Public

- `GET /api/categories` - Lister les categories
- `GET /api/categories/{categorie:slug}` - Consulter une categorie
- `GET /api/categories/{categorie}/services` - Lister les services d'une categorie
- `GET /api/services` - Lister tous les services publies
- `GET /api/services/{slug}` - Consulter un service public
- `GET /api/services/{slug}/avis` - Lister les avis d'un service
- `GET /api/competences` - Lister les competences
- `GET /api/competences/{competence:slug}` - Consulter une competence
- `GET /api/competences/{competence}/services` - Lister les services d'une competence
- `GET /api/langues` - Lister les langues
- `GET /api/freelancers` - Lister les meilleurs freelances actifs
- `GET /api/freelancers/{username}` - Consulter le profil public d'un freelance
- `GET /api/freelancers/{username}/avis` - Lister les avis recus par un freelance

### Messagerie

- `GET /api/me/conversations` - Lister les conversations de l'utilisateur
- `POST /api/me/conversations` - Creer une nouvelle conversation
- `GET /api/me/conversations/{conversation}/messages` - Recuperer les messages d'une conversation
- `POST /api/me/conversations/{conversation}/messages` - Envoyer un message

### Portefeuille

- `GET /api/me/portefeuille` - Recuperer le portefeuille de l'utilisateur
- `GET /api/me/portefeuille/transactions` - Lister les transactions
- `POST /api/me/portefeuille/recharge` - Recharger le portefeuille

### Commandes

- `GET /api/me/commandes` - Lister les commandes de l'utilisateur
- `POST /api/me/commandes` - Creer une commande
- `GET /api/me/commandes/{commande}` - Consulter une commande
- `PATCH /api/me/commandes/{commande}/status` - Mettre a jour le statut d'une commande
- `POST /api/me/commandes/{commande}/avis` - Creer un avis pour une commande

### Avis Freelance

- `GET /api/me/avis` - Lister les avis recus par le freelance connecte
- `DELETE /api/me/avis/{avis}` - Supprimer un avis recu par le freelance connecte

### Administration

- `GET /api/admin/stats` - Statistiques globales
- `GET /api/admin/stats/activite` - Recuperer l'activite recente
- `GET /api/admin/stats/tendances` - Recuperer les tendances mensuelles
- `GET /api/admin/users` - Lister les utilisateurs
- `PATCH /api/admin/users/{user}/status` - Modifier le statut d'un utilisateur
- `GET /api/admin/freelancers/{username}` - Consulter un freelance
- `GET /api/admin/freelancers/{username}/avis` - Lister les avis d'un freelance
- `GET /api/admin/services` - Lister les services
- `GET /api/admin/services/{slug}` - Consulter un service
- `GET /api/admin/services/{slug}/avis` - Lister les avis d'un service
- `PATCH /api/admin/services/{service}/status` - Modifier le statut d'un service
- `GET /api/admin/commandes` - Lister les commandes
- `GET /api/admin/categories` - Lister les categories
- `POST /api/admin/categories` - Creer une categorie
- `GET /api/admin/categories/{slug}` - Consulter une categorie
- `GET /api/admin/categories/{slug}/services` - Lister les services d'une categorie
- `POST /api/admin/categories/{categorie}` - Modifier une categorie avec support multipart
- `DELETE /api/admin/categories/{categorie}` - Supprimer une categorie
- `GET /api/admin/competences` - Lister les competences
- `POST /api/admin/competences` - Creer une competence
- `GET /api/admin/competences/{slug}` - Consulter une competence
- `GET /api/admin/competences/{slug}/services` - Lister les services d'une competence
- `POST /api/admin/competences/{competence}` - Modifier une competence avec support multipart
- `DELETE /api/admin/competences/{competence}` - Supprimer une competence
- `GET /api/admin/langues` - Lister les langues cote admin
- `POST /api/admin/langues` - Creer une langue
- `GET /api/admin/langues/{langue}` - Consulter une langue
- `POST /api/admin/langues/{langue}` - Modifier une langue
- `DELETE /api/admin/langues/{langue}` - Supprimer une langue
- `GET /api/admin/portefeuilles` - Lister les portefeuilles
- `GET /api/admin/transactions` - Lister les transactions
- `GET /api/admin/avis` - Lister les avis
- `DELETE /api/admin/avis/{avis}` - Supprimer un avis
