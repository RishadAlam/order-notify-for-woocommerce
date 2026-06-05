<?php
/**
 * Array helpers.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Dot-notation array helpers.
 *
 * @since 0.1.0
 */
final class Arr {

	/**
	 * Get a value using "dot" notation.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, mixed> $items    The array to read.
	 * @param string               $key      Dot-notation key.
	 * @param mixed                $fallback Value returned when the key is absent.
	 * @return mixed
	 */
	public static function get( array $items, string $key, $fallback = null ) {
		if ( array_key_exists( $key, $items ) ) {
			return $items[ $key ];
		}

		$current = $items;

		foreach ( explode( '.', $key ) as $segment ) {
			if ( ! is_array( $current ) || ! array_key_exists( $segment, $current ) ) {
				return $fallback;
			}

			$current = $current[ $segment ];
		}

		return $current;
	}

	/**
	 * Determine whether a "dot" notation key exists.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, mixed> $items The array to read.
	 * @param string               $key   Dot-notation key.
	 * @return bool
	 */
	public static function has( array $items, string $key ): bool {
		if ( array_key_exists( $key, $items ) ) {
			return true;
		}

		$current = $items;

		foreach ( explode( '.', $key ) as $segment ) {
			if ( ! is_array( $current ) || ! array_key_exists( $segment, $current ) ) {
				return false;
			}

			$current = $current[ $segment ];
		}

		return true;
	}

	/**
	 * Set a value using "dot" notation and return the new array.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, mixed> $items The array to modify.
	 * @param string               $key   Dot-notation key.
	 * @param mixed                $value The value to set.
	 * @return array<string, mixed>
	 */
	public static function set( array $items, string $key, $value ): array {
		$segments = explode( '.', $key );
		$last     = array_pop( $segments );

		if ( null === $last ) {
			return $items;
		}

		$pointer = &$items;

		foreach ( $segments as $segment ) {
			if ( ! isset( $pointer[ $segment ] ) || ! is_array( $pointer[ $segment ] ) ) {
				$pointer[ $segment ] = array();
			}

			$pointer = &$pointer[ $segment ];
		}

		$pointer[ $last ] = $value;

		return $items;
	}

	/**
	 * Sanitise a list into unique, positive integers (reindexed).
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $values Raw values.
	 * @return array<int, int>
	 */
	public static function ints( $values ): array {
		if ( ! is_array( $values ) ) {
			return array();
		}

		return array_values( array_unique( array_filter( array_map( 'absint', $values ) ) ) );
	}

	/**
	 * Sanitise a list into unique, non-empty option keys (reindexed).
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $values Raw values.
	 * @return array<int, string>
	 */
	public static function keys( $values ): array {
		if ( ! is_array( $values ) ) {
			return array();
		}

		return array_values( array_unique( array_filter( array_map( 'sanitize_key', $values ) ) ) );
	}

	/**
	 * Trim a list into unique, non-empty strings (reindexed).
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $values Raw values.
	 * @return array<int, string>
	 */
	public static function strings( $values ): array {
		if ( ! is_array( $values ) ) {
			return array();
		}

		$trimmed = array_filter(
			array_map( static fn( $v ): string => trim( (string) $v ), $values ),
			static fn( string $v ): bool => '' !== $v
		);

		return array_values( array_unique( $trimmed ) );
	}
}
