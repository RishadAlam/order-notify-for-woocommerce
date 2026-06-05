<?php
/**
 * Template library unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use OrderNotifyForWoocommerce\Services\Settings;
use OrderNotifyForWoocommerce\Services\TemplateEngine;
use OrderNotifyForWoocommerce\Services\TemplateLibrary;
use OrderNotifyForWoocommerce\Tests\TestCase;

/**
 * @covers \OrderNotifyForWoocommerce\Services\TemplateLibrary
 * @covers \OrderNotifyForWoocommerce\Support\Arr
 */
final class TemplateLibraryTest extends TestCase {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'sanitize_textarea_field' )->returnArg();
		Functions\when( 'absint' )->alias( static fn( $v ): int => abs( (int) $v ) );
		Functions\when( 'sanitize_key' )->alias(
			static fn( $v ): string => (string) preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $v ) )
		);
		Functions\when( 'wp_generate_uuid4' )->justReturn( 'uuid-fixed-0001' );
	}

	private function library(): TemplateLibrary {
		return new TemplateLibrary( new TemplateEngine( new Settings() ) );
	}

	public function test_all_filters_out_non_array_rows(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				array( 'id' => 'abcdef', 'trigger' => 'new_order', 'name' => 'A', 'body' => 'B' ),
				'a-string',
				42,
			)
		);

		$this->assertCount( 1, $this->library()->all() );
	}

	public function test_normalize_applies_defaults(): void {
		Functions\when( 'get_option' )->justReturn( array( array( 'trigger' => 'new_order' ) ) );

		$row = $this->library()->all()[0];

		$this->assertSame( 'uuid-fixed-0001', $row['id'] );
		$this->assertSame( '', $row['name'] );
		$this->assertSame( '', $row['body'] );
		$this->assertTrue( $row['enabled'] );
		$this->assertSame( 'any', $row['conditions']['customerType'] );
		$this->assertSame( array(), $row['conditions']['products'] );
	}

	public function test_enabled_is_coerced_to_boolean(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				array( 'trigger' => 'new_order', 'enabled' => 'false' ),
				array( 'trigger' => 'new_order' ),
				array( 'trigger' => 'new_order', 'enabled' => 0 ),
			)
		);

		$rows = $this->library()->all();

		$this->assertFalse( $rows[0]['enabled'] );
		$this->assertTrue( $rows[1]['enabled'] );
		$this->assertFalse( $rows[2]['enabled'] );
	}

	public function test_conditions_are_sanitised(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				array(
					'trigger'    => 'new_order',
					'conditions' => array(
						'products'     => array( '5', '5', 0, 'x' ),
						'roles'        => array( 'VIP', '' ),
						'countries'    => array( 'usa', 'b' ),
						'customerType' => 'weird',
					),
				),
			)
		);

		$conditions = $this->library()->all()[0]['conditions'];

		$this->assertSame( array( 5 ), $conditions['products'] );
		$this->assertSame( array( 'VIP' ), $conditions['roles'] );
		$this->assertSame( array( 'US', 'B' ), $conditions['countries'] );
		$this->assertSame( 'any', $conditions['customerType'] );
	}

	public function test_role_slugs_preserve_case(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				array(
					'trigger'    => 'new_order',
					'conditions' => array(
						'roles' => array( 'Shop_Manager', 'VIP', 'customer', 'bad!role', '' ),
					),
				),
			)
		);

		$roles = $this->library()->all()[0]['conditions']['roles'];

		$this->assertSame( array( 'Shop_Manager', 'VIP', 'customer', 'badrole' ), $roles );
	}

	public function test_save_drops_unknown_triggers(): void {
		$captured = array();
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ): bool {
				$captured[ $key ] = $value;

				return true;
			}
		);

		$stored = $this->library()->save(
			array(
				array( 'trigger' => 'bogus', 'name' => 'nope' ),
				array( 'trigger' => 'payment_complete', 'name' => 'ok' ),
			)
		);

		$this->assertCount( 1, $stored );
		$this->assertSame( 'payment_complete', $stored[0]['trigger'] );
		$this->assertCount( 1, $captured[ TemplateLibrary::OPTION ] );
	}

	public function test_save_disables_autoload(): void {
		$captured = array();
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value, $autoload = null ) use ( &$captured ): bool {
				$captured[ $key ] = $autoload;

				return true;
			}
		);

		$this->library()->save(
			array(
				array( 'trigger' => 'payment_complete', 'name' => 'ok' ),
			)
		);

		$this->assertArrayHasKey( TemplateLibrary::OPTION, $captured );
		$this->assertFalse( $captured[ TemplateLibrary::OPTION ] );
	}

	public function test_for_trigger_returns_only_enabled_matching_trigger(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				array( 'id' => 'aaaaaa', 'trigger' => 'new_order', 'enabled' => true ),
				array( 'id' => 'bbbbbb', 'trigger' => 'payment_complete', 'enabled' => true ),
				array( 'id' => 'cccccc', 'trigger' => 'new_order', 'enabled' => false ),
			)
		);

		$rows = $this->library()->for_trigger( 'new_order' );

		$this->assertCount( 1, $rows );
		$this->assertSame( 'aaaaaa', $rows[0]['id'] );
	}

	public function test_all_reads_option_once_per_request(): void {
		$reads = 0;
		Functions\when( 'get_option' )->alias(
			static function () use ( &$reads ) {
				++$reads;

				return array();
			}
		);

		$library = $this->library();
		$library->all();
		$library->all();

		$this->assertSame( 1, $reads );
	}
}
