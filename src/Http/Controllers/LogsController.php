<?php
/**
 * Message log REST controller.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Http\Resources\LogResource;
use OrderNotifyForWoocommerce\Models\Log;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Lists the most recent message-log entries and clears the log.
 *
 * @since 1.0.0
 */
final class LogsController extends Controller {

	/**
	 * Maximum number of log rows returned in the free version.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	private const LIMIT = 50;

	/**
	 * GET /logs — return the most recent log entries (newest first).
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function index( WP_REST_Request $request ): WP_REST_Response {
		$rows = Log::query()
			->order_by( 'created_at', 'DESC' )
			->limit( self::LIMIT )
			->get();

		$logs = LogResource::collection( $rows );

		return $this->respond(
			array(
				'logs'  => $logs,
				'count' => count( $logs ),
				'limit' => self::LIMIT,
			)
		);
	}

	/**
	 * DELETE /logs — remove every log entry.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function clear( WP_REST_Request $request ): WP_REST_Response {
		$deleted = Log::query()->delete_all();

		return $this->respond(
			array(
				'cleared' => true,
				'deleted' => $deleted,
			)
		);
	}
}
