<?php
/**
 * Classe Cart pour la gestion du panier et des commandes
 *
 * @package WC_Custom_Size_Calculator
 */

// Sécurité : empêcher l'accès direct au fichier
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe de gestion du panier et des commandes
 */
class WC_Calculator_Cart {

	/**
	 * Constructeur
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialise les hooks
	 */
	private function init_hooks() {
		// Valider les champs avant l'ajout au panier
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_custom_fields' ), 10, 3 );

		// Ajouter les données personnalisées au panier
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );

		// Modifier le prix dans le panier
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'calculate_custom_price' ), 10, 1 );

		// Afficher les données personnalisées dans le panier
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_data' ), 10, 2 );

		// Sauvegarder les données personnalisées dans la commande
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_item_data' ), 10, 4 );
	}

	/**
	 * Valide les champs personnalisés avant l'ajout au panier
	 *
	 * @param bool $passed Validation passée ou non.
	 * @param int  $product_id ID du produit.
	 * @param int  $quantity Quantité.
	 * @return bool
	 */
	public function validate_custom_fields( $passed, $product_id, $quantity ) {
		// Vérifier le nonce
		if ( ! isset( $_POST['wc_calculator_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wc_calculator_nonce'] ) ), 'wc_calculator_add_to_cart' ) ) {
			// Si le nonce n'est pas présent, ce n'est peut-être pas notre formulaire
			return $passed;
		}

		// Vérifier que tous les champs sont remplis
		$fields = array( 'calc_field_a', 'calc_field_b', 'calc_field_c', 'calc_field_d', 'calc_field_e', 'calc_field_length' );

		foreach ( $fields as $field ) {
			if ( ! isset( $_POST[ $field ] ) || $_POST[ $field ] === '' ) {
				wc_add_notice( __( 'Veuillez remplir tous les champs de mesure.', 'wc-custom-size-calculator' ), 'error' );
				return false;
			}

			$value = floatval( $_POST[ $field ] );
			if ( $value <= 0 ) {
				wc_add_notice( __( 'Toutes les mesures doivent être supérieures à 0.', 'wc-custom-size-calculator' ), 'error' );
				return false;
			}
		}

		// Vérifier que les champs calculés sont présents
		if ( ! isset( $_POST['calc_surface'] ) || ! isset( $_POST['calc_price'] ) ) {
			wc_add_notice( __( 'Erreur de calcul. Veuillez réessayer.', 'wc-custom-size-calculator' ), 'error' );
			return false;
		}

		return $passed;
	}

	/**
	 * Ajoute les données personnalisées au panier
	 *
	 * @param array $cart_item_data Données du produit dans le panier.
	 * @param int   $product_id ID du produit.
	 * @return array
	 */
	public function add_cart_item_data( $cart_item_data, $product_id ) {
		// Vérifier le nonce
		if ( ! isset( $_POST['wc_calculator_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wc_calculator_nonce'] ) ), 'wc_calculator_add_to_cart' ) ) {
			return $cart_item_data;
		}

		// Sauvegarder les valeurs saisies
		if ( isset( $_POST['calc_field_a'] ) ) {
			$cart_item_data['calc_field_a'] = floatval( $_POST['calc_field_a'] );
		}
		if ( isset( $_POST['calc_field_b'] ) ) {
			$cart_item_data['calc_field_b'] = floatval( $_POST['calc_field_b'] );
		}
		if ( isset( $_POST['calc_field_c'] ) ) {
			$cart_item_data['calc_field_c'] = floatval( $_POST['calc_field_c'] );
		}
		if ( isset( $_POST['calc_field_d'] ) ) {
			$cart_item_data['calc_field_d'] = floatval( $_POST['calc_field_d'] );
		}
		if ( isset( $_POST['calc_field_e'] ) ) {
			$cart_item_data['calc_field_e'] = floatval( $_POST['calc_field_e'] );
		}
		if ( isset( $_POST['calc_field_length'] ) ) {
			$cart_item_data['calc_field_length'] = floatval( $_POST['calc_field_length'] );
		}

		// Sauvegarder les valeurs calculées
		if ( isset( $_POST['calc_developed'] ) ) {
			$cart_item_data['calc_developed'] = floatval( $_POST['calc_developed'] );
		}
		if ( isset( $_POST['calc_surface'] ) ) {
			$cart_item_data['calc_surface'] = floatval( $_POST['calc_surface'] );
		}
		if ( isset( $_POST['calc_price'] ) ) {
			$cart_item_data['calc_price'] = floatval( $_POST['calc_price'] );
		}
		if ( isset( $_POST['calc_base_price_sqm'] ) ) {
			$cart_item_data['calc_base_price_sqm'] = floatval( $_POST['calc_base_price_sqm'] );
		}

		// Ajouter un identifiant unique pour que WooCommerce considère chaque ajout comme un article distinct
		$cart_item_data['unique_key'] = md5( microtime() . wp_rand() );

		return $cart_item_data;
	}

	/**
	 * Modifie le prix du produit dans le panier
	 *
	 * @param WC_Cart $cart Objet du panier.
	 */
	public function calculate_custom_price( $cart ) {
		// Éviter les boucles infinies
		if ( did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
			return;
		}

		// Parcourir tous les articles du panier
		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			// Vérifier si cet article a des données personnalisées
			if ( isset( $cart_item['calc_price'] ) ) {
				$custom_price = floatval( $cart_item['calc_price'] );

				// Modifier le prix
				$cart_item['data']->set_price( $custom_price );
			}
		}
	}

	/**
	 * Affiche les données personnalisées dans le panier
	 *
	 * @param array $item_data Données de l'article.
	 * @param array $cart_item Article du panier.
	 * @return array
	 */
	public function display_cart_item_data( $item_data, $cart_item ) {
		// Afficher les mesures saisies
		if ( isset( $cart_item['calc_field_a'] ) ) {
			$item_data[] = array(
				'key'   => __( 'A', 'wc-custom-size-calculator' ),
				'value' => $cart_item['calc_field_a'] . ' mm',
			);
		}
		if ( isset( $cart_item['calc_field_b'] ) ) {
			$item_data[] = array(
				'key'   => __( 'B', 'wc-custom-size-calculator' ),
				'value' => $cart_item['calc_field_b'] . ' mm',
			);
		}
		if ( isset( $cart_item['calc_field_c'] ) ) {
			$item_data[] = array(
				'key'   => __( 'C', 'wc-custom-size-calculator' ),
				'value' => $cart_item['calc_field_c'] . ' mm',
			);
		}
		if ( isset( $cart_item['calc_field_d'] ) ) {
			$item_data[] = array(
				'key'   => __( 'D', 'wc-custom-size-calculator' ),
				'value' => $cart_item['calc_field_d'] . ' mm',
			);
		}
		if ( isset( $cart_item['calc_field_e'] ) ) {
			$item_data[] = array(
				'key'   => __( 'E', 'wc-custom-size-calculator' ),
				'value' => $cart_item['calc_field_e'] . ' mm',
			);
		}
		if ( isset( $cart_item['calc_field_length'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Longueur', 'wc-custom-size-calculator' ),
				'value' => $cart_item['calc_field_length'] . ' mm',
			);
		}

		// Afficher le développé
		if ( isset( $cart_item['calc_developed'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Développé', 'wc-custom-size-calculator' ),
				'value' => $cart_item['calc_developed'] . ' mm',
			);
		}

		// Afficher la surface calculée
		if ( isset( $cart_item['calc_surface'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Surface', 'wc-custom-size-calculator' ),
				'value' => number_format( $cart_item['calc_surface'], 2, wc_get_price_decimal_separator(), wc_get_price_thousand_separator() ) . ' m²',
			);
		}

		// Afficher le prix au m²
		if ( isset( $cart_item['calc_base_price_sqm'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Prix au m²', 'wc-custom-size-calculator' ),
				'value' => wc_price( $cart_item['calc_base_price_sqm'] ),
			);
		}

		return $item_data;
	}

	/**
	 * Sauvegarde les données personnalisées dans la commande
	 *
	 * @param WC_Order_Item_Product $item Article de commande.
	 * @param string                $cart_item_key Clé de l'article dans le panier.
	 * @param array                 $values Valeurs du panier.
	 * @param WC_Order              $order Commande.
	 */
	public function save_order_item_data( $item, $cart_item_key, $values, $order ) {
		// Sauvegarder toutes les données personnalisées
		if ( isset( $values['calc_field_a'] ) ) {
			$item->add_meta_data( __( 'A', 'wc-custom-size-calculator' ), $values['calc_field_a'] . ' mm' );
		}
		if ( isset( $values['calc_field_b'] ) ) {
			$item->add_meta_data( __( 'B', 'wc-custom-size-calculator' ), $values['calc_field_b'] . ' mm' );
		}
		if ( isset( $values['calc_field_c'] ) ) {
			$item->add_meta_data( __( 'C', 'wc-custom-size-calculator' ), $values['calc_field_c'] . ' mm' );
		}
		if ( isset( $values['calc_field_d'] ) ) {
			$item->add_meta_data( __( 'D', 'wc-custom-size-calculator' ), $values['calc_field_d'] . ' mm' );
		}
		if ( isset( $values['calc_field_e'] ) ) {
			$item->add_meta_data( __( 'E', 'wc-custom-size-calculator' ), $values['calc_field_e'] . ' mm' );
		}
		if ( isset( $values['calc_field_length'] ) ) {
			$item->add_meta_data( __( 'Longueur', 'wc-custom-size-calculator' ), $values['calc_field_length'] . ' mm' );
		}
		if ( isset( $values['calc_developed'] ) ) {
			$item->add_meta_data( __( 'Développé', 'wc-custom-size-calculator' ), $values['calc_developed'] . ' mm' );
		}
		if ( isset( $values['calc_surface'] ) ) {
			$item->add_meta_data( __( 'Surface', 'wc-custom-size-calculator' ), number_format( $values['calc_surface'], 2, wc_get_price_decimal_separator(), wc_get_price_thousand_separator() ) . ' m²' );
		}
		if ( isset( $values['calc_base_price_sqm'] ) ) {
			$item->add_meta_data( __( 'Prix au m²', 'wc-custom-size-calculator' ), wc_price( $values['calc_base_price_sqm'] ) );
		}
		if ( isset( $values['calc_price'] ) ) {
			$item->add_meta_data( __( 'Prix total calculé', 'wc-custom-size-calculator' ), wc_price( $values['calc_price'] ) );
		}
	}
}
