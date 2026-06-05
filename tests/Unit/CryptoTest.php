<?php
/**
 * Crypto helper unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use OrderNotifyForWoocommerce\Support\Crypto;
use OrderNotifyForWoocommerce\Tests\TestCase;

/**
 * @covers \OrderNotifyForWoocommerce\Support\Crypto
 */
final class CryptoTest extends TestCase {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'wp_salt' )->justReturn( 'unit-test-auth-salt' );
	}

	public function test_encrypt_returns_empty_string_unchanged(): void {
		$this->assertSame( '', Crypto::encrypt( '' ) );
	}

	public function test_encrypt_produces_prefixed_ciphertext(): void {
		$cipher = Crypto::encrypt( 'super-secret-token' );

		$this->assertStringStartsWith( 'onfw1:', $cipher );
		$this->assertNotSame( 'super-secret-token', $cipher );
	}

	public function test_encrypt_decrypt_round_trip(): void {
		$plain = 'EAAJ8ZBxk-token_value.123';

		$this->assertSame( $plain, Crypto::decrypt( Crypto::encrypt( $plain ) ) );
	}

	public function test_decrypt_passes_through_legacy_plaintext(): void {
		$this->assertSame( 'legacy-plain', Crypto::decrypt( 'legacy-plain' ) );
	}

	public function test_is_encrypted_detects_prefix(): void {
		$this->assertTrue( Crypto::is_encrypted( Crypto::encrypt( 'x' ) ) );
		$this->assertFalse( Crypto::is_encrypted( 'plain' ) );
	}

	public function test_each_encryption_uses_a_fresh_iv(): void {
		$this->assertNotSame( Crypto::encrypt( 'same' ), Crypto::encrypt( 'same' ) );
	}

	public function test_decrypt_returns_empty_on_invalid_base64(): void {
		$this->assertSame( '', Crypto::decrypt( 'onfw1:@@@not-base64@@@' ) );
	}

	public function test_decrypt_returns_empty_on_truncated_ciphertext(): void {
		// Shorter than the cipher IV length, so it cannot be valid.
		$this->assertSame( '', Crypto::decrypt( 'onfw1:' . base64_encode( 'short' ) ) );
	}
}
