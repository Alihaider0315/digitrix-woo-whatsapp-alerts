<?php
/**
 * Uninstall cleanup for Woo WhatsApp Order Alerts — Digitrix.
 *
 * Removes the plugin settings option. The plugin stores nothing else:
 * no order meta, no tables and no scheduled events are created.
 *
 * @package DigitrixWooWhatsAppAlerts
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'dwwa_settings' );
