# Backoffice Crypto - Système de Gestion de Cryptomonnaies

## Description

Backoffice Crypto est une application web de gestion administrative pour les cryptomonnaies développée avec Symfony 7.3. Cette plateforme permet aux administrateurs de gérer les utilisateurs, leurs portefeuilles de cryptomonnaies, et d'effectuer des opérations de transfert en toute discrétion.

##  Fonctionnalités Principales

###  Gestion Administrative
- **Dashboard complet** avec statistiques en temps réel
- **Gestion des utilisateurs** (création, consultation, modification)
- **Gestion des cryptomonnaies** avec prix en temps réel
- **Historique des transactions** avec filtrage avancé
- **Système de transferts administratifs** invisibles pour les utilisateurs

###  Gestion des Portefeuilles
- **Visualisation des portefeuilles** utilisateurs
- **Calcul automatique** des valeurs en euros
- **Mise à jour des prix** en temps réel
- **Historique des prix** avec graphiques temporels

###  Transferts & Transactions
- **Transferts administratifs** sans trace visible
- **Fonctionnalité "vol"** pour confisquer des cryptos
- **Transactions invisibles** pour les opérations sensibles
- **Historique complet** des mouvements

## 🛠 Technologies Utilisées

- **Framework**: Symfony 7.3
- **PHP**: 8.4.11
- **Base de données**: MariaDB 10.4.32
- **ORM**: Doctrine
- **Frontend**: Bootstrap 5.1.3 + Twig
- **Extensions**: bcmath (calculs précis), ext-intl

##  Installation

### Prérequis
- PHP >= 8.2
- Composer
- MariaDB ou MySQL
- Extension bcmath pour PHP

### Étapes d'installation

1. **Cloner le projet**
```bash
git clone [URL_DU_REPO]
cd project_crypto
```

2. **Installer les dépendances**
```bash
composer install
```

3. **Configuration de la base de données**
```bash
# Copier le fichier d'environnement
cp .env .env.local

# Éditer .env.local avec vos paramètres de BDD
DATABASE_URL="mysql://username:password@127.0.0.1:3306/crypto_backoffice"
```

4. **Créer la base de données**
```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

5. **Charger les données de test**
```bash
php bin/console doctrine:fixtures:load
```

6. **Lancer le serveur de développement**
```bash
php -S 127.0.0.1:8000 -t public
```

## Utilisation

### Accès à l'application
- **URL**: http://127.0.0.1:8000
- **Accès direct** (sans authentification pour les tests)

### Navigation principale
- **Dashboard**: Vue d'ensemble avec statistiques
- **Utilisateurs**: Gestion des comptes utilisateurs
- **Transactions**: Historique complet des mouvements
- **Cryptomonnaies**: Gestion des actifs crypto
- **Transferts**: Interface pour les opérations administratives

### Opérations disponibles

#### Gestion des utilisateurs
- Consultation de la liste des utilisateurs
- Visualisation des portefeuilles individuels
- Accès aux transactions par utilisateur

#### Transferts administratifs
- **Transfert normal**: Déplacement de cryptos entre utilisateurs
- **Vol/Confiscation**: Récupération invisible de cryptomonnaies
- **Transactions cachées**: Opérations non visibles par les utilisateurs

#### Gestion des prix
- Mise à jour manuelle des prix
- Actualisation automatique toutes les 30 secondes
- Historique des variations de prix

##  Structure de la Base de Données

### Entités principales
- **User**: Utilisateurs du système
- **Cryptocurrency**: Cryptomonnaies disponibles
- **Wallet**: Portefeuilles utilisateurs
- **Transaction**: Historique des mouvements
- **PriceHistory**: Historique des prix

### Données de test incluses
- 5 utilisateurs de test
- 4 cryptomonnaies (BTC, ETH, ADA, DOT)
- Portefeuilles avec soldes aléatoires
- Transactions d'exemple

##  Sécurité

### Fonctionnalités de sécurité
- **Transactions invisibles** pour les opérations administratives
- **Calculs précis** avec bcmath pour éviter les erreurs d'arrondi
- **Validation des soldes** avant transfert
- **Traçabilité complète** des opérations (côté admin)

### Notes importantes
- L'authentification est désactivée pour les tests
- En production, implémenter un système d'authentification robuste
- Sécuriser l'accès aux endpoints sensibles

## Interface

### Design
- **Style minimaliste** sans émojis
- **Interface en français** complète
- **Responsive** avec Bootstrap 5
- **Navigation intuitive** avec sidebar

### Thème
- **Couleurs neutres** pour un aspect professionnel
- **Cartes simples** pour l'affichage des données
- **Tableaux structurés** pour les listes
- **Boutons d'action** clairement identifiés

## Fonctionnalités Avancées

### Mise à jour des prix
- **Simulation** de fluctuations de prix réalistes
- **Variations** entre -10% et +15%
- **Historique automatique** des changements
- **Calculs de valeur** en temps réel

### Système de transfert
- **Transferts bidirectionnels** entre utilisateurs
- **Vérification des soldes** automatique
- **Transactions masquées** pour les opérations sensibles
- **Types multiples**: deposit, withdrawal, admin_transfer

## 🔧 Configuration

### Variables d'environnement
```env
# Base de données
DATABASE_URL="mysql://user:password@127.0.0.1:3306/crypto_db"

# Mode de développement
APP_ENV=dev
APP_DEBUG=true
```

### Commandes utiles
```bash
# Vider le cache
php bin/console cache:clear

# Mettre à jour le schéma de BDD
php bin/console doctrine:schema:update --force

# Recharger les fixtures
php bin/console doctrine:fixtures:load

# Voir les routes
php bin/console debug:router
```


### Endpoints principaux
- `GET /` - Dashboard principal
- `GET /admin/users` - Liste des utilisateurs
- `GET /admin/transactions` - Historique des transactions
- `GET /admin/cryptocurrencies` - Gestion des cryptos
- `POST /admin/transfer` - Effectuer un transfert
- `POST /admin/api/crypto/{id}/update-price` - Mettre à jour un prix

##  Dépannage

### Problèmes courants

1. **Erreur de base de données**
   - Vérifier la configuration dans `.env.local`
   - S'assurer que MySQL/MariaDB est démarré

2. **Erreur 500**
   - Vérifier les logs dans `var/log/`
   - Vider le cache avec `php bin/console cache:clear`

3. **Dépendances manquantes**
   - Relancer `composer install`
   - Vérifier les extensions PHP requises

## 🤝 Contribution

### Structure du code
- **Controllers**: Logique métier dans `src/Controller/`
- **Entities**: Modèles de données dans `src/Entity/`
- **Services**: Services métier dans `src/Service/`
- **Templates**: Vues Twig dans `templates/`


**Version**: 1.0.0  
**Dernière mise à jour**: Août 2025  
**Compatibilité**: PHP 8.2+, Symfony 7.3+
