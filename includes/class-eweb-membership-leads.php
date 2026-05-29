<?php
/**
 * Admin Leads Dashboard.
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

class Eweb_Membership_Leads {

	public static function register(): void {
		add_action( 'admin_menu', [ static::class, 'add_menu_page' ] );
	}

	public static function add_menu_page(): void {
		add_submenu_page(
			'eweb-fitness',
			__( 'Inscrições (Leads)', 'eweb-fitness-scheduler' ),
			__( 'Inscrições', 'eweb-fitness-scheduler' ),
			'manage_options',
			'eweb-membership-leads',
			[ static::class, 'render_page' ]
		);
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'eweb_gym_leads';

		// Export functionality
		if ( isset( $_GET['export_leads'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['export_leads'] ) ), 'eweb_export_leads' ) ) {
			self::export_csv();
			exit;
		}

		// Delete functionality
		if ( isset( $_POST['delete_lead'] ) && isset( $_POST['eweb_delete_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eweb_delete_nonce'] ) ), 'eweb_delete_lead' ) ) {
			$lead_id = intval( $_POST['delete_lead'] );
			$wpdb->delete( $table, [ 'id' => $lead_id ], [ '%d' ] );
			echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Inscrição eliminada com sucesso.', 'eweb-fitness-scheduler' ) . '</p></div>';
		}

		$leads = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT 500" );

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Inscrições de Adesão (Leads)', 'eweb-fitness-scheduler' ); ?></h1>
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=eweb-membership-leads&export_leads=1' ), 'eweb_export_leads', 'export_leads' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Exportar CSV', 'eweb-fitness-scheduler' ); ?></a>
			<hr class="wp-header-end">

			<table class="wp-list-table widefat fixed striped" style="margin-top:20px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Data', 'eweb-fitness-scheduler' ); ?></th>
						<th><?php esc_html_e( 'Nome', 'eweb-fitness-scheduler' ); ?></th>
						<th><?php esc_html_e( 'Contactos', 'eweb-fitness-scheduler' ); ?></th>
						<th><?php esc_html_e( 'Plano', 'eweb-fitness-scheduler' ); ?></th>
						<th><?php esc_html_e( 'Info Extra', 'eweb-fitness-scheduler' ); ?></th>
						<th style="width: 80px;"><?php esc_html_e( 'Ações', 'eweb-fitness-scheduler' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $leads ) ) : ?>
						<tr>
							<td colspan="6"><?php esc_html_e( 'Nenhuma inscrição encontrada.', 'eweb-fitness-scheduler' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $leads as $lead ) : ?>
							<tr>
								<td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' H:i', strtotime( $lead->created_at ) ) ); ?></td>
								<td><strong><?php echo esc_html( $lead->full_name ); ?></strong></td>
								<td>
									<a href="mailto:<?php echo esc_attr( $lead->email ); ?>"><?php echo esc_html( $lead->email ); ?></a><br>
									<?php echo esc_html( $lead->phone ); ?>
								</td>
								<td><span class="badge" style="background:#0ea5e9;color:#fff;padding:4px 8px;border-radius:4px;font-size:11px;font-weight:bold;"><?php echo esc_html( strtoupper( $lead->plan_type ) ); ?></span></td>
								<td style="font-size:12px; line-height:1.4;">
									<?php if ( $lead->nif ) echo '<strong>NIF:</strong> ' . esc_html( $lead->nif ) . '<br>'; ?>
									<?php if ( $lead->birth_date ) echo '<strong>Nasc:</strong> ' . esc_html( $lead->birth_date ) . '<br>'; ?>
									<?php if ( $lead->profession ) echo '<strong>Prof:</strong> ' . esc_html( $lead->profession ) . '<br>'; ?>
									<?php if ( $lead->extra_1 ) echo '<strong>Extra 1:</strong> ' . esc_html( $lead->extra_1 ) . '<br>'; ?>
									<?php if ( $lead->extra_2 ) echo '<strong>Extra 2:</strong> ' . esc_html( $lead->extra_2 ) . '<br>'; ?>
								</td>
								<td>
									<form method="post" onsubmit="return confirm('Tem certeza que deseja eliminar esta inscrição?');">
										<?php wp_nonce_field( 'eweb_delete_lead', 'eweb_delete_nonce' ); ?>
										<input type="hidden" name="delete_lead" value="<?php echo esc_attr( $lead->id ); ?>">
										<button type="submit" class="button button-link-delete" style="color:#b32d2e;text-decoration:none;">Eliminar</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private static function export_csv(): void {
		global $wpdb;
		$table = $wpdb->prefix . 'eweb_gym_leads';
		$leads = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC", ARRAY_A );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=leads-fitfun-' . date('Y-m-d') . '.csv' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, [ 'Data', 'Nome', 'Email', 'Telefone', 'Plano', 'Nascimento', 'NIF', 'Profissao', 'Extra 1', 'Extra 2' ] );

		foreach ( $leads as $lead ) {
			fputcsv( $output, [
				$lead['created_at'],
				$lead['full_name'],
				$lead['email'],
				$lead['phone'],
				$lead['plan_type'],
				$lead['birth_date'],
				$lead['nif'],
				$lead['profession'],
				$lead['extra_1'],
				$lead['extra_2'],
			] );
		}
		fclose( $output );
	}
}
