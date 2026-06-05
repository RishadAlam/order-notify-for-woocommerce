<?php
/**
 * Template selector unit tests.
 *
 * Uses the real library, matcher and engine (all final) driven through the
 * options layer, so the priority/skip/fallback/filter behaviour is exercised
 * end to end.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Tests\Unit;

use Brain\Monkey\Functions;
use OrderNotifyForWoocommerce\Services\ConditionMatcher;
use OrderNotifyForWoocommerce\Services\Settings;
use OrderNotifyForWoocommerce\Services\TemplateEngine;
use OrderNotifyForWoocommerce\Services\TemplateLibrary;
use OrderNotifyForWoocommerce\Services\TemplateSelector;
use OrderNotifyForWoocommerce\Tests\TestCase;
use WC_Order;

/**
 * @covers \OrderNotifyForWoocommerce\Services\TemplateSelector
 */
final class TemplateSelectorTest extends TestCase {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'sanitize_textarea_field' )->returnArg();
		Functions\when( 'absint' )->alias( static fn( $v ): int => abs( (int) $v ) );
		Functions\when( 'sanitize_key' )->alias(
			static fn( $v ): string => (string) preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $v ) )
		);
		Functions\when( 'wp_generate_uuid4' )->justReturn( 'uuid-0000' );
		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value = null ) {
				unset( $tag );

				return $value;
			}
		);
	}

	/**
	 * @param array<int, array<string, mixed>> $rows Stored library rows.
	 */
	private function withLibrary( array $rows ): TemplateSelector {
		Functions\when( 'get_option' )->alias(
			static function ( $key, $default = null ) use ( $rows ) {
				return TemplateLibrary::OPTION === $key ? $rows : $default;
			}
		);

		$engine = new TemplateEngine( new Settings() );

		return new TemplateSelector( new TemplateLibrary( $engine ), new ConditionMatcher(), $engine );
	}

	private function template( string $body, array $conditions = array() ): array {
		return array(
			'id'         => 'id-' . $body,
			'name'       => $body,
			'trigger'    => 'new_order',
			'body'       => $body,
			'enabled'    => true,
			'conditions' => $conditions,
		);
	}

	public function test_empty_library_falls_back_to_default(): void {
		$body = $this->withLibrary( array() )->select( new WC_Order(), 'new_order' );

		$this->assertStringContainsString( '{order_id}', $body );
	}

	public function test_first_matching_template_wins(): void {
		$body = $this->withLibrary(
			array( $this->template( 'A' ), $this->template( 'B' ) )
		)->select( new WC_Order(), 'new_order' );

		$this->assertSame( 'A', $body );
	}

	public function test_empty_body_templates_are_skipped(): void {
		$body = $this->withLibrary(
			array( $this->template( '' ), $this->template( 'B' ) )
		)->select( new WC_Order(), 'new_order' );

		$this->assertSame( 'B', $body );
	}

	public function test_whitespace_only_body_falls_back_to_default(): void {
		// A matching template whose body is only whitespace must be skipped, so
		// selection falls through to the engine's default for the trigger.
		$body = $this->withLibrary(
			array( $this->template( '   ' ) )
		)->select( new WC_Order(), 'new_order' );

		$this->assertStringContainsString( '{order_id}', $body );
	}

	public function test_no_match_falls_back_to_default(): void {
		// An order with no items cannot satisfy a product condition.
		$body = $this->withLibrary(
			array( $this->template( 'A', array( 'products' => array( 999 ) ) ) )
		)->select( new WC_Order(), 'new_order' );

		$this->assertStringContainsString( '{order_id}', $body );
	}

	public function test_selected_template_filter_can_override_body(): void {
		Functions\when( 'apply_filters' )->justReturn( array( 'body' => 'FILTERED' ) );

		$body = $this->withLibrary(
			array( $this->template( 'A' ) )
		)->select( new WC_Order(), 'new_order' );

		$this->assertSame( 'FILTERED', $body );
	}
}
