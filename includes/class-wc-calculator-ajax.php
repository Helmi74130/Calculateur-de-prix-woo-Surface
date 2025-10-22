<?php
/**
 * Classe AJAX pour les handlers AJAX
 *
 * @package WC_Custom_Size_Calculator
 */

// Sécurité : empêcher l'accès direct au fichier
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe de gestion des requêtes AJAX
 */
class WC_Calculator_Ajax {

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
		// Endpoint AJAX pour récupérer le prix de la variation
		add_action( 'wp_ajax_get_variation_price', array( $this, 'ajax_get_variation_price' ) );
		add_action( 'wp_ajax_nopriv_get_variation_price', array( $this, 'ajax_get_variation_price' ) );

		// Endpoint AJAX pour récupérer le stock
		add_action( 'wp_ajax_get_product_stock', array( $this, 'ajax_get_product_stock' ) );
		add_action( 'wp_ajax_nopriv_get_product_stock', array( $this, 'ajax_get_product_stock' ) );
	}

	/**
	 * AJAX : Récupère le prix d'une variation
	 */
	public function ajax_get_variation_price() {
		// Vérifier le nonce
		check_ajax_referer( 'wc_calculator_nonce', 'nonce' );

		$variation_id = isset( $_POST['variation_id'] ) ? intval( $_POST['variation_id'] ) : 0;

		if ( ! $variation_id ) {
			wp_send_json_error( array( 'message' => 'ID de variation invalide' ) );
		}

		$variation = wc_get_product( $variation_id );

		if ( ! $variation ) {
			wp_send_json_error( array( 'message' => 'Variation introuvable' ) );
		}

		$price = $variation->get_price();
		$is_available = WC_Custom_Size_Calculator::is_product_available( $variation );
		$requires_supplement = WC_Custom_Size_Calculator::requires_supplement( $variation );

		wp_send_json_success(
			array(
				'price'              => floatval( $price ),
				'is_available'       => $is_available,
				'requires_supplement' => $requires_supplement,
				'backorders_allowed' => $variation->backorders_allowed(),
			)
		);
	}

	/**
	 * AJAX : Récupère le stock du produit
	 */
	public function ajax_get_product_stock() {
		// Vérifier le nonce
		check_ajax_referer( 'wc_calculator_nonce', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;

		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => 'ID de produit invalide' ) );
		}

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			wp_send_json_error( array( 'message' => 'Produit introuvable' ) );
		}

		$stock_quantity = $product->get_stock_quantity();
		$is_available = WC_Custom_Size_Calculator::is_product_available( $product );
		$requires_supplement = WC_Custom_Size_Calculator::requires_supplement( $product );

		wp_send_json_success(
			array(
				'is_available'       => $is_available,
				'requires_supplement' => $requires_supplement,
				'stock_quantity'     => $stock_quantity,
				'backorders_allowed' => $product->backorders_allowed(),
			)
		);
	}
}
