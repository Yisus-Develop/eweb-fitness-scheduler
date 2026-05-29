<?php
/**
 * Settings Panel for Class Types and Colors.
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

class Eweb_Fitness_Settings {

	const OPTION_NAME         = 'eweb_fitness_class_types';
	const OPTION_STUDIOS_NAME = 'eweb_fitness_studios';
	const OPTION_GLOBAL_SCHEDULE = 'eweb_fitness_global_schedule';
	const OPTION_GLOBAL_SCHEDULE_2 = 'eweb_fitness_global_schedule_2';
	const OPTION_MAP_TITLE = 'eweb_fitness_map_title';

	/** Default fallback colors replicating original Lovable design. */
	const DEFAULT_COLORS = [
		'bootcamp'   => [ 'label' => 'BOOTCAMP',   'bg' => 'hsl(0,0%,15%)',    'text' => '#ffffff' ],
		'pilates'    => [ 'label' => 'PILATES',    'bg' => 'hsl(280,70%,50%)',  'text' => '#ffffff' ],
		'gap'        => [ 'label' => 'GAP',        'bg' => 'hsl(82,77%,50%)',   'text' => 'hsl(0,0%,15%)' ],
		'core'       => [ 'label' => 'CORE',       'bg' => 'hsl(0,0%,20%)',     'text' => '#ffffff' ],
		'cycling'    => [ 'label' => 'CYCLING',    'bg' => 'hsl(190,90%,50%)',  'text' => '#ffffff' ],
		'bbalance'   => [ 'label' => 'BBALANCE',   'bg' => 'hsl(45,90%,60%)',   'text' => 'hsl(0,0%,15%)' ],
		'zumba'      => [ 'label' => 'ZUMBA',      'bg' => 'hsl(330,80%,55%)',  'text' => '#ffffff' ],
		'bodyattack' => [ 'label' => 'BODYATTACK', 'bg' => 'hsl(280,70%,50%)',  'text' => '#ffffff' ],
		'bpump'      => [ 'label' => 'BPUMP',      'bg' => 'hsl(0,75%,55%)',    'text' => '#ffffff' ],
		'lpower'     => [ 'label' => 'LPOWER',     'bg' => 'hsl(55,80%,65%)',   'text' => 'hsl(0,0%,15%)' ],
		'funrunners' => [ 'label' => 'FUNRUNNERS', 'bg' => 'hsl(25,95%,55%)',   'text' => '#ffffff' ],
	];

	public static function register(): void {
		add_action( 'admin_menu', [ static::class, 'add_settings_page' ], 20 );
		add_action( 'admin_init', [ static::class, 'register_settings' ] );
		add_action( 'admin_init', [ static::class, 'handle_export_csv' ] );
		add_action( 'admin_enqueue_scripts', [ static::class, 'enqueue_assets' ] );
	}

	public static function add_settings_page(): void {
		add_submenu_page(
			'eweb-fitness',
			__( 'Cores das Aulas e Estúdios', 'eweb-fitness-scheduler' ),
			__( 'Cores das Aulas', 'eweb-fitness-scheduler' ),
			'manage_options',
			'eweb-fitness-settings',
			[ static::class, 'render_page' ]
		);
	}

	public static function register_settings(): void {
		// Settings saved via direct POST handling in render_page().
	}

	public static function enqueue_assets( string $hook ): void {
		if ( strpos( $hook, 'eweb-fitness-settings' ) === false ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
	}

	/**
	 * Retrieves current studios.
	 */
	public static function get_studios(): array {
		$studios = get_option( self::OPTION_STUDIOS_NAME );
		if ( ! is_array( $studios ) || empty( $studios ) ) {
			return [
				1 => [ 'label' => 'Estúdio 1', 'color' => '#ef4444' ],
				2 => [ 'label' => 'Estúdio 2', 'color' => '#3b82f6' ],
				3 => [ 'label' => 'Estúdio 3', 'color' => '#22c55e' ],
			];
		}
		return $studios;
	}

	public static function get_global_schedule(): array {
		$val1 = get_option( self::OPTION_GLOBAL_SCHEDULE );
		$val2 = get_option( self::OPTION_GLOBAL_SCHEDULE_2 );
		
		return [
			'schedule_1' => ( false === $val1 ) ? 'Seg-Sex: 07:00-14:00 | 15:00-22:00' : (string) $val1,
			'schedule_2' => ( false === $val2 ) ? 'Sáb/Dom/Feriados: 09:00-13:00' : (string) $val2,
		];
	}

	public static function sanitize_studios( $input ): array {
		$clean = [];
		if ( is_array( $input ) ) {
			foreach ( $input as $key => $values ) {
				$safe_key = intval( $key );
				if ( $safe_key > 0 ) {
					$clean[ $safe_key ] = [
						'label' => sanitize_text_field( $values['label'] ?? '' ),
						'color' => sanitize_text_field( $values['color'] ?? '#000000' ),
					];
				}
			}
		}
		return $clean;
	}

	/**
	 * Retrieves current class types, merged with defaults if missing.
	 */
	public static function get_class_types(): array {
		$types = get_option( self::OPTION_NAME );
		if ( ! is_array( $types ) || empty( $types ) ) {
			return self::DEFAULT_COLORS;
		}
		return $types;
	}

	/**
	 * Sanitizes the submitted array of colors.
	 */
	public static function sanitize_settings( $input ): array {
		$clean = [];
		if ( is_array( $input ) ) {
			foreach ( $input as $key => $values ) {
				$safe_key = sanitize_key( $key );
				if ( ! empty( $safe_key ) ) {
					$clean[ $safe_key ] = [
						'label' => sanitize_text_field( $values['label'] ?? '' ),
						'bg'    => sanitize_text_field( $values['bg'] ?? '#000000' ),
						'text'  => sanitize_text_field( $values['text'] ?? '#ffffff' ),
					];
				}
			}
		}
		return $clean;
	}

	public static function handle_export_csv(): void {
		if ( isset( $_POST['eweb_export_csv'] ) && isset( $_POST['eweb_fitness_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eweb_fitness_nonce'] ) ), 'save_eweb_fitness_settings' ) ) {
			global $wpdb;
			$table_name = Eweb_Fitness_Db::table_name();
			$classes    = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table_name}` ORDER BY day ASC, sort_order ASC" ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename=eweb-fitness-horario-' . gmdate( 'Y-m-d' ) . '.csv' );
			
			$output = fopen( 'php://output', 'w' );
			if ( false !== $output ) {
				// id is excluded — it is auto-generated (UUID) on import and cannot be reused.
				fputcsv( $output, [ 'name', 'type', 'time', 'duration', 'studio', 'day', 'sort_order' ], ';' );
				
				if ( ! empty( $classes ) ) {
					foreach ( $classes as $c ) {
						fputcsv( $output, [
							$c['name'],
							$c['type'],
							$c['time'],
							$c['duration'],
							$c['studio'],
							$c['day'],
							$c['sort_order'],
						], ';' );
					}
				}
				fclose( $output );
			}
			exit;
		}
	}

	public static function get_map_title(): string {
		$val = get_option( self::OPTION_MAP_TITLE );
		return ( false === $val ) ? 'MAPA DE AULAS' : (string) $val;
	}

	public static function render_page(): void {
		global $wpdb;

		// Handle POST saving manually for Settings & CSV Import
		if ( isset( $_POST['eweb_fitness_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eweb_fitness_nonce'] ) ), 'save_eweb_fitness_settings' ) ) {
			
			// 1. Save Colors and Studios
			if ( isset( $_POST['eweb_fitness_class_types'] ) || isset( $_POST['eweb_fitness_studios'] ) ) {
				$types   = static::sanitize_settings( $_POST['eweb_fitness_class_types'] ?? [] );
				$studios = static::sanitize_studios( $_POST['eweb_fitness_studios'] ?? [] );
				
				$global_schedule = isset( $_POST['eweb_fitness_global_schedule'] ) ? sanitize_text_field( wp_unslash( $_POST['eweb_fitness_global_schedule'] ) ) : '';
				$global_schedule_2 = isset( $_POST['eweb_fitness_global_schedule_2'] ) ? sanitize_text_field( wp_unslash( $_POST['eweb_fitness_global_schedule_2'] ) ) : '';
				$map_title = isset( $_POST['eweb_fitness_map_title'] ) ? sanitize_text_field( wp_unslash( $_POST['eweb_fitness_map_title'] ) ) : 'MAPA DE AULAS';

				update_option( self::OPTION_NAME, $types );
				update_option( self::OPTION_STUDIOS_NAME, $studios );
				update_option( self::OPTION_GLOBAL_SCHEDULE, $global_schedule );
				update_option( self::OPTION_GLOBAL_SCHEDULE_2, $global_schedule_2 );
				update_option( self::OPTION_MAP_TITLE, $map_title );
				echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Ajustes guardados com sucesso.', 'eweb-fitness-scheduler' ) . '</p></div>';
			}

			// 2. Process CSV Import if file is uploaded
			if ( ! empty( $_FILES['eweb_fitness_csv']['tmp_name'] ) ) {
				$file_path = sanitize_text_field( wp_unslash( $_FILES['eweb_fitness_csv']['tmp_name'] ) );
				if ( is_uploaded_file( $file_path ) ) {
					$handle = fopen( $file_path, 'r' );
					if ( $handle !== false ) {
						// Read headers to skip the first line
						$header = fgetcsv( $handle, 1000, ';' );
						
						$table_name = $wpdb->prefix . 'eweb_gym_classes';
						// Empty the current table
						$wpdb->query( "TRUNCATE TABLE {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						
						$count = 0;
						while ( ( $data = fgetcsv( $handle, 1000, ';' ) ) !== false ) {
							// Expected CSV Format: name;type;time;duration;studio;day;sort_order
							if ( count( $data ) >= 7 ) {
								$wpdb->insert(
									$table_name,
									[
										'id'         => wp_generate_uuid4(),
										'name'       => sanitize_text_field( $data[0] ),
										'type'       => sanitize_key( $data[1] ),
										'time'       => sanitize_text_field( $data[2] ),
										'duration'   => sanitize_text_field( $data[3] ),
										'studio'     => absint( $data[4] ),
										'day'        => sanitize_text_field( $data[5] ),
										'sort_order' => absint( $data[6] ?? 0 ),
									],
									[ '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d' ]
								);
								$count++;
							}
						}
						fclose( $handle );
						echo '<div class="updated notice is-dismissible"><p><strong>' . esc_html( $count ) . '</strong> ' . esc_html__( 'aulas importadas com sucesso do CSV.', 'eweb-fitness-scheduler' ) . '</p></div>';
					} else {
						echo '<div class="error notice is-dismissible"><p>' . esc_html__( 'Erro ao ler o ficheiro CSV.', 'eweb-fitness-scheduler' ) . '</p></div>';
					}
				}
			}
		}

		$types   = self::get_class_types();
		$studios = self::get_studios();
		$map_title = self::get_map_title();
		?>
		<style>
			.eweb-admin-wrap { max-width: 1000px; margin-top: 20px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; }
			.eweb-admin-wrap h1 { font-size: 24px; font-weight: 600; margin-bottom: 20px; color: #1e293b; }
			.eweb-admin-wrap .postbox { border-radius: 8px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06); padding: 0; background: #ffffff; }
			.eweb-admin-wrap .postbox h2.hndle { border-bottom: 1px solid #e2e8f0; background: #f8fafc; padding: 15px 20px; font-size: 16px; font-weight: 600; color: #334155; border-radius: 8px 8px 0 0; border-top: none; }
			.eweb-admin-wrap .inside { padding: 20px; margin: 0; }
			.eweb-admin-wrap .form-table th { font-weight: 600; color: #475569; width: 250px; }
			.eweb-admin-wrap .regular-text, .eweb-admin-wrap .large-text, .eweb-admin-wrap .widefat { border-radius: 4px; border: 1px solid #cbd5e1; box-shadow: none; padding: 6px 12px; }
			.eweb-admin-wrap .regular-text:focus, .eweb-admin-wrap .large-text:focus, .eweb-admin-wrap .widefat:focus { border-color: #0ea5e9; box-shadow: 0 0 0 1px #0ea5e9; }
			.eweb-section-title { font-size: 18px; font-weight: 600; color: #0f172a; margin-top: 30px; margin-bottom: 10px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; }
		</style>
		<div class="wrap eweb-admin-wrap">
			<h1><?php esc_html_e( 'Cores das Aulas e Estúdios', 'eweb-fitness-scheduler' ); ?></h1>
			
			<div class="notice notice-info" style="margin-top: 20px; border-left-color: #016087;">
				<p style="font-size: 15px;">
					<strong>📌 <?php esc_html_e( 'Shortcode do Horário:', 'eweb-fitness-scheduler' ); ?></strong> <?php echo wp_kses_post( __( 'Usa <code>[fitness_horario]</code> em qualquer página ou post (Gutenberg, Elementor, etc.) para exibir o mapa de aulas público.', 'eweb-fitness-scheduler' ) ); ?>
				</p>
			</div>
			
			<p><?php esc_html_e( 'Personalize os tipos de aulas disponíveis e os estúdios do ginásio.', 'eweb-fitness-scheduler' ); ?></p>
			
			<form method="post" action="" enctype="multipart/form-data">
				<?php wp_nonce_field( 'save_eweb_fitness_settings', 'eweb_fitness_nonce' ); ?>
				
				<h2 style="margin-top: 40px;"><?php esc_html_e( 'Horários Globais (Cabeçalho)', 'eweb-fitness-scheduler' ); ?></h2>
				<p><?php esc_html_e( 'Estes blocos aparecerão no topo do calendário público e no PDF.', 'eweb-fitness-scheduler' ); ?></p>
				
				<div style="margin-bottom: 20px;">
					<label><strong><?php esc_html_e( 'Título do Mapa', 'eweb-fitness-scheduler' ); ?></strong></label><br>
					<input type="text" name="eweb_fitness_map_title" value="<?php echo esc_attr( $map_title ); ?>" style="width: 100%; max-width: 800px; padding: 5px; margin-top: 5px;" />
				</div>
				
				<?php $schedules = self::get_global_schedule(); ?>
				<div style="display:flex; gap: 20px; max-width: 800px;">
					<div style="flex:1;">
						<label><strong><?php esc_html_e( 'Bloco 1 (ex: Dias de Semana)', 'eweb-fitness-scheduler' ); ?></strong></label><br>
						<input type="text" name="eweb_fitness_global_schedule" value="<?php echo esc_attr( $schedules['schedule_1'] ); ?>" style="width: 100%; padding: 5px; margin-top: 5px;" />
					</div>
					<div style="flex:1;">
						<label><strong><?php esc_html_e( 'Bloco 2 (ex: Fins de Semana)', 'eweb-fitness-scheduler' ); ?></strong></label><br>
						<input type="text" name="eweb_fitness_global_schedule_2" value="<?php echo esc_attr( $schedules['schedule_2'] ); ?>" style="width: 100%; padding: 5px; margin-top: 5px;" />
					</div>
				</div>

				<h2 style="margin-top: 40px;"><?php esc_html_e( 'Tipos de Aulas', 'eweb-fitness-scheduler' ); ?></h2>
				<table class="wp-list-table widefat striped" id="eweb-colors-table" style="max-width: 800px; margin-top: 10px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'ID (interno)', 'eweb-fitness-scheduler' ); ?></th>
							<th><?php esc_html_e( 'Nome da Aula', 'eweb-fitness-scheduler' ); ?></th>
							<th><?php esc_html_e( 'Cor de Fundo', 'eweb-fitness-scheduler' ); ?></th>
							<th><?php esc_html_e( 'Cor do Texto', 'eweb-fitness-scheduler' ); ?></th>
							<th><?php esc_html_e( 'Ações', 'eweb-fitness-scheduler' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $types as $id => $data ) : ?>
							<tr class="eweb-type-row">
								<td>
									<code><?php echo esc_html( $id ); ?></code>
									<input type="hidden" name="eweb_fitness_class_types[<?php echo esc_attr( $id ); ?>][id]" value="<?php echo esc_attr( $id ); ?>">
								</td>
								<td>
									<input type="text" name="eweb_fitness_class_types[<?php echo esc_attr( $id ); ?>][label]" value="<?php echo esc_attr( $data['label'] ); ?>" required>
								</td>
								<td>
									<input type="text" class="eweb-color-picker" name="eweb_fitness_class_types[<?php echo esc_attr( $id ); ?>][bg]" value="<?php echo esc_attr( $data['bg'] ); ?>">
								</td>
								<td>
									<input type="text" class="eweb-color-picker" name="eweb_fitness_class_types[<?php echo esc_attr( $id ); ?>][text]" value="<?php echo esc_attr( $data['text'] ); ?>">
								</td>
								<td>
									<button type="button" class="button eweb-remove-row"><?php esc_html_e( 'Remover', 'eweb-fitness-scheduler' ); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p>
					<button type="button" class="button" id="eweb-add-type"><?php esc_html_e( 'Adicionar Nova Aula', 'eweb-fitness-scheduler' ); ?></button>
				</p>

				<h2 style="margin-top: 40px;"><?php esc_html_e( 'Estúdios (Salas)', 'eweb-fitness-scheduler' ); ?></h2>
				<p><?php esc_html_e( 'Adicione ou modifique os estúdios físicos onde as aulas decorrem. O número ID será guardado na base de dados.', 'eweb-fitness-scheduler' ); ?></p>
				
				<table class="wp-list-table widefat striped" id="eweb-studios-table" style="max-width: 600px; margin-top: 10px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'ID (Número)', 'eweb-fitness-scheduler' ); ?></th>
							<th><?php esc_html_e( 'Nome do Estúdio', 'eweb-fitness-scheduler' ); ?></th>
							<th><?php esc_html_e( 'Cor (Legenda PDF)', 'eweb-fitness-scheduler' ); ?></th>
							<th><?php esc_html_e( 'Ações', 'eweb-fitness-scheduler' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $studios as $id => $data ) : ?>
							<tr class="eweb-studio-row">
								<td>
									<code><?php echo (int) $id; ?></code>
									<input type="hidden" name="eweb_fitness_studios[<?php echo (int) $id; ?>][id]" value="<?php echo (int) $id; ?>">
								</td>
								<td>
									<input type="text" name="eweb_fitness_studios[<?php echo (int) $id; ?>][label]" value="<?php echo esc_attr( $data['label'] ); ?>" required>
								</td>
								<td>
									<input type="text" class="eweb-color-picker" name="eweb_fitness_studios[<?php echo (int) $id; ?>][color]" value="<?php echo esc_attr( $data['color'] ?? '#000000' ); ?>">
								</td>
								<td>
									<button type="button" class="button eweb-remove-row"><?php esc_html_e( 'Remover', 'eweb-fitness-scheduler' ); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p>
					<button type="button" class="button" id="eweb-add-studio"><?php esc_html_e( 'Adicionar Estúdio', 'eweb-fitness-scheduler' ); ?></button>
				</p>

				<p style="margin-top:30px;">
					<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Guardar Ajustes', 'eweb-fitness-scheduler' ); ?></button>
				</p>

				<hr style="margin: 40px 0;">

				<h2><?php esc_html_e( 'Importar e Exportar Horário (CSV)', 'eweb-fitness-scheduler' ); ?></h2>
				<p><?php esc_html_e( 'Podes descarregar o horário atual num formato seguro de Excel/CSV ou subir um novo para substituir tudo.', 'eweb-fitness-scheduler' ); ?></p>
				
				<div style="display:flex; gap: 20px; align-items:flex-start; margin-top:20px;">
					<!-- Exportar -->
					<div style="background:#fff; border:1px solid #ccd0d4; padding:15px; border-radius:4px; flex:1;">
						<h3 style="margin-top:0;"><?php esc_html_e( '1. Exportar Modelo Atual', 'eweb-fitness-scheduler' ); ?></h3>
						<p><?php esc_html_e( 'Descarrega as aulas atuais num CSV para usar como modelo seguro.', 'eweb-fitness-scheduler' ); ?></p>
						<button type="submit" name="eweb_export_csv" value="1" class="button button-secondary">📥 <?php esc_html_e( 'Descarregar CSV', 'eweb-fitness-scheduler' ); ?></button>
					</div>

					<!-- Importar -->
					<div style="background:#fff; border:1px solid #ccd0d4; padding:15px; border-radius:4px; flex:1;">
						<h3 style="margin-top:0;"><?php esc_html_e( '2. Importar Novo Horário', 'eweb-fitness-scheduler' ); ?></h3>
						<p><strong><?php esc_html_e( 'Atenção:', 'eweb-fitness-scheduler' ); ?></strong> <?php esc_html_e( 'Ao subir, irá apagar o calendário atual inteiro.', 'eweb-fitness-scheduler' ); ?></p>
						<input type="file" name="eweb_fitness_csv" accept=".csv" style="margin-bottom: 15px; display: block;">
						<button type="submit" class="button button-primary" onclick="return confirm('<?php echo esc_js( __( 'Tem a certeza? Isto vai apagar todo o horário atual e não pode ser desfeito.', 'eweb-fitness-scheduler' ) ); ?>')">📤 <?php esc_html_e( 'Importar e Substituir', 'eweb-fitness-scheduler' ); ?></button>
					</div>
				</div>
			</form>
		</div>

		<script>
		jQuery(document).ready(function($) {
			function initColorPicker() {
				$('.eweb-color-picker').wpColorPicker();
			}
			initColorPicker();

			$('#eweb-add-type').on('click', function() {
				const id = prompt('Insira um ID único para a nova aula (ex: "yoga", sem espaços ou acentos):');
				if ( ! id ) return;
				const safeId = id.toLowerCase().replace(/[^a-z0-9]/g, '');
				if ( ! safeId ) {
					alert('ID inválido.');
					return;
				}

				if ( $('input[name="eweb_fitness_class_types[' + safeId + '][id]"]').length > 0 ) {
					alert('Este ID já existe.');
					return;
				}

				const row = `
					<tr class="eweb-type-row">
						<td>
							<code>${safeId}</code>
							<input type="hidden" name="eweb_fitness_class_types[${safeId}][id]" value="${safeId}">
						</td>
						<td><input type="text" name="eweb_fitness_class_types[${safeId}][label]" value="" placeholder="Nome" required></td>
						<td><input type="text" class="eweb-color-picker" name="eweb_fitness_class_types[${safeId}][bg]" value="#000000"></td>
						<td><input type="text" class="eweb-color-picker" name="eweb_fitness_class_types[${safeId}][text]" value="#ffffff"></td>
						<td><button type="button" class="button eweb-remove-row">Remover</button></td>
					</tr>
				`;
				$('#eweb-colors-table tbody').append(row);
				initColorPicker(); // Reinit for new inputs
			});

			$('#eweb-add-studio').on('click', function() {
				const id = prompt('Insira um ID numérico único para o novo estúdio (ex: "4"):');
				if ( ! id || isNaN(id) || parseInt(id) <= 0 ) {
					alert('ID inválido. Deve ser um número positivo.');
					return;
				}
				const numId = parseInt(id);

				if ( $('input[name="eweb_fitness_studios[' + numId + '][id]"]').length > 0 ) {
					alert('Este Estúdio já existe.');
					return;
				}

				const row = `
					<tr class="eweb-studio-row">
						<td>
							<code>${numId}</code>
							<input type="hidden" name="eweb_fitness_studios[${numId}][id]" value="${numId}">
						</td>
						<td><input type="text" name="eweb_fitness_studios[${numId}][label]" value="Estúdio ${numId}" required></td>
						<td><input type="text" class="eweb-color-picker" name="eweb_fitness_studios[${numId}][color]" value="#000000"></td>
						<td><button type="button" class="button eweb-remove-row">Remover</button></td>
					</tr>
				`;
				$('#eweb-studios-table tbody').append(row);
				initColorPicker();
			});

			$(document).on('click', '.eweb-remove-row', function() {
				if ( confirm('Tem a certeza que deseja remover este tipo? As aulas existentes com este tipo poderão perder a sua cor.') ) {
					$(this).closest('tr').remove();
				}
			});
		});
		</script>
		<?php
	}
}
