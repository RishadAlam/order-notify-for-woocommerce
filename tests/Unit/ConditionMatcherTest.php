<?php
/**
 * Condition matcher unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use OrderNotifyForWoocommerce\Services\ConditionMatcher;
use OrderNotifyForWoocommerce\Tests\TestCase;

/**
 * @covers \OrderNotifyForWoocommerce\Services\ConditionMatcher
 */
final class ConditionMatcherTest extends TestCase {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'absint' )->alias( static fn( $v ): int => abs( (int) $v ) );
		Functions\when( 'sanitize_key' )->alias(
			static fn( $v ): string => (string) preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $v ) )
		);
	}

	private function item( int $product_id, int $variation_id = 0 ) {
		$item = Mockery::mock( 'WC_Order_Item_Product' );
		$item->shouldReceive( 'get_product_id' )->andReturn( $product_id );
		$item->shouldReceive( 'get_variation_id' )->andReturn( $variation_id );

		return $item;
	}

	public function test_empty_conditions_match_any_order(): void {
		$this->assertTrue( ( new ConditionMatcher() )->matches( array(), Mockery::mock( 'WC_Order' ) ) );
	}

	public function test_product_condition_matches_by_product_id(): void {
		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_items' )->andReturn( array( $this->item( 10 ) ) );

		$this->assertTrue(
			( new ConditionMatcher() )->matches( array( 'products' => array( 10 ) ), $order )
		);
	}

	public function test_product_condition_does_not_match_other_products(): void {
		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_items' )->andReturn( array( $this->item( 99 ) ) );

		$this->assertFalse(
			( new ConditionMatcher() )->matches( array( 'products' => array( 10 ) ), $order )
		);
	}

	public function test_product_condition_matches_variation_parent(): void {
		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_items' )->andReturn( array( $this->item( 5, 10 ) ) );

		$this->assertTrue(
			( new ConditionMatcher() )->matches( array( 'products' => array( 10 ) ), $order )
		);
	}

	public function test_category_condition_matches(): void {
		Functions\when( 'get_the_terms' )->justReturn( array( (object) array( 'term_id' => 3 ) ) );

		$item  = Mockery::mock( 'WC_Order_Item_Product' );
		$item->shouldReceive( 'get_product_id' )->andReturn( 7 );
		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_items' )->andReturn( array( $item ) );

		$this->assertTrue(
			( new ConditionMatcher() )->matches( array( 'categories' => array( 3 ) ), $order )
		);
	}

	public function test_category_condition_matches_ancestor_term(): void {
		// Product is filed only under child term 9, but wc_get_product_term_ids
		// returns the ancestor chain — so targeting parent term 3 still matches.
		Functions\when( 'wc_get_product_term_ids' )->justReturn( array( 9, 3 ) );

		$item  = Mockery::mock( 'WC_Order_Item_Product' );
		$item->shouldReceive( 'get_product_id' )->andReturn( 7 );
		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_items' )->andReturn( array( $item ) );

		$this->assertTrue(
			( new ConditionMatcher() )->matches( array( 'categories' => array( 3 ) ), $order )
		);
	}

	public function test_role_condition_matches_guest(): void {
		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_user_id' )->andReturn( 0 );

		$this->assertTrue(
			( new ConditionMatcher() )->matches( array( 'roles' => array( 'guest' ) ), $order )
		);
	}

	public function test_role_condition_matches_registered_user(): void {
		Functions\when( 'get_userdata' )->justReturn( (object) array( 'roles' => array( 'customer' ) ) );

		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_user_id' )->andReturn( 7 );

		$matcher = new ConditionMatcher();
		$this->assertTrue( $matcher->matches( array( 'roles' => array( 'customer' ) ), $order ) );
		$this->assertFalse( $matcher->matches( array( 'roles' => array( 'administrator' ) ), $order ) );
	}

	public function test_customer_type_new_matches_first_time_buyer(): void {
		// No prior orders once the current one is excluded → first-time.
		Functions\when( 'wc_get_orders' )->justReturn( array() );

		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_user_id' )->andReturn( 5 );
		$order->shouldReceive( 'get_billing_email' )->andReturn( 'a@b.test' );
		$order->shouldReceive( 'get_id' )->andReturn( 100 );

		$matcher = new ConditionMatcher();
		$this->assertTrue( $matcher->matches( array( 'customerType' => 'new' ), $order ) );
		$this->assertFalse( $matcher->matches( array( 'customerType' => 'returning' ), $order ) );
	}

	public function test_customer_type_returning_matches_repeat_buyer(): void {
		// One prior order (excluding the current) → returning.
		Functions\when( 'wc_get_orders' )->justReturn( array( 999 ) );

		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_user_id' )->andReturn( 5 );
		$order->shouldReceive( 'get_billing_email' )->andReturn( 'a@b.test' );
		$order->shouldReceive( 'get_id' )->andReturn( 100 );

		$matcher = new ConditionMatcher();
		$this->assertTrue( $matcher->matches( array( 'customerType' => 'returning' ), $order ) );
		$this->assertFalse( $matcher->matches( array( 'customerType' => 'new' ), $order ) );
	}

	public function test_customer_type_unknown_guest_matches_neither(): void {
		// Guest with no billing email: history is unknowable, so a type-targeted
		// template must not match either way.
		Functions\when( 'wc_get_orders' )->justReturn( array() );

		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_user_id' )->andReturn( 0 );
		$order->shouldReceive( 'get_billing_email' )->andReturn( '' );
		$order->shouldReceive( 'get_id' )->andReturn( 100 );

		$matcher = new ConditionMatcher();
		$this->assertFalse( $matcher->matches( array( 'customerType' => 'new' ), $order ) );
		$this->assertFalse( $matcher->matches( array( 'customerType' => 'returning' ), $order ) );
	}

	public function test_country_condition_is_case_insensitive(): void {
		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_billing_country' )->andReturn( 'US' );

		$this->assertTrue(
			( new ConditionMatcher() )->matches( array( 'countries' => array( 'us' ) ), $order )
		);
	}

	public function test_conditions_are_combined_with_and(): void {
		$order = Mockery::mock( 'WC_Order' );
		$order->shouldReceive( 'get_items' )->andReturn( array( $this->item( 10 ) ) );
		$order->shouldReceive( 'get_billing_country' )->andReturn( 'US' );

		// Product matches, but country does not — AND fails.
		$this->assertFalse(
			( new ConditionMatcher() )->matches(
				array(
					'products'  => array( 10 ),
					'countries' => array( 'DE' ),
				),
				$order
			)
		);
	}
}
