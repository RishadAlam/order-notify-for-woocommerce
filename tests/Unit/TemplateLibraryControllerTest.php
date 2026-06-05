<?php
/**
 * Template library controller unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Http\Controllers\TemplateLibraryController;
use OrderNotifyForWoocommerce\Services\Settings;
use OrderNotifyForWoocommerce\Services\TemplateEngine;
use OrderNotifyForWoocommerce\Services\TemplateLibrary;
use OrderNotifyForWoocommerce\Tests\TestCase;
use WP_REST_Request;

/**
 * @covers \OrderNotifyForWoocommerce\Http\Controllers\TemplateLibraryController
 */
final class TemplateLibraryControllerTest extends TestCase {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'sanitize_textarea_field' )->returnArg();
		Functions\when( 'absint' )->alias( static fn( $v ): int => abs( (int) $v ) );
		Functions\when( 'sanitize_key' )->alias(
			static fn( $v ): string => (string) preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $v ) )
		);
		Functions\when( 'wp_generate_uuid4' )->justReturn( 'uuid-0000' );
	}

	private function controller(): TemplateLibraryController {
		$engine = new TemplateEngine( new Settings() );

		return new TemplateLibraryController(
			Application::get_instance( __DIR__ ),
			new TemplateLibrary( $engine ),
			$engine
		);
	}

	public function test_index_returns_templates_triggers_and_placeholders(): void {
		Functions\when( 'get_option' )->alias(
			static function ( $key, $default = null ) {
				return TemplateLibrary::OPTION === $key
					? array( array( 'id' => 'aaaaaa', 'trigger' => 'new_order' ) )
					: $default;
			}
		);

		$data = $this->controller()->index( new WP_REST_Request() )->get_data();

		$this->assertCount( 1, $data['templates'] );
		$this->assertCount( 2, $data['triggers'] );
		$this->assertSame( 'new_order', $data['triggers'][0]['key'] );
		$this->assertArrayHasKey( '{order_id}', $data['placeholders'] );
	}

	public function test_update_persists_posted_templates(): void {
		$captured = array();
		Functions\when( 'get_option' )->justReturn( array() );
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ): bool {
				$captured[ $key ] = $value;

				return true;
			}
		);

		$request = new WP_REST_Request();
		$request->set_param(
			'templates',
			array( array( 'trigger' => 'new_order', 'name' => 'VIP', 'body' => 'Hi' ) )
		);

		$response = $this->controller()->update( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertCount( 1, $captured[ TemplateLibrary::OPTION ] );
		$this->assertSame( 'new_order', $captured[ TemplateLibrary::OPTION ][0]['trigger'] );
		$this->assertCount( 1, $response->get_data()['templates'] );
	}
}
