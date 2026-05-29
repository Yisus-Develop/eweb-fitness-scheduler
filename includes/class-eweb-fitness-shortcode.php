<?php
/**
 * Registers the [fitness_horario] shortcode and enqueues frontend assets.
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Eweb_Fitness_Shortcode
 *
 * Usage: [fitness_horario]
 */
class Eweb_Fitness_Shortcode {

	/**
	 * Hooks the shortcode registration to init.
	 */
	public static function register(): void {
		add_shortcode( 'fitness_horario', array( static::class, 'render' ) );
	}

	/**
	 * Renders the shortcode output and enqueues assets on demand.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public static function render( $atts ): string {
		self::enqueue_assets();

		// Pass the REST API base URL to the React app via a JS global.
		$api_url = esc_url( rest_url( 'eweb-fitness/v1' ) );
		$nonce   = wp_create_nonce( 'wp_rest' );

		$inline = sprintf(
			'window.EWEB_FITNESS = { apiUrl: %s, nonce: %s };',
			wp_json_encode( $api_url ),
			wp_json_encode( $nonce )
		);

		wp_add_inline_script( 'eweb-fitness-app', $inline, 'before' );

		return '<div id="eweb-fitness-root"></div>';
	}

	/**
	 * Enqueues the compiled React assets.
	 */
	private static function enqueue_assets(): void {
		$version = EWEB_FITNESS_VERSION;

		wp_enqueue_style(
			'eweb-fitness-styles',
			EWEB_FITNESS_URL . 'assets/css/index.css',
			array(),
			$version
		);

		wp_enqueue_script(
			'eweb-fitness-app',
			EWEB_FITNESS_URL . 'assets/js/index.js',
			array(),
			$version,
			true
		);
	}
}
