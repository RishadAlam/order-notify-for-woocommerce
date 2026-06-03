<?php
/**
 * Settings REST controller.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Http\Requests\SaveSettingsRequest;
use OrderNotifyForWoocommerce\Services\Settings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Reads and updates the plugin's General settings.
 *
 * @since 1.0.0
 */
final class SettingsController extends Controller {

	/**
	 * Settings repository.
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
	 * @param Application $app      Application container.
	 * @param Settings    $settings Settings repository.
	 */
	public function __construct( Application $app, Settings $settings ) {
		parent::__construct( $app );

		$this->settings = $settings;
	}

	/**
	 * GET /settings — return the current settings.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function show( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond( $this->settings->for_rest() );
	}

	/**
	 * POST /settings — persist new settings.
	 *
	 * @since 1.0.0
	 *
	 * @param SaveSettingsRequest $request The validated request.
	 * @return WP_REST_Response
	 */
	public function update( SaveSettingsRequest $request ): WP_REST_Response {
		$this->settings->update( $request->validated() );

		return $this->respond( $this->settings->for_rest() );
	}
}
