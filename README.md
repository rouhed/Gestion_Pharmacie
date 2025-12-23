# 🏥 Système de Gestion de Pharmacie - CHU PZAGA ANDROVA

**HOPITAL CHU PZAGA ANDROVA MAHAJANGA**

Système complet de gestion de pharmacie avec point de vente, gestion de stock, fournisseurs et remboursements.

---

## 📋 Table des Matières

1. [Installation Locale (XAMPP)](#installation-locale)
2. [Configuration](#configuration)
3. [Première Utilisation](#première-utilisation)
4. [Guide Utilisateur Admin](#guide-admin)
5. [Guide Utilisateur Pharmacien](#guide-pharmacien)
6. [Déploiement en Production](#déploiement-production)
7. [Réinitialisation](#réinitialisation)
8. [Dépannage](#dépannage)

---

## 🚀 Installation Locale

### Prérequis
- XAMPP (ou WAMP/LAMP) avec PHP 7.4+ et MySQL
- Navigateur web moderne (Chrome, Firefox, Edge)

### Étapes d'Installation

1. **Démarrer XAMPP**
   - Lancer Apache et MySQL

2. **Placer les fichiers**
   ```
   Copier le dossier "chu" dans:
   C:\xampp\htdocs\chu
   ```

3. **Créer la base de données**
   - Ouvrir phpMyAdmin: `http://localhost/phpmyadmin`
   - Créer une nouvelle base de données appelée `chu`
   - Importer le fichier `chu.sql`
   - Cliquer sur "Importer" → Choisir `chu.sql` → Exécuter

4. **Accéder à l'application**
   ```
   http://localhost/chu
   ```

---

## ⚙️ Configuration

### Configuration de Base

Le fichier `config/database.php` contient les paramètres de connexion :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'chu');
define('DB_USER', 'root');
define('DB_PASS', '');
```

**Pour production (Infinity Free)**, modifiez ces valeurs avec celles fournies par votre hébergeur.

---

## 🔐 Première Utilisation

### Connexion Initiale

**Compte Admin par défaut** :
- **URL** : `http://localhost/chu`
- **Login** : `admin`
- **Mot de passe** : `admin123`

**Compte Pharmacien exemple** :
- **Login** : `pharmacien1`
- **Mot de passe** : `pharma123`

### Premier Paramétrage (Admin)

1. **Changer le mot de passe**
   - Menu → Paramètre Utilisateurs → Modifier l'admin

2. **Ajouter des Fournisseurs**
   - Menu → Mes Fournisseurs → Nouveau Fournisseur
   - Remplir les informations (nom, contact, adresse)

3. **Ajouter des Produits**
   - Menu → Magasin de Stock → Nouveau Produit
   - Choisir catégorie, fournisseur, prix, etc.

4. **Créer des Pharmaciens**
   - Menu → Paramètre Utilisateurs → Nouveau Utilisateur
   - Rôle : Pharmacien
   - Attribuer les permissions de remboursement si nécessaire

---

## 👨‍💼 Guide Admin

### Tableau de Bord
- Vue d'ensemble : produits, ventes, alertes
- Statistiques en temps réel
- Alertes de stock faible et produits périmés

### Gestion des Fournisseurs
1. **Ajouter un fournisseur**
   - Mes Fournisseurs → Nouveau Fournisseur
   - Nom entreprise, contact, email, téléphone

2. **Modifier/Supprimer**
   - Cliquer sur les icônes d'action

3. **Envoi d'email**
   - Pour commander du stock manquant

### Gestion du Stock
1. **Ajouter un produit**
   - Magasin de Stock → Nouveau Produit
   - Informations complètes : code, nom, prix, stock, expiration

2. **Modifier le stock**
   - Cliquer sur le produit → Modifier
   - Mettre à jour quantité, prix, etc.

3. **Alertes automatiques**
   - Stock < Seuil d'alerte → Badge orange
   - Stock = 0 → Badge rouge "Rupture"
   - Produit périmé → Badge rouge

4. **Envoyer email au fournisseur**
   - Icône email sur chaque produit
   - Historique d'envoi sauvegardé

### Point de Vente
1. **Rechercher un produit**
   - Taper le nom ou scanner le code-barres

2. **Ajouter au panier**
   - Cliquer sur le produit
   - Ajuster la quantité avec +/-

3. **Nom du client (optionnel)**
   - Pour les remboursements futurs
   - Laisser vide = Client anonyme

4. **Valider la vente**
   - Bouton "Valider la Vente"
   - Facture générée automatiquement : `CHU-2025-0000001`
   - Impression automatique

### Historique des Ventes
- Voir toutes les ventes
- Filtrer par date, pharmacien
- Rechercher par numéro de facture ou client
- Imprimer/Annuler une vente

### Remboursements
**3 méthodes disponibles** :

1. **Par Client**
   - Rechercher le client
   - Sélectionner les factures à rembourser
   - Générer bon de remboursement

2. **Par N° Facture**
   - Entrer le numéro de facture
   - Sélectionner produits à rembourser
   - Valider

3. **Manuel**
   - Créer un remboursement sans facture existante
   - Ajouter produits manuellement

### Gestion des Utilisateurs
1. **Créer un pharmacien**
   - Paramètre Utilisateurs → Nouveau
   - Identifiants, nom, email
   - Permissions remboursement (optionnel)

2. **Modifier/Désactiver**
   - Modifier informations ou statut

3. **Permissions remboursement**
   - Cocher les types autorisés : Client, Facture, Manuel

---

## 💊 Guide Pharmacien

### Tableau de Bord
- Statistiques personnelles
- Ventes du jour
- Alertes de stock

### Consulter le Stock
- Voir tous les produits
- Rechercher par nom/code
- Vérifier disponibilité

### Point de Vente
**Identique à l'Admin** :
1. Rechercher produit
2. Ajouter au panier
3. Nom client (optionnel)
4. Valider → Facture imprimée

### Historique des Ventes
- Voir ses propres ventes uniquement
- Imprimer les factures

### Remboursements (si autorisé)
- Accès limité selon permissions définies par l'admin
- Même processus que l'admin

### Mon Profil
- Modifier photo de profil
- Changer mot de passe
- Voir statistiques personnelles

---

## 🌐 Déploiement Production

### Sur Infinity Free (ou autre hébergeur)

1. **Obtenir les identifiants BDD**
   - Panel Infinity Free → MySQL Databases
   - Noter : Host, DB Name, Username, Password

2. **Modifier la configuration**
   - Éditer `config/database.php` :
   ```php
   define('DB_HOST', 'sqlXXX.infinityfree.com');
   define('DB_NAME', 'if0_12345678_chu');
   define('DB_USER', 'if0_12345678');
   define('DB_PASS', 'votre_mot_de_passe');
   ```

3. **Uploader les fichiers**
   - Via FTP (FileZilla) ou File Manager
   - Uploader tout le contenu dans `htdocs/`

4. **Importer la base de données**
   - Ouvrir phpMyAdmin (depuis le panel)
   - Importer `chu.sql`

5. **Tester**
   - Accéder à `http://votre-site.infinityfreeapp.com`
   - Se connecter avec admin/admin123

6. **Sécurité**
   - Changer IMMÉDIATEMENT le mot de passe admin
   - Supprimer `reset_database.php` après usage

---

## 🔄 Réinitialisation

### Remettre à Zéro la Base de Données

**Script** : `reset_database.php`

**Utilisation** :
```
http://localhost/chu/reset_database.php
```

**⚠️ ATTENTION** : TOUTES les données seront SUPPRIMÉES !

**Ce qui est conservé** :
- ✅ Utilisateur Admin (admin/admin123)
- ✅ 10 catégories de produits

**Ce qui est supprimé** :
- ❌ Tous les produits
- ❌ Tous les fournisseurs
- ❌ Toutes les ventes
- ❌ Tous les clients
- ❌ Tous les pharmaciens
- ❌ Historique complet

**Après réinitialisation** :
- Reconnectez-vous avec admin/admin123
- Ajoutez manuellement fournisseurs et produits

---

## 🛠️ Dépannage

### Erreurs Courantes

**1. Erreur de connexion BDD**
```
Solution : Vérifier config/database.php
```

**2. Page blanche**
```
Solution : 
- Vérifier que Apache et MySQL sont démarrés
- Activer l'affichage des erreurs PHP
```

**3. Stock négatif**
```
Solution :
- Modifier manuellement dans Magasin de Stock
- Ajuster la quantité
```

**4. Facture ne s'imprime pas**
```
Solution :
- Autoriser les popups dans le navigateur
- Vérifier que le navigateur peut imprimer
```

**5. Session expirée**
```
Solution :
- Se reconnecter
- Durée de session : 2 heures (modifiable dans config.php)
```

### Support

Pour toute question ou problème :
- Consulter ce README
- Vérifier les logs d'erreur PHP
- Contacter l'administrateur système

---

## 📊 Fonctionnalités Complètes

### Admin
✅ Gestion complète du stock  
✅ Gestion des fournisseurs  
✅ Point de vente (POS)  
✅ Historique des ventes  
✅ Remboursements (3 méthodes)  
✅ Gestion des utilisateurs  
✅ Statistiques et rapports  
✅ Alertes automatiques  
✅ Emails aux fournisseurs  

### Pharmacien
✅ Consultation du stock  
✅ Point de vente (POS)  
✅ Historique de ses ventes  
✅ Remboursements (si autorisé)  
✅ Profil personnel  
✅ Statistiques personnelles  

### Système
✅ Numéros de facture automatiques (CHU-YYYY-0000001)  
✅ Mise à jour stock en temps réel (triggers)  
✅ Détection automatique de rupture/alerte  
✅ Sessions sécurisées et isolées  
✅ Mots de passe hashés (bcrypt)  
✅ Transactions SQL (intégrité des données)  
✅ Interface responsive (mobile-friendly)  

---

## 📝 Notes Importantes

- **Sauvegarde régulière** : Exporter la base de données régulièrement
- **Sécurité** : Changer les mots de passe par défaut
- **Permissions** : Définir avec soin les permissions pharmaciens
- **Stock** : Vérifier régulièrement les alertes
- **Expiration** : Surveiller les produits périmés

---

**Version** : 1.0.0  
**Dernière mise à jour** : Décembre 2025  
**Développé pour** : HOPITAL CHU PZAGA ANDROVA MAHAJANGA

**Bon usage ! 🚀**
