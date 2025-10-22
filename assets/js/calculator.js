/**
 * WooCommerce Custom Size Price Calculator
 * Script de calcul dynamique du prix
 */

(function($) {
	'use strict';

	/**
	 * Classe principale du calculateur
	 */
	var WCCalculator = {

		/**
		 * Initialise le calculateur
		 */
		init: function() {
			this.cache();
			this.bindEvents();
			this.handleVariations();
		},

		/**
		 * Met en cache les sélecteurs jQuery
		 */
		cache: function() {
			this.$fields = {
				a: $('#calc_field_a'),
				b: $('#calc_field_b'),
				c: $('#calc_field_c'),
				d: $('#calc_field_d'),
				e: $('#calc_field_e'),
				length: $('#calc_field_length')
			};

			this.$hiddenFields = {
				surface: $('#calc_surface'),
				price: $('#calc_price'),
				developed: $('#calc_developed'),
				basePriceSqm: $('#calc_base_price_sqm'),
				isInStock: $('#calc_is_in_stock'),
				productId: $('#calc_product_id')
			};

			this.$results = {
				container: $('.calculator-results'),
				developed: $('#result_developed'),
				surface: $('#result_surface'),
				price: $('#result_price'),
				info: $('#result_info')
			};

			this.$addToCartButton = $('.single_add_to_cart_button');
			this.$variationForm = $('.variations_form');
		},

		/**
		 * Lie les événements
		 */
		bindEvents: function() {
			var self = this;

			// Événement sur les champs de mesure
			$.each(this.$fields, function(key, $field) {
				$field.on('input change', function() {
					self.calculate();
				});
			});

			// Désactiver le bouton "Ajouter au panier" si les champs ne sont pas remplis
			this.$addToCartButton.on('click', function(e) {
				if (!self.validateFields()) {
					e.preventDefault();
					alert('Veuillez remplir tous les champs de mesure.');
					return false;
				}
			});
		},

		/**
		 * Gère les variations de produits
		 */
		handleVariations: function() {
			var self = this;

			if (this.$variationForm.length) {
				// Écouter les changements de variation
				this.$variationForm.on('found_variation', function(event, variation) {
					// Mettre à jour le prix de base et le stock
					self.$hiddenFields.basePriceSqm.val(variation.display_price);

					// Vérifier le stock de la variation
					var isInStock = variation.is_in_stock ? 1 : 0;
					self.$hiddenFields.isInStock.val(isInStock);

					// Recalculer
					self.calculate();
				});

				// Réinitialiser quand la variation est effacée
				this.$variationForm.on('reset_data', function() {
					self.$results.container.hide();
				});
			}
		},

		/**
		 * Valide que tous les champs sont remplis
		 */
		validateFields: function() {
			var allFilled = true;

			$.each(this.$fields, function(key, $field) {
				var value = parseFloat($field.val());
				if (isNaN(value) || value <= 0) {
					allFilled = false;
					return false; // break
				}
			});

			return allFilled;
		},

		/**
		 * Récupère les valeurs des champs
		 */
		getValues: function() {
			return {
				a: parseFloat(this.$fields.a.val()) || 0,
				b: parseFloat(this.$fields.b.val()) || 0,
				c: parseFloat(this.$fields.c.val()) || 0,
				d: parseFloat(this.$fields.d.val()) || 0,
				e: parseFloat(this.$fields.e.val()) || 0,
				length: parseFloat(this.$fields.length.val()) || 0
			};
		},

		/**
		 * Effectue les calculs
		 */
		calculate: function() {
			// Vérifier que tous les champs sont remplis
			if (!this.validateFields()) {
				this.$results.container.hide();
				return;
			}

			// Récupérer les valeurs
			var values = this.getValues();
			var basePriceSqm = parseFloat(this.$hiddenFields.basePriceSqm.val()) || 0;
			var isInStock = parseInt(this.$hiddenFields.isInStock.val()) || 0;

			// Si le prix de base n'est pas défini, ne pas calculer
			if (basePriceSqm <= 0) {
				this.$results.container.hide();
				return;
			}

			// Calcul du développé (somme de A, B, C, D, E)
			var developed = values.a + values.b + values.c + values.d + values.e;

			// Calcul de la surface en m²
			// Surface = (Développé / 1000) × (Longueur / 1000)
			var surface = (developed / 1000) * (values.length / 1000);

			// Calcul du prix
			var price = surface * basePriceSqm;
			var hasSuplement = false;
			var supplementInfo = '';

			// Cas spécial : produit hors stock et surface < 4.5 m²
			if (isInStock === 0 && surface < 4.5) {
				price = (basePriceSqm * 4.5) + 60;
				hasSuplement = true;
				supplementInfo = 'Supplément appliqué (produit hors stock et surface < 4.5 m²) : surface minimale facturée 4.5 m² + 60€';
			}

			// Mettre à jour les champs cachés
			this.$hiddenFields.developed.val(developed.toFixed(2));
			this.$hiddenFields.surface.val(surface.toFixed(4));
			this.$hiddenFields.price.val(price.toFixed(2));

			// Afficher les résultats
			this.displayResults(developed, surface, price, hasSuplement, supplementInfo);
		},

		/**
		 * Affiche les résultats
		 */
		displayResults: function(developed, surface, price, hasSuplement, supplementInfo) {
			// Formater les nombres
			var formattedDeveloped = this.formatNumber(developed, 0);
			var formattedSurface = this.formatNumber(surface, 2);
			var formattedPrice = this.formatPrice(price);

			// Mettre à jour l'affichage
			this.$results.developed.text(formattedDeveloped);
			this.$results.surface.text(formattedSurface);
			this.$results.price.html(formattedPrice);

			// Afficher les informations supplémentaires
			if (hasSuplement) {
				this.$results.info.find('.info-message').text(supplementInfo);
				this.$results.info.show();
			} else {
				this.$results.info.hide();
			}

			// Afficher le conteneur des résultats
			this.$results.container.fadeIn();
		},

		/**
		 * Formate un nombre
		 */
		formatNumber: function(number, decimals) {
			var decimalSep = wcCalculator.decimal_sep || '.';
			var thousandSep = wcCalculator.thousand_sep || ',';

			// Arrondir au nombre de décimales
			number = parseFloat(number).toFixed(decimals);

			// Séparer partie entière et décimale
			var parts = number.split('.');
			var integerPart = parts[0];
			var decimalPart = parts.length > 1 ? parts[1] : '';

			// Ajouter les séparateurs de milliers
			integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, thousandSep);

			// Reconstruire le nombre
			if (decimals > 0 && decimalPart) {
				return integerPart + decimalSep + decimalPart;
			}

			return integerPart;
		},

		/**
		 * Formate un prix
		 */
		formatPrice: function(price) {
			var symbol = wcCalculator.currency_symbol || '€';
			var decimals = wcCalculator.decimals || 2;
			var formattedNumber = this.formatNumber(price, decimals);

			// Format : montant + symbole (standard français)
			return formattedNumber + ' ' + symbol;
		}
	};

	/**
	 * Initialisation au chargement du DOM
	 */
	$(document).ready(function() {
		WCCalculator.init();
	});

})(jQuery);
