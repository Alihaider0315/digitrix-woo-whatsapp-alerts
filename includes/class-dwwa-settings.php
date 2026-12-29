<?php
/**
 * Settings for Digitrix WhatsApp Order Alerts.
 *
 * @package DigitrixWooWhatsAppAlerts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the WooCommerce submenu settings page and stored options.
 */
class DWWA_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var DWWA_Settings|null
	 */
	private static $instance = null;

	/**
	 * Option key.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'dwwa_settings';

	/**
	 * Get the singleton instance.
	 *
	 * @return DWWA_Settings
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
		add_action( 'admin_menu', array( $this, 'register_menu' ), 99 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'owner_number'       => '',
			'enable_new'         => 1,
			'enable_completed'   => 0,
			'enable_cancelled'   => 0,
			'template_new'       => __( 'New order #{order_id} on {site_name}. Total: {total}. Customer: {customer}. Items: {items}', 'digitrix-whatsapp-order-alerts' ),
			'template_completed' => __( 'Order #{order_id} on {site_name} is now completed. Total: {total}. Thank you, {customer}!', 'digitrix-whatsapp-order-alerts' ),
			'template_cancelled' => __( 'Order #{order_id} on {site_name} was cancelled. Total: {total}. Customer: {customer}.', 'digitrix-whatsapp-order-alerts' ),
			'template_customer'  => __( 'Hello {customer}, this is {site_name} about your order #{order_id} (total: {total}). Items: {items}', 'digitrix-whatsapp-order-alerts' ),
			'template_product'   => __( 'Hello {site_name}, I would like to order: {product}', 'digitrix-whatsapp-order-alerts' ),
			'show_product_button' => 0,
			'product_button_text' => __( 'Order on WhatsApp', 'digitrix-whatsapp-order-alerts' ),
		);
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = '' ) {
		$settings = self::get_settings();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	/**
	 * Register the submenu under WooCommerce.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'WhatsApp Alerts', 'digitrix-whatsapp-order-alerts' ),
			__( 'WhatsApp Alerts', 'digitrix-whatsapp-order-alerts' ),
			'manage_woocommerce',
			'dwwa-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings, sections and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'dwwa_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'dwwa_main_section',
			__( 'Store owner alerts', 'digitrix-whatsapp-order-alerts' ),
			array( $this, 'render_section_intro' ),
			'dwwa-settings'
		);

		add_settings_field( 'owner_number', __( 'Store owner WhatsApp number', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_owner_number' ), 'dwwa-settings', 'dwwa_main_section' );
		add_settings_field( 'enable_new', __( 'New order alert', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_enable_new' ), 'dwwa-settings', 'dwwa_main_section' );
		add_settings_field( 'enable_completed', __( 'Order completed alert', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_enable_completed' ), 'dwwa-settings', 'dwwa_main_section' );
		add_settings_field( 'enable_cancelled', __( 'Order cancelled alert', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_enable_cancelled' ), 'dwwa-settings', 'dwwa_main_section' );
		add_settings_field( 'template_new', __( 'New order message', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_template_new' ), 'dwwa-settings', 'dwwa_main_section' );
		add_settings_field( 'template_completed', __( 'Completed order message', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_template_completed' ), 'dwwa-settings', 'dwwa_main_section' );
		add_settings_field( 'template_cancelled', __( 'Cancelled order message', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_template_cancelled' ), 'dwwa-settings', 'dwwa_main_section' );
		add_settings_field( 'template_customer', __( 'Customer message', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_template_customer' ), 'dwwa-settings', 'dwwa_main_section' );

		add_settings_section(
			'dwwa_product_section',
			__( 'Order on WhatsApp button (product page)', 'digitrix-whatsapp-order-alerts' ),
			'__return_false',
			'dwwa-settings'
		);

		add_settings_field( 'show_product_button', __( 'Show button on product pages', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_show_product_button' ), 'dwwa-settings', 'dwwa_product_section' );
		add_settings_field( 'product_button_text', __( 'Button text', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_product_button_text' ), 'dwwa-settings', 'dwwa_product_section' );
		add_settings_field( 'template_product', __( 'Product message', 'digitrix-whatsapp-order-alerts' ), array( $this, 'field_template_product' ), 'dwwa-settings', 'dwwa_product_section' );
	}

	/**
	 * Explain honestly how wa.me alerts work.
	 *
	 * @return void
	 */
	public function render_section_intro() {
		echo '<p>' . esc_html__( 'Alerts use free wa.me links: clicking an alert button opens WhatsApp with the message already filled in — you press send. Nothing is sent automatically and no paid API is needed.', 'digitrix-whatsapp-order-alerts' ) . '</p>';
		echo '<p>' . esc_html__( 'Placeholders you can use in messages: {order_id} {total} {customer} {items} {site_name} — and {product} in the product message.', 'digitrix-whatsapp-order-alerts' ) . '</p>';
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param mixed $input Raw input from the settings form.
	 * @return array<string,mixed>
	 */
	public function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return self::get_settings();
		}

		$current = self::get_settings();

		$current['owner_number']       = isset( $input['owner_number'] ) ? DWWA_Messages::normalize_phone( sanitize_text_field( wp_unslash( $input['owner_number'] ) ) ) : '';
		$current['enable_new']         = ! empty( $input['enable_new'] ) ? 1 : 0;
		$current['enable_completed']   = ! empty( $input['enable_completed'] ) ? 1 : 0;
		$current['enable_cancelled']   = ! empty( $input['enable_cancelled'] ) ? 1 : 0;
		$current['template_new']       = isset( $input['template_new'] ) ? sanitize_textarea_field( wp_unslash( $input['template_new'] ) ) : '';
		$current['template_completed'] = isset( $input['template_completed'] ) ? sanitize_textarea_field( wp_unslash( $input['template_completed'] ) ) : '';
		$current['template_cancelled'] = isset( $input['template_cancelled'] ) ? sanitize_textarea_field( wp_unslash( $input['template_cancelled'] ) ) : '';
		$current['template_customer']  = isset( $input['template_customer'] ) ? sanitize_textarea_field( wp_unslash( $input['template_customer'] ) ) : '';
		$current['template_product']   = isset( $input['template_product'] ) ? sanitize_textarea_field( wp_unslash( $input['template_product'] ) ) : '';
		$current['show_product_button'] = ! empty( $input['show_product_button'] ) ? 1 : 0;
		$current['product_button_text'] = isset( $input['product_button_text'] ) ? sanitize_text_field( wp_unslash( $input['product_button_text'] ) ) : '';

		return $current;
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param string $key    Setting key.
	 * @param string $label  Checkbox label.
	 * @return void
	 */
	private function render_checkbox( $key, $label ) {
		printf(
			'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s /> %4$s</label>',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $key ),
			checked( 1, absint( self::get( $key, 0 ) ), false ),
			esc_html( $label )
		);
	}

	/**
	 * Render a textarea template field.
	 *
	 * @param string $key Setting key.
	 * @return void
	 */
	private function render_template_field( $key ) {
		printf(
			'<textarea class="large-text" rows="2" name="%1$s[%2$s]">%3$s</textarea>',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $key ),
			esc_textarea( (string) self::get( $key, '' ) )
		);
	}

	/**
	 * Render the owner number field.
	 *
	 * @return void
	 */
	public function field_owner_number() {
		printf(
			'<input type="tel" class="regular-text" name="%1$s[owner_number]" value="%2$s" placeholder="923001234567" />' .
			'<p class="description">%3$s</p>',
			esc_attr( self::OPTION_KEY ),
			esc_attr( (string) self::get( 'owner_number', '' ) ),
			esc_html__( 'Full international format, digits only (country code + number, no + or spaces). Example: 923001234567.', 'digitrix-whatsapp-order-alerts' )
		);
	}

	/**
	 * Render the new-order toggle.
	 *
	 * @return void
	 */
	public function field_enable_new() {
		$this->render_checkbox( 'enable_new', __( 'Show a WhatsApp alert button for new orders', 'digitrix-whatsapp-order-alerts' ) );
	}

	/**
	 * Render the completed-order toggle.
	 *
	 * @return void
	 */
	public function field_enable_completed() {
		$this->render_checkbox( 'enable_completed', __( 'Show a WhatsApp alert button when an order is completed', 'digitrix-whatsapp-order-alerts' ) );
	}

	/**
	 * Render the cancelled-order toggle.
	 *
	 * @return void
	 */
	public function field_enable_cancelled() {
		$this->render_checkbox( 'enable_cancelled', __( 'Show a WhatsApp alert button when an order is cancelled', 'digitrix-whatsapp-order-alerts' ) );
	}

	/**
	 * Render the new-order template field.
	 *
	 * @return void
	 */
	public function field_template_new() {
		$this->render_template_field( 'template_new' );
	}

	/**
	 * Render the completed-order template field.
	 *
	 * @return void
	 */
	public function field_template_completed() {
		$this->render_template_field( 'template_completed' );
	}

	/**
	 * Render the cancelled-order template field.
	 *
	 * @return void
	 */
	public function field_template_cancelled() {
		$this->render_template_field( 'template_cancelled' );
	}

	/**
	 * Render the customer template field.
	 *
	 * @return void
	 */
	public function field_template_customer() {
		$this->render_template_field( 'template_customer' );
	}

	/**
	 * Render the product-button toggle.
	 *
	 * @return void
	 */
	public function field_show_product_button() {
		$this->render_checkbox( 'show_product_button', __( 'Show an "Order on WhatsApp" button under the Add to Cart button (off by default)', 'digitrix-whatsapp-order-alerts' ) );
	}

	/**
	 * Render the product button text field.
	 *
	 * @return void
	 */
	public function field_product_button_text() {
		printf(
			'<input type="text" class="regular-text" name="%1$s[product_button_text]" value="%2$s" />',
			esc_attr( self::OPTION_KEY ),
			esc_attr( (string) self::get( 'product_button_text', '' ) )
		);
	}

	/**
	 * Render the product template field.
	 *
	 * @return void
	 */
	public function field_template_product() {
		$this->render_template_field( 'template_product' );
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'digitrix-whatsapp-order-alerts' ) );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'WhatsApp Alerts — Settings', 'digitrix-whatsapp-order-alerts' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'dwwa_settings_group' );
				do_settings_sections( 'dwwa-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
