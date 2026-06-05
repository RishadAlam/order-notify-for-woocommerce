<?php
/**
 * WP-CLI command loader.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

namespace OrderNotifyForWoocommerce\Console;

defined( 'ABSPATH' ) || exit;

use OrderNotifyForWoocommerce\Console\Commands\MakeControllerCommand;
use OrderNotifyForWoocommerce\Console\Commands\MakeModelCommand;
use OrderNotifyForWoocommerce\Console\Commands\MigrateCommand;
use OrderNotifyForWoocommerce\Core\Application;
use WP_CLI;

/**
 * Registers the plugin's WP-CLI commands.
 *
 * Resolved and called only when the WP_CLI constant is defined.
 *
 * @since 0.1.0
 */
final class CommandLoader {

	/**
	 * The application instance.
	 *
	 * @since 0.1.0
	 * @var Application
	 */
	private $app;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 *
	 * @param Application $app The application instance.
	 */
	public function __construct( Application $app ) {
		$this->app = $app;
	}

	/**
	 * Register the commands with WP-CLI.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public function register(): void {
		if ( ! class_exists( '\WP_CLI' ) ) {
			return;
		}

		WP_CLI::add_command( 'order-notify-for-woocommerce migrate', $this->app->make( MigrateCommand::class ) );

		// Scaffolding generators are developer tools; hide them outside debug mode
		// so they do not clutter production WP-CLI for site administrators.
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			WP_CLI::add_command( 'order-notify-for-woocommerce make:controller', $this->app->make( MakeControllerCommand::class ) );
			WP_CLI::add_command( 'order-notify-for-woocommerce make:model', $this->app->make( MakeModelCommand::class ) );
		}
	}
}
