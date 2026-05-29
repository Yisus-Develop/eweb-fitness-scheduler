<?php
/**
 * Admin Panel for Fit&Fun Scheduler (Drag & Drop management & CRUD).
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

class Eweb_Fitness_Admin {

	public static function register(): void {
		add_action( 'admin_menu', [ static::class, 'add_menu_page' ] );
		add_action( 'admin_enqueue_scripts', [ static::class, 'enqueue_assets' ] );
	}

	public static function add_menu_page(): void {
		add_menu_page(
			__( 'Gestão de Horários - Fit&Fun', 'eweb-fitness-scheduler' ),
			__( 'Horário Fit&Fun', 'eweb-fitness-scheduler' ),
			'manage_options',
			'eweb-fitness',
			[ static::class, 'render_page' ],
			'dashicons-calendar-alt',
			30
		);
	}

	public static function enqueue_assets( string $hook ): void {
		if ( 'toplevel_page_eweb-fitness' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'eweb-fitness-styles', EWEB_FITNESS_URL . 'assets/css/scheduler.css', [], EWEB_FITNESS_VERSION );
		wp_enqueue_style( 'eweb-fitness-fonts', 'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap', [], null );
		wp_enqueue_script( 'sortable-js', 'https://unpkg.com/sortablejs@1.15.2/Sortable.min.js', [], '1.15.2', true );
	}

	public static function render_page(): void {
		global $wpdb;
		$table = Eweb_Fitness_Db::table_name();
		$types_config = Eweb_Fitness_Settings::get_class_types();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order ASC", ARRAY_A );

		$schedule = array_fill_keys( Eweb_Fitness_Renderer::DAYS, [] );
		foreach ( (array) $rows as $row ) {
			$day = mb_strtoupper( trim( $row['day'] ), 'UTF-8' );
			if ( isset( $schedule[ $day ] ) ) {
				$schedule[ $day ][] = $row;
			}
		}
		?>
		<div class="wrap eweb-admin-wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Gestão de Horários', 'eweb-fitness-scheduler' ); ?></h1>
			<button class="page-title-action" id="eweb-btn-add"><?php esc_html_e( 'Adicionar Nova Aula', 'eweb-fitness-scheduler' ); ?></button>
			<p><?php esc_html_e( 'Arraste as aulas para reordenar, ou clique numa aula para editá-la.', 'eweb-fitness-scheduler' ); ?></p>
			<hr class="wp-header-end">

			<div style="margin-top: 15px; padding: 15px; background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
				<h3 style="margin-top: 0; font-size: 14px;"><?php esc_html_e( 'Legenda de Aulas e Cores', 'eweb-fitness-scheduler' ); ?></h3>
				<div style="display: flex; flex-wrap: wrap; gap: 8px;">
					<?php foreach ( $types_config as $type_key => $type_data ) : ?>
						<span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; background: <?php echo esc_attr( $type_data['bg'] ); ?>; color: <?php echo esc_attr( $type_data['text'] ); ?>;">
							<?php echo esc_html( $type_data['label'] ); ?>
						</span>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="eweb-fitness-wrap" style="margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
				<div id="eweb-save-spinner" style="display: none; text-align: center; color: #2271b1; font-weight: bold; margin-bottom: 15px;">
					<?php esc_html_e( 'Processando...', 'eweb-fitness-scheduler' ); ?>
				</div>
				<div class="eweb-fitness-grid">
					<?php
					$weekdays = array_slice( Eweb_Fitness_Renderer::DAYS, 0, 5 );
					$weekend  = array_slice( Eweb_Fitness_Renderer::DAYS, 5 );

					echo '<div class="eweb-fitness-weekdays">';
					foreach ( $weekdays as $day ) {
						self::render_day_column( $day, $schedule[ $day ], $types_config );
					}
					echo '</div>';

					echo '<div class="eweb-fitness-weekend">';
					foreach ( $weekend as $day ) {
						self::render_day_column( $day, $schedule[ $day ], $types_config );
					}
					echo '</div>';
					?>
				</div>
			</div>
		</div>

		<!-- Modal HTML -->
		<div id="eweb-modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
			<div style="background:#fff; padding:20px; border-radius:8px; width:400px; max-width:90%;">
				<h2 id="eweb-modal-title"><?php esc_html_e( 'Editar Aula', 'eweb-fitness-scheduler' ); ?></h2>
				<form id="eweb-class-form">
					<input type="hidden" id="eweb-input-id">
					<p>
						<label><?php esc_html_e( 'Nome (Ex: ZUMBA)', 'eweb-fitness-scheduler' ); ?></label><br>
						<input type="text" id="eweb-input-name" required style="width:100%;">
					</p>
					<p>
						<label><?php esc_html_e( 'Tipo de Aula (Cor)', 'eweb-fitness-scheduler' ); ?></label><br>
						<select id="eweb-input-type" required style="width:100%;">
							<?php foreach ( $types_config as $key => $config ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $config['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p style="display:flex; gap:10px;">
						<span style="flex:1;">
							<label><?php esc_html_e( 'Hora (Ex: 10:00)', 'eweb-fitness-scheduler' ); ?></label><br>
							<input type="text" id="eweb-input-time" required style="width:100%;">
						</span>
						<span style="flex:1;">
							<label><?php esc_html_e( 'Duração (Ex: 45\')', 'eweb-fitness-scheduler' ); ?></label><br>
							<input type="text" id="eweb-input-duration" required style="width:100%;">
						</span>
					</p>
					<p style="display:flex; gap:10px;">
						<span style="flex:1;">
							<label><?php esc_html_e( 'Estúdio', 'eweb-fitness-scheduler' ); ?></label><br>
							<select id="eweb-input-studio" style="width:100%;">
								<?php
								$studios = Eweb_Fitness_Settings::get_studios();
								foreach ( $studios as $s_id => $s_data ) {
									echo '<option value="' . esc_attr( $s_id ) . '">' . esc_html( $s_data['label'] ) . '</option>';
								}
								?>
							</select>
						</span>
						<span style="flex:1;">
							<label><?php esc_html_e( 'Dia da Semana', 'eweb-fitness-scheduler' ); ?></label><br>
							<select id="eweb-input-day" style="width:100%;">
								<?php foreach ( Eweb_Fitness_Renderer::DAYS as $day ) : ?>
									<option value="<?php echo esc_attr( $day ); ?>"><?php echo esc_html( $day ); ?></option>
								<?php endforeach; ?>
							</select>
						</span>
					</p>
					<hr>
					<div style="display:flex; justify-content:space-between;">
						<button type="button" id="eweb-btn-delete" class="button button-link-delete" style="display:none;"><?php esc_html_e( 'Remover', 'eweb-fitness-scheduler' ); ?></button>
						<div>
							<button type="button" id="eweb-btn-cancel" class="button"><?php esc_html_e( 'Cancelar', 'eweb-fitness-scheduler' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Guardar', 'eweb-fitness-scheduler' ); ?></button>
						</div>
					</div>
				</form>
			</div>
		</div>

		<style>
			.eweb-admin-wrap .eweb-class-card { cursor: grab; position: relative; }
			.eweb-admin-wrap .eweb-class-card:active { cursor: grabbing; }
			.sortable-ghost { opacity: 0.4; background-color: #f0f0f1; }
			.sortable-drag { box-shadow: 0 10px 15px -3px rgba(0,0,0,0.3); }
			.eweb-day-col { min-height: 100px; }
		</style>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			const apiUrlReorder = '<?php echo esc_url( rest_url( 'eweb-fitness/v1/reorder' ) ); ?>';
			const apiUrlClasses = '<?php echo esc_url( rest_url( 'eweb-fitness/v1/classes' ) ); ?>';
			const nonce         = '<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>';
			const spinner       = document.getElementById('eweb-save-spinner');

			// Sortable logic
			document.querySelectorAll('.eweb-day-col').forEach( function( col ) {
				new Sortable( col, {
					group: 'shared',
					animation: 150,
					ghostClass: 'sortable-ghost',
					dragClass: 'sortable-drag',
					onEnd: function (evt) {
						if ( evt.to === evt.from && evt.oldIndex === evt.newIndex ) return;
						saveNewOrder();
					}
				});
			});

			function saveNewOrder() {
				spinner.style.display = 'block';
				const payload = {};
				document.querySelectorAll('.eweb-day-col').forEach( function( col ) {
					const day = col.getAttribute('data-day');
					const cards = col.querySelectorAll('.eweb-class-card');
					payload[day] = Array.from(cards).map( card => card.getAttribute('data-id') );
				});

				fetch( apiUrlReorder, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
					body: JSON.stringify( payload )
				}).finally(() => { setTimeout(() => spinner.style.display = 'none', 500); });
			}

			// Modal logic
			const modal = document.getElementById('eweb-modal-overlay');
			const form  = document.getElementById('eweb-class-form');
			const btnAdd = document.getElementById('eweb-btn-add');
			const btnDel = document.getElementById('eweb-btn-delete');
			const btnCancel = document.getElementById('eweb-btn-cancel');

			function openModal(data = null) {
				modal.style.display = 'flex';
				if (data) {
					document.getElementById('eweb-modal-title').innerText = '<?php echo esc_js( __( 'Editar Aula', 'eweb-fitness-scheduler' ) ); ?>';
					document.getElementById('eweb-input-id').value = data.id;
					document.getElementById('eweb-input-name').value = data.name;
					document.getElementById('eweb-input-type').value = data.type;
					document.getElementById('eweb-input-time').value = data.time;
					document.getElementById('eweb-input-duration').value = data.duration;
					document.getElementById('eweb-input-studio').value = data.studio;
					document.getElementById('eweb-input-day').value = data.day;
					btnDel.style.display = 'inline-block';
				} else {
					document.getElementById('eweb-modal-title').innerText = '<?php echo esc_js( __( 'Nova Aula', 'eweb-fitness-scheduler' ) ); ?>';
					form.reset();
					document.getElementById('eweb-input-id').value = '';
					btnDel.style.display = 'none';
				}
			}

			btnAdd.addEventListener('click', () => openModal());
			btnCancel.addEventListener('click', () => modal.style.display = 'none');

			// Edit on card click
			document.querySelector('.eweb-fitness-grid').addEventListener('click', function(e) {
				const card = e.target.closest('.eweb-class-card');
				if (card) {
					openModal({
						id: card.getAttribute('data-id'),
						name: card.getAttribute('data-name'),
						type: card.getAttribute('data-type'),
						time: card.getAttribute('data-time'),
						duration: card.getAttribute('data-duration'),
						studio: card.getAttribute('data-studio'),
						day: card.closest('.eweb-day-col').getAttribute('data-day')
					});
				}
			});

			// Save
			form.addEventListener('submit', function(e) {
				e.preventDefault();
				spinner.style.display = 'block';
				modal.style.display = 'none';

				const id = document.getElementById('eweb-input-id').value;
				const method = id ? 'PUT' : 'POST';
				const url = id ? apiUrlClasses + '/' + id : apiUrlClasses;

				const payload = {
					name: document.getElementById('eweb-input-name').value,
					type: document.getElementById('eweb-input-type').value,
					time: document.getElementById('eweb-input-time').value,
					duration: document.getElementById('eweb-input-duration').value,
					studio: document.getElementById('eweb-input-studio').value,
					day: document.getElementById('eweb-input-day').value
				};

				fetch(url, {
					method: method,
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
					body: JSON.stringify(payload)
				}).then(res => res.json()).then(data => {
					if (data.success) location.reload();
				});
			});

			// Delete
			btnDel.addEventListener('click', function() {
				if(!confirm('<?php echo esc_js( __( 'Remover esta aula?', 'eweb-fitness-scheduler' ) ); ?>')) return;
				spinner.style.display = 'block';
				modal.style.display = 'none';
				const id = document.getElementById('eweb-input-id').value;
				
				fetch(apiUrlClasses + '/' + id, {
					method: 'DELETE',
					headers: { 'X-WP-Nonce': nonce }
				}).then(res => res.json()).then(data => {
					if (data.success) location.reload();
				});
			});
		});
		</script>
		<?php
	}

	private static function render_day_column( string $day, array $classes, array $types_config ): void {
		echo '<div class="eweb-day-col" data-day="' . esc_attr( $day ) . '">';
		echo '<h3 class="eweb-day-title">' . esc_html( $day ) . '</h3>';
		foreach ( $classes as $class ) {
			$type  = sanitize_key( $class['type'] );
			$color = $types_config[ $type ] ?? [ 'bg' => '#666', 'text' => '#fff' ];

			printf(
				'<div class="eweb-class-card" data-id="%s" data-type="%s" data-name="%s" data-time="%s" data-duration="%s" data-studio="%d">
					<div class="eweb-card-time">%s</div>
					<div class="eweb-card-body" style="background:%s;color:%s;">
						<span class="eweb-card-studio">%d</span>
						<span class="eweb-card-name">%s %s</span>
					</div>
				</div>',
				esc_attr( $class['id'] ),
				esc_attr( $type ),
				esc_attr( $class['name'] ),
				esc_attr( $class['time'] ),
				esc_attr( $class['duration'] ),
				(int) $class['studio'],
				esc_html( $class['time'] ),
				esc_attr( $color['bg'] ),
				esc_attr( $color['text'] ),
				(int) $class['studio'],
				esc_html( $class['name'] ),
				esc_html( $class['duration'] )
			);
		}
		echo '</div>';
	}
}
