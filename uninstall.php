<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package OrderNotifyForWoocommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$order_notify_for_woocommerce_autoloader = __DIR__ . '/vendor/autoload.php';

if ( is_readable( $order_notify_for_woocommerce_autoloader ) ) {
	require_once $order_notify_for_woocommerce_autoloader;

	// The main plugin file is not loaded during uninstall, so initialise the
	// application with its base path before resolving services.
	OrderNotifyForWoocommerce\Core\Application::get_instance( plugin_dir_path( __FILE__ ) );
	OrderNotifyForWoocommerce\Core\Plugin::uninstall();
}
