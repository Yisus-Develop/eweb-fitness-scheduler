<?php
/**
 * Native PHP renderer: shortcode [fitness_horario] with filter bar and PDF export.
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

class Eweb_Fitness_Renderer {

	/** Day display order. */
	const DAYS = [ 'SEGUNDA', 'TERÇA', 'QUARTA', 'QUINTA', 'SEXTA', 'SÁBADO', 'DOMINGO' ];

	public static function register(): void {
		add_shortcode( 'fitness_horario', [ static::class, 'render' ] );
	}

	/**
	 * Main shortcode output.
	 */
	public static function render(): string {
		$schedule = self::get_schedule();

		self::enqueue_assets();

		ob_start();
		?>
		<div class="eweb-fitness-wrap" id="eweb-fitness-wrap">

			<?php self::render_filter_bar(); ?>

			<div class="eweb-fitness-grid" id="eweb-fitness-grid">
				<?php
				$weekdays = array_slice( self::DAYS, 0, 5 );
				$weekend  = array_slice( self::DAYS, 5 );

				echo '<div class="eweb-fitness-weekdays">';
				foreach ( $weekdays as $day ) {
					self::render_day_column( $day, $schedule[ $day ] ?? [] );
				}
				echo '</div>';

				echo '<div class="eweb-fitness-weekend">';
				foreach ( $weekend as $day ) {
					self::render_day_column( $day, $schedule[ $day ] ?? [] );
				}
				echo '</div>';
				?>
			</div>

			<div class="eweb-fitness-toolbar">
				<button class="eweb-fitness-print-btn" onclick="ewebFitnessPrint()" type="button">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M6 2h12v5H6zM4 9a2 2 0 0 0-2 2v6h4v3h12v-3h4v-6a2 2 0 0 0-2-2H4zm14 9v2H6v-2h12zm2-5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/></svg>
					<?php esc_html_e( 'Imprimir Horário', 'eweb-fitness-scheduler' ); ?>
				</button>
			</div>

		</div>
		<?php
		// Inline JS for filter + print — zero external dependency.
		self::render_inline_js( $schedule );

		return ob_get_clean() ?: '';
	}

	/**
	 * Renders the filter pill bar, studios legend, and global schedule.
	 */
	private static function render_filter_bar(): void {
		$types_config = Eweb_Fitness_Settings::get_class_types();
		$types        = array_keys( $types_config );
		$studios      = Eweb_Fitness_Settings::get_studios();
		$schedules    = Eweb_Fitness_Settings::get_global_schedule();
		$map_title    = Eweb_Fitness_Settings::get_map_title();

		echo '<div class="eweb-fitness-filterbar">';
		
		// Title
		if ( ! empty( $map_title ) ) {
			echo '<h2 style="text-align:center; font-family:\'Bebas Neue\', sans-serif; font-size:36px; letter-spacing:2px; margin-bottom:20px; color:#1f2937;">' . esc_html( $map_title ) . '</h2>';
		}
		
		// Global Schedule Text (Two Blocks)
		if ( ! empty( $schedules['schedule_1'] ) || ! empty( $schedules['schedule_2'] ) ) {
			echo '<div style="display:flex; justify-content:center; flex-wrap:wrap; gap:20px; margin-bottom:25px;">';
			
			if ( ! empty( $schedules['schedule_1'] ) ) {
				echo '<div style="display:inline-flex; align-items:center; gap:8px; background:linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border:1px solid #e2e8f0; padding:8px 24px; border-radius:30px; font-size:14px; color:#334155; font-weight:600; box-shadow:0 2px 4px rgba(0,0,0,0.02);">';
				echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 256 256" style="color:#0ea5e9;"><path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm0,192a88,88,0,1,1,88-88A88.1,88.1,0,0,1,128,216Zm64-88a8,8,0,0,1-8,8H128a8,8,0,0,1-8-8V72a8,8,0,0,1,16,0v48h48A8,8,0,0,1,192,128Z"></path></svg>';
				echo wp_kses_post( $schedules['schedule_1'] );
				echo '</div>';
			}

			if ( ! empty( $schedules['schedule_2'] ) ) {
				echo '<div style="display:inline-flex; align-items:center; gap:8px; background:linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border:1px solid #e2e8f0; padding:8px 24px; border-radius:30px; font-size:14px; color:#334155; font-weight:600; box-shadow:0 2px 4px rgba(0,0,0,0.02);">';
				echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 256 256" style="color:#f59e0b;"><path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm0,192a88,88,0,1,1,88-88A88.1,88.1,0,0,1,128,216Zm64-88a8,8,0,0,1-8,8H128a8,8,0,0,1-8-8V72a8,8,0,0,1,16,0v48h48A8,8,0,0,1,192,128Z"></path></svg>';
				echo wp_kses_post( $schedules['schedule_2'] );
				echo '</div>';
			}

			echo '</div>';
		}

		echo '<div style="display:flex; flex-direction:column; gap:20px;">';

		// Studios Filter
		echo '<div>';
		echo '<p class="eweb-fitness-filter-label" style="text-align:center;">' . esc_html__( 'FILTRAR POR ESTÚDIO', 'eweb-fitness-scheduler' ) . '</p>';
		echo '<div class="eweb-fitness-filter-pills" style="justify-content:center;">';
		echo '<button class="eweb-pill-studio eweb-pill-studio-active" data-studio="all" onclick="ewebFilterStudio(\'all\')" type="button">' . esc_html__( 'TODOS', 'eweb-fitness-scheduler' ) . '</button>';
		foreach ( $studios as $studio_id => $studio_data ) {
			printf(
				'<button class="eweb-pill-studio" data-studio="%1$s" onclick="ewebFilterStudio(\'%1$s\')" type="button">%2$s</button>',
				esc_attr( $studio_id ),
				esc_html( $studio_data['label'] )
			);
		}
		echo '</div></div>';

		// Filter Pills (Class Types)
		echo '<div>';
		echo '<p class="eweb-fitness-filter-label">' . esc_html__( 'FILTRAR POR TIPO DE AULA', 'eweb-fitness-scheduler' ) . '</p>';
		echo '<div class="eweb-fitness-filter-pills">';
		echo '<button class="eweb-pill eweb-pill-active" data-type="all" onclick="ewebFilterType(\'all\')" type="button">' . esc_html__( 'TODAS', 'eweb-fitness-scheduler' ) . '</button>';
		foreach ( $types as $type ) {
			$color = $types_config[ $type ] ?? [ 'label' => strtoupper( $type ), 'bg' => '#666', 'text' => '#fff' ];
			printf(
				'<button class="eweb-pill" data-type="%1$s" onclick="ewebFilterType(\'%1$s\')" type="button" style="--pill-bg:%2$s;--pill-text:%3$s;">%4$s</button>',
				esc_attr( $type ),
				esc_attr( $color['bg'] ),
				esc_attr( $color['text'] ),
				esc_html( $color['label'] )
			);
		}
		echo '</div></div>';

		echo '</div></div>'; // close inner flex and outer eweb-fitness-filterbar
	}

	/**
	 * Renders a single day column.
	 *
	 * @param string                        $day     Day label.
	 * @param array<int, array<string, mixed>> $classes Classes for this day.
	 */
	private static function render_day_column( string $day, array $classes ): void {
		echo '<div class="eweb-day-col" data-day="' . esc_attr( $day ) . '">';
		echo '<h3 class="eweb-day-title">' . esc_html( $day ) . '</h3>';
		$types_config   = Eweb_Fitness_Settings::get_class_types(); // cached once per day column
		$studios_config = Eweb_Fitness_Settings::get_studios();    // cached once per day column
		foreach ( $classes as $class ) {
			self::render_class_card( $class, $types_config, $studios_config );
		}
		echo '</div>';
	}

	/**
	 * Renders a single class card.
	 *
	 * @param array<string, mixed>  $class          Class data row.
	 * @param array<string, mixed>  $types_config   Pre-fetched class types.
	 * @param array<int, mixed>     $studios_config Pre-fetched studios.
	 */
	private static function render_class_card( array $class, array $types_config = [], array $studios_config = [] ): void {
		if ( empty( $types_config ) ) {
			$types_config = Eweb_Fitness_Settings::get_class_types();
		}
		if ( empty( $studios_config ) ) {
			$studios_config = Eweb_Fitness_Settings::get_studios();
		}

		$type         = sanitize_key( $class['type'] );
		$color        = $types_config[ $type ] ?? [ 'bg' => 'hsl(0,0%,40%)', 'text' => '#fff' ];
		$studio_id      = (int) $class['studio'];
		$studio_color   = $studios_config[ $studio_id ]['color'] ?? 'rgba(255,255,255,0.2)';

		printf(
			'<div class="eweb-class-card" data-type="%s" data-studio="%d">
				<div class="eweb-card-time">%s</div>
				<div class="eweb-card-body" style="background:%s;color:%s;">
					<span class="eweb-card-studio" style="background:%s; color:#fff;">%d</span>
					<span class="eweb-card-name">%s %s</span>
				</div>
			</div>',
			esc_attr( $type ),
			$studio_id,
			esc_html( $class['time'] ),
			esc_attr( $color['bg'] ),
			esc_attr( $color['text'] ),
			esc_attr( $studio_color ),
			$studio_id,
			esc_html( $class['name'] ),
			esc_html( $class['duration'] )
		);
	}

	/**
	 * Fetches all classes from the DB and groups them by day.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	private static function get_schedule(): array {
		global $wpdb;

		$table    = Eweb_Fitness_Db::table_name();
		$schedule = array_fill_keys( self::DAYS, [] );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order ASC", ARRAY_A );

		foreach ( (array) $rows as $row ) {
			$day = mb_strtoupper( trim( $row['day'] ), 'UTF-8' );
			if ( isset( $schedule[ $day ] ) ) {
				$schedule[ $day ][] = $row;
			}
		}

		return $schedule;
	}

	/**
	 * Enqueues the plugin stylesheet.
	 */
	private static function enqueue_assets(): void {
		wp_enqueue_style(
			'eweb-fitness-fonts',
			'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap',
			[],
			null
		);

		// Modular CSS — loaded in cascade order, each depends on the previous.
		$css_files = [
			'eweb-fitness-base'       => 'base.css',
			'eweb-fitness-filter-bar' => 'filter-bar.css',
			'eweb-fitness-grid'       => 'grid.css',
			'eweb-fitness-card'       => 'card.css',
			'eweb-fitness-toolbar'    => 'toolbar.css',
			'eweb-fitness-compat'     => 'compat.css',
		];

		$prev = [ 'eweb-fitness-fonts' ];
		foreach ( $css_files as $handle => $file ) {
			wp_enqueue_style(
				$handle,
				EWEB_FITNESS_URL . 'assets/css/' . $file,
				$prev,
				EWEB_FITNESS_VERSION
			);
			$prev = [ $handle ];
		}
	}

	/**
	 * Outputs the inline JS for filter and print functionality.
	 *
	 * @param array<string, array<int, array<string, mixed>>> $schedule Full schedule data.
	 */
	private static function render_inline_js( array $schedule ): void {
		$types_config   = Eweb_Fitness_Settings::get_class_types();
		$studios_config = Eweb_Fitness_Settings::get_studios();
		$colors         = wp_json_encode( $types_config );
		$studios        = wp_json_encode( $studios_config );
		?>
		<script>
		(function(){
			const COLORS  = <?php echo $colors; // phpcs:ignore WordPress.Security.EscapeOutput ?>;
			const STUDIOS = <?php echo $studios; // phpcs:ignore WordPress.Security.EscapeOutput ?>;
			
			let activeType = 'all';
			let activeStudio = 'all';

			function applyFilters() {
				document.querySelectorAll('.eweb-class-card').forEach( card => {
					const matchType = ( 'all' === activeType ) || ( card.dataset.type === activeType );
					const matchStudio = ( 'all' === activeStudio ) || ( card.dataset.studio === activeStudio );
					card.style.display = (matchType && matchStudio) ? '' : 'none';
				});
			}

			// -- Filter by Type --
			window.ewebFilterType = function( type ) {
				activeType = type;
				document.querySelectorAll('.eweb-pill:not(.eweb-pill-studio)').forEach( btn => {
					const active = btn.dataset.type === type;
					btn.classList.toggle( 'eweb-pill-active', active );
					if ( active && type !== 'all' && COLORS[type] ) {
						btn.style.background = COLORS[type].bg;
						btn.style.color      = COLORS[type].text;
					} else {
						btn.style.background = '';
						btn.style.color      = '';
					}
				});
				applyFilters();
			};

			// -- Filter by Studio --
			window.ewebFilterStudio = function( studio ) {
				activeStudio = studio;
				document.querySelectorAll('.eweb-pill-studio').forEach( btn => {
					const active = btn.dataset.studio === studio;
					btn.classList.toggle( 'eweb-pill-active', active );
					if ( active && studio !== 'all' && STUDIOS[studio] ) {
						btn.style.background = STUDIOS[studio].color;
						btn.style.color      = '#fff';
						btn.style.borderColor = STUDIOS[studio].color;
					} else {
						btn.style.background = '';
						btn.style.color      = '';
						btn.style.borderColor = '';
					}
				});
				applyFilters();
			};

			// -- PDF Print (replicates original Lovable PrintButton.tsx logic) --
			window.ewebFitnessPrint = function() {
				const schedule = <?php echo wp_json_encode( array_values( array_map( function( $day, $classes ) {
					return [ 'day' => $day, 'classes' => array_values( $classes ) ];
				}, array_keys( $schedule ), $schedule ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>;

				const win = window.open( '', '_blank' );
				if ( ! win ) return;

				const getColor = ( type ) => COLORS[ type.toLowerCase() ] || { bg:'#6b7280', text:'#fff' };

				const classHtml = ( classes ) => classes.map( c => {
					const col = getColor( c.type );
					return `<div style="margin-bottom:4px;border-radius:3px;overflow:hidden;font-size:8px;">
						<div style="background:#f3f4f6;padding:2px 4px;text-align:center;color:#6b7280;font-size:7px;">${c.time}</div>
						<div style="background:${col.bg};color:${col.text};padding:3px 4px;display:flex;align-items:center;gap:4px;">
							<span style="width:12px;height:12px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:6px;font-weight:bold;flex-shrink:0;">${c.studio}</span>
							<span style="font-weight:bold;font-size:7px;line-height:1.2;">${c.name} ${c.duration}</span>
						</div>
					</div>`;
				} ).join('');

				const weekdays = schedule.slice(0,5);
				const weekend  = schedule.slice(5);

				const dayCol = ( d ) => `<div style="flex:1;min-width:0;">
					<h3 style="font-size:11px;font-weight:bold;text-align:center;margin-bottom:6px;font-family:'Bebas Neue',sans-serif;letter-spacing:1px;border-bottom:1px solid #e5e7eb;padding-bottom:4px;">${d.day}</h3>
					${classHtml(d.classes)}
				</div>`;

				const wknd = `<div style="flex:1;min-width:0;">
					${weekend.map( d => `<div style="margin-bottom:8px;">
						<h3 style="font-size:11px;font-weight:bold;text-align:center;margin-bottom:6px;font-family:'Bebas Neue',sans-serif;letter-spacing:1px;border-bottom:1px solid #e5e7eb;padding-bottom:4px;">${d.day}</h3>
						${classHtml(d.classes)}
					</div>` ).join('')}
				</div>`;

				const studiosHtml = Object.keys(STUDIOS).map( id => {
					const st = STUDIOS[id];
					return `<span><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" fill="currentColor" viewBox="0 0 256 256" style="margin-right:3px; vertical-align:middle; color:#6b7280;"><path d="M128,16a88.1,88.1,0,0,0-88,88c0,75.3,80,132.17,83.41,134.55a8,8,0,0,0,9.18,0C136,236.17,216,179.3,216,104A88.1,88.1,0,0,0,128,16Zm0,56a32,32,0,1,1-32,32A32,32,0,0,1,128,72Z"></path></svg>${st.label}</span>`;
				}).join('');

				const scheds = <?php echo wp_json_encode( Eweb_Fitness_Settings::get_global_schedule() ); // phpcs:ignore ?>;
				const scheduleText = [scheds.schedule_1, scheds.schedule_2].filter(Boolean).join(' | ');

				win.document.write(`<!DOCTYPE html><html><head>
					<title><?php echo esc_js( __( 'FIT&FUN - Mapa de Aulas', 'eweb-fitness-scheduler' ) ); ?></title>
					<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
					<style>@page{size:A4 landscape;margin:8mm}body{font-family:sans-serif;margin:0;padding:0;background:#fff;}@media print{body{-webkit-print-color-adjust:exact;print-color-adjust:exact;overflow:hidden;}}</style>
				</head><body>
					<div style="padding:10px;height:95vh;box-sizing:border-box;display:flex;flex-direction:column;overflow:hidden;">
						<div style="text-align:center;margin-bottom:10px;border-bottom:2px solid #1a1a1a;padding-bottom:8px;flex-shrink:0;">
							<h1 style="font-family:'Bebas Neue',sans-serif;font-size:28px;margin:0;letter-spacing:3px;"><?php echo esc_js( __( 'FIT&FUN MAPA DE AULAS', 'eweb-fitness-scheduler' ) ); ?></h1>
							<div style="display:flex;justify-content:center;gap:30px;margin-top:6px;font-size:9px;">
								<div style="font-weight:600;">${scheduleText}</div>
								<div style="display:flex;gap:12px;">
									${studiosHtml}
								</div>
							</div>
						</div>
						<div style="display:flex;gap:8px;flex:1;overflow:hidden;">
							${weekdays.map(dayCol).join('')}
							${wknd}
						</div>
					</div>
				</body></html>`);
				win.document.close();
				win.onload = () => win.print();
			};
		})();
		</script>
		<?php
	}
}
