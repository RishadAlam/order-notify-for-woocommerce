<?php
/**
 * Message templates REST controller.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Services\Settings;
use OrderNotifyForWoocommerce\Services\TemplateEngine;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Returns the message templates payload and persists edits to the free triggers.
 *
 * @since 1.0.0
 */
final class TemplatesController extends Controller {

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
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Application    $app       Application container.
	 * @param Settings       $settings  Settings repository.
	 * @param TemplateEngine $templates Template engine.
	 */
	public function __construct( Application $app, Settings $settings, TemplateEngine $templates ) {
		parent::__construct( $app );

		$this->settings  = $settings;
		$this->templates = $templates;
	}

	/**
	 * GET /templates — list every trigger, its active template and the placeholders.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function index( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond( $this->payload() );
	}

	/**
	 * POST /templates — save edits to the free (wired) triggers only.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function update( WP_REST_Request $request ): WP_REST_Response {
		$input = $request->get_param( 'templates' );
		$clean = array();

		if ( is_array( $input ) ) {
			foreach ( $this->templates->free_triggers() as $trigger ) {
				if ( isset( $input[ $trigger ] ) && is_string( $input[ $trigger ] ) ) {
					$clean[ $trigger ] = sanitize_textarea_field( $input[ $trigger ] );
				}
			}
		}

		$this->settings->update_templates( $clean );

		return $this->respond( $this->payload() );
	}

	/**
	 * Build the templates payload.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed>
	 */
	private function payload(): array {
		$labels   = $this->templates->labels();
		$premium  = $this->templates->premium_triggers();
		$triggers = array();

		foreach ( array_merge( $this->templates->free_triggers(), $premium ) as $trigger ) {
			$triggers[] = array(
				'key'      => $trigger,
				'label'    => $labels[ $trigger ] ?? $trigger,
				'template' => $this->templates->get( $trigger ),
				'premium'  => in_array( $trigger, $premium, true ),
			);
		}

		return array(
			'triggers'     => $triggers,
			'placeholders' => $this->templates->placeholders(),
		);
	}
}
