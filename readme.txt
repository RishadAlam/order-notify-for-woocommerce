=== Order Notify for WooCommerce ===
Contributors: hookstack
Tags: woocommerce, notifications, order-status, ecommerce, chat
Requires at least: 6.6
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send automatic WhatsApp notifications to WooCommerce customers on order status changes using the Meta WhatsApp Business Cloud API.

== Description ==

Order Notify for WooCommerce connects your WooCommerce store to the **Meta WhatsApp Business Cloud API** and sends real-time order notifications straight to your customers' WhatsApp — no third-party messaging fees (Meta's Cloud API is free for the first 1,000 conversations per month).

The plugin is built on a modern, container-driven OOP architecture: every database write goes through a prepared-statement query layer, every REST endpoint is protected by a nonce **and** a capability check, and the admin UI is a React single-page app served from the WooCommerce menu.

**Free features**

* Automatic WhatsApp message to the customer on **New order** and **Payment confirmed**
* Editable message templates with dynamic placeholders (`{order_id}`, `{customer_name}`, `{order_total}`, `{order_items}`, and more)
* Optional WhatsApp alert to a store-admin number on every new order
* Message delivery log stored in a dedicated database table, with a one-click "clear log"
* Built-in "Test connection" and "Send test message" tools
* Full WooCommerce **HPOS** (High-Performance Order Storage) compatibility

**Coming soon (premium)**

* Triggers for Processing, Shipped, Completed, Cancelled and Refunded
* Multiple admin notification numbers
* Send scheduling / delay
* CSV export of the message log
* Multisite support

== External services ==

This plugin connects to the **Meta (Facebook) WhatsApp Business Cloud API** to deliver WhatsApp messages.

* **What it is / why it is used:** when a configured WooCommerce order event fires, the plugin sends a request to the WhatsApp Cloud API so the customer (and, optionally, the store admin) receives a WhatsApp message about the order.
* **What data is sent and when:** the recipient phone number, the composed message text (which may contain the order number, customer name, order total and item names), your WhatsApp Phone Number ID and your access token are sent to `https://graph.facebook.com` at the moment an enabled order event occurs, or when you click "Test connection" / "Send test message".
* **No data is sent until you enter your own Meta credentials and enable the plugin.** No data is sent to any service operated by the plugin author.

This service is provided by Meta Platforms, Inc. By using it you agree to:

* Terms of Service: https://www.facebook.com/terms
* WhatsApp Business Messaging Policy: https://www.whatsapp.com/legal/business-policy/
* Privacy Policy: https://www.facebook.com/privacy/policy/

== Installation ==

1. Upload the `order-notify-for-woocommerce` folder to `/wp-content/plugins/`, or install the ZIP from **Plugins → Add New → Upload Plugin**.
2. Activate the plugin through the **Plugins** menu. WooCommerce must be installed and active.
3. Create a WhatsApp Business app at https://developers.facebook.com/ and copy your **Phone Number ID** and **Access Token**.
4. Open **WooCommerce → Order Notify**, paste your credentials, and click **Test connection**.
5. Enable the plugin and customise the message templates.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Yes. WooCommerce must be installed and active.

= Which WhatsApp API does it use? =
The Meta (Facebook) WhatsApp Business Cloud API, which is free for the first 1,000 conversations per month.

= Where are my API credentials stored? =
In the WordPress options table on your own site. They are only transmitted to Meta's API when a message is sent.

= Is it compatible with WooCommerce HPOS? =
Yes. The plugin declares compatibility with High-Performance Order Storage and uses `wc_get_order()` rather than querying posts directly.

== Screenshots ==

1. General settings — Meta API credentials and connection test.
2. Message templates — editable templates with dynamic placeholders.
3. Delivery log — per-order message status.

== Changelog ==

= 1.0.0 =
* Initial release: New order and Payment confirmed WhatsApp notifications, editable templates, delivery log, test tools, HPOS support.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
