<?php
/**
 * Application configuration.
 *
 * Returns the ordered list of service providers the application registers and
 * boots on every request.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Providers\AdminServiceProvider;
use OrderNotifyForWoocommerce\Providers\AppServiceProvider;
use OrderNotifyForWoocommerce\Providers\AssetServiceProvider;
use OrderNotifyForWoocommerce\Providers\RouteServiceProvider;
use OrderNotifyForWoocommerce\Providers\WooCommerceServiceProvider;

return array(
	'name'      => 'Order Notify for WooCommerce',
	'providers' => array(
		AppServiceProvider::class,
		WooCommerceServiceProvider::class,
		RouteServiceProvider::class,
		AdminServiceProvider::class,
		AssetServiceProvider::class,
	),
);
