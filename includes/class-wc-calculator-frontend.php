<?php
/**
 * Classe Frontend pour l'affichage des champs du calculateur
 *
 * @package WC_Custom_Size_Calculator
 */

// Sécurité : empêcher l'accès direct au fichier
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe de gestion de l'affichage frontend
 */
class WC_Calculator_Frontend {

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
		// Afficher les champs personnalisés sur la page produit
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'display_custom_fields' ) );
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

		// Vérifier si le produit est disponible (stock ou backorders)
		$is_available = WC_Custom_Size_Calculator::is_product_available( $product );
		$requires_supplement = WC_Custom_Size_Calculator::requires_supplement( $product );

		// Pour le debug
		$stock_quantity = $product->get_stock_quantity();
		$backorders_allowed = $product->backorders_allowed();
		$stock_status = $product->get_stock_status();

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
			<input type="hidden" id="calc_requires_supplement" name="calc_requires_supplement" value="<?php echo $requires_supplement ? '1' : '0'; ?>" />
			<input type="hidden" id="calc_is_available" name="calc_is_available" value="<?php echo $is_available ? '1' : '0'; ?>" />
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

			<?php if ( $backorders_allowed ) : ?>
				<div class="calculator-notice calculator-backorder-notice" style="margin-top: 10px; padding: 10px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 4px;">
					<p style="margin: 0; font-size: 13px; color: #0c5460;">
						<strong>ℹ️ Commande en arriéré disponible :</strong> Ce produit accepte les commandes même si le stock est temporairement à zéro. Votre commande sera traitée dès réapprovisionnement.
					</p>
				</div>
			<?php endif; ?>

			<?php if ( ! $is_available && ! $backorders_allowed ) : ?>
				<div class="calculator-notice calculator-outofstock-notice" style="margin-top: 10px; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px;">
					<p style="margin: 0; font-size: 13px; color: #721c24;">
						<strong>⚠️ Produit hors stock :</strong> Un supplément sera appliqué pour les surfaces inférieures à 4.5 m².
					</p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
