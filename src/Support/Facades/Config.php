<?php
/**
 * Config facade.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Support\Facades;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Support\Config as ConfigRepository;

/**
 * Static proxy to the configuration repository.
 *
 * @since 0.1.0
 *
 * @method static mixed get( string $key, mixed $fallback = null )
 * @method static bool has( string $key )
 * @method static void set( string $key, mixed $value )
 * @method static array<string, mixed> all()
 */
final class Config extends Facade {

	/**
	 * Get the container identifier the facade proxies to.
	 *
	 * @since 0.1.0
	 *
	 * @return string
	 */
	protected static function get_facade_accessor(): string {
		return ConfigRepository::class;
	}
}
