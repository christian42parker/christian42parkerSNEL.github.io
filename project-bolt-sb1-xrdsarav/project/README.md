# Système de Portail Client SNEL

## Description
Ce système permet aux clients de la SNEL (Société Nationale d'Électricité) de se connecter à leur espace personnel en utilisant leur numéro PA (Point d'Alimentation) et de consulter leurs informations ainsi que télécharger leurs factures.

## Fonctionnalités

### 🔐 Authentification
- Connexion sécurisée avec le numéro PA
- Session utilisateur protégée
- Déconnexion sécurisée

### 📊 Tableau de bord client
- **Vue d'ensemble** : Informations personnelles et techniques du client
- **Mes factures** : Liste complète des factures avec possibilité de téléchargement PDF

### 📄 Gestion des factures
- Affichage des factures par période
- Statut de paiement (Payé, Non payé, Partiellement payé)
- Téléchargement des factures au format PDF/TXT

## Structure du projet

```
/
├── config/
│   └── database.php          # Configuration de la base de données
├── assets/
│   ├── css/
│   │   ├── style.css         # Styles pour la page de connexion
│   │   └── dashboard.css     # Styles pour le tableau de bord
│   └── js/
│       ├── login.js          # Scripts pour la connexion
│       └── dashboard.js      # Scripts pour le tableau de bord
├── api/
│   └── client.php           # API REST pour les opérations client
├── index.php                # Page de connexion
├── dashboard.php            # Tableau de bord client
├── generate_pdf.php         # Génération des factures PDF
├── logout.php              # Déconnexion
└── README.md               # Documentation
```

## Configuration

### Base de données
1. Créez la base de données `gestion_clientele_snel`
2. Exécutez les scripts SQL fournis pour créer les tables
3. Insérez les données de test
4. Configurez les paramètres dans `config/database.php`

### Paramètres de connexion
```php
$host = 'localhost';
$dbname = 'gestion_clientele_snel';
$username = 'admin_snel';
$password = 'chrisledieu';
```

## Utilisation

### Pour les clients
1. Accédez à la page d'accueil
2. Saisissez votre numéro PA (ex: PA001)
3. Cliquez sur "Se connecter"
4. Consultez vos informations et factures
5. Téléchargez vos factures en PDF

### Numéros PA de test
- PA001 - Christian Mbwati
- PA002 - Alice Kabila
- PA003 - John Doe
- PA004 - Marie Tshiama
- PA005 - Hervé Ngoma

## Fonctionnalités techniques

### Sécurité
- Sessions PHP sécurisées
- Protection contre les injections SQL avec PDO
- Validation des données côté client et serveur
- Contrôle d'accès basé sur les sessions

### Interface utilisateur
- Design responsive (mobile, tablette, desktop)
- Interface moderne avec CSS Grid et Flexbox
- Animations et transitions fluides
- Notifications utilisateur

### Performance
- Requêtes SQL optimisées avec jointures
- Chargement asynchrone des données
- Cache des sessions
- Compression des assets

## API REST

### Endpoints disponibles
- `GET /api/client.php?action=client_info` - Informations du client connecté
- `GET /api/client.php?action=factures` - Liste des factures
- `POST /api/client.php?action=login` - Authentification

## Améliorations futures

### Fonctionnalités
- [ ] Paiement en ligne des factures
- [ ] Notifications par email/SMS
- [ ] Historique de consommation
- [ ] Demandes de service en ligne
- [ ] Chat support client

### Technique
- [ ] Intégration d'une vraie bibliothèque PDF (TCPDF/mPDF)
- [ ] Cache Redis pour les performances
- [ ] Logs d'audit et de sécurité
- [ ] Tests automatisés
- [ ] Déploiement avec Docker

## Support

Pour toute question ou problème technique, contactez l'équipe de développement SNEL.

## Licence

© 2025 SNEL - Société Nationale d'Électricité. Tous droits réservés.