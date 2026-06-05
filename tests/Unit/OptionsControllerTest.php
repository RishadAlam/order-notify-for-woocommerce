<?php
/**
 * Options controller unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Http\Controllers\OptionsController;
use OrderNotifyForWoocommerce\Tests\TestCase;
use WP_REST_Request;

/**
 * @covers \OrderNotifyForWoocommerce\Http\Controllers\OptionsController
 */
final class OptionsControllerTest extends TestCase {

	private function controller(): OptionsController {
		return new OptionsController( Application::get_instance( __DIR__ ) );
	}

	public function test_index_returns_roles_countries_categories_and_types(): void {
		Functions\when( 'translate_user_role' )->returnArg();
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_roles' )->alias(
			static fn() => new class() {
				/** @return array<string, string> */
				public function get_names(): array {
					return array(
						'administrator' => 'Administrator',
						'customer'      => 'Customer',
					);
				}
			}
		);
		Functions\when( 'WC' )->alias(
			static fn() => new class() {
				/** @var object */
				public $countries;

				public function __construct() {
					$this->countries = new class() {
						/** @return array<string, string> */
						public function get_countries(): array {
							return array(
								'US' => 'United States',
								'BD' => 'Bangladesh',
							);
						}
					};
				}
			}
		);
		Functions\when( 'get_terms' )->justReturn(
			array(
				'5' => 'Shirts',
				'6' => 'Mugs',
			)
		);

		$data = $this->controller()->index( new WP_REST_Request() )->get_data();

		// guest + 2 WP roles.
		$this->assertCount( 3, $data['roles'] );
		$this->assertSame( 'guest', $data['roles'][0]['value'] );
		$this->assertCount( 2, $data['countries'] );
		$this->assertCount( 2, $data['categories'] );
		$this->assertSame( '5', $data['categories'][0]['value'] );
		$this->assertCount( 3, $data['customerTypes'] );
	}

	public function test_products_returns_value_label_pairs(): void {
		Functions\when( 'sanitize_text_field' )->returnArg();

		$product = Mockery::mock( 'WC_Product' );
		$product->shouldReceive( 'get_id' )->andReturn( 42 );
		$product->shouldReceive( 'get_name' )->andReturn( 'Blue Shirt' );

		Functions\when( 'wc_get_products' )->justReturn( array( $product ) );

		$request = new WP_REST_Request();
		$request->set_param( 'search', 'shirt' );

		$data = $this->controller()->products( $request )->get_data();

		$this->assertCount( 1, $data );
		$this->assertSame( 42, $data[0]['value'] );
		$this->assertSame( 'Blue Shirt', $data[0]['label'] );
	}

	public function test_products_returns_empty_when_query_yields_no_array(): void {
		Functions\when( 'sanitize_text_field' )->returnArg();
		// A non-array result (e.g. an error) is guarded and yields an empty list.
		Functions\when( 'wc_get_products' )->justReturn( false );

		$request = new WP_REST_Request();
		$request->set_param( 'search', 'shirt' );

		$this->assertSame( array(), $this->controller()->products( $request )->get_data() );
	}
}
