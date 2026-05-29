<?php
/**
 * Handles custom database table creation and seeding of initial class data.
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Eweb_Fitness_Db
 *
 * Manages the wp_eweb_gym_classes custom table lifecycle.
 */
class Eweb_Fitness_Db {

	/**
	 * The table name (without prefix).
	 */
	const TABLE = 'eweb_gym_classes';

	/**
	 * Returns the full prefixed table name.
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Returns the full prefixed table name for leads.
	 */
	public static function leads_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'eweb_gym_leads';
	}

	/**
	 * Creates the custom tables if they do not already exist.
	 * Called on plugin activation.
	 */
	public static function install(): void {
		global $wpdb;

		$table      = self::table_name();
		$leads_table = self::leads_table_name();
		$charset    = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id         VARCHAR(36)  NOT NULL,
			name       VARCHAR(100) NOT NULL,
			type       VARCHAR(50)  NOT NULL,
			time       VARCHAR(10)  NOT NULL,
			duration   VARCHAR(20)  NOT NULL,
			studio     TINYINT      NOT NULL DEFAULT 1,
			day        VARCHAR(20)  NOT NULL,
			sort_order SMALLINT     NOT NULL DEFAULT 0,
			created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_day (day),
			KEY idx_type (type)
		) {$charset};";

		$sql_leads = "CREATE TABLE {$leads_table} (
			id         BIGINT(20)   UNSIGNED NOT NULL AUTO_INCREMENT,
			full_name  VARCHAR(150) NOT NULL,
			email      VARCHAR(150) NOT NULL,
			phone      VARCHAR(50)  NOT NULL,
			plan_type  VARCHAR(50)  NOT NULL,
			birth_date VARCHAR(20)  DEFAULT NULL,
			nif        VARCHAR(30)  DEFAULT NULL,
			profession VARCHAR(100) DEFAULT NULL,
			extra_1    VARCHAR(255) DEFAULT NULL,
			extra_2    VARCHAR(255) DEFAULT NULL,
			status     VARCHAR(30)  NOT NULL DEFAULT 'pending',
			created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		dbDelta( $sql_leads );

		update_option( 'eweb_fitness_db_version', EWEB_FITNESS_VERSION );
	}

	/**
	 * Seeds the table with the 32 real classes extracted from Supabase.
	 * Runs only when the table is empty to avoid duplicate data.
	 */
	public static function seed(): void {
		global $wpdb;

		$table = self::table_name();
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( 0 < $count ) {
			return;
		}

		$classes = self::get_seed_data();

		foreach ( $classes as $class ) {
			$wpdb->insert(
				$table,
				array(
					'id'         => $class['id'],
					'name'       => $class['name'],
					'type'       => $class['type'],
					'time'       => $class['time'],
					'duration'   => $class['duration'],
					'studio'     => (int) $class['studio'],
					'day'        => $class['day'],
					'sort_order' => (int) $class['sort_order'],
				),
				array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d' )
			);
		}
	}

	/**
	 * Returns the 32 real gym classes extracted from Supabase on 2026-05-27.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function get_seed_data(): array {
		return array(
			// SEGUNDA (Monday)
			array( 'id' => '419b9a1e-c724-4de7-a4c2-b5272297da6e', 'name' => 'BOOTCAMP',   'type' => 'bootcamp',   'time' => '07:15', 'duration' => "45'", 'studio' => 3, 'day' => 'SEGUNDA', 'sort_order' => 0 ),
			array( 'id' => '6c8b038b-4014-49f2-b871-5d6dcf527753', 'name' => 'PILATES',     'type' => 'pilates',    'time' => '09:00', 'duration' => "45'", 'studio' => 2, 'day' => 'SEGUNDA', 'sort_order' => 1 ),
			array( 'id' => 'a1000001-0000-0000-0000-000000000001', 'name' => 'GAP',          'type' => 'gap',        'time' => '10:00', 'duration' => "45'", 'studio' => 2, 'day' => 'SEGUNDA', 'sort_order' => 2 ),
			array( 'id' => '31b31609-a39f-4e29-bfb2-cd8d256aab94', 'name' => 'CORE',        'type' => 'core',       'time' => '17:45', 'duration' => "30'", 'studio' => 2, 'day' => 'SEGUNDA', 'sort_order' => 3 ),
			array( 'id' => '03c49e12-8fba-4281-a7e5-2b29a7952ceb', 'name' => 'GAP',         'type' => 'gap',        'time' => '18:30', 'duration' => "45'", 'studio' => 2, 'day' => 'SEGUNDA', 'sort_order' => 4 ),
			array( 'id' => '0dd2851f-19ff-4814-837f-d55bba1812b5', 'name' => 'CYCLING',     'type' => 'cycling',    'time' => '18:30', 'duration' => "45'", 'studio' => 1, 'day' => 'SEGUNDA', 'sort_order' => 5 ),
			array( 'id' => '3a0f6e41-8a2f-468f-a07c-0bc61be34fea', 'name' => 'BBALANCE',   'type' => 'bbalance',   'time' => '19:30', 'duration' => "60'", 'studio' => 2, 'day' => 'SEGUNDA', 'sort_order' => 6 ),
			array( 'id' => '6aad272a-232a-4017-8ed1-900c567aa529', 'name' => 'BOOTCAMP',    'type' => 'bootcamp',   'time' => '19:30', 'duration' => "45'", 'studio' => 3, 'day' => 'SEGUNDA', 'sort_order' => 7 ),
			// TERÇA (Tuesday)
			array( 'id' => '7c560e73-079b-466b-85ce-1a0d9e6bc5cc', 'name' => 'PILATES',    'type' => 'pilates',    'time' => '07:30', 'duration' => "45'", 'studio' => 2, 'day' => 'TERÇA',   'sort_order' => 0 ),
			array( 'id' => '5e3e83d7-f72c-40d9-a70f-0b30c08b8cf1', 'name' => 'CYCLING',    'type' => 'cycling',    'time' => '09:30', 'duration' => "30'", 'studio' => 1, 'day' => 'TERÇA',   'sort_order' => 1 ),
			array( 'id' => '72914050-c306-4162-913b-799449edca9f', 'name' => 'CORE',        'type' => 'core',       'time' => '10:15', 'duration' => "30'", 'studio' => 2, 'day' => 'TERÇA',   'sort_order' => 2 ),
			array( 'id' => '935eb64e-9d80-4f7e-9049-12b3657fe36f', 'name' => 'BOOTCAMP',   'type' => 'bootcamp',   'time' => '17:15', 'duration' => "45'", 'studio' => 3, 'day' => 'TERÇA',   'sort_order' => 3 ),
			array( 'id' => 'adda575c-8ff5-4e1e-8707-4ad714a41e50', 'name' => 'PILATES',    'type' => 'pilates',    'time' => '18:00', 'duration' => "60'", 'studio' => 2, 'day' => 'TERÇA',   'sort_order' => 4 ),
			array( 'id' => 'f569ce47-3983-40be-aeee-9d18ceca04ae', 'name' => 'CYCLING',    'type' => 'cycling',    'time' => '19:00', 'duration' => "45'", 'studio' => 1, 'day' => 'TERÇA',   'sort_order' => 5 ),
			array( 'id' => '15f6ed85-50f2-4707-bb59-ec8f8a11c3ac', 'name' => 'FUNRUNNERS', 'type' => 'funrunners', 'time' => '19:00', 'duration' => "60'", 'studio' => 3, 'day' => 'TERÇA',   'sort_order' => 6 ),
			array( 'id' => '24a74d82-ddda-40eb-90a7-67723786951e', 'name' => 'BPUMP',      'type' => 'bpump',      'time' => '20:00', 'duration' => "45'", 'studio' => 2, 'day' => 'TERÇA',   'sort_order' => 7 ),
			// QUARTA (Wednesday)
			array( 'id' => 'debc105a-59cf-4faa-9770-7aca0c9bf782', 'name' => 'BOOTCAMP',   'type' => 'bootcamp',   'time' => '07:15', 'duration' => "45'", 'studio' => 3, 'day' => 'QUARTA',  'sort_order' => 0 ),
			array( 'id' => 'aa86b7a6-478d-46ae-9647-37636bcff05f', 'name' => 'BBALANCE',   'type' => 'bbalance',   'time' => '09:00', 'duration' => "45'", 'studio' => 2, 'day' => 'QUARTA',  'sort_order' => 1 ),
			array( 'id' => 'b1b95017-3e85-4b51-b086-88f8e178dbf2', 'name' => 'LPOWER',     'type' => 'lpower',     'time' => '10:00', 'duration' => "60'", 'studio' => 2, 'day' => 'QUARTA',  'sort_order' => 2 ),
			array( 'id' => '17597a97-57f2-4e25-8304-2d1056403288', 'name' => 'BPUMP',      'type' => 'bpump',      'time' => '17:30', 'duration' => "45'", 'studio' => 2, 'day' => 'QUARTA',  'sort_order' => 3 ),
			array( 'id' => '5a814250-eb86-4939-977d-a621b94e3a91', 'name' => 'BBALANCE',   'type' => 'bbalance',   'time' => '18:30', 'duration' => "60'", 'studio' => 2, 'day' => 'QUARTA',  'sort_order' => 4 ),
			array( 'id' => 'bf52b978-6aea-4b73-8642-12ba0ca078a5', 'name' => 'CYCLING',    'type' => 'cycling',    'time' => '19:30', 'duration' => "45'", 'studio' => 1, 'day' => 'QUARTA',  'sort_order' => 5 ),
			array( 'id' => '111affc1-bb24-4694-832f-3f2fa4d66586', 'name' => 'GAP',        'type' => 'gap',        'time' => '20:30', 'duration' => "45'", 'studio' => 2, 'day' => 'QUARTA',  'sort_order' => 6 ),
			// SEXTA (Friday)
			array( 'id' => 'f1d68b5d-bf0f-4209-a332-e3816f71bf80', 'name' => 'CYCLING',    'type' => 'cycling',    'time' => '07:15', 'duration' => "45'", 'studio' => 1, 'day' => 'SEXTA',   'sort_order' => 0 ),
			array( 'id' => '022e6655-ecf5-4a5d-adfa-75cf9f7a23bf', 'name' => 'BOOTCAMP',   'type' => 'bootcamp',   'time' => '09:00', 'duration' => "45'", 'studio' => 3, 'day' => 'SEXTA',   'sort_order' => 1 ),
			array( 'id' => '04950c6a-949e-45a4-a867-a9e9aba2e3aa', 'name' => 'GAP',        'type' => 'gap',        'time' => '10:00', 'duration' => "45'", 'studio' => 2, 'day' => 'SEXTA',   'sort_order' => 2 ),
			array( 'id' => 'b4bc7313-a792-4eab-9a97-65417888cd80', 'name' => 'LPOWER',     'type' => 'lpower',     'time' => '17:30', 'duration' => "45'", 'studio' => 2, 'day' => 'SEXTA',   'sort_order' => 3 ),
			array( 'id' => '4da53000-fd63-45a2-b28a-49eac6326483', 'name' => 'CYCLING',    'type' => 'cycling',    'time' => '18:30', 'duration' => "45'", 'studio' => 1, 'day' => 'SEXTA',   'sort_order' => 4 ),
			array( 'id' => '64d83e75-90a7-4700-ba12-f40f7bb6c6ce', 'name' => 'BPUMP',      'type' => 'bpump',      'time' => '19:30', 'duration' => "45'", 'studio' => 2, 'day' => 'SEXTA',   'sort_order' => 5 ),
			// SÁBADO (Saturday)
			array( 'id' => 'aa7c0eda-0aa3-466f-af49-418cc9396621', 'name' => 'PILATES',    'type' => 'pilates',    'time' => '09:30', 'duration' => "60'", 'studio' => 2, 'day' => 'SÁBADO',  'sort_order' => 0 ),
			array( 'id' => '42cada63-a1b7-4071-aa76-109f01415a1a', 'name' => 'BPUMP',      'type' => 'bpump',      'time' => '10:30', 'duration' => "60'", 'studio' => 2, 'day' => 'SÁBADO',  'sort_order' => 1 ),
			array( 'id' => 'e803206f-95b3-4a75-bead-b5cb44531894', 'name' => 'BOOTCAMP',   'type' => 'bootcamp',   'time' => '11:45', 'duration' => "45'", 'studio' => 3, 'day' => 'SÁBADO',  'sort_order' => 2 ),
		);
	}
}
