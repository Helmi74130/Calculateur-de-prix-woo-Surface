<?php
/**
 * Classe principale du plugin WC Custom Size Calculator
 *
 * @package WC_Custom_Size_Calculator
 */

// Sécurité : empêcher l'accès direct au fichier
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe principale du plugin
 */
class WC_Custom_Size_Calculator {

	/**
	 * Instance unique du plugin (Singleton)
	 *
	 * @var WC_Custom_Size_Calculator
	 */
	private static $instance = null;

	/**
	 * Instance de la classe Frontend
	 *
	 * @var WC_Calculator_Frontend
	 */
	public $frontend;

	/**
	 * Instance de la classe Cart
	 *
	 * @var WC_Calculator_Cart
	 */
	public $cart;

	/**
	 * Instance de la classe AJAX
	 *
	 * @var WC_Calculator_Ajax
	 */
	public $ajax;

	/**
	 * Récupère l'instance unique du plugin
	 *
	 * @return WC_Custom_Size_Calculator
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructeur privé (Singleton)
	 */
	private function __construct() {
		$this->init();
	}

	/**
	 * Initialise le plugin
	 */
	public function init() {
		// Vérifier que WooCommerce est actif
		if ( ! $this->is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		// Initialiser les composants
		$this->init_components();

		// Charger les scripts et styles
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// Charger la textdomain pour les traductions
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Vérifie si WooCommerce est actif
	 *
	 * @return bool
	 */
	private function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Initialise les composants du plugin
	 */
	private function init_components() {
		// Initialiser le frontend
		$this->frontend = new WC_Calculator_Frontend();

		// Initialiser le panier et les commandes
		$this->cart = new WC_Calculator_Cart();

		// Initialiser les handlers AJAX
		$this->ajax = new WC_Calculator_Ajax();
	}

	/**
	 * Charge les scripts et styles
	 */
	public function enqueue_scripts() {
		// Charger uniquement sur les pages produit
		if ( ! is_product() ) {
			return;
		}

		// Style CSS
		wp_enqueue_style(
			'wc-custom-size-calculator',
			WC_CALC_PLUGIN_URL . 'assets/css/calculator.css',
			array(),
			WC_CALC_VERSION
		);

		// Script JavaScript
		wp_enqueue_script(
			'wc-custom-size-calculator',
			WC_CALC_PLUGIN_URL . 'assets/js/calculator.js',
			array( 'jquery' ),
			WC_CALC_VERSION,
			true
		);

		// Passer des variables au JavaScript
		wp_localize_script(
			'wc-custom-size-calculator',
			'wcCalculator',
			array(
				'ajax_url'        => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'wc_calculator_nonce' ),
				'currency_symbol' => get_woocommerce_currency_symbol(),
				'decimal_sep'     => wc_get_price_decimal_separator(),
				'thousand_sep'    => wc_get_price_thousand_separator(),
				'decimals'        => wc_get_price_decimals(),
			)
		);
	}

	/**
	 * Charge la textdomain pour les traductions
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'wc-custom-size-calculator',
			false,
			dirname( plugin_basename( WC_CALC_PLUGIN_FILE ) ) . '/languages'
		);
	}

	/**
	 * Notice si WooCommerce n'est pas actif
	 */
	public function woocommerce_missing_notice() {
		?>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'WooCommerce Custom Size Price Calculator nécessite WooCommerce pour fonctionner. Veuillez installer et activer WooCommerce.', 'wc-custom-size-calculator' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Vérifie si un produit est disponible (en stock ou backorders autorisés)
	 *
	 * @param WC_Product $product Le produit à vérifier.
	 * @return bool
	 */
	public static function is_product_available( $product ) {
		if ( ! $product ) {
			return false;
		}

		// Vérifier si le produit gère le stock
		if ( ! $product->managing_stock() ) {
			// Si le stock n'est pas géré, vérifier simplement le stock status
			return $product->is_in_stock();
		}

		// Si le stock est géré, vérifier la quantité et les backorders
		$stock_quantity = $product->get_stock_quantity();
		$backorders_allowed = $product->backorders_allowed();

		// Le produit est disponible si :
		// 1. Il y a du stock (stock_quantity > 0)
		// 2. OU les backorders sont autorisés (peu importe la quantité)
		return ( $stock_quantity > 0 ) || $backorders_allowed;
	}

	/**
	 * Vérifie si le produit nécessite un supplément (hors stock et pas de backorders)
	 *
	 * @param WC_Product $product Le produit à vérifier.
	 * @return bool
	 */
	public static function requires_supplement( $product ) {
		if ( ! $product ) {
			return false;
		}

		// Si les backorders sont autorisés, pas de supplément
		if ( $product->backorders_allowed() ) {
			return false;
		}

		// Si le produit ne gère pas le stock, utiliser le stock status
		if ( ! $product->managing_stock() ) {
			return ! $product->is_in_stock();
		}

		// Si le stock est géré, vérifier la quantité
		$stock_quantity = $product->get_stock_quantity();
		return $stock_quantity <= 0;
	}
}
