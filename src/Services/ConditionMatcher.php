<?php
/**
 * Template condition matcher.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Services;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Support\Arr;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Decides whether a stored template's targeting conditions match an order.
 *
 * Condition groups are combined with AND: every non-empty group must pass. An
 * empty group is treated as "no constraint" and always passes. Within a group
 * the values are combined with OR (any one match is enough). An empty condition
 * set therefore matches every order — that is how a catch-all template works.
 *
 * Supported groups: products, categories, customer roles, customer type
 * (new / returning) and billing country.
 *
 * @since 1.1.0
 */
final class ConditionMatcher {

	/**
	 * Per-request cache of product_id => category term IDs.
	 *
	 * @since 1.1.0
	 * @var array<int, array<int, int>>
	 */
	private $term_cache = array();

	/**
	 * Per-request cache of customer key => prior-order count (null = unknown).
	 *
	 * @since 1.1.0
	 * @var array<string, int|null>
	 */
	private $count_cache = array();

	/**
	 * Whether the given conditions match the order.
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $conditions Normalised condition set.
	 * @param WC_Order             $order      The order being evaluated.
	 * @return bool
	 */
	public function matches( array $conditions, WC_Order $order ): bool {
		return $this->match_products( $this->ids( $conditions, 'products' ), $order )
			&& $this->match_categories( $this->ids( $conditions, 'categories' ), $order )
			&& $this->match_roles( $this->strings( $conditions, 'roles' ), $order )
			&& $this->match_customer_type( (string) ( $conditions['customerType'] ?? 'any' ), $order )
			&& $this->match_countries( $this->strings( $conditions, 'countries' ), $order );
	}

	/**
	 * Match when the order contains at least one of the given product IDs.
	 *
	 * Variations match against their parent product ID too, so targeting a
	 * variable product catches all of its variations.
	 *
	 * @since 1.1.0
	 *
	 * @param array<int, int> $product_ids Product IDs to match (empty = pass).
	 * @param WC_Order        $order       The order.
	 * @return bool
	 */
	private function match_products( array $product_ids, WC_Order $order ): bool {
		if ( array() === $product_ids ) {
			return true;
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$ids = array( $item->get_product_id(), $item->get_variation_id() );

			if ( array() !== array_intersect( $product_ids, array_map( 'intval', $ids ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Match when any ordered product belongs to one of the given categories.
	 *
	 * @since 1.1.0
	 *
	 * @param array<int, int> $category_ids Product category term IDs (empty = pass).
	 * @param WC_Order        $order        The order.
	 * @return bool
	 */
	private function match_categories( array $category_ids, WC_Order $order ): bool {
		if ( array() === $category_ids ) {
			return true;
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			foreach ( $this->category_ids_for( $item->get_product_id() ) as $term_id ) {
				if ( in_array( $term_id, $category_ids, true ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Category term IDs for a product, cached per request to avoid N+1 lookups.
	 *
	 * Prefers WooCommerce's wc_get_product_term_ids(), which returns the term
	 * IDs INCLUDING ancestor categories (and is object-cached), so targeting a
	 * parent category still matches products filed only under a child. Falls
	 * back to get_the_terms() — direct terms only — when that helper is absent.
	 *
	 * @since 1.1.0
	 *
	 * @param int $product_id The product ID.
	 * @return array<int, int>
	 */
	private function category_ids_for( int $product_id ): array {
		if ( isset( $this->term_cache[ $product_id ] ) ) {
			return $this->term_cache[ $product_id ];
		}

		if ( function_exists( 'wc_get_product_term_ids' ) ) {
			$ids = array_map( 'intval', wc_get_product_term_ids( $product_id, 'product_cat' ) );
		} else {
			$terms = get_the_terms( $product_id, 'product_cat' );
			$ids   = array();

			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$ids[] = (int) $term->term_id;
				}
			}
		}

		$this->term_cache[ $product_id ] = $ids;

		return $ids;
	}

	/**
	 * Match when the order's customer has one of the given roles.
	 *
	 * Guest orders (no user account) carry the synthetic role "guest".
	 *
	 * @since 1.1.0
	 *
	 * @param array<int, string> $roles Roles to match (empty = pass).
	 * @param WC_Order           $order The order.
	 * @return bool
	 */
	private function match_roles( array $roles, WC_Order $order ): bool {
		if ( array() === $roles ) {
			return true;
		}

		$user_id = $order->get_user_id();

		if ( 0 === $user_id ) {
			return in_array( 'guest', $roles, true );
		}

		$user = get_userdata( $user_id );

		if ( false === $user ) {
			return in_array( 'guest', $roles, true );
		}

		return array() !== array_intersect( $roles, array_map( 'strval', $user->roles ) );
	}

	/**
	 * Match the customer type (first-time vs returning buyer).
	 *
	 * For any type other than 'new'/'returning' this is not a constraint and
	 * passes. Otherwise the first-time flag is computed: when it cannot be
	 * resolved (unknown — e.g. a guest with no billing email) BOTH 'new' and
	 * 'returning' fail, because a type-targeted template must not match when the
	 * criterion cannot be verified.
	 *
	 * @since 1.1.0
	 *
	 * @param string   $type  'any', 'new' or 'returning'.
	 * @param WC_Order $order The order.
	 * @return bool
	 */
	private function match_customer_type( string $type, WC_Order $order ): bool {
		if ( 'new' !== $type && 'returning' !== $type ) {
			return true;
		}

		$is_first_time = $this->is_first_time( $order );

		if ( null === $is_first_time ) {
			return false;
		}

		return 'new' === $type ? $is_first_time : ! $is_first_time;
	}

	/**
	 * Whether this is the customer's first order (null when it cannot be told).
	 *
	 * @since 1.1.0
	 *
	 * @param WC_Order $order The order.
	 * @return bool|null True if first-time, false if returning, null if unknown.
	 */
	private function is_first_time( WC_Order $order ): ?bool {
		$prior = $this->prior_order_count( $order );

		if ( null === $prior ) {
			return null;
		}

		return 0 === $prior;
	}

	/**
	 * Match when the billing country is in the given list.
	 *
	 * @since 1.1.0
	 *
	 * @param array<int, string> $countries ISO country codes (empty = pass).
	 * @param WC_Order           $order     The order.
	 * @return bool
	 */
	private function match_countries( array $countries, WC_Order $order ): bool {
		if ( array() === $countries ) {
			return true;
		}

		return in_array( strtoupper( $order->get_billing_country() ), array_map( 'strtoupper', $countries ), true );
	}

	/**
	 * Count this customer's PRIOR orders, excluding the current one.
	 *
	 * Logged-in customers and guests are resolved the same way — a single
	 * wc_get_orders() query keyed on customer_id or billing_email — so the two
	 * paths always agree. The result is cached per request. Returns null when
	 * the count cannot be determined (wc_get_orders absent, or a guest with no
	 * billing email).
	 *
	 * @since 1.1.0
	 *
	 * @param WC_Order $order The order.
	 * @return int|null Prior-order count (0 = first-time), or null when unknown.
	 */
	private function prior_order_count( WC_Order $order ): ?int {
		$user_id = $order->get_user_id();
		$email   = $order->get_billing_email();
		$key     = $user_id > 0 ? "u:{$user_id}" : 'e:' . strtolower( $email );

		if ( array_key_exists( $key, $this->count_cache ) ) {
			return $this->count_cache[ $key ];
		}

		$count = $this->resolve_prior_order_count( $order, $user_id, $email );

		$this->count_cache[ $key ] = $count;

		return $count;
	}

	/**
	 * Resolve the prior-order count from WooCommerce (uncached).
	 *
	 * @since 1.1.0
	 *
	 * @param WC_Order $order   The order (used to exclude itself).
	 * @param int      $user_id The customer user ID (0 for guests).
	 * @param string   $email   The billing email.
	 * @return int|null Prior-order count, or null when it cannot be determined.
	 */
	private function resolve_prior_order_count( WC_Order $order, int $user_id, string $email ): ?int {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return null;
		}

		$args = array(
			'limit'   => 1,
			'return'  => 'ids',
			'exclude' => array( $order->get_id() ),
		);

		if ( $user_id > 0 ) {
			$args['customer_id'] = $user_id;
		} elseif ( '' !== $email ) {
			$args['billing_email'] = $email;
		} else {
			return null;
		}

		$orders = wc_get_orders( $args );

		return is_array( $orders ) ? count( $orders ) : null;
	}

	/**
	 * Read an integer-ID list out of a condition group.
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $conditions Condition set.
	 * @param string               $key        Group key.
	 * @return array<int, int>
	 */
	private function ids( array $conditions, string $key ): array {
		return Arr::ints( $conditions[ $key ] ?? array() );
	}

	/**
	 * Read a string list out of a condition group.
	 *
	 * @since 1.1.0
	 *
	 * @param array<string, mixed> $conditions Condition set.
	 * @param string               $key        Group key.
	 * @return array<int, string>
	 */
	private function strings( array $conditions, string $key ): array {
		return Arr::strings( $conditions[ $key ] ?? array() );
	}
}
