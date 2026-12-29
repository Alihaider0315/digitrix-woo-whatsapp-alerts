<?php
/**
 * Front-end: optional "Order on WhatsApp" button on single product pages.
 *
 * @package DigitrixWooWhatsAppAlerts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the optional product-page WhatsApp order button.
 *
 * The button is off by default and only appears when it is enabled in
 * settings and a store owner WhatsApp number is set.
 */
class DWWA_Frontend {

	/**
	 * Singleton instance.
	 *
	 * @var DWWA_Frontend|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return DWWA_Frontend
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: register hooks.
	 */
	private function __construct() {
		add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'render_product_button' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Whether the product button should be shown at all.
	 *
	 * @return bool
	 */
	private function is_enabled() {
		return ! empty( DWWA_Settings::get( 'show_product_button', 0 ) );
	}

	/**
	 * Enqueue front-end styles on single product pages only, and only
	 * when the button is enabled.
	 *
	 * @return void
	 */
	public function enqueue_frontend_assets() {
		if ( ! $this->is_enabled() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		wp_enqueue_style( 'dwwa-frontend', DWWA_PLUGIN_URL . 'assets/css/frontend.css', array(), DWWA_VERSION );
	}

	/**
	 * Render the "Order on WhatsApp" button after Add to Cart.
	 *
	 * @return void
	 */
	public function render_product_button() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$url = DWWA_Messages::get_product_link( $product );
		if ( '' === $url ) {
			return;
		}

		$text = (string) DWWA_Settings::get( 'product_button_text', '' );
		if ( '' === $text ) {
			$text = __( 'Order on WhatsApp', 'digitrix-whatsapp-order-alerts' );
		}
		?>
		<p class="dwwa-order-on-whatsapp">
			<a class="button dwwa-whatsapp-button" target="_blank" rel="noopener" href="<?php echo esc_url( $url ); ?>">
				<?php echo esc_html( $text ); ?>
			</a>
		</p>
		<?php
	}
}
