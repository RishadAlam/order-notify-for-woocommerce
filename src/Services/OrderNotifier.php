<?php
/**
 * Order notification dispatcher.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Services;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Models\Log;
use WC_Order;

/**
 * Listens to WooCommerce order events and sends the matching WhatsApp message,
 * recording every attempt in the log table. Always uses wc_get_order() so it is
 * compatible with High-Performance Order Storage.
 *
 * @since 1.0.0
 */
final class OrderNotifier {

	/**
	 * Application container (used to resolve a fresh API client).
	 *
	 * @since 1.0.0
	 * @var Application
	 */
	private $app;

	/**
	 * Settings repository.
	 *
	 * @since 1.0.0
	 * @var Settings
	 */
	private $settings;

	/**
	 * Template engine.
	 *
	 * @since 1.0.0
	 * @var TemplateEngine
	 */
	private $templates;

	/**
	 * Template selection engine.
	 *
	 * @since 1.1.0
	 * @var TemplateSelector
	 */
	private $selector;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Application      $app       Application container.
	 * @param Settings         $settings  Settings repository.
	 * @param TemplateEngine   $templates Template engine.
	 * @param TemplateSelector $selector  Template selection engine.
	 */
	public function __construct( Application $app, Settings $settings, TemplateEngine $templates, TemplateSelector $selector ) {
		$this->app       = $app;
		$this->settings  = $settings;
		$this->templates = $templates;
		$this->selector  = $selector;
	}

	/**
	 * Handle a newly created checkout order.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order The order passed by `woocommerce_checkout_order_created`.
	 * @return void
	 */
	public function on_new_order( $order ): void {
		if ( $order instanceof WC_Order ) {
			$this->send( $order, 'new_order' );
		}
	}

	/**
	 * Handle a completed payment.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string $order_id The order id passed by `woocommerce_payment_complete`.
	 * @return void
	 */
	public function on_payment_complete( $order_id ): void {
		$order = wc_get_order( absint( $order_id ) );

		if ( $order instanceof WC_Order ) {
			$this->send( $order, 'payment_complete' );
		}
	}

	/**
	 * Compose and send the notification for an order, then log it.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order   The order.
	 * @param string   $trigger Trigger key.
	 * @return void
	 */
	private function send( WC_Order $order, string $trigger ): void {
		$phone = $order->get_billing_phone();

		if ( '' === $phone ) {
			return;
		}

		$template = $this->selector->select( $order, $trigger );

		if ( '' === $template ) {
			return;
		}

		$message = $this->templates->parse( $template, $order );

		if ( '' === trim( $message ) ) {
			return;
		}

		/**
		 * Allow a notification to be cancelled before it is sent.
		 *
		 * @since 1.0.0
		 *
		 * @param bool     $should_send Whether to send the message.
		 * @param WC_Order $order       The order.
		 * @param string   $trigger     Trigger key.
		 */
		if ( ! apply_filters( 'order_notify_for_woocommerce_should_send', true, $order, $trigger ) ) {
			return;
		}

		$result = $this->client()->send_text_message( $phone, $message );

		$this->log( $order->get_id(), $phone, $message, $trigger, $result );

		/**
		 * Fires after a notification send attempt (success or failure).
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed> $result  The API result array.
		 * @param int                  $orderId The order id.
		 * @param string               $trigger Trigger key.
		 */
		do_action( 'order_notify_for_woocommerce_message_sent', $result, $order->get_id(), $trigger );

		$this->maybe_notify_admin( $order, $trigger );
	}

	/**
	 * Optionally send a copy to the store-admin number.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order   The order.
	 * @param string   $trigger Trigger key.
	 * @return void
	 */
	private function maybe_notify_admin( WC_Order $order, string $trigger ): void {
		if ( ! $this->settings->notify_admin() ) {
			return;
		}

		$admin_phone = $this->settings->admin_phone();

		if ( '' === $admin_phone || 'new_order' !== $trigger || ! $this->settings->has_credentials() ) {
			return;
		}

		$message = sprintf(
			/* translators: 1: order number, 2: formatted order total. */
			__( 'New order #%1$s received — total %2$s.', 'order-notify-for-woocommerce' ),
			$order->get_order_number(),
			wp_strip_all_tags( $order->get_formatted_order_total() )
		);

		$this->client()->send_text_message( $admin_phone, $message );
	}

	/**
	 * Write a log row for a send attempt.
	 *
	 * @since 1.0.0
	 *
	 * @param int                  $order_id The order id.
	 * @param string               $phone    Recipient phone number.
	 * @param string               $message  Message body.
	 * @param string               $trigger  Trigger key.
	 * @param array<string, mixed> $result   API result array.
	 * @return void
	 */
	private function log( int $order_id, string $phone, string $message, string $trigger, array $result ): void {
		$success = isset( $result['success'] ) && true === $result['success'];

		Log::create(
			array(
				'order_id'    => $order_id,
				'phone'       => $phone,
				'message'     => $message,
				'status'      => $success ? 'sent' : 'failed',
				'trigger_key' => $trigger,
				'response'    => (string) wp_json_encode( $result ),
				'created_at'  => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Resolve a fresh API client configured with the current credentials.
	 *
	 * @since 1.0.0
	 *
	 * @return WhatsAppApi
	 */
	private function client(): WhatsAppApi {
		$api = $this->app->make( WhatsAppApi::class );

		return $api instanceof WhatsAppApi
			? $api
			: new WhatsAppApi( $this->settings->phone_number_id(), $this->settings->access_token() );
	}
}
