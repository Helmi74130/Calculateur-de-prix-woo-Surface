<?php
/**
 * Plugin Name: WooCommerce Custom Size Price Calculator
 * Plugin URI: https://example.com
 * Description: Ajoute des champs de saisie personnalisés sur la fiche produit et recalcule dynamiquement le prix selon les mesures saisies par le client.
 * Version: 1.2.0
 * Author: Your Name
 * Author URI: https://example.com
 * Text Domain: wc-custom-size-calculator
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * WC tested up to: 9.3
 *
 * @package WC_Custom_Size_Calculator
 */

// Sécurité : empêcher l'accès direct au fichier
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Définir les constantes du plugin
define( 'WC_CALC_VERSION', '1.2.0' );
define( 'WC_CALC_PLUGIN_FILE', __FILE__ );
define( 'WC_CALC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WC_CALC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Charge les fichiers nécessaires
 */
function wc_calc_load_files() {
	require_once WC_CALC_PLUGIN_DIR . 'includes/class-wc-custom-size-calculator.php';
	require_once WC_CALC_PLUGIN_DIR . 'includes/class-wc-calculator-frontend.php';
	require_once WC_CALC_PLUGIN_DIR . 'includes/class-wc-calculator-cart.php';
	require_once WC_CALC_PLUGIN_DIR . 'includes/class-wc-calculator-ajax.php';
}

/**
 * Initialise le plugin
 */
function wc_calc_init() {
	// Charger les fichiers
	wc_calc_load_files();

	// Initialiser la classe principale
	WC_Custom_Size_Calculator::get_instance();
}
add_action( 'plugins_loaded', 'wc_calc_init' );

/**
 * Déclare la compatibilité avec WooCommerce HPOS (High-Performance Order Storage)
 */
add_action( 'before_woocommerce_init', function() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

/**
 * Hook d'activation du plugin
 */
function wc_calc_activate() {
	// Vérifier que WooCommerce est installé
	if ( ! class_exists( 'WooCommerce' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			esc_html__( 'Ce plugin nécessite WooCommerce pour fonctionner. Veuillez installer et activer WooCommerce avant d\'activer ce plugin.', 'wc-custom-size-calculator' ),
			esc_html__( 'Erreur d\'activation du plugin', 'wc-custom-size-calculator' ),
			array( 'back_link' => true )
		);
	}

	// Flush des règles de réécriture (si nécessaire)
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'wc_calc_activate' );

/**
 * Hook de désactivation du plugin
 */
function wc_calc_deactivate() {
	// Nettoyer les règles de réécriture
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'wc_calc_deactivate' );
