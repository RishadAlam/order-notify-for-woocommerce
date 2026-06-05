<?php
/**
 * REST API routes.
 *
 * Loaded on `rest_api_init`. Every route is registered under the
 * `order-notify-for-woocommerce/v1` namespace and gated by its middleware stack. The
 * pipeline is default-deny: each route declares a nonce check plus the
 * `manage_woocommerce` capability.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Http\Controllers\ConnectionController;
use OrderNotifyForWoocommerce\Http\Controllers\LogsController;
use OrderNotifyForWoocommerce\Http\Controllers\OptionsController;
use OrderNotifyForWoocommerce\Http\Controllers\SettingsController;
use OrderNotifyForWoocommerce\Http\Controllers\TemplateLibraryController;
use OrderNotifyForWoocommerce\Http\Controllers\TemplatesController;
use OrderNotifyForWoocommerce\Support\Facades\Route;

$order_notify_for_woocommerce_guard = array( 'nonce', 'can:manage_woocommerce' );

Route::get( 'settings', array( SettingsController::class, 'show' ) )->middleware( $order_notify_for_woocommerce_guard );
Route::post( 'settings', array( SettingsController::class, 'update' ) )->middleware( $order_notify_for_woocommerce_guard );

Route::get( 'templates', array( TemplatesController::class, 'index' ) )->middleware( $order_notify_for_woocommerce_guard );
Route::post( 'templates', array( TemplatesController::class, 'update' ) )->middleware( $order_notify_for_woocommerce_guard );

Route::get( 'template-library', array( TemplateLibraryController::class, 'index' ) )->middleware( $order_notify_for_woocommerce_guard );
Route::post( 'template-library', array( TemplateLibraryController::class, 'update' ) )->middleware( $order_notify_for_woocommerce_guard );

Route::get( 'options', array( OptionsController::class, 'index' ) )->middleware( $order_notify_for_woocommerce_guard );
Route::get( 'products', array( OptionsController::class, 'products' ) )->middleware( $order_notify_for_woocommerce_guard );

Route::get( 'logs', array( LogsController::class, 'index' ) )->middleware( $order_notify_for_woocommerce_guard );
Route::delete( 'logs', array( LogsController::class, 'clear' ) )->middleware( $order_notify_for_woocommerce_guard );

Route::post( 'test-connection', array( ConnectionController::class, 'test' ) )->middleware( $order_notify_for_woocommerce_guard );
Route::post( 'send-test', array( ConnectionController::class, 'send' ) )->middleware( $order_notify_for_woocommerce_guard );
