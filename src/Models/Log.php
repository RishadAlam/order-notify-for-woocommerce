<?php
/**
 * WhatsApp message log model.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Represents a row in the `{prefix}order_notify_for_woocommerce_logs` table.
 *
 * Each row records a single WhatsApp send attempt: the order it relates to, the
 * recipient, the message body, the resulting status and the raw API response.
 *
 * @since 1.0.0
 */
final class Log extends Model {

	/**
	 * Unprefixed table suffix.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	protected $table = 'logs';

	/**
	 * Mass-assignable columns.
	 *
	 * @since 1.0.0
	 * @var array<int, string>
	 */
	protected $fillable = array(
		'order_id',
		'phone',
		'message',
		'status',
		'trigger_key',
		'response',
		'created_at',
	);
}
