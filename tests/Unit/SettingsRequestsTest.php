<?php
/**
 * FormRequest tests for the settings + test-message endpoints.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use OrderNotifyForWoocommerce\Http\Requests\SaveSettingsRequest;
use OrderNotifyForWoocommerce\Http\Requests\SendTestRequest;
use OrderNotifyForWoocommerce\Tests\TestCase;
use WP_Error;
use WP_REST_Request;

/**
 * @covers \OrderNotifyForWoocommerce\Http\Requests\SaveSettingsRequest
 * @covers \OrderNotifyForWoocommerce\Http\Requests\SendTestRequest
 */
final class SettingsRequestsTest extends TestCase {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'sanitize_text_field' )->returnArg();
	}

	private function request( array $params ): WP_REST_Request {
		$request = new WP_REST_Request();

		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}

		return $request;
	}

	public function test_send_test_denies_without_capability(): void {
		Functions\when( 'current_user_can' )->justReturn( false );

		$result = ( new SendTestRequest( $this->request( array( 'phone' => '8801000000000' ) ) ) )->validate();

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 403, $result->get_error_data()['status'] );
	}

	public function test_send_test_requires_phone(): void {
		Functions\when( 'current_user_can' )->justReturn( true );

		$result = ( new SendTestRequest( $this->request( array() ) ) )->validate();

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 422, $result->get_error_data()['status'] );
	}

	public function test_send_test_accepts_valid_phone(): void {
		Functions\when( 'current_user_can' )->justReturn( true );

		$result = ( new SendTestRequest( $this->request( array( 'phone' => '8801000000000' ) ) ) )->validate();

		$this->assertSame( array( 'phone' => '8801000000000' ), $result );
	}

	public function test_save_settings_denies_without_capability(): void {
		Functions\when( 'current_user_can' )->justReturn( false );

		$result = ( new SaveSettingsRequest( $this->request( array( 'enabled' => true ) ) ) )->validate();

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 403, $result->get_error_data()['status'] );
	}

	public function test_save_settings_sanitises_boolean_and_text(): void {
		Functions\when( 'current_user_can' )->justReturn( true );

		$result = ( new SaveSettingsRequest(
			$this->request(
				array(
					'enabled'       => true,
					'phoneNumberId' => '123456',
				)
			)
		) )->validate();

		$this->assertTrue( $result['enabled'] );
		$this->assertSame( '123456', $result['phoneNumberId'] );
	}
}
