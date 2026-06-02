<?php
/**
 * Admin-only REST routes.
 *
 * Register routes here that should only be available to authenticated admin
 * users. Use the `can:<capability>` middleware to gate them, e.g.:
 *
 *     Route::post( 'settings', array( SettingsController::class, 'update' ) )
 *         ->middleware( array( 'nonce', 'can:manage_options' ) );
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
