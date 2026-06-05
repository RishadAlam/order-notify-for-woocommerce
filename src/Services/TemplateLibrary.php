<?php
/**
 * Stored template library.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Services;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Support\Arr;

/**
 * Persists and serves the library of reusable, targeted message templates.
 *
 * Each template belongs to one trigger and carries a set of targeting
 * conditions (products, categories, customer roles, customer type, countries).
 * The stored order of the list is the priority order — earlier entries win, see
 * {@see TemplateSelector}. The whole list is stored in a single option and
 * replaced wholesale on save, which keeps ordering and IDs authoritative on the
 * client.
 *
 * @since 1.1.0
 */
final class TemplateLibrary {

	public const OPTION = 'order_notify_for_woocommerce_template_library';

	/**
	 * Template engine (for the set of valid triggers).
	 *
	 * @since 1.1.0
	 * @var TemplateEngine
	 */
	private $engine;

	/**
	 * Per-request cache of the normalised template list.
	 *
	 * @since 1.1.0
	 * @var array<int, array<string, mixed>>|null
	 */
	private $cache;

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 *
	 * @param TemplateEngine $engine Template engine.
	 */
	public function __construct( TemplateEngine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * All stored templates, normalised and in priority order.
	 *
	 * Memoised for the request, so repeated {@see for_trigger()} calls during a
	 * single order's template selection read the option only once.
	 *
	 * @since 1.1.0
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function all(): array {
		if ( null !== $this->cache ) {
			return $this->cache;
		}

		$saved  = get_option( self::OPTION, array() );
		$result = array();

		if ( is_array( $saved ) ) {
			foreach ( $saved as $row ) {
				if ( is_array( $row ) ) {
					$result[] = $this->normalize( $row );
				}
			}
		}

		$this->cache = $result;

		return $result;
	}

	/**
	 * Enabled templates for a trigger, in priority order.
	 *
	 * @since 1.1.0
	 *
	 * @param string $trigger Trigger key.
	 * @return array<int, array<string, mixed>>
	 */
	public function for_trigger( string $trigger ): array {
		return array_values(
			array_filter(
				$this->all(),
				static function ( array $tpl ) use ( $trigger ): bool {
					return $tpl['trigger'] === $trigger && true === $tpl['enabled'];
				}
			)
		);
	}

	/**
	 * Replace the entire library with a sanitised, validated list.
	 *
	 * Templates whose trigger is not a known free trigger are dropped.
	 *
	 * @since 1.1.0
	 *
	 * @param array<int, mixed> $templates Raw list from the client.
	 * @return array<int, array<string, mixed>> The stored (normalised) list.
	 */
	public function save( array $templates ): array {
		$valid_triggers = $this->engine->free_triggers();
		$clean          = array();

		foreach ( $templates as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$normal = $this->normalize( $row );

			if ( in_array( $normal['trigger'], $valid_triggers, true ) ) {
				$clean[] = $normal;
			}
		}

		update_option( self::OPTION, $clean, false );

		$this->cache = $clean;

		return $clean;
	}

	/**
	 * Normalise a single raw template row into the canonical shape.
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $row Raw template.
	 * @return array<string, mixed>
	 */
	private function normalize( array $row ): array {
		$conditions = isset( $row['conditions'] ) && is_array( $row['conditions'] ) ? $row['conditions'] : array();

		$type = isset( $conditions['customerType'] ) ? (string) $conditions['customerType'] : 'any';

		if ( ! in_array( $type, array( 'any', 'new', 'returning' ), true ) ) {
			$type = 'any';
		}

		return array(
			'id'         => $this->normalize_id( $row['id'] ?? '' ),
			'name'       => isset( $row['name'] ) ? sanitize_text_field( (string) $row['name'] ) : '',
			'trigger'    => isset( $row['trigger'] ) ? sanitize_key( (string) $row['trigger'] ) : '',
			'body'       => isset( $row['body'] ) ? sanitize_textarea_field( (string) $row['body'] ) : '',
			'enabled'    => isset( $row['enabled'] ) ? filter_var( $row['enabled'], FILTER_VALIDATE_BOOLEAN ) : true,
			'conditions' => array(
				'products'     => Arr::ints( $conditions['products'] ?? array() ),
				'categories'   => Arr::ints( $conditions['categories'] ?? array() ),
				'roles'        => $this->role_list( $conditions['roles'] ?? array() ),
				'customerType' => $type,
				'countries'    => $this->country_list( $conditions['countries'] ?? array() ),
			),
		);
	}

	/**
	 * Keep a valid UUID, otherwise mint a fresh one.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $id Raw id.
	 * @return string
	 */
	private function normalize_id( $id ): string {
		$id = is_string( $id ) ? trim( $id ) : '';

		if ( '' !== $id && (bool) preg_match( '/^[a-zA-Z0-9_-]{6,64}$/', $id ) ) {
			return $id;
		}

		return wp_generate_uuid4();
	}

	/**
	 * Sanitise a list of customer role slugs, preserving letter case.
	 *
	 * Role slugs are matched against live user roles, which are case-sensitive
	 * (e.g. an "S2Member" plugin role), so — unlike {@see Arr::keys()} — this
	 * must not lowercase the value.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $values Raw values.
	 * @return array<int, string>
	 */
	private function role_list( $values ): array {
		if ( ! is_array( $values ) ) {
			return array();
		}

		$roles = array_map(
			static function ( $value ): string {
				return (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $value );
			},
			$values
		);

		return array_values( array_unique( array_filter( $roles ) ) );
	}

	/**
	 * Sanitise a list of 2-letter country codes.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $values Raw values.
	 * @return array<int, string>
	 */
	private function country_list( $values ): array {
		if ( ! is_array( $values ) ) {
			return array();
		}

		$codes = array_map(
			static function ( $code ): string {
				return strtoupper( substr( sanitize_text_field( (string) $code ), 0, 2 ) );
			},
			$values
		);

		return array_values( array_unique( array_filter( $codes ) ) );
	}
}
