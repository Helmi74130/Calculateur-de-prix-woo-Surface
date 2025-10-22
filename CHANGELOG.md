# Changelog

Toutes les modifications notables de ce projet seront documentées dans ce fichier.

## [1.2.0] - 2025-10-22

### Ajouté
- Support complet des backorders (commandes en arriéré) pour les produits à stock zéro
- Filtre `woocommerce_product_is_in_stock` pour forcer les produits en "in stock" quand les backorders sont autorisés
- Filtre `woocommerce_product_get_stock_status` pour maintenir le statut "instock" avec backorders activés
- Filtre `woocommerce_available_variation` pour enrichir les données de variation avec `backorders_allowed`
- Nouveau message informatif pour les clients quand les backorders sont disponibles
- Message d'avertissement quand le produit est hors stock sans backorders

### Modifié
- Amélioration de la logique JavaScript pour gérer correctement les backorders sur les variations
- Le calcul de `requires_supplement` prend maintenant en compte le statut des backorders
- Le calcul de `is_available` considère maintenant les backorders comme disponibles

### Corrigé
- **ISSUE CRITIQUE**: Les produits avec backorders autorisés et stock à 0 sont maintenant correctement traités comme disponibles
- Les produits avec backorders ne déclenchent plus le supplément pour surface < 4.5 m²
- Le statut "out of stock" n'est plus automatiquement appliqué quand les backorders sont activés

### Technique
- Implémentation conforme à la documentation WooCommerce sur la gestion des backorders
- Utilisation du hook `woocommerce_product_backorders_allowed` pour une détection fiable
- Les variations transmettent maintenant correctement `backorders_allowed` au JavaScript

## [1.1.0] - Précédent

### Corrigé
- Incompatibilité avec WooCommerce
- Gestion du stock améliorée

## [1.0.0] - Initial

### Ajouté
- Création du plugin WooCommerce Custom Size Price Calculator
- Calcul de prix basé sur les dimensions personnalisées
- Gestion des mesures en millimètres (A, B, C, D, E, Longueur)
- Calcul automatique de la surface en m²
- Affichage dynamique du prix estimé
- Supplément pour surfaces < 4.5 m² quand hors stock
