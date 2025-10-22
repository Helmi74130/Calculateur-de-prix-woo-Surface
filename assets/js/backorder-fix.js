/**
 * WooCommerce Custom Size Price Calculator - Backorder Fix
 * Empêche l'alerte JavaScript de WooCommerce qui bloque l'ajout au panier des produits hors stock avec backorders
 */

(function($) {
	'use strict';

	/**
	 * Solution pour autoriser l'ajout au panier des produits hors stock avec backorders activés
	 */
	var BackorderFix = {

		/**
		 * Initialisation
		 */
		init: function() {
			// Attendre que le DOM et WooCommerce soient prêts
			$(document).ready(function() {
				BackorderFix.interceptAlert();
				BackorderFix.forceEnableAddToCart();
				BackorderFix.handleVariationChanges();
			});
		},

		/**
		 * Intercepte et bloque l'alerte WooCommerce pour les produits avec backorders
		 */
		interceptAlert: function() {
			// Sauvegarder la fonction alert originale
			var originalAlert = window.alert;

			// Surcharger window.alert
			window.alert = function(message) {
				// Vérifier si c'est l'alerte de WooCommerce pour produit indisponible
				var isWooCommerceUnavailableAlert = false;

				// Messages possibles de WooCommerce (en différentes langues)
				var unavailableMessages = [
					'Sorry, this product is unavailable',
					'Désolé, ce produit est indisponible',
					'unavailable',
					'indisponible'
				];

				// Vérifier si le message correspond à l'alerte WooCommerce
				if (message && typeof message === 'string') {
					for (var i = 0; i < unavailableMessages.length; i++) {
						if (message.toLowerCase().indexOf(unavailableMessages[i].toLowerCase()) !== -1) {
							isWooCommerceUnavailableAlert = true;
							break;
						}
					}
				}

				// Si c'est l'alerte WooCommerce ET que les backorders sont autorisés, bloquer l'alerte
				if (isWooCommerceUnavailableAlert && BackorderFix.hasBackordersEnabled()) {
					console.log('[Backorder Fix] Alerte WooCommerce bloquée - Backorders autorisés');
					return; // Ne pas afficher l'alerte
				}

				// Sinon, afficher l'alerte normalement
				originalAlert.call(window, message);
			};
		},

		/**
		 * Vérifie si les backorders sont activés pour la variation actuelle
		 */
		hasBackordersEnabled: function() {
			var $variationForm = $('.variations_form');

			if ($variationForm.length) {
				// Récupérer les données de la variation actuelle
				var variationData = $variationForm.data('product_variations');
				var currentVariation = $variationForm.find('input[name="variation_id"]').val();

				if (currentVariation && variationData) {
					// Chercher la variation actuelle dans les données
					for (var i = 0; i < variationData.length; i++) {
						if (variationData[i].variation_id == currentVariation) {
							return variationData[i].backorders_allowed === true;
						}
					}
				}
			}

			// Pour les produits simples, vérifier le champ caché
			var $calcIsAvailable = $('#calc_is_available');
			if ($calcIsAvailable.length && $calcIsAvailable.val() == '1') {
				// Si calc_is_available est à 1, c'est que le produit est disponible (stock ou backorders)
				var $calcRequiresSupplement = $('#calc_requires_supplement');
				// Si requires_supplement est à 0, les backorders sont probablement autorisés
				return $calcRequiresSupplement.length && $calcRequiresSupplement.val() == '0';
			}

			return false;
		},

		/**
		 * Force l'activation du bouton "Ajouter au panier" pour les variations avec backorders
		 */
		forceEnableAddToCart: function() {
			var $variationForm = $('.variations_form');

			if ($variationForm.length) {
				// Écouter l'événement found_variation
				$variationForm.on('found_variation', function(event, variation) {
					// Petit délai pour laisser WooCommerce faire ses traitements
					setTimeout(function() {
						if (variation.backorders_allowed) {
							var $button = $('.single_add_to_cart_button');

							// Retirer les classes qui désactivent le bouton
							$button.removeClass('disabled wc-variation-is-unavailable');

							// S'assurer que le bouton est actif
							$button.prop('disabled', false);

							// Forcer l'attribut aria-disabled à false
							$button.attr('aria-disabled', 'false');

							console.log('[Backorder Fix] Bouton activé pour variation avec backorders');
						}
					}, 50);
				});

				// Intercepter aussi l'événement show_variation qui est appelé par WooCommerce
				$variationForm.on('show_variation', function(event, variation) {
					setTimeout(function() {
						if (variation.backorders_allowed) {
							var $button = $('.single_add_to_cart_button');
							$button.removeClass('disabled wc-variation-is-unavailable');
							$button.prop('disabled', false);
							$button.attr('aria-disabled', 'false');
						}
					}, 50);
				});
			}
		},

		/**
		 * Gère les changements de variation
		 */
		handleVariationChanges: function() {
			var $variationForm = $('.variations_form');

			if ($variationForm.length) {
				// Surveiller continuellement l'état du bouton
				var monitorButton = function() {
					var variation_id = $variationForm.find('input[name="variation_id"]').val();

					if (variation_id) {
						var variationData = $variationForm.data('product_variations');

						if (variationData) {
							for (var i = 0; i < variationData.length; i++) {
								if (variationData[i].variation_id == variation_id) {
									if (variationData[i].backorders_allowed) {
										var $button = $('.single_add_to_cart_button');

										// Vérifier si le bouton a été désactivé
										if ($button.hasClass('disabled') || $button.hasClass('wc-variation-is-unavailable')) {
											$button.removeClass('disabled wc-variation-is-unavailable');
											$button.prop('disabled', false);
											$button.attr('aria-disabled', 'false');
										}
									}
									break;
								}
							}
						}
					}
				};

				// Surveiller toutes les 100ms (léger et efficace)
				setInterval(monitorButton, 100);
			}
		}
	};

	// Initialiser le fix
	BackorderFix.init();

})(jQuery);
