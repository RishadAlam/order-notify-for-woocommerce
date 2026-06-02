<?php
/**
 * Transforms a log row into an API-shaped array.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Resources;

defined( 'ABSPATH' ) || exit;

/**
 * Shapes a raw `{prefix}order_notify_for_woocommerce_logs` row for the admin UI.
 *
 * @since 1.0.0
 */
final class LogResource extends JsonResource {

	/**
	 * Transform the row.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$row = is_array( $this->item ) ? $this->item : array();

		return array(
			'id'        => (int) ( $row['id'] ?? 0 ),
			'orderId'   => (int) ( $row['order_id'] ?? 0 ),
			'phone'     => (string) ( $row['phone'] ?? '' ),
			'trigger'   => (string) ( $row['trigger_key'] ?? '' ),
			'status'    => (string) ( $row['status'] ?? '' ),
			'message'   => (string) ( $row['message'] ?? '' ),
			'createdAt' => (string) ( $row['created_at'] ?? '' ),
		);
	}
}
