<?php
/**
 * Registers the REST API endpoints for the admin panel.
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

class Eweb_Fitness_Api {

	const NAMESPACE = 'eweb-fitness/v1';

	public static function register(): void {
		add_action( 'rest_api_init', [ static::class, 'register_routes' ] );
	}

	public static function register_routes(): void {
		// Update schedule order (Drag & Drop)
		register_rest_route(
			self::NAMESPACE,
			'/reorder',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ static::class, 'update_order' ],
				'permission_callback' => [ static::class, 'check_permission' ],
			]
		);

		// CRUD endpoints
		register_rest_route(
			self::NAMESPACE,
			'/classes',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ static::class, 'create_class' ],
				'permission_callback' => [ static::class, 'check_permission' ],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/classes/(?P<id>[a-zA-Z0-9-]+)',
			[
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ static::class, 'update_class' ],
					'permission_callback' => [ static::class, 'check_permission' ],
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ static::class, 'delete_class' ],
					'permission_callback' => [ static::class, 'check_permission' ],
				],
			]
		);
	}

	public static function check_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Handles the drag and drop reordering payload.
	 *
	 * Payload format:
	 * { "SEGUNDA": ["uuid-1", "uuid-2"], "TERÇA": ["uuid-3"] }
	 */
	public static function update_order( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$table   = Eweb_Fitness_Db::table_name();
		$payload = $request->get_json_params();

		if ( ! is_array( $payload ) ) {
			return new WP_REST_Response( [ 'error' => 'Invalid payload' ], 400 );
		}

		foreach ( $payload as $day => $class_ids ) {
			if ( ! is_array( $class_ids ) ) {
				continue;
			}

			$day_clean = sanitize_text_field( $day );

			foreach ( $class_ids as $index => $id ) {
				$id_clean = sanitize_text_field( $id );
				$wpdb->update(
					$table,
					[
						'day'        => $day_clean,
						'sort_order' => (int) $index,
					],
					[ 'id' => $id_clean ],
					[ '%s', '%d' ],
					[ '%s' ]
				);
			}
		}

		return new WP_REST_Response( [ 'success' => true ], 200 );
	}

	public static function create_class( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$table = Eweb_Fitness_Db::table_name();

		$data = $request->get_json_params();
		if ( empty( $data['name'] ) || empty( $data['type'] ) || empty( $data['day'] ) ) {
			return new WP_REST_Response( [ 'error' => 'Missing required fields' ], 400 );
		}

		$id = wp_generate_uuid4();

		$wpdb->insert(
			$table,
			[
				'id'         => $id,
				'name'       => sanitize_text_field( $data['name'] ),
				'type'       => sanitize_text_field( $data['type'] ),
				'time'       => sanitize_text_field( $data['time'] ?? '00:00' ),
				'duration'   => sanitize_text_field( $data['duration'] ?? "45'" ),
				'studio'     => (int) ( $data['studio'] ?? 1 ),
				'day'        => sanitize_text_field( $data['day'] ),
				'sort_order' => 999, // Will be pushed to end
			],
			[ '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d' ]
		);

		return new WP_REST_Response( [ 'success' => true, 'id' => $id ], 201 );
	}

	public static function update_class( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$table = Eweb_Fitness_Db::table_name();
		$id    = sanitize_text_field( $request->get_param( 'id' ) );
		$data  = $request->get_json_params();

		$update_data = [];
		$format      = [];

		$fields = [
			'name'     => '%s',
			'type'     => '%s',
			'time'     => '%s',
			'duration' => '%s',
			'studio'   => '%d',
			'day'      => '%s',
		];

		foreach ( $fields as $field => $f_format ) {
			if ( isset( $data[ $field ] ) ) {
				$update_data[ $field ] = ( '%d' === $f_format ) ? (int) $data[ $field ] : sanitize_text_field( $data[ $field ] );
				$format[]              = $f_format;
			}
		}

		if ( empty( $update_data ) ) {
			return new WP_REST_Response( [ 'error' => 'No data to update' ], 400 );
		}

		$wpdb->update(
			$table,
			$update_data,
			[ 'id' => $id ],
			$format,
			[ '%s' ]
		);

		return new WP_REST_Response( [ 'success' => true ], 200 );
	}

	public static function delete_class( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$table = Eweb_Fitness_Db::table_name();
		$id    = sanitize_text_field( $request->get_param( 'id' ) );

		$wpdb->delete( $table, [ 'id' => $id ], [ '%s' ] );

		return new WP_REST_Response( [ 'success' => true ], 200 );
	}
}
