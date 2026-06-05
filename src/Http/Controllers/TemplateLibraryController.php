<?php
/**
 * Template library REST controller.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Services\TemplateEngine;
use OrderNotifyForWoocommerce\Services\TemplateLibrary;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Lists and persists the library of reusable, targeted templates.
 *
 * @since 1.1.0
 */
final class TemplateLibraryController extends Controller {

	/**
	 * Template library repository.
	 *
	 * @since 1.1.0
	 * @var TemplateLibrary
	 */
	private $library;

	/**
	 * Template engine.
	 *
	 * @since 1.1.0
	 * @var TemplateEngine
	 */
	private $engine;

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 *
	 * @param Application     $app     Application container.
	 * @param TemplateLibrary $library Template library repository.
	 * @param TemplateEngine  $engine  Template engine.
	 */
	public function __construct( Application $app, TemplateLibrary $library, TemplateEngine $engine ) {
		parent::__construct( $app );

		$this->library = $library;
		$this->engine  = $engine;
	}

	/**
	 * GET /template-library — the stored templates plus the editor metadata.
	 *
	 * @since 1.1.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function index( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond( $this->payload() );
	}

	/**
	 * POST /template-library — replace the whole library with the posted list.
	 *
	 * @since 1.1.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function update( WP_REST_Request $request ): WP_REST_Response {
		$input = $request->get_param( 'templates' );

		$this->library->save( is_array( $input ) ? $input : array() );

		return $this->respond( $this->payload() );
	}

	/**
	 * Build the library payload (templates + triggers + placeholders).
	 *
	 * @since 1.1.0
	 *
	 * @return array<string, mixed>
	 */
	private function payload(): array {
		$labels   = $this->engine->labels();
		$triggers = array();

		foreach ( $this->engine->free_triggers() as $trigger ) {
			$triggers[] = array(
				'key'   => $trigger,
				'label' => $labels[ $trigger ] ?? $trigger,
			);
		}

		return array(
			'templates'    => $this->library->all(),
			'triggers'     => $triggers,
			'placeholders' => $this->engine->placeholders(),
		);
	}
}
