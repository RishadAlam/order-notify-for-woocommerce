<?php
/**
 * Validates a "send test message" request.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Requests;

defined( 'ABSPATH' ) || exit;

/**
 * Validates the test-message form payload.
 *
 * @since 1.0.0
 */
final class SendTestRequest extends FormRequest {

	/**
	 * Only WooCommerce managers may send a test message.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function authorize(): bool {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Validation rules.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public function rules(): array {
		return array(
			'phone' => 'required|string|max:32',
		);
	}
}
