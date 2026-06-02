<?php
/**
 * Template engine unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use OrderNotifyForWoocommerce\Services\Settings;
use OrderNotifyForWoocommerce\Services\TemplateEngine;
use OrderNotifyForWoocommerce\Tests\TestCase;
use WC_Order;
use WC_Order_Item_Product;

/**
 * @covers \OrderNotifyForWoocommerce\Services\TemplateEngine
 */
final class TemplateEngineTest extends TestCase {

	private function engine(): TemplateEngine {
		return new TemplateEngine( new Settings() );
	}

	public function test_get_falls_back_to_default_template(): void {
		Functions\when( 'get_option' )->justReturn( array() );

		$template = $this->engine()->get( 'new_order' );

		$this->assertStringContainsString( '{order_id}', $template );
	}

	public function test_get_unknown_trigger_returns_empty_string(): void {
		Functions\when( 'get_option' )->justReturn( array() );

		$this->assertSame( '', $this->engine()->get( 'does_not_exist' ) );
	}

	public function test_saved_template_overrides_default(): void {
		Functions\when( 'get_option' )->justReturn( array( 'new_order' => 'Custom {order_id}' ) );

		$this->assertSame( 'Custom {order_id}', $this->engine()->get( 'new_order' ) );
	}

	public function test_parse_replaces_all_known_placeholders(): void {
		Functions\when( 'get_bloginfo' )->justReturn( 'My Store' );
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) {
				unset( $tag );

				return $value;
			}
		);

		$order = new WC_Order(
			array(
				'id'           => 1001,
				'order_number' => '1001',
				'first_name'   => 'Jane',
				'last_name'    => 'Doe',
				'total'        => '$50.00',
				'url'          => 'https://shop.test/order/1001',
			),
			array( new WC_Order_Item_Product( 'Widget', 2 ) )
		);

		$template = 'Hi {customer_name}, order #{order_id} for {order_total}: {order_items} — {order_url} — {site_name}';

		$this->assertSame(
			'Hi Jane Doe, order #1001 for $50.00: Widget x2 — https://shop.test/order/1001 — My Store',
			$this->engine()->parse( $template, $order )
		);
	}
}
