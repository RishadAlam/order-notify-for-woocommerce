<?php
/**
 * Plugin Name:       Order Notify for WooCommerce
 * Plugin URI:        https://wordpress.org/plugins/order-notify-for-woocommerce
 * Description:       Send automatic WhatsApp notifications to WooCommerce customers on order status changes via the Meta WhatsApp Business Cloud API.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Hookstack
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       order-notify-for-woocommerce
 * Domain Path:       /languages
 *
 * WC requires at least: 7.0
 * WC tested up to:      10.8
 *
 * @package OrderNotifyForWoocommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'ORDER_NOTIFY_FOR_WOOCOMMERCE_VERSION', '1.0.0' );
define( 'ORDER_NOTIFY_FOR_WOOCOMMERCE_FILE', __FILE__ );
define( 'ORDER_NOTIFY_FOR_WOOCOMMERCE_PATH', plugin_dir_path( __FILE__ ) );
define( 'ORDER_NOTIFY_FOR_WOOCOMMERCE_URL', plugin_dir_url( __FILE__ ) );

$order_notify_for_woocommerce_autoloader = ORDER_NOTIFY_FOR_WOOCOMMERCE_PATH . 'vendor/autoload.php';

if ( ! is_readable( $order_notify_for_woocommerce_autoloader ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Order Notify for WooCommerce: run "composer install" to generate the autoloader before activating the plugin.', 'order-notify-for-woocommerce' );
			echo '</p></div>';
		}
	);

	return;
}

require_once $order_notify_for_woocommerce_autoloader;
require_once ORDER_NOTIFY_FOR_WOOCOMMERCE_PATH . 'src/Support/helpers.php';

/**
 * Boot the application once WordPress has loaded all active plugins.
 *
 * The Application is a singleton; service providers are registered and
 * booted in two phases so cross-provider dependencies resolve cleanly.
 */
$order_notify_for_woocommerce_app = OrderNotifyForWoocommerce\Core\Application::get_instance( ORDER_NOTIFY_FOR_WOOCOMMERCE_PATH );

register_activation_hook( ORDER_NOTIFY_FOR_WOOCOMMERCE_FILE, array( OrderNotifyForWoocommerce\Core\Plugin::class, 'activate' ) );
register_deactivation_hook( ORDER_NOTIFY_FOR_WOOCOMMERCE_FILE, array( OrderNotifyForWoocommerce\Core\Plugin::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () use ( $order_notify_for_woocommerce_app ): void {
		$order_notify_for_woocommerce_app->bootstrap();
	}
);
