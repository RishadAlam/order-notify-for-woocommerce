<?php
/**
 * Admin service provider.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Providers;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Admin\Menu;
use OrderNotifyForWoocommerce\Core\ServiceProvider;

/**
 * Registers the admin menu that hosts the React dashboard.
 *
 * @since 0.1.0
 */
final class AdminServiceProvider extends ServiceProvider {

	/**
	 * Register bindings.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public function register(): void {
		$this->app->singleton( Menu::class );
	}

	/**
	 * Boot the provider.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action(
			'admin_menu',
			function (): void {
				$this->app->make( Menu::class )->register();
			}
		);

		$basename = plugin_basename( $this->app->base_path( 'order-notify-for-woocommerce.php' ) );

		add_filter(
			'plugin_action_links_' . $basename,
			static function ( $links ) {
				if ( ! is_array( $links ) ) {
					return $links;
				}

				$settings = sprintf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'admin.php?page=' . Menu::SLUG ) ),
					esc_html__( 'Settings', 'order-notify-for-woocommerce' )
				);

				array_unshift( $links, $settings );

				return $links;
			}
		);
	}
}
