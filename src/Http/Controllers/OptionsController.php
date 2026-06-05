<?php
/**
 * Targeting-options REST controller.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use WC_Product;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Supplies the option lists used by the template targeting UI: customer roles,
 * countries, product categories, customer types and a product search.
 *
 * @since 1.1.0
 */
final class OptionsController extends Controller {

	/**
	 * GET /options — roles, countries, categories and customer types.
	 *
	 * @since 1.1.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function index( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond(
			array(
				'roles'         => $this->roles(),
				'countries'     => $this->countries(),
				'categories'    => $this->categories(),
				'customerTypes' => array(
					array(
						'value' => 'any',
						'label' => __( 'Any customer', 'order-notify-for-woocommerce' ),
					),
					array(
						'value' => 'new',
						'label' => __( 'First-time customer', 'order-notify-for-woocommerce' ),
					),
					array(
						'value' => 'returning',
						'label' => __( 'Returning customer', 'order-notify-for-woocommerce' ),
					),
				),
			)
		);
	}

	/**
	 * GET /products?search= — search published products for the picker.
	 *
	 * When an `include` param is supplied (a comma-separated string or array of
	 * product IDs) the picker is hydrating labels for already-selected products,
	 * so the search path is skipped and only the requested IDs are resolved.
	 *
	 * @since 1.1.0
	 *
	 * @param WP_REST_Request $request The current request.
	 * @return WP_REST_Response
	 */
	public function products( WP_REST_Request $request ): WP_REST_Response {
		$results = array();

		if ( ! function_exists( 'wc_get_products' ) ) {
			return $this->respond( $results );
		}

		$include = $this->sanitize_ids( $request->get_param( 'include' ) );

		if ( array() !== $include ) {
			$products = wc_get_products(
				array(
					'include' => $include,
					'limit'   => count( $include ),
					'return'  => 'objects',
				)
			);
		} else {
			$search = sanitize_text_field( (string) $request->get_param( 'search' ) );

			$products = wc_get_products(
				array(
					'status'  => 'publish',
					'limit'   => 20,
					's'       => $search,
					'orderby' => 'title',
					'order'   => 'ASC',
					'return'  => 'objects',
				)
			);
		}

		if ( is_array( $products ) ) {
			foreach ( $products as $product ) {
				if ( $product instanceof WC_Product ) {
					$results[] = array(
						'value' => $product->get_id(),
						'label' => sanitize_text_field( $product->get_name() ),
					);
				}
			}
		}

		return $this->respond( $results );
	}

	/**
	 * Normalise an `include` param into a list of positive product IDs.
	 *
	 * Accepts a comma-separated string or an array, maps each entry through
	 * absint and drops any zero (invalid) values.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $raw The raw request value.
	 * @return array<int, int>
	 */
	private function sanitize_ids( $raw ): array {
		if ( is_string( $raw ) ) {
			$raw = '' === $raw ? array() : explode( ',', $raw );
		}

		if ( ! is_array( $raw ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'absint', $raw ) ) );
	}

	/**
	 * Editable WordPress roles plus the synthetic "guest" role.
	 *
	 * @since 1.1.0
	 *
	 * @return array<int, array<string, string>>
	 */
	private function roles(): array {
		$options = array(
			array(
				'value' => 'guest',
				'label' => __( 'Guest (no account)', 'order-notify-for-woocommerce' ),
			),
		);

		$roles = wp_roles()->get_names();

		foreach ( $roles as $key => $name ) {
			$options[] = array(
				'value' => (string) $key,
				'label' => translate_user_role( (string) $name ),
			);
		}

		return $options;
	}

	/**
	 * Store countries as value/label pairs.
	 *
	 * @since 1.1.0
	 *
	 * @return array<int, array<string, string>>
	 */
	private function countries(): array {
		$options = array();

		if ( ! function_exists( 'WC' ) || null === WC()->countries ) {
			return $options;
		}

		foreach ( WC()->countries->get_countries() as $code => $name ) {
			$options[] = array(
				'value' => (string) $code,
				'label' => wp_strip_all_tags( (string) $name ),
			);
		}

		return $options;
	}

	/**
	 * Product categories as value/label pairs.
	 *
	 * @since 1.1.0
	 *
	 * @return array<int, array<string, string>>
	 */
	private function categories(): array {
		$options = array();

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 200,
				'fields'     => 'id=>name',
			)
		);

		if ( ! is_array( $terms ) ) {
			return $options;
		}

		foreach ( $terms as $id => $name ) {
			$options[] = array(
				'value' => (string) $id,
				'label' => sanitize_text_field( (string) $name ),
			);
		}

		return $options;
	}
}
