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

- ✅ **Qualite du Code et Organisation**
    - Utilisation de Traits PHP pour un code propre et reutilisable.
    - Structure de projet claire et code source commente.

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

- ✅ **Profils Freelances Publics**
    - FreelancerController et FreelancerResource pour la page publique d'un freelance.
    - Affichage du profil avec ses services publies.

- ✅ **Organisation et Qualite du Code**
    - Constantes TableStates pour roles, statuts et types (remplacement des chaines hardcodees).
    - Trait HasSlug pour la generation automatique de slug sur Categorie et Competence.
    - Reorganisation de la structure des routes par domaine (auth, account, freelance/, public/, admin/).
    - Reorganisation des controllers par domaine (freelance/, admin/).

- ✅ **Espace Administration**
    - AdminStatsController : Statistiques globales (utilisateurs, services, commandes).
    - AdminUserController : Liste et modification du statut des utilisateurs.
    - AdminServiceController : Liste, approbation et rejet des services.
    - AdminCommandeController : Liste des commandes avec details.
    - AdminCategorieController : CRUD complet avec Form Requests (StoreCategorieRequest, UpdateCategorieRequest).
    - AdminCompetenceController : CRUD complet avec Form Requests (StoreCompetenceRequest, UpdateCompetenceRequest).
    - Seeder du compte administrateur initial.
    - Protection des routes via middleware `role:admin`.

---

## Installation et Lancement

Suivez ces etapes pour configurer et lancer le projet sur votre machine locale.

**Cloner le projet**

```bash
git clone https://github.com/yi3za/digitalgardn-backend.git
cd digitalgardn-backend
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve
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
- `PATCH /api/me/account/activate` - Activer le compte freelance
- `PATCH /api/me/account/deactivate` - Desactiver le compte freelance
- `DELETE /api/me/account` - Supprimer le compte

### Profil Freelance

- `GET /api/me/profil` - Consulter le profil
- `PATCH /api/me/profil` - Mettre a jour le profil
- `POST /api/me/profil/competences` - Synchroniser les competences

### Services (Freelance)

- `GET /api/me/services` - Lister les services
- `POST /api/me/services` - Creer un service
- `GET /api/me/services/{slug}` - Consulter un service
- `PATCH /api/me/services/{slug}` - Modifier un service
- `DELETE /api/me/services/{slug}` - Supprimer un service

### Catalogue Public

- `GET /api/categories` - Lister les categories
- `GET /api/services` - Lister tous les services publies
- `GET /api/services/{slug}` - Consulter un service public
- `GET /api/competences` - Lister les competences

### Messagerie

- `GET /api/me/conversations` - Lister les conversations de l'utilisateur
- `POST /api/me/conversations` - Creer une nouvelle conversation
- `GET /api/me/conversations/{conversation}/messages` - Recuperer les messages d'une conversation
- `POST /api/me/conversations/{conversation}/messages` - Envoyer un message

### Catalogue Public (additions)

- `GET /api/categories/{categorie}/services` - Lister les services d'une categorie
- `GET /api/competences/{competence}/services` - Lister les services d'une competence
- `GET /api/freelancers/{username}` - Consulter le profil public d'un freelance
- `GET /api/services/{slug}/avis` - Lister les avis d'un service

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

### Administration

- `GET /api/admin/stats` - Statistiques globales
- `GET /api/admin/users` - Lister les utilisateurs
- `PATCH /api/admin/users/{user}/status` - Modifier le statut d'un utilisateur
- `GET /api/admin/services` - Lister les services
- `PATCH /api/admin/services/{service}/status` - Modifier le statut d'un service
- `GET /api/admin/commandes` - Lister les commandes
- `GET /api/admin/categories` - Lister les categories
- `POST /api/admin/categories` - Creer une categorie
- `PUT /api/admin/categories/{categorie}` - Modifier une categorie
- `DELETE /api/admin/categories/{categorie}` - Supprimer une categorie
- `GET /api/admin/competences` - Lister les competences
- `POST /api/admin/competences` - Creer une competence
- `PUT /api/admin/competences/{competence}` - Modifier une competence
- `DELETE /api/admin/competences/{competence}` - Supprimer une competence
