<?php
/**
 * Settings repository unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use OrderNotifyForWoocommerce\Services\Settings;
use OrderNotifyForWoocommerce\Tests\TestCase;

/**
 * @covers \OrderNotifyForWoocommerce\Services\Settings
 */
final class SettingsTest extends TestCase {

	public function test_all_returns_safe_defaults(): void {
		Functions\when( 'get_option' )->alias(
			static function ( $key, $default = null ) {
				unset( $key );

				return $default;
			}
		);

		$all = ( new Settings() )->all();

		$this->assertFalse( $all['enabled'] );
		$this->assertFalse( $all['notifyAdmin'] );
		$this->assertFalse( $all['hasCredentials'] );
		$this->assertSame( '', $all['phoneNumberId'] );
	}

	public function test_update_maps_enabled_true_to_yes(): void {
		$captured = array();
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured[ $key ] = $value;

				return true;
			}
		);

		( new Settings() )->update( array( 'enabled' => true ) );

		$this->assertSame( 'yes', $captured[ Settings::OPTION_ENABLED ] );
	}

	public function test_update_maps_enabled_false_to_no(): void {
		$captured = array();
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured[ $key ] = $value;

				return true;
			}
		);

		( new Settings() )->update( array( 'enabled' => false ) );

		$this->assertSame( 'no', $captured[ Settings::OPTION_ENABLED ] );
	}

	public function test_has_credentials_true_when_both_present(): void {
		Functions\when( 'get_option' )->alias(
			static function ( $key ) {
				if ( Settings::OPTION_PHONE_NUMBER_ID === $key ) {
					return '123';
				}

				if ( Settings::OPTION_ACCESS_TOKEN === $key ) {
					return 'token';
				}

				return '';
			}
		);

		$this->assertTrue( ( new Settings() )->has_credentials() );
	}

	public function test_templates_returns_saved_strings_only(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				'new_order' => 'Saved template',
				'bad'       => array( 'not', 'a', 'string' ),
			)
		);

		$templates = ( new Settings() )->templates();

		$this->assertSame( array( 'new_order' => 'Saved template' ), $templates );
	}
}
