# WooCommerce Custom Size Price Calculator

Plugin WordPress pour calculer dynamiquement le prix d'un produit WooCommerce en fonction des dimensions saisies par le client.

## Description

Ce plugin ajoute des champs de saisie personnalisés sur les pages produit WooCommerce permettant aux clients de saisir des mesures spécifiques. Le prix du produit est ensuite calculé automatiquement en fonction de la surface calculée et du prix au m² défini pour le produit.

## Fonctionnalités

- **6 champs de saisie** : A, B, C, D, E, et Longueur (en millimètres)
- **Calcul automatique** :
  - Développé = A + B + C + D + E
  - Surface (m²) = (Développé / 1000) × (Longueur / 1000)
  - Prix = Surface × Prix au m²
- **Gestion du stock** : Supplément automatique pour les produits hors stock avec surface < 4.5 m²
- **Compatibilité** : Produits simples et produits variables
- **Affichage dynamique** : Calcul en temps réel sans rechargement de page
- **Intégration complète** : Les données sont sauvegardées dans le panier et les commandes

## Installation

### Méthode 1 : Installation manuelle

1. Téléchargez le plugin
2. Uploadez le dossier `woocommerce-custom-size-calculator` dans `/wp-content/plugins/`
3. Activez le plugin via le menu "Extensions" dans WordPress

### Méthode 2 : Installation via ZIP

1. Téléchargez le plugin au format ZIP
2. Dans WordPress, allez dans "Extensions" > "Ajouter"
3. Cliquez sur "Téléverser une extension"
4. Sélectionnez le fichier ZIP et cliquez sur "Installer maintenant"
5. Activez le plugin

## Prérequis

- WordPress 5.8 ou supérieur
- WooCommerce 5.0 ou supérieur
- PHP 7.4 ou supérieur

## Utilisation

### Configuration du produit

1. Créez ou modifiez un produit WooCommerce
2. Définissez le **prix du produit** : ce prix correspondra au **prix au m²**
3. Configurez le stock si nécessaire
4. Publiez ou mettez à jour le produit

### Expérience client

1. Le client visite la page produit
2. Il saisit les dimensions dans les champs (A, B, C, D, E, Longueur) en millimètres
3. Le prix se calcule automatiquement en temps réel
4. Les informations s'affichent :
   - Développé (en mm)
   - Surface (en m²)
   - Prix estimé
5. Le client clique sur "Ajouter au panier"
6. Les informations sont conservées dans le panier et la commande

## Formules de calcul

### Calcul standard

```
Développé = A + B + C + D + E (en mm)
Surface = (Développé / 1000) × (Longueur / 1000) (en m²)
Prix = Surface × Prix au m²
```

### Cas spécial : Produit hors stock

Si le produit est **en rupture de stock** ET que la **surface < 4.5 m²** :

```
Prix = (Prix au m² × 4.5) + 60 €
```

Ce supplément garantit une commande minimale pour les produits non disponibles en stock.

## Structure des fichiers

```
woocommerce-custom-size-calculator/
├── woocommerce-custom-size-calculator.php  # Fichier principal du plugin
├── assets/
│   ├── js/
│   │   └── calculator.js                   # Script de calcul dynamique
│   └── css/
│       └── calculator.css                  # Styles du calculateur
└── README.md                               # Documentation
```

## Hooks et filtres disponibles

Le plugin utilise les hooks WooCommerce suivants :

- `woocommerce_before_add_to_cart_button` : Affichage des champs
- `woocommerce_add_to_cart_validation` : Validation des champs
- `woocommerce_add_cart_item_data` : Ajout des données au panier
- `woocommerce_before_calculate_totals` : Calcul du prix personnalisé
- `woocommerce_get_item_data` : Affichage dans le panier
- `woocommerce_checkout_create_order_line_item` : Sauvegarde dans la commande

## Compatibilité

### Produits simples

Fonctionne directement sur tous les produits simples WooCommerce.

### Produits variables

- Le plugin détecte automatiquement la variation sélectionnée
- Le prix au m² est celui de la variation active
- Le stock est vérifié au niveau de la variation

## Sécurité

Le plugin implémente les meilleures pratiques de sécurité WordPress :

- Validation des nonces pour toutes les soumissions de formulaire
- Sanitization de tous les inputs utilisateur
- Vérification des permissions AJAX
- Échappement des sorties HTML
- Protection contre l'accès direct aux fichiers

## Personnalisation

### Modifier le nombre de décimales

Dans `calculator.js`, ligne ~230 :

```javascript
formatPrice: function(price) {
	var decimals = wcCalculator.decimals || 2; // Modifier ici
	// ...
}
```

### Modifier le seuil de surface minimale

Dans `woocommerce-custom-size-calculator.php`, recherchez :

```php
if (isInStock === 0 && surface < 4.5) {
```

Remplacez `4.5` par la valeur souhaitée.

### Modifier le supplément

Dans le même fichier, recherchez :

```php
price = (basePriceSqm * 4.5) + 60;
```

Remplacez `60` par le montant du supplément souhaité.

## Support et développement

Pour signaler un bug ou demander une fonctionnalité, veuillez ouvrir une issue sur le dépôt GitHub du projet.

## Changelog

### Version 1.0.0
- Version initiale
- Calcul de prix basé sur les dimensions
- Support des produits simples et variables
- Gestion des produits hors stock
- Interface responsive
- Affichage dynamique des prix

## Licence

Ce plugin est distribué sous licence GPL v2 ou ultérieure.

## Crédits

Développé pour faciliter la vente de produits nécessitant des mesures personnalisées dans WooCommerce.

## FAQ

### Le plugin fonctionne-t-il avec mon thème ?

Oui, le plugin utilise les hooks standards WooCommerce et devrait fonctionner avec tous les thèmes compatibles WooCommerce.

### Puis-je désactiver le calculateur pour certains produits ?

Actuellement, le calculateur s'affiche sur tous les produits. Une fonctionnalité de désactivation sélective pourra être ajoutée dans une prochaine version.

### Les calculs sont-ils arrondis ?

Oui, les calculs sont arrondis à 2 décimales pour les prix et 4 décimales pour les surfaces afin d'assurer la précision.

### Le plugin est-il compatible avec les extensions de paiement ?

Oui, le plugin modifie uniquement le prix du produit dans le panier. Il est compatible avec toutes les extensions de paiement WooCommerce.

### Puis-je traduire le plugin ?

Oui, le plugin est prêt pour la traduction. Tous les textes utilisent le domaine de traduction `wc-custom-size-calculator`.
