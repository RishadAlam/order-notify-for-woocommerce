<?php
/**
 * Validates a settings update request.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Requests;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and sanitises the General settings form payload.
 *
 * @since 1.0.0
 */
final class SaveSettingsRequest extends FormRequest {

	/**
	 * Only WooCommerce managers may change settings.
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
			'enabled'          => 'boolean',
			'notifyAdmin'      => 'boolean',
			'phoneNumberId'    => 'string|max:191',
			'accessToken'      => 'string|max:1024',
			'clearAccessToken' => 'boolean',
			'adminPhone'       => 'string|max:32',
		);
	}
}
