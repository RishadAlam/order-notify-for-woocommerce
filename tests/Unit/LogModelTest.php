<?php
/**
 * Log model unit tests.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use OrderNotifyForWoocommerce\Models\Log;
use OrderNotifyForWoocommerce\Tests\TestCase;

/**
 * @covers \OrderNotifyForWoocommerce\Models\Log
 */
final class LogModelTest extends TestCase {

	/** @var FakeWpdb */
	private $wpdb;

	protected function set_up(): void {
		parent::set_up();
		$this->wpdb      = new FakeWpdb();
		$GLOBALS['wpdb'] = $this->wpdb;
	}

	protected function tear_down(): void {
		unset( $GLOBALS['wpdb'] );
		parent::tear_down();
	}

	public function test_log_table_is_prefixed(): void {
		$this->assertSame( 'wp_order_notify_for_woocommerce_logs', ( new Log() )->get_table() );
	}

	public function test_create_persists_only_fillable_columns(): void {
		Log::create(
			array(
				'order_id'    => 5,
				'phone'       => '8801000000000',
				'message'     => 'Hello',
				'status'      => 'sent',
				'trigger_key' => 'new_order',
				'response'    => '{}',
				'created_at'  => '2026-06-03 00:00:00',
				'rogue'       => 'dropped',
			)
		);

		$this->assertSame( 'wp_order_notify_for_woocommerce_logs', $this->wpdb->inserted['table'] );
		$this->assertArrayNotHasKey( 'rogue', $this->wpdb->inserted['data'] );
		$this->assertSame( 'sent', $this->wpdb->inserted['data']['status'] );
		$this->assertSame( 5, $this->wpdb->inserted['data']['order_id'] );
	}
}
