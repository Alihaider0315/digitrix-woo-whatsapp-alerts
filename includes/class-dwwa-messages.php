<?php
/**
 * Message building helpers: phone normalisation, placeholders and wa.me URLs.
 *
 * @package DigitrixWooWhatsAppAlerts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds WhatsApp (wa.me) links and order messages. No message is ever sent
 * automatically: a wa.me link only opens WhatsApp with the text prefilled,
 * and a person still has to press send.
 */
class DWWA_Messages {

	/**
	 * Normalise a phone number for wa.me: keep digits only.
	 *
	 * Strips spaces, "+", "-", brackets and any other non-digit characters.
	 * wa.me expects the full international number without a leading "+".
	 *
	 * @param string $phone Raw phone number.
	 * @return string Digits only, or an empty string when there are no digits.
	 */
	public static function normalize_phone( $phone ) {
		$digits = preg_replace( '/\D+/', '', (string) $phone );
		return is_string( $digits ) ? $digits : '';
	}

	/**
	 * Build a wa.me link for a phone number and a prefilled message.
	 *
	 * @param string $phone   Raw phone number (normalised internally).
	 * @param string $message Prefilled message text.
	 * @return string wa.me URL, or an empty string when the number is unusable.
	 */
	public static function build_wa_link( $phone, $message ) {
		$digits = self::normalize_phone( $phone );
		if ( '' === $digits ) {
			return '';
		}

		$url = 'https://wa.me/' . $digits;
		if ( '' !== (string) $message ) {
			$url .= '?text=' . rawurlencode( (string) $message );
		}
		return $url;
	}

	/**
	 * Get a short plain-text list of an order's items: "Name x2, Other x1".
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	public static function get_items_summary( $order ) {
		$parts = array();
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$parts[] = sprintf(
				'%s x%d',
				$item->get_name(),
				absint( $item->get_quantity() )
			);
		}
		return implode( ', ', $parts );
	}

	/**
	 * Get the customer's display name for an order.
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	public static function get_customer_name( $order ) {
		$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		if ( '' === $name ) {
			$name = (string) $order->get_billing_company();
		}
		return $name;
	}

	/**
	 * Replace the supported placeholders in a message template.
	 *
	 * Supported: {order_id} {total} {customer} {items} {site_name}.
	 * Unknown placeholders are left untouched.
	 *
	 * @param string   $template Message template.
	 * @param WC_Order $order    Order object.
	 * @return string
	 */
	public static function build_order_message( $template, $order ) {
		$replacements = array(
			'{order_id}'  => (string) $order->get_order_number(),
			'{total}'     => wp_strip_all_tags( $order->get_formatted_order_total() ),
			'{customer}'  => self::get_customer_name( $order ),
			'{items}'     => self::get_items_summary( $order ),
			'{site_name}' => get_bloginfo( 'name' ),
		);

		return strtr( (string) $template, $replacements );
	}

	/**
	 * Pick the owner-alert template for an order event.
	 *
	 * Events: "new", "completed", "cancelled". Falls back to the "new"
	 * template for unknown events.
	 *
	 * @param string $event Event key.
	 * @return string
	 */
	public static function get_event_template( $event ) {
		$settings = DWWA_Settings::get_settings();
		$key      = 'template_' . $event;
		if ( isset( $settings[ $key ] ) && '' !== (string) $settings[ $key ] ) {
			return (string) $settings[ $key ];
		}
		$defaults = DWWA_Settings::defaults();
		return isset( $defaults[ $key ] ) ? (string) $defaults[ $key ] : '';
	}

	/**
	 * Build the wa.me link that alerts the store owner about an order.
	 *
	 * @param WC_Order $order Order object.
	 * @param string   $event Event key: new, completed or cancelled.
	 * @return string wa.me URL, or an empty string when no owner number is set.
	 */
	public static function get_owner_alert_link( $order, $event = 'new' ) {
		$owner_number = (string) DWWA_Settings::get( 'owner_number', '' );
		if ( '' === self::normalize_phone( $owner_number ) ) {
			return '';
		}
		$message = self::build_order_message( self::get_event_template( $event ), $order );
		return self::build_wa_link( $owner_number, $message );
	}

	/**
	 * Build the wa.me link to message the customer about their order.
	 *
	 * Uses the customer's billing phone. Uses the customer template.
	 *
	 * @param WC_Order $order Order object.
	 * @return string wa.me URL, or an empty string when the customer has no usable phone.
	 */
	public static function get_customer_link( $order ) {
		$phone = (string) $order->get_billing_phone();
		if ( '' === self::normalize_phone( $phone ) ) {
			return '';
		}
		$template = (string) DWWA_Settings::get( 'template_customer', '' );
		$message  = self::build_order_message( $template, $order );
		return self::build_wa_link( $phone, $message );
	}

	/**
	 * Build the wa.me link for the front-end "Order on WhatsApp" button.
	 *
	 * @param WC_Product $product Product object.
	 * @return string wa.me URL, or an empty string when no owner number is set.
	 */
	public static function get_product_link( $product ) {
		$owner_number = (string) DWWA_Settings::get( 'owner_number', '' );
		if ( '' === self::normalize_phone( $owner_number ) ) {
			return '';
		}
		$template = (string) DWWA_Settings::get( 'template_product', '' );
		$message  = strtr(
			$template,
			array(
				'{product}'   => $product->get_name(),
				'{site_name}' => get_bloginfo( 'name' ),
			)
		);
		return self::build_wa_link( $owner_number, $message );
	}

	/**
	 * Map an order status to one of the alert events, or null.
	 *
	 * @param string $status Order status without the "wc-" prefix.
	 * @return string|null Event key: new, completed, cancelled, or null.
	 */
	public static function event_for_status( $status ) {
		switch ( $status ) {
			case 'processing':
			case 'on-hold':
			case 'pending':
				return 'new';
			case 'completed':
				return 'completed';
			case 'cancelled':
				return 'cancelled';
			default:
				return null;
		}
	}

	/**
	 * Whether alerts for an event are enabled in settings.
	 *
	 * @param string $event Event key: new, completed or cancelled.
	 * @return bool
	 */
	public static function is_event_enabled( $event ) {
		return ! empty( DWWA_Settings::get( 'enable_' . $event, 0 ) );
	}
}
