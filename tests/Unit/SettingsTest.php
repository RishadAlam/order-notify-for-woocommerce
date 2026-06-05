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

	public function test_for_rest_returns_safe_defaults_without_the_token(): void {
		Functions\when( 'get_option' )->alias(
			static function ( $key, $default = null ) {
				unset( $key );

				return $default;
			}
		);

		$payload = ( new Settings() )->for_rest();

		$this->assertFalse( $payload['enabled'] );
		$this->assertFalse( $payload['notifyAdmin'] );
		$this->assertFalse( $payload['hasCredentials'] );
		$this->assertFalse( $payload['hasAccessToken'] );
		$this->assertSame( '', $payload['phoneNumberId'] );
		$this->assertSame( '', $payload['accessTokenHint'] );
		// The raw token must never be part of the REST payload.
		$this->assertArrayNotHasKey( 'accessToken', $payload );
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

	public function test_update_with_clear_access_token_deletes_the_option(): void {
		$deleted = array();
		Functions\when( 'delete_option' )->alias(
			static function ( $key ) use ( &$deleted ) {
				$deleted[] = $key;

				return true;
			}
		);

		( new Settings() )->update( array( 'clearAccessToken' => true ) );

		$this->assertContains( Settings::OPTION_ACCESS_TOKEN, $deleted );
	}

	public function test_update_with_non_empty_access_token_encrypts_with_autoload_disabled(): void {
		Functions\when( 'wp_salt' )->justReturn( 'unit-test-auth-salt' );
		Functions\when( 'sanitize_text_field' )->returnArg();
		$captured = array();
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value, $autoload = null ) use ( &$captured ) {
				$captured[ $key ] = array(
					'value'    => $value,
					'autoload' => $autoload,
				);

				return true;
			}
		);

		( new Settings() )->update( array( 'accessToken' => 'super-secret-token' ) );

		$this->assertArrayHasKey( Settings::OPTION_ACCESS_TOKEN, $captured );
		// The stored value is encrypted ciphertext, never the raw token.
		$this->assertStringStartsWith( 'onfw1:', $captured[ Settings::OPTION_ACCESS_TOKEN ]['value'] );
		$this->assertNotSame( 'super-secret-token', $captured[ Settings::OPTION_ACCESS_TOKEN ]['value'] );
		// The secret is kept out of the autoload cache.
		$this->assertFalse( $captured[ Settings::OPTION_ACCESS_TOKEN ]['autoload'] );
	}

	public function test_update_with_blank_access_token_and_no_clear_flag_does_not_write(): void {
		Functions\when( 'sanitize_text_field' )->returnArg();
		$captured = array();
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured[ $key ] = $value;

				return true;
			}
		);
		$deleted = array();
		Functions\when( 'delete_option' )->alias(
			static function ( $key ) use ( &$deleted ) {
				$deleted[] = $key;

				return true;
			}
		);

		( new Settings() )->update( array( 'accessToken' => '' ) );

		// A blank field means "keep": neither a write nor a delete fires.
		$this->assertArrayNotHasKey( Settings::OPTION_ACCESS_TOKEN, $captured );
		$this->assertNotContains( Settings::OPTION_ACCESS_TOKEN, $deleted );
	}

	public function test_access_token_is_decrypted_only_once(): void {
		$reads = 0;
		Functions\when( 'get_option' )->alias(
			static function ( $key, $default = null ) use ( &$reads ) {
				if ( Settings::OPTION_ACCESS_TOKEN === $key ) {
					++$reads;

					return 'legacy-plain-token';
				}

				return $default;
			}
		);

		$settings = new Settings();

		$this->assertSame( 'legacy-plain-token', $settings->access_token() );
		$this->assertSame( 'legacy-plain-token', $settings->access_token() );
		// The option is read (and decrypted) exactly once, then memoised.
		$this->assertSame( 1, $reads );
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
