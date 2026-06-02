<?php
/**
 * WhatsApp API client unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use OrderNotifyForWoocommerce\Services\WhatsAppApi;
use OrderNotifyForWoocommerce\Tests\TestCase;
use WP_Error;

/**
 * @covers \OrderNotifyForWoocommerce\Services\WhatsAppApi
 */
final class WhatsAppApiTest extends TestCase {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_json_encode' )->alias(
			static function ( $data ) {
				return json_encode( $data );
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			static function ( $response ) {
				return is_array( $response ) ? ( $response['code'] ?? 0 ) : 0;
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			static function ( $response ) {
				return is_array( $response ) ? ( $response['body'] ?? '' ) : '';
			}
		);
	}

	public function test_unconfigured_client_returns_error_without_calling_http(): void {
		$result = ( new WhatsAppApi( '', '' ) )->send_text_message( '8801000000000', 'Hi' );

		$this->assertFalse( $result['success'] );
		$this->assertArrayHasKey( 'error', $result );
	}

	public function test_successful_send_returns_message_id(): void {
		Functions\when( 'wp_remote_post' )->justReturn(
			array(
				'code' => 200,
				'body' => json_encode(
					array( 'messages' => array( array( 'id' => 'wamid.ABC123' ) ) )
				),
			)
		);

		$result = ( new WhatsAppApi( '123', 'token' ) )->send_text_message( '8801000000000', 'Hi' );

		$this->assertTrue( $result['success'] );
		$this->assertSame( 'wamid.ABC123', $result['messageId'] );
	}

	public function test_api_error_response_is_surfaced(): void {
		Functions\when( 'wp_remote_post' )->justReturn(
			array(
				'code' => 401,
				'body' => json_encode(
					array( 'error' => array( 'message' => 'Invalid OAuth access token.' ) )
				),
			)
		);

		$result = ( new WhatsAppApi( '123', 'bad' ) )->send_text_message( '8801000000000', 'Hi' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'Invalid OAuth access token.', $result['error'] );
		$this->assertSame( 401, $result['code'] );
	}

	public function test_transport_error_is_surfaced(): void {
		Functions\when( 'wp_remote_post' )->justReturn( new WP_Error( 'http_request_failed', 'Network down' ) );

		$result = ( new WhatsAppApi( '123', 'token' ) )->send_text_message( '8801000000000', 'Hi' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'Network down', $result['error'] );
	}

	public function test_verify_credentials_succeeds_on_200(): void {
		Functions\when( 'wp_remote_get' )->justReturn(
			array(
				'code' => 200,
				'body' => '{}',
			)
		);

		$result = ( new WhatsAppApi( '123', 'token' ) )->verify_credentials();

		$this->assertTrue( $result['success'] );
	}
}
