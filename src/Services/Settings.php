<?php
/**
 * Plugin settings repository.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Services;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Support\Crypto;

/**
 * Reads and writes the plugin's options.
 *
 * All option names are namespaced with the `order_notify_for_woocommerce_` prefix and are
 * the single source of truth for credential and behaviour storage. Credentials
 * are stored on the site (options table) and never transmitted anywhere except
 * to the Meta WhatsApp Cloud API when a message is sent.
 *
 * The access token is encrypted at rest (see {@see Crypto}) and stored with
 * autoload disabled so it is not loaded into memory on every request. It is
 * never returned to the browser; the REST layer exposes only a masked hint via
 * {@see Settings::for_rest()}.
 *
 * @since 1.0.0
 */
final class Settings {

	public const OPTION_ENABLED         = 'order_notify_for_woocommerce_enabled';
	public const OPTION_PHONE_NUMBER_ID = 'order_notify_for_woocommerce_phone_number_id';
	public const OPTION_ACCESS_TOKEN    = 'order_notify_for_woocommerce_access_token';
	public const OPTION_ADMIN_PHONE     = 'order_notify_for_woocommerce_admin_phone';
	public const OPTION_NOTIFY_ADMIN    = 'order_notify_for_woocommerce_notify_admin';
	public const OPTION_TEMPLATES       = 'order_notify_for_woocommerce_templates';

	/**
	 * Whether customer notifications are enabled.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		return 'yes' === get_option( self::OPTION_ENABLED, 'no' );
	}

	/**
	 * Whether the store admin should be notified of new orders.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function notify_admin(): bool {
		return 'yes' === get_option( self::OPTION_NOTIFY_ADMIN, 'no' );
	}

	/**
	 * The Meta WhatsApp Phone Number ID.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function phone_number_id(): string {
		return (string) get_option( self::OPTION_PHONE_NUMBER_ID, '' );
	}

	/**
	 * The Meta WhatsApp access token.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function access_token(): string {
		return Crypto::decrypt( (string) get_option( self::OPTION_ACCESS_TOKEN, '' ) );
	}

	/**
	 * The store-admin WhatsApp number.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function admin_phone(): string {
		return (string) get_option( self::OPTION_ADMIN_PHONE, '' );
	}

	/**
	 * Whether both credentials are present.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function has_credentials(): bool {
		return '' !== $this->phone_number_id() && '' !== $this->access_token();
	}

	/**
	 * A masked hint for the stored access token (last four characters).
	 *
	 * Returns the empty string when no token is stored. The full token is never
	 * exposed outside the server.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function access_token_hint(): string {
		$token = $this->access_token();

		if ( '' === $token ) {
			return '';
		}

		return '••••' . substr( $token, -4 );
	}

	/**
	 * Return the settings payload for the REST layer.
	 *
	 * The raw access token is deliberately omitted; callers receive only a
	 * boolean presence flag and a masked hint so the secret never round-trips
	 * to the browser.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, mixed>
	 */
	public function for_rest(): array {
		return array(
			'enabled'         => $this->is_enabled(),
			'phoneNumberId'   => $this->phone_number_id(),
			'adminPhone'      => $this->admin_phone(),
			'notifyAdmin'     => $this->notify_admin(),
			'hasAccessToken'  => '' !== $this->access_token(),
			'accessTokenHint' => $this->access_token_hint(),
			'hasCredentials'  => $this->has_credentials(),
		);
	}

	/**
	 * Persist a set of already-sanitised settings.
	 *
	 * Only known keys are written; unknown keys are ignored.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $values Sanitised values keyed by field.
	 * @return void
	 */
	public function update( array $values ): void {
		if ( array_key_exists( 'enabled', $values ) ) {
			update_option( self::OPTION_ENABLED, $values['enabled'] ? 'yes' : 'no' );
		}

		if ( array_key_exists( 'notifyAdmin', $values ) ) {
			update_option( self::OPTION_NOTIFY_ADMIN, $values['notifyAdmin'] ? 'yes' : 'no' );
		}

		if ( array_key_exists( 'phoneNumberId', $values ) ) {
			update_option( self::OPTION_PHONE_NUMBER_ID, sanitize_text_field( (string) $values['phoneNumberId'] ) );
		}

		// Only overwrite the token when a non-empty value is supplied, so the
		// browser can save other fields without re-sending the secret. The
		// value is encrypted at rest and kept out of the autoload cache.
		if ( array_key_exists( 'accessToken', $values ) ) {
			$token = sanitize_text_field( (string) $values['accessToken'] );

			if ( '' !== $token ) {
				update_option( self::OPTION_ACCESS_TOKEN, Crypto::encrypt( $token ), false );
			}
		}

		if ( array_key_exists( 'adminPhone', $values ) ) {
			update_option( self::OPTION_ADMIN_PHONE, sanitize_text_field( (string) $values['adminPhone'] ) );
		}
	}

	/**
	 * Get the saved custom templates keyed by trigger.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	public function templates(): array {
		$saved  = get_option( self::OPTION_TEMPLATES, array() );
		$result = array();

		if ( is_array( $saved ) ) {
			foreach ( $saved as $trigger => $template ) {
				if ( is_string( $trigger ) && is_string( $template ) ) {
					$result[ $trigger ] = $template;
				}
			}
		}

		return $result;
	}

	/**
	 * Persist custom templates keyed by trigger.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, string> $templates Sanitised templates keyed by trigger.
	 * @return void
	 */
	public function update_templates( array $templates ): void {
		update_option( self::OPTION_TEMPLATES, $templates );
	}
}
