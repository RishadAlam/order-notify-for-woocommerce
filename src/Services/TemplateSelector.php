<?php
/**
 * Template selection engine.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Services;

defined( 'ABSPATH' ) || exit;

use WC_Order;

/**
 * Chooses which template body to use for a given order and trigger.
 *
 * Stored library templates for the trigger are evaluated in priority order; the
 * first whose conditions match the order wins. If none match (or the library is
 * empty) the trigger's default template — the editable base, falling back to the
 * built-in default — is used.
 *
 * @since 1.1.0
 */
final class TemplateSelector {

	/**
	 * Template library repository.
	 *
	 * @since 1.1.0
	 * @var TemplateLibrary
	 */
	private $library;

	/**
	 * Condition matcher.
	 *
	 * @since 1.1.0
	 * @var ConditionMatcher
	 */
	private $matcher;

	/**
	 * Template engine (default bodies).
	 *
	 * @since 1.1.0
	 * @var TemplateEngine
	 */
	private $engine;

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 *
	 * @param TemplateLibrary  $library Template library.
	 * @param ConditionMatcher $matcher Condition matcher.
	 * @param TemplateEngine   $engine  Template engine.
	 */
	public function __construct( TemplateLibrary $library, ConditionMatcher $matcher, TemplateEngine $engine ) {
		$this->library = $library;
		$this->matcher = $matcher;
		$this->engine  = $engine;
	}

	/**
	 * Resolve the raw template body for an order + trigger.
	 *
	 * @since 1.1.0
	 *
	 * @param WC_Order $order   The order.
	 * @param string   $trigger Trigger key.
	 * @return string The chosen template body (may be empty when nothing applies).
	 */
	public function select( WC_Order $order, string $trigger ): string {
		foreach ( $this->library->for_trigger( $trigger ) as $template ) {
			$conditions = is_array( $template['conditions'] ) ? $template['conditions'] : array();

			if ( '' !== trim( (string) $template['body'] ) && $this->matcher->matches( $conditions, $order ) ) {
				/**
				 * Filter the library template chosen for an order.
				 *
				 * @since 1.1.0
				 *
				 * @param array<string, mixed> $template The matched template.
				 * @param WC_Order             $order    The order.
				 * @param string               $trigger  Trigger key.
				 */
				$filtered = apply_filters( 'order_notify_for_woocommerce_selected_template', $template, $order, $trigger );

				// A filter may return anything; only trust a well-formed array.
				if ( is_array( $filtered ) && isset( $filtered['body'] ) ) {
					return (string) $filtered['body'];
				}

				return (string) $template['body'];
			}
		}

		return $this->engine->get( $trigger );
	}
}
