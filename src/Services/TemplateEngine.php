<?php
/**
 * WhatsApp message template engine.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Services;

defined( 'ABSPATH' ) || exit;

use WC_Order;
use WC_Order_Item_Product;

/**
 * Provides default templates, resolves the active template per trigger, and
 * replaces `{placeholder}` tokens with real order data.
 *
 * @since 1.0.0
 */
final class TemplateEngine {

	/**
	 * Triggers wired to WooCommerce events in the free version.
	 *
	 * @since 1.0.0
	 * @var array<int, string>
	 */
	private const FREE_TRIGGERS = array( 'new_order', 'payment_complete' );

	/**
	 * Triggers reserved for the premium version (shown but not wired).
	 *
	 * @since 1.0.0
	 * @var array<int, string>
	 */
	private const PREMIUM_TRIGGERS = array(
		'order_processing',
		'order_shipped',
		'order_completed',
		'order_cancelled',
		'order_refunded',
	);

	/**
	 * Settings repository (for saved custom templates).
	 *
	 * @since 1.0.0
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Settings $settings Settings repository.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Free (wired) trigger keys.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, string>
	 */
	public function free_triggers(): array {
		return self::FREE_TRIGGERS;
	}

	/**
	 * Premium (not-yet-wired) trigger keys.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, string>
	 */
	public function premium_triggers(): array {
		return self::PREMIUM_TRIGGERS;
	}

	/**
	 * Default template strings keyed by trigger.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public function defaults(): array {
		return array(
			'new_order'        => __( "Hi {customer_name},\n\nWe've received your order #{order_id}.\n\nItems: {order_items}\nTotal: {order_total}\n\nThank you for shopping with {site_name}!", 'order-notify-for-woocommerce' ),
			'payment_complete' => __( "Hi {customer_name},\n\nPayment is confirmed for order #{order_id}.\nAmount: {order_total}\n\nWe're now preparing your order.", 'order-notify-for-woocommerce' ),
			'order_processing' => __( "Hi {customer_name},\n\nOrder #{order_id} is now being processed.\n\nView it here: {order_url}", 'order-notify-for-woocommerce' ),
			'order_shipped'    => __( "Good news {customer_name}! Order #{order_id} has shipped.\n\nThank you for shopping with {site_name}.", 'order-notify-for-woocommerce' ),
			'order_completed'  => __( "Your order #{order_id} has been completed.\n\nWe hope you love it — thank you, {site_name}!", 'order-notify-for-woocommerce' ),
			'order_cancelled'  => __( "Hi {customer_name},\n\nYour order #{order_id} has been cancelled.\n\nIf this is unexpected, please contact us.", 'order-notify-for-woocommerce' ),
			'order_refunded'   => __( "Hi {customer_name},\n\nA refund has been issued for order #{order_id}.\n\nPlease allow a few business days for it to appear.", 'order-notify-for-woocommerce' ),
		);
	}

	/**
	 * Human-readable labels for each trigger.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public function labels(): array {
		return array(
			'new_order'        => __( 'New order', 'order-notify-for-woocommerce' ),
			'payment_complete' => __( 'Payment confirmed', 'order-notify-for-woocommerce' ),
			'order_processing' => __( 'Order processing', 'order-notify-for-woocommerce' ),
			'order_shipped'    => __( 'Order shipped', 'order-notify-for-woocommerce' ),
			'order_completed'  => __( 'Order completed', 'order-notify-for-woocommerce' ),
			'order_cancelled'  => __( 'Order cancelled', 'order-notify-for-woocommerce' ),
			'order_refunded'   => __( 'Order refunded', 'order-notify-for-woocommerce' ),
		);
	}

	/**
	 * Placeholder reference (token => description) for the editor UI.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public function placeholders(): array {
		return array(
			'{order_id}'      => __( 'Order number', 'order-notify-for-woocommerce' ),
			'{customer_name}' => __( 'Customer full name', 'order-notify-for-woocommerce' ),
			'{order_total}'   => __( 'Formatted order total', 'order-notify-for-woocommerce' ),
			'{order_items}'   => __( 'Comma-separated items and quantities', 'order-notify-for-woocommerce' ),
			'{order_url}'     => __( 'Link for the customer to view the order', 'order-notify-for-woocommerce' ),
			'{site_name}'     => __( 'Your store name', 'order-notify-for-woocommerce' ),
		);
	}

	/**
	 * Resolve the active template for a trigger (saved value, else default).
	 *
	 * @since 1.0.0
	 *
	 * @param string $trigger Trigger key.
	 * @return string Template string, or '' when the trigger is unknown.
	 */
	public function get( string $trigger ): string {
		$saved = $this->settings->templates();

		if ( isset( $saved[ $trigger ] ) && '' !== $saved[ $trigger ] ) {
			return $saved[ $trigger ];
		}

		$defaults = $this->defaults();

		return $defaults[ $trigger ] ?? '';
	}

	/**
	 * Replace placeholders in a template with data from an order.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $template Template string containing `{placeholders}`.
	 * @param WC_Order $order    The WooCommerce order.
	 * @return string The parsed message.
	 */
	public function parse( string $template, WC_Order $order ): string {
		$items = array();

		foreach ( $order->get_items() as $item ) {
			$quantity = $item instanceof WC_Order_Item_Product ? $item->get_quantity() : 1;

			$items[] = sprintf(
				/* translators: 1: product name, 2: quantity. */
				__( '%1$s x%2$d', 'order-notify-for-woocommerce' ),
				$item->get_name(),
				(int) $quantity
			);
		}

		$customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

		$replacements = array(
			'{order_id}'      => $order->get_order_number(),
			'{customer_name}' => '' !== $customer_name ? $customer_name : __( 'there', 'order-notify-for-woocommerce' ),
			'{order_total}'   => wp_strip_all_tags( $order->get_formatted_order_total() ),
			'{order_items}'   => implode( ', ', $items ),
			'{order_url}'     => $order->get_view_order_url(),
			'{site_name}'     => (string) get_bloginfo( 'name' ),
		);

		/**
		 * Filter the placeholder replacements before they are applied.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $replacements Token => value map.
		 * @param WC_Order               $order        The order being processed.
		 */
		$replacements = apply_filters( 'order_notify_for_woocommerce_template_replacements', $replacements, $order );

		return str_replace( array_keys( $replacements ), array_values( $replacements ), $template );
	}
}
