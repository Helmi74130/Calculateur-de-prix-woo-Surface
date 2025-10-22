<?php
/**
 * Plugin Name: WooCommerce Custom Size Price Calculator
 * Plugin URI: https://example.com
 * Description: Ajoute des champs de saisie personnalisés sur la fiche produit et recalcule dynamiquement le prix selon les mesures saisies par le client.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * Text Domain: wc-custom-size-calculator
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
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
	 * Version du plugin
	 *
	 * @var string
	 */
	const VERSION = '1.0.0';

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
		// Vérifier que WooCommerce est actif
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Initialise le plugin
	 */
	public function init() {
		// Vérifier que WooCommerce est actif
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		// Charger les scripts et styles
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// Afficher les champs personnalisés sur la page produit
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'display_custom_fields' ) );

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

		// Endpoint AJAX pour récupérer le prix de la variation
		add_action( 'wp_ajax_get_variation_price', array( $this, 'ajax_get_variation_price' ) );
		add_action( 'wp_ajax_nopriv_get_variation_price', array( $this, 'ajax_get_variation_price' ) );

		// Endpoint AJAX pour récupérer le stock
		add_action( 'wp_ajax_get_product_stock', array( $this, 'ajax_get_product_stock' ) );
		add_action( 'wp_ajax_nopriv_get_product_stock', array( $this, 'ajax_get_product_stock' ) );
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
			plugin_dir_url( __FILE__ ) . 'assets/css/calculator.css',
			array(),
			self::VERSION
		);

		// Script JavaScript
		wp_enqueue_script(
			'wc-custom-size-calculator',
			plugin_dir_url( __FILE__ ) . 'assets/js/calculator.js',
			array( 'jquery' ),
			self::VERSION,
			true
		);

		// Passer des variables au JavaScript
		wp_localize_script(
			'wc-custom-size-calculator',
			'wcCalculator',
			array(
				'ajax_url'       => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'wc_calculator_nonce' ),
				'currency_symbol' => get_woocommerce_currency_symbol(),
				'decimal_sep'    => wc_get_price_decimal_separator(),
				'thousand_sep'   => wc_get_price_thousand_separator(),
				'decimals'       => wc_get_price_decimals(),
			)
		);
	}

	/**
	 * Affiche les champs personnalisés sur la page produit
	 */
	public function display_custom_fields() {
		global $product;

		if ( ! $product ) {
			return;
		}

		// Récupérer le prix du produit (prix au m²)
		$price_per_sqm = $product->get_price();

		// Récupérer le stock
		$stock_status = $product->get_stock_status();
		$stock_quantity = $product->get_stock_quantity();
		$is_in_stock = $stock_status === 'instock' && ( $stock_quantity === null || $stock_quantity > 0 );

		?>
		<div class="wc-custom-size-calculator">
			<h3><?php esc_html_e( 'Veuillez entrer vos mesures en millimètres :', 'wc-custom-size-calculator' ); ?></h3>

			<div class="calculator-fields">
				<div class="calculator-row">
					<div class="calculator-field">
						<label for="calc_field_a"><?php esc_html_e( 'A (mm)', 'wc-custom-size-calculator' ); ?></label>
						<input type="number" id="calc_field_a" name="calc_field_a" min="0" step="1" value="" required />
					</div>
					<div class="calculator-field">
						<label for="calc_field_b"><?php esc_html_e( 'B (mm)', 'wc-custom-size-calculator' ); ?></label>
						<input type="number" id="calc_field_b" name="calc_field_b" min="0" step="1" value="" required />
					</div>
					<div class="calculator-field">
						<label for="calc_field_c"><?php esc_html_e( 'C (mm)', 'wc-custom-size-calculator' ); ?></label>
						<input type="number" id="calc_field_c" name="calc_field_c" min="0" step="1" value="" required />
					</div>
				</div>

				<div class="calculator-row">
					<div class="calculator-field">
						<label for="calc_field_d"><?php esc_html_e( 'D (mm)', 'wc-custom-size-calculator' ); ?></label>
						<input type="number" id="calc_field_d" name="calc_field_d" min="0" step="1" value="" required />
					</div>
					<div class="calculator-field">
						<label for="calc_field_e"><?php esc_html_e( 'E (mm)', 'wc-custom-size-calculator' ); ?></label>
						<input type="number" id="calc_field_e" name="calc_field_e" min="0" step="1" value="" required />
					</div>
					<div class="calculator-field">
						<label for="calc_field_length"><?php esc_html_e( 'Longueur (mm)', 'wc-custom-size-calculator' ); ?></label>
						<input type="number" id="calc_field_length" name="calc_field_length" min="0" step="1" value="" required />
					</div>
				</div>
			</div>

			<!-- Champs cachés pour stocker les valeurs calculées -->
			<input type="hidden" id="calc_surface" name="calc_surface" value="" />
			<input type="hidden" id="calc_price" name="calc_price" value="" />
			<input type="hidden" id="calc_developed" name="calc_developed" value="" />
			<input type="hidden" id="calc_base_price_sqm" name="calc_base_price_sqm" value="<?php echo esc_attr( $price_per_sqm ); ?>" />
			<input type="hidden" id="calc_is_in_stock" name="calc_is_in_stock" value="<?php echo $is_in_stock ? '1' : '0'; ?>" />
			<input type="hidden" id="calc_product_id" name="calc_product_id" value="<?php echo esc_attr( $product->get_id() ); ?>" />

			<!-- Nonce pour la sécurité -->
			<?php wp_nonce_field( 'wc_calculator_add_to_cart', 'wc_calculator_nonce' ); ?>

			<!-- Résultats du calcul -->
			<div class="calculator-results" style="display:none;">
				<div class="result-row">
					<strong><?php esc_html_e( 'Développé :', 'wc-custom-size-calculator' ); ?></strong>
					<span id="result_developed">0</span> mm
				</div>
				<div class="result-row">
					<strong><?php esc_html_e( 'Surface :', 'wc-custom-size-calculator' ); ?></strong>
					<span id="result_surface">0</span> m²
				</div>
				<div class="result-row result-price">
					<strong><?php esc_html_e( 'Prix estimé :', 'wc-custom-size-calculator' ); ?></strong>
					<span id="result_price">0</span>
				</div>
				<div class="result-info" id="result_info" style="display:none;">
					<p class="info-message"></p>
				</div>
			</div>
		</div>
		<?php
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
		$stock_status = $variation->get_stock_status();
		$stock_quantity = $variation->get_stock_quantity();
		$is_in_stock = $stock_status === 'instock' && ( $stock_quantity === null || $stock_quantity > 0 );

		wp_send_json_success( array(
			'price' => floatval( $price ),
			'is_in_stock' => $is_in_stock,
		) );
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

		$stock_status = $product->get_stock_status();
		$stock_quantity = $product->get_stock_quantity();
		$is_in_stock = $stock_status === 'instock' && ( $stock_quantity === null || $stock_quantity > 0 );

		wp_send_json_success( array(
			'is_in_stock' => $is_in_stock,
			'stock_quantity' => $stock_quantity,
		) );
	}
}

// Initialiser le plugin
WC_Custom_Size_Calculator::get_instance();
