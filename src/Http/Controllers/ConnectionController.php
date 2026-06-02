<?php
/**
 * Connection / test-message REST controller.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Http\Requests\SendTestRequest;
use OrderNotifyForWoocommerce\Services\WhatsAppApi;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Verifies the stored credentials and sends a one-off test message.
 *
 * @since 1.0.0
 */
final class ConnectionController extends Controller {

	/**
	 * WhatsApp API client (configured with the current credentials).
	 *
	 * @since 1.0.0
	 * @var WhatsAppApi
	 */
	private $api;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Application $app Application container.
	 * @param WhatsAppApi $api WhatsApp API client.
	 */
	public function __construct( Application $app, WhatsAppApi $api ) {
		parent::__construct( $app );

		$this->api = $api;
	}

	/**
	 * POST /test-connection — verify the configured credentials.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function test( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond( $this->api->verify_credentials() );
	}

	/**
	 * POST /send-test — send a test message to the given number.
	 *
	 * @since 1.0.0
	 *
	 * @param SendTestRequest $request The validated request.
	 * @return WP_REST_Response
	 */
	public function send( SendTestRequest $request ): WP_REST_Response {
		$validated = $request->validated();
		$phone     = isset( $validated['phone'] ) ? (string) $validated['phone'] : '';

		$message = sprintf(
			/* translators: %s: site name. */
			__( 'This is a test message from %s — Order Notify for WooCommerce is working correctly!', 'order-notify-for-woocommerce' ),
			(string) get_bloginfo( 'name' )
		);

		return $this->respond( $this->api->send_text_message( $phone, $message ) );
	}
}
