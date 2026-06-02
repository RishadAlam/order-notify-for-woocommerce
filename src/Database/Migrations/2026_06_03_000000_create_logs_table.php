<?php
/**
 * Migration: create the WhatsApp message log table.
 *
 * @package OrderNotifyForWoocommerce
 */

declare( strict_types=1 );

use OrderNotifyForWoocommerce\Database\Migration;

defined( 'ABSPATH' ) || exit;

return new class() extends Migration {

	/**
	 * Apply the migration.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function up(): void {
		$table           = $this->prefix() . 'logs';
		$charset_collate = $this->charset_collate();

		$this->run_schema(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				phone varchar(32) NOT NULL DEFAULT '',
				message text NOT NULL,
				status varchar(20) NOT NULL DEFAULT 'pending',
				trigger_key varchar(60) NOT NULL DEFAULT '',
				response longtext NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY order_id (order_id),
				KEY status (status),
				KEY created_at (created_at)
			) {$charset_collate};"
		);
	}

	/**
	 * Reverse the migration.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function down(): void {
		$this->drop_table( $this->prefix() . 'logs' );
	}
};
