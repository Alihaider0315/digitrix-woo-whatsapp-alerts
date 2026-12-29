=== Woo WhatsApp Order Alerts — Digitrix ===
Contributors: digitrixplugins
Tags: woocommerce, whatsapp, order notifications, wa.me, order alerts
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One-tap WooCommerce order alerts on WhatsApp using free wa.me links. No paid API, no account, no monthly fee.

== Description ==

Woo WhatsApp Order Alerts — Digitrix helps a store owner react to orders fast, using the WhatsApp app they already have:

* **Send WhatsApp Alert** button on the orders list and in a meta box on each order screen. It opens WhatsApp (via a free wa.me link) with a prefilled message about the order, addressed to the store owner's own WhatsApp number — one tap, then press send.
* **Separate toggles and message templates** for new orders, completed orders and cancelled orders, so you only see the alerts you want.
* **Message Customer on WhatsApp** button on the order screen, using the customer's billing phone number, with its own template.
* **Optional "Order on WhatsApp" button** on single product pages (off by default), prefilled with the product name.
* **Placeholders** in every template: `{order_id}`, `{total}`, `{customer}`, `{items}` and `{site_name}` (plus `{product}` on product pages).
* **Honest by design:** wa.me links open WhatsApp with the message filled in. Nothing is sent automatically — a person always presses send. That is why the plugin is completely free to use.

Alert buttons require the `edit_shop_orders` or `manage_woocommerce` capability.

== Privacy and external services ==

This plugin does not contact any external service by itself, sends no data anywhere, and contains no tracking. Its buttons are plain https://wa.me/ links: when a user clicks one, their browser opens WhatsApp (a service of Meta) with a prefilled message containing the order or product details shown in the template, and the user presses send themselves. Nothing is sent automatically. Please review the WhatsApp privacy policy for how WhatsApp handles messages. The plugin stores only its settings.

== Installation ==

1. Upload the `digitrix-woo-whatsapp-alerts` folder to `/wp-content/plugins/`, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress. WooCommerce must be installed and active.
3. Go to **WooCommerce → WhatsApp Alerts** and enter the store owner's WhatsApp number in full international format (digits only, e.g. `923001234567`).
4. Enable the order events you want and edit the message templates if you like.
5. Open any order and use **Send WhatsApp Alert** or **Message Customer on WhatsApp**.

== Frequently Asked Questions ==

= Does this plugin send WhatsApp messages automatically? =

No. It builds wa.me links that open WhatsApp with the message already filled in. You review the message and press send yourself. There is no background or automatic sending, and the plugin never claims otherwise.

= Why not send automatically? =

Automatic sending needs the official WhatsApp Business (Cloud) API, which requires a Meta business account, a registered phone number and per-message/template approval. A fully automatic Cloud API integration is a possible future Pro direction; this free plugin deliberately uses the simple, free wa.me method instead.

= What phone number format should I use? =

For the store owner number, use full international format with digits only: country code followed by the number, with no `+`, spaces or dashes. Example: `923001234567` for a Pakistani number, `14155552671` for a US number. The plugin strips spaces, `+` and `-` from numbers for you. Customer numbers are handled automatically: if a customer enters a local number at checkout (for example `0300 1234567`), the plugin adds the calling code for the order's billing country so the WhatsApp link still works; numbers already in international format are left unchanged.

= Why is there no button on an order? =

Check three things: the store owner number is set under **WooCommerce → WhatsApp Alerts**, the alert for that order's status (new / completed / cancelled) is enabled, and — for the customer button — the order has a customer billing phone number.

= What happens if WooCommerce is not active? =

The plugin shows an admin notice and disables its WhatsApp features. It will never cause a fatal error.

== Screenshots ==

1. WhatsApp Alerts settings under WooCommerce: owner number, event toggles and message templates.
2. Send WhatsApp Alert and Message Customer on WhatsApp buttons on the single order screen.
3. The optional "Order on WhatsApp" button on a single product page.

== Changelog ==

= 1.0.0 =
* Initial release: owner WhatsApp alert buttons (new / completed / cancelled events with toggles and templates), message-customer button from the billing phone, optional product-page "Order on WhatsApp" button, placeholders, HPOS compatibility.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
