<?php
/**
 * Global helper functions.
 *
 * Loaded with an explicit require_once from the plugin bootstrap (order-notify-for-woocommerce.php);
 * the function_exists() guard keeps the include idempotent. Helpers are thin
 * convenience wrappers around the container; all real logic lives in classes.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Core\Application;

if ( ! function_exists( 'order_notify_for_woocommerce' ) ) {
	/**
	 * Resolve a service from the container, or return the application itself.
	 *
	 * @since 0.1.0
	 *
	 * @template THelper of object
	 *
	 * @param class-string<THelper>|string|null $id         Identifier to resolve, or null for the app.
	 * @param array<string, mixed>              $parameters Named overrides for constructor parameters.
	 * @return ( $id is class-string<THelper> ? THelper : ( $id is null ? Application : mixed ) )
	 */
	function order_notify_for_woocommerce( ?string $id = null, array $parameters = array() ) {
		$app = Application::get_instance();

		if ( null === $id ) {
			return $app;
		}

		return $app->make( $id, $parameters );
	}
}
