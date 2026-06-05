<?php
/**
 * WooCommerce integration service provider.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Providers;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use OrderNotifyForWoocommerce\Core\Application;
use OrderNotifyForWoocommerce\Core\ServiceProvider;
use OrderNotifyForWoocommerce\Services\ConditionMatcher;
use OrderNotifyForWoocommerce\Services\OrderNotifier;
use OrderNotifyForWoocommerce\Services\Settings;
use OrderNotifyForWoocommerce\Services\TemplateEngine;
use OrderNotifyForWoocommerce\Services\TemplateLibrary;
use OrderNotifyForWoocommerce\Services\TemplateSelector;
use OrderNotifyForWoocommerce\Services\WhatsAppApi;

/**
 * Binds the plugin's services, declares HPOS compatibility, and wires the
 * WooCommerce order events to the notification dispatcher.
 *
 * @since 1.0.0
 */
final class WooCommerceServiceProvider extends ServiceProvider {

	/**
	 * Register bindings.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		$this->app->singleton( Settings::class );
		$this->app->singleton( TemplateEngine::class );
		$this->app->singleton( TemplateLibrary::class );
		$this->app->singleton( ConditionMatcher::class );
		$this->app->singleton( TemplateSelector::class );
		$this->app->singleton( OrderNotifier::class );

		$this->app->bind(
			WhatsAppApi::class,
			static function ( Application $container ): WhatsAppApi {
				$settings = $container->make( Settings::class );

				if ( ! $settings instanceof Settings ) {
					return new WhatsAppApi( '', '' );
				}

				return new WhatsAppApi( $settings->phone_number_id(), $settings->access_token() );
			}
		);
	}

	/**
	 * Boot the provider.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function boot(): void {
		$plugin_file = $this->app->base_path( 'order-notify-for-woocommerce.php' );

		add_action(
			'before_woocommerce_init',
			static function () use ( $plugin_file ): void {
				if ( class_exists( FeaturesUtil::class ) ) {
					FeaturesUtil::declare_compatibility( 'custom_order_tables', $plugin_file, true );
				}
			}
		);

		$settings = $this->app->make( Settings::class );

		if ( ! $settings instanceof Settings || ! $settings->is_enabled() ) {
			return;
		}

		$notifier = $this->app->make( OrderNotifier::class );

		if ( ! $notifier instanceof OrderNotifier ) {
			return;
		}

		add_action( 'woocommerce_checkout_order_created', array( $notifier, 'on_new_order' ), 10, 1 );
		add_action( 'woocommerce_payment_complete', array( $notifier, 'on_payment_complete' ), 10, 1 );
	}
}
