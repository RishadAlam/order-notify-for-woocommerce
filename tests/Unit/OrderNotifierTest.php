<?php
/**
 * Order notifier tests.
 *
 * The notifier depends on final services, so these drive the real Settings,
 * TemplateEngine and TemplateSelector through the options layer and a stub
 * WC_Order, asserting the observable effects (HTTP sends and the log write).
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Services\ConditionMatcher;
use OrderNotifyForWoocommerce\Services\OrderNotifier;
use OrderNotifyForWoocommerce\Services\Settings;
use OrderNotifyForWoocommerce\Services\TemplateEngine;
use OrderNotifyForWoocommerce\Services\TemplateLibrary;
use OrderNotifyForWoocommerce\Services\TemplateSelector;
use OrderNotifyForWoocommerce\Services\WhatsAppApi;
use OrderNotifyForWoocommerce\Tests\TestCase;
use WC_Order;
use WC_Order_Item_Product;

/**
 * @covers \OrderNotifyForWoocommerce\Services\OrderNotifier
 */
final class OrderNotifierTest extends TestCase {

	private function notifier(): OrderNotifier {
		$app    = Application::get_instance( __DIR__ );
		$engine = new TemplateEngine( new Settings() );
		$selector = new TemplateSelector( new TemplateLibrary( $engine ), new ConditionMatcher(), $engine );

		return new OrderNotifier( $app, new Settings(), $engine, $selector );
	}

	/**
	 * @param array<string, mixed> $overrides Option overrides keyed by option name.
	 */
	private function options( array $overrides = array() ): void {
		$base = array(
			TemplateLibrary::OPTION       => array(),
			Settings::OPTION_TEMPLATES    => array(),
			Settings::OPTION_NOTIFY_ADMIN => 'no',
		);
		$map = array_merge( $base, $overrides );

		Functions\when( 'get_option' )->alias(
			static function ( $key, $default = null ) use ( $map ) {
				return array_key_exists( $key, $map ) ? $map[ $key ] : $default;
			}
		);
	}

	private function order( string $phone ): WC_Order {
		return new WC_Order(
			array(
				'id'           => 1,
				'order_number' => '1',
				'first_name'   => 'Jane',
				'last_name'    => 'Doe',
				'total'        => '$5.00',
				'url'          => 'https://shop.test/o/1',
				'phone'        => $phone,
			),
			array( new WC_Order_Item_Product( 'Widget', 1 ) )
		);
	}

	/** Stub the parse/send helpers and return an outbound-call counter. */
	private function stubSendHttp(): object {
		$counter = new class() {
			/** @var int */
			public $count = 0;
		};

		Functions\when( 'get_bloginfo' )->justReturn( 'Store' );
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'do_action' )->justReturn( null );
		Functions\when( 'current_time' )->justReturn( '2026-06-03 00:00:00' );
		Functions\when( 'apply_filters' )->alias( static fn( $tag, $value = null ) => $value );
		Functions\when( 'wp_json_encode' )->alias( static fn( $d ) => json_encode( $d ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->alias( static fn( $r ) => is_array( $r ) ? ( $r['code'] ?? 0 ) : 0 );
		Functions\when( 'wp_remote_retrieve_body' )->alias( static fn( $r ) => is_array( $r ) ? ( $r['body'] ?? '' ) : '' );
		Functions\when( 'wp_remote_post' )->alias(
			static function () use ( $counter ) {
				++$counter->count;

				return array(
					'code' => 200,
					'body' => json_encode( array( 'messages' => array( array( 'id' => 'wamid.X' ) ) ) ),
				);
			}
		);

		Application::get_instance( __DIR__ )->bind( WhatsAppApi::class, static fn() => new WhatsAppApi( '123', 'token' ) );

		return $counter;
	}

	private function stubWpdb() {
		global $wpdb;
		$wpdb            = Mockery::mock();
		$wpdb->prefix    = 'wp_';
		$wpdb->insert_id = 1;

		return $wpdb;
	}

	public function test_send_aborts_when_billing_phone_is_empty(): void {
		$this->options();

		$this->notifier()->on_new_order( $this->order( '' ) );

		$this->assertTrue( true );
	}

	public function test_should_send_filter_can_cancel(): void {
		$this->options();
		Functions\when( 'get_bloginfo' )->justReturn( 'Store' );
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'apply_filters' )->alias(
			static fn( $tag, $value = null ) =>
				'order_notify_for_woocommerce_should_send' === $tag ? false : $value
		);

		$wpdb = $this->stubWpdb();
		$wpdb->shouldReceive( 'insert' )->never();

		$this->notifier()->on_new_order( $this->order( '123' ) );

		$this->assertTrue( true );
	}

	public function test_new_order_sends_and_logs(): void {
		$this->options();
		$this->stubSendHttp();
		$wpdb = $this->stubWpdb();
		$wpdb->shouldReceive( 'insert' )->once()
			->with( Mockery::any(), Mockery::on( static fn( $d ) => 'new_order' === $d['trigger_key'] && 'sent' === $d['status'] ) )
			->andReturn( 1 );

		$this->notifier()->on_new_order( $this->order( '123' ) );

		$this->assertTrue( true );
	}

	public function test_payment_complete_routes_and_logs_its_trigger(): void {
		$this->options();
		$counter = $this->stubSendHttp();
		Functions\when( 'absint' )->alias( static fn( $v ): int => abs( (int) $v ) );
		$order = $this->order( '123' );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$wpdb = $this->stubWpdb();
		$wpdb->shouldReceive( 'insert' )->once()
			->with( Mockery::any(), Mockery::on( static fn( $d ) => 'payment_complete' === $d['trigger_key'] ) )
			->andReturn( 1 );

		$this->notifier()->on_payment_complete( 55 );

		$this->assertSame( 1, $counter->count );
	}

	public function test_admin_copy_sent_on_new_order_when_enabled(): void {
		$this->options(
			array(
				Settings::OPTION_NOTIFY_ADMIN    => 'yes',
				Settings::OPTION_ADMIN_PHONE     => '999',
				Settings::OPTION_PHONE_NUMBER_ID => '123',
				Settings::OPTION_ACCESS_TOKEN    => 'token',
			)
		);
		$counter = $this->stubSendHttp();
		$wpdb    = $this->stubWpdb();
		$wpdb->shouldReceive( 'insert' )->andReturn( 1 );

		$this->notifier()->on_new_order( $this->order( '123' ) );

		// Customer message + admin copy.
		$this->assertSame( 2, $counter->count );
	}
}
