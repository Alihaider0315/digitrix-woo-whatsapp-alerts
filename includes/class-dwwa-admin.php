<?php
/**
 * Admin order UI: order actions and single-order meta box.
 *
 * @package DigitrixWooWhatsAppAlerts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds WhatsApp alert entry points in WooCommerce admin.
 *
 * The buttons are plain wa.me links (target _blank). Clicking one opens
 * WhatsApp with the message prefilled; nothing is sent automatically.
 */
class DWWA_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var DWWA_Admin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return DWWA_Admin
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
		add_filter( 'woocommerce_admin_order_actions', array( $this, 'add_order_actions' ), 20, 2 );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Whether the current user may use WhatsApp actions for orders.
	 *
	 * @return bool
	 */
	private function can_use() {
		return current_user_can( 'edit_shop_orders' ) || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Enqueue small admin styles on WooCommerce order screens only.
	 *
	 * @return void
	 */
	public function enqueue_admin_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		$allowed = array( 'shop_order', 'woocommerce_page_wc-orders', 'edit-shop_order' );
		if ( ! in_array( $screen->id, $allowed, true ) ) {
			return;
		}
		wp_enqueue_style( 'dwwa-admin', DWWA_PLUGIN_URL . 'assets/css/admin.css', array(), DWWA_VERSION );
	}

	/**
	 * Add a WhatsApp alert action to the orders list when the event that
	 * matches the order's current status is enabled.
	 *
	 * @param array    $actions Existing order actions.
	 * @param WC_Order $order   Current order.
	 * @return array<string,array<string,string>>
	 */
	public function add_order_actions( $actions, $order ) {
		if ( ! $this->can_use() ) {
			return $actions;
		}

		$event = DWWA_Messages::event_for_status( $order->get_status() );
		if ( null === $event || ! DWWA_Messages::is_event_enabled( $event ) ) {
			return $actions;
		}

		$url = DWWA_Messages::get_owner_alert_link( $order, $event );
		if ( '' === $url ) {
			return $actions;
		}

		$actions['dwwa_whatsapp_alert'] = array(
			'url'    => $url,
			'name'   => __( 'Send WhatsApp Alert', 'digitrix-whatsapp-order-alerts' ),
			'action' => 'dwwa-whatsapp',
			'target' => '_blank',
		);

		return $actions;
	}

	/**
	 * Register the WhatsApp meta box on order screens.
	 *
	 * @return void
	 */
	public function register_meta_box() {
		$screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' )
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';

		add_meta_box(
			'dwwa-whatsapp-box',
			__( 'WhatsApp Alerts — Digitrix', 'digitrix-whatsapp-order-alerts' ),
			array( $this, 'render_meta_box' ),
			$screen,
			'side',
			'default'
		);
	}

	/**
	 * Render the WhatsApp meta box.
	 *
	 * Shows the owner alert button for the event matching the order status
	 * (when enabled) and, when the customer gave a billing phone, a button
	 * to message the customer. Buttons open wa.me in a new tab.
	 *
	 * @param WP_Post|object $post_or_order Post object or order object (HPOS).
	 * @return void
	 */
	public function render_meta_box( $post_or_order ) {
		$order = null;

		if ( $post_or_order instanceof WC_Order ) {
			$order = $post_or_order;
		} elseif ( isset( $post_or_order->ID ) ) {
			$order = wc_get_order( absint( $post_or_order->ID ) );
		}

		if ( ! $order instanceof WC_Order ) {
			echo '<p>' . esc_html__( 'Save the order first to use WhatsApp alerts.', 'digitrix-whatsapp-order-alerts' ) . '</p>';
			return;
		}

		if ( ! $this->can_use() ) {
			echo '<p>' . esc_html__( 'You do not have permission to send WhatsApp alerts for this order.', 'digitrix-whatsapp-order-alerts' ) . '</p>';
			return;
		}

		$shown = false;
		$event = DWWA_Messages::event_for_status( $order->get_status() );

		if ( null !== $event && DWWA_Messages::is_event_enabled( $event ) ) {
			$owner_url = DWWA_Messages::get_owner_alert_link( $order, $event );
			if ( '' !== $owner_url ) {
				$shown = true;
				?>
				<p>
					<a class="button button-primary" target="_blank" rel="noopener" href="<?php echo esc_url( $owner_url ); ?>">
						<?php echo esc_html__( 'Send WhatsApp Alert', 'digitrix-whatsapp-order-alerts' ); ?>
					</a>
				</p>
				<?php
			}
		}

		$customer_url = DWWA_Messages::get_customer_link( $order );
		if ( '' !== $customer_url ) {
			$shown = true;
			?>
			<p>
				<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( $customer_url ); ?>">
					<?php echo esc_html__( 'Message Customer on WhatsApp', 'digitrix-whatsapp-order-alerts' ); ?>
				</a>
			</p>
			<?php
		}

		if ( ! $shown ) {
			?>
			<p class="description">
				<?php echo esc_html__( 'No WhatsApp button is available for this order yet. Set the store owner number under WooCommerce → WhatsApp Alerts, enable the alert for this order status, or add a customer billing phone.', 'digitrix-whatsapp-order-alerts' ); ?>
			</p>
			<?php
			return;
		}
		?>
		<p class="description">
			<?php echo esc_html__( 'Buttons open WhatsApp with the message filled in — press send there to deliver it. Nothing is sent automatically.', 'digitrix-whatsapp-order-alerts' ); ?>
		</p>
		<?php
	}
}
