<?php
/**
 * Symmetric encryption helper for secrets at rest.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Encrypts and decrypts short secrets (e.g. API tokens) before they touch the
 * options table.
 *
 * The key is derived from the site's `auth` salt, so a stolen database dump is
 * not enough to recover the plaintext — an attacker also needs wp-config.php.
 * Ciphertext is tagged with a version prefix; values without the prefix are
 * treated as legacy plaintext and passed through unchanged, so existing
 * installs keep working until the value is next saved.
 *
 * If the OpenSSL extension is unavailable the helper degrades to storing the
 * value verbatim rather than breaking the plugin.
 *
 * @since 1.0.0
 */
final class Crypto {

	/**
	 * Marks a value produced by this class (version 1).
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private const PREFIX = 'onfw1:';

	/**
	 * OpenSSL cipher used for encryption.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private const CIPHER = 'aes-256-cbc';

	/**
	 * Encrypt a plaintext secret for storage.
	 *
	 * Returns the empty string unchanged. If OpenSSL is missing the value is
	 * returned verbatim (unencrypted) so the plugin keeps functioning.
	 *
	 * @since 1.0.0
	 *
	 * @param string $plain Plaintext secret.
	 * @return string Prefixed ciphertext, or the input when empty/unsupported.
	 */
	public static function encrypt( string $plain ): string {
		if ( '' === $plain || ! self::supported() ) {
			return $plain;
		}

		$iv_length = openssl_cipher_iv_length( self::CIPHER );

		if ( ! is_int( $iv_length ) || $iv_length <= 0 ) {
			return $plain;
		}

		$iv     = random_bytes( $iv_length );
		$cipher = openssl_encrypt( $plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv );

		if ( ! is_string( $cipher ) ) {
			return $plain;
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Encoding raw ciphertext for storage, not obfuscation.
		return self::PREFIX . base64_encode( $iv . $cipher );
	}

	/**
	 * Decrypt a stored secret.
	 *
	 * Values without the version prefix are assumed to be legacy plaintext and
	 * returned unchanged. A decryption failure yields the empty string.
	 *
	 * @since 1.0.0
	 *
	 * @param string $stored Stored value (ciphertext or legacy plaintext).
	 * @return string Plaintext secret.
	 */
	public static function decrypt( string $stored ): string {
		if ( ! self::is_encrypted( $stored ) ) {
			return $stored;
		}

		if ( ! self::supported() ) {
			return '';
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding stored ciphertext, not obfuscation.
		$raw = base64_decode( substr( $stored, strlen( self::PREFIX ) ), true );

		if ( ! is_string( $raw ) ) {
			return '';
		}

		$iv_length = openssl_cipher_iv_length( self::CIPHER );

		if ( ! is_int( $iv_length ) || strlen( $raw ) <= $iv_length ) {
			return '';
		}

		$iv     = substr( $raw, 0, $iv_length );
		$cipher = substr( $raw, $iv_length );
		$plain  = openssl_decrypt( $cipher, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv );

		return is_string( $plain ) ? $plain : '';
	}

	/**
	 * Whether a stored value was produced by this class.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value Stored value.
	 * @return bool
	 */
	public static function is_encrypted( string $value ): bool {
		return 0 === strpos( $value, self::PREFIX );
	}

	/**
	 * Whether the OpenSSL primitives this class needs are available.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private static function supported(): bool {
		return function_exists( 'openssl_encrypt' ) && function_exists( 'openssl_decrypt' );
	}

	/**
	 * Derive the 32-byte encryption key from the site's auth salt.
	 *
	 * @since 1.0.0
	 *
	 * @return string Raw 32-byte key.
	 */
	private static function key(): string {
		return hash( 'sha256', wp_salt( 'auth' ), true );
	}
}
