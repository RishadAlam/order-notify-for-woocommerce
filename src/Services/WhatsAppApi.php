<?php
/**
 * Meta WhatsApp Business Cloud API client.
 *
 * Sends messages through https://graph.facebook.com using the WordPress HTTP
 * API. This class is the plugin's only outbound network boundary. Users must
 * supply their own Meta credentials and accept Meta's Terms of Service.
 *
 * @link https://developers.facebook.com/docs/whatsapp/cloud-api
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Services;

defined( 'ABSPATH' ) || exit;

use WP_Error;

/**
 * Thin, testable wrapper around the WhatsApp Cloud API messages endpoint.
 *
 * @since 1.0.0
 */
final class WhatsAppApi {

	/**
	 * Graph API version.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private const API_VERSION = 'v21.0';

	/**
	 * Graph API base URL.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private const BASE_URL = 'https://graph.facebook.com';

	/**
	 * WhatsApp Phone Number ID.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $phone_number_id;

	/**
	 * Access token.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $access_token;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param string $phone_number_id WhatsApp Phone Number ID.
	 * @param string $access_token    Meta access token.
	 */
	public function __construct( string $phone_number_id, string $access_token ) {
		$this->phone_number_id = $phone_number_id;
		$this->access_token    = $access_token;
	}

	/**
	 * Whether both credentials are present.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_configured(): bool {
		return '' !== $this->phone_number_id && '' !== $this->access_token;
	}

	/**
	 * Send a plain-text WhatsApp message.
	 *
	 * @since 1.0.0
	 *
	 * @param string $to      Recipient phone number in international format.
	 * @param string $message Message body (truncated to 4096 characters).
	 * @return array{success: bool, messageId?: string, error?: string, code?: int}
	 */
	public function send_text_message( string $to, string $message ): array {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'error'   => __( 'WhatsApp API credentials are not configured.', 'order-notify-for-woocommerce' ),
			);
		}

		$endpoint = sprintf(
			'%s/%s/%s/messages',
			self::BASE_URL,
			self::API_VERSION,
			rawurlencode( $this->phone_number_id )
		);

		$body = array(
			'messaging_product' => 'whatsapp',
			'recipient_type'    => 'individual',
			'to'                => $this->normalize_phone( $to ),
			'type'              => 'text',
			'text'              => array(
				'preview_url' => false,
				'body'        => substr( wp_strip_all_tags( $message ), 0, 4096 ),
			),
		);

		$response = wp_remote_post(
			$endpoint,
			array(
				'headers'   => array(
					'Authorization' => 'Bearer ' . $this->access_token,
					'Content-Type'  => 'application/json',
				),
				'body'      => (string) wp_json_encode( $body ),
				'timeout'   => 15,
				'sslverify' => true,
			)
		);

		if ( $response instanceof WP_Error ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		$status  = (int) wp_remote_retrieve_response_code( $response );
		$decoded = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === $status && is_array( $decoded ) ) {
			$message_id = $this->extract_message_id( $decoded );

			if ( '' !== $message_id ) {
				return array(
					'success'   => true,
					'messageId' => $message_id,
				);
			}
		}

		return array(
			'success' => false,
			'error'   => $this->extract_error( $decoded ),
			'code'    => $status,
		);
	}

	/**
	 * Verify the configured credentials by fetching the phone number resource.
	 *
	 * @since 1.0.0
	 *
	 * @return array{success: bool, error?: string}
	 */
	public function verify_credentials(): array {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'error'   => __( 'Phone Number ID and Access Token are both required.', 'order-notify-for-woocommerce' ),
			);
		}

		$endpoint = sprintf(
			'%s/%s/%s',
			self::BASE_URL,
			self::API_VERSION,
			rawurlencode( $this->phone_number_id )
		);

		$response = wp_remote_get(
			$endpoint,
			array(
				'headers'   => array( 'Authorization' => 'Bearer ' . $this->access_token ),
				'timeout'   => 10,
				'sslverify' => true,
			)
		);

		if ( $response instanceof WP_Error ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		if ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			return array( 'success' => true );
		}

		$decoded = json_decode( wp_remote_retrieve_body( $response ), true );

		return array(
			'success' => false,
			'error'   => $this->extract_error( $decoded ),
		);
	}

	/**
	 * Pull the message id out of a successful API response.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $decoded Decoded response body.
	 * @return string The message id, or '' when absent.
	 */
	private function extract_message_id( array $decoded ): string {
		if ( ! isset( $decoded['messages'] ) || ! is_array( $decoded['messages'] ) ) {
			return '';
		}

		$first = $decoded['messages'][0] ?? null;

		if ( is_array( $first ) && isset( $first['id'] ) && is_string( $first['id'] ) ) {
			return sanitize_text_field( $first['id'] );
		}

		return '';
	}

	/**
	 * Pull a human-readable error message out of an API response.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $decoded Decoded response body.
	 * @return string
	 */
	private function extract_error( $decoded ): string {
		if ( is_array( $decoded ) && isset( $decoded['error']['message'] ) && is_string( $decoded['error']['message'] ) ) {
			return sanitize_text_field( $decoded['error']['message'] );
		}

		return __( 'Unknown WhatsApp API error.', 'order-notify-for-woocommerce' );
	}

	/**
	 * Strip a phone number down to digits.
	 *
	 * @since 1.0.0
	 *
	 * @param string $phone Raw phone number.
	 * @return string Digits only.
	 */
	private function normalize_phone( string $phone ): string {
		return (string) preg_replace( '/[^0-9]/', '', $phone );
	}
}
