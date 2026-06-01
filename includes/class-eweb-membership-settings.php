<?php
/**
 * Settings Panel for Memberships, Form Config, and Global Theming.
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

class Eweb_Membership_Settings {

	const OPTION_THEMING = 'eweb_gym_theming';
	const OPTION_FORM    = 'eweb_gym_form_config';
	const OPTION_PLANS   = 'eweb_gym_pricing_plans';

	public static function register(): void {
		add_action( 'admin_menu', [ static::class, 'add_settings_page' ], 40 );
		add_action( 'admin_init', [ static::class, 'handle_save_settings' ] );
		add_action( 'admin_enqueue_scripts', [ static::class, 'enqueue_assets' ] );
	}

	public static function add_settings_page(): void {
		add_submenu_page(
			'eweb-fitness',
			__( 'Configurações de Adesão', 'eweb-fitness-scheduler' ),
			__( 'Adesão (Planos)', 'eweb-fitness-scheduler' ),
			'manage_options',
			'eweb-membership-settings',
			[ static::class, 'render_page' ]
		);
	}

	public static function enqueue_assets( string $hook ): void {
		if ( strpos( $hook, 'eweb-membership-settings' ) === false ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_script( 'postbox' );
	}

	public static function get_theming(): array {
		$val = get_option( self::OPTION_THEMING );
		if ( ! is_array( $val ) ) {
			return [
				'primary'   => '#8acb1a',
				'secondary' => '#223939',
			];
		}
		return $val;
	}

	public static function get_form_config(): array {
		$val = get_option( self::OPTION_FORM );
		if ( ! is_array( $val ) ) {
			return [
				'email_to'       => get_option( 'admin_email' ),
				'l_name'         => 'Nome Completo',
				'l_email'        => 'Email',
				'l_phone'        => 'Telefone',
				'f_birth_date'   => 'required',
				'l_birth_date'   => 'Data de Nascimento',
				'f_nif'          => 'optional',
				'l_nif'          => 'NIF',
				'f_profession'   => 'off',
				'l_profession'   => 'Profissão',
				'f_extra_1_name' => '',
				'f_extra_1_req'  => 'off',
				'f_extra_2_name' => '',
				'f_extra_2_req'  => 'off',
				'success_title'  => 'INSCRIÇÃO SUBMETIDA!',
				'success_desc'   => 'A tua inscrição foi recebida com sucesso. A nossa equipa entrará em contacto contigo brevemente.',
				'success_steps'  => "1. A nossa equipa vai-te contactar para agendar a visita.\n2. Finaliza a inscrição no ginásio.\n3. Começa a treinar!",
				'success_btn'    => 'VOLTAR AO HORÁRIO',
				'whatsapp_number'=> '351912335133',
				'whatsapp_text'  => 'Precisas de ajuda? Fala connosco no WhatsApp',
				'email_sender_name'   => 'Fit&Fun',
				'email_sender_email'  => get_option('admin_email'),
				'email_admin_subject' => 'Nova Inscrição Fit&Fun - {name}',
				'email_admin_body'    => "Recebeste uma nova inscrição através do site:\n\nNome: {name}\nEmail: {email}\nTelefone: {phone}\nPlano: {plan}\n\n{details}",
				'email_user_subject'  => 'Inscrição Fit&Fun Recebida!',
				'email_user_body'     => "Olá {name}!\n\nA tua inscrição para o plano {plan} foi recebida com sucesso. A nossa equipa entrará em contacto muito brevemente.\n\nObrigado!",
			];
		}
		// Fallbacks for newly added label keys
		return array_merge([
			'l_name'         => 'Nome Completo',
			'l_email'        => 'Email',
			'l_phone'        => 'Telefone',
			'l_birth_date'   => 'Data de Nascimento',
			'l_nif'          => 'NIF',
			'l_profession'   => 'Profissão',
			'success_title'  => 'INSCRIÇÃO SUBMETIDA!',
			'success_desc'   => 'A tua inscrição foi recebida com sucesso. A nossa equipa entrará em contacto contigo brevemente.',
			'success_steps'  => "1. A nossa equipa vai-te contactar para agendar a visita.\n2. Finaliza a inscrição no ginásio.\n3. Começa a treinar!",
			'success_btn'    => 'VOLTAR AO HORÁRIO',
			'whatsapp_number'=> '351912335133',
			'whatsapp_text'  => 'Precisas de ajuda? Fala connosco no WhatsApp',
			'email_sender_name'   => 'Fit&Fun',
			'email_sender_email'  => get_option('admin_email'),
			'email_admin_subject' => 'Nova Inscrição Fit&Fun - {name}',
			'email_admin_body'    => "Recebeste uma nova inscrição através do site:\n\nNome: {name}\nEmail: {email}\nTelefone: {phone}\nPlano: {plan}\n\n{details}",
			'email_user_subject'  => 'Inscrição Fit&Fun Recebida!',
			'email_user_body'     => "Olá {name}!\n\nA tua inscrição para o plano {plan} foi recebida com sucesso. A nossa equipa entrará em contacto muito brevemente.\n\nObrigado!",
		], $val);
	}

	public static function get_pricing_plans(): array {
		$val = get_option( self::OPTION_PLANS );
		if ( ! is_array( $val ) ) {
			return [
				[
					'id'       => 'base',
					'name'     => 'PLANO BASE',
					'desc'     => 'Para começar com rotina (2x por semana)',
					'price'    => '29,90€',
					'price_old'=> '',
					'features' => "Rotina simples para ganhar consistência\nAcesso à sala de cardio e musculação\nAulas de grupo incluídas\nPiscina incluída\nAvaliação física inicial + plano de treino\nSem fidelização",
					'ribbon'   => '',
				],
				[
					'id'       => 'livre',
					'name'     => 'PLANO LIVRE TRÂNSITO',
					'desc'     => 'Para treinar sem limites, quando quiseres',
					'price'    => '39,90€',
					'price_old'=> '49,90€',
					'features' => "Treina quando quiseres (acesso livre)\nAcesso à sala de cardio e musculação\nTodas as aulas de grupo incluídas\nPiscina incluída\nAvaliação física inicial + plano de treino\nSem fidelização",
					'ribbon'   => 'MAIS PROCURADO',
				],
			];
		}
		return $val;
	}

	public static function handle_save_settings(): void {
		if ( isset( $_POST['eweb_membership_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eweb_membership_nonce'] ) ), 'save_eweb_membership' ) ) {
			
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			// 1. Theming
			$theming = [
				'primary'   => sanitize_hex_color( $_POST['eweb_theming']['primary'] ?? '#0ea5e9' ),
				'secondary' => sanitize_hex_color( $_POST['eweb_theming']['secondary'] ?? '#0f172a' ),
			];
			update_option( self::OPTION_THEMING, $theming );

			// 2. Form Config
			$form_post = wp_unslash( $_POST['eweb_form'] ?? [] );
			$form_cfg = [
				'email_to'       => implode( ',', array_filter( array_map( 'trim', explode( ',', sanitize_text_field( $form_post['email_to'] ?? '' ) ) ), 'is_email' ) ),
				'l_name'         => sanitize_text_field( $form_post['l_name'] ?? 'Nome Completo' ),
				'l_email'        => sanitize_text_field( $form_post['l_email'] ?? 'Email' ),
				'l_phone'        => sanitize_text_field( $form_post['l_phone'] ?? 'Telefone' ),
				
				'f_birth_date'   => sanitize_text_field( $form_post['f_birth_date'] ?? 'required' ),
				'l_birth_date'   => sanitize_text_field( $form_post['l_birth_date'] ?? 'Data de Nascimento' ),
				
				'f_nif'          => sanitize_text_field( $form_post['f_nif'] ?? 'optional' ),
				'l_nif'          => sanitize_text_field( $form_post['l_nif'] ?? 'NIF' ),
				
				'f_profession'   => sanitize_text_field( $form_post['f_profession'] ?? 'off' ),
				'l_profession'   => sanitize_text_field( $form_post['l_profession'] ?? 'Profissão' ),
				
				'f_extra_1_name' => sanitize_text_field( $form_post['f_extra_1_name'] ?? '' ),
				'f_extra_1_req'  => sanitize_text_field( $form_post['f_extra_1_req'] ?? 'off' ),
				
				'f_extra_2_name' => sanitize_text_field( $form_post['f_extra_2_name'] ?? '' ),
				'f_extra_2_req'  => sanitize_text_field( $form_post['f_extra_2_req'] ?? 'off' ),

				'success_title'  => sanitize_text_field( $form_post['success_title'] ?? 'INSCRIÇÃO SUBMETIDA!' ),
				'success_desc'   => sanitize_textarea_field( $form_post['success_desc'] ?? 'A tua inscrição foi recebida com sucesso. A nossa equipa entrará em contacto contigo brevemente.' ),
				'success_steps'  => sanitize_textarea_field( $form_post['success_steps'] ?? "1. A nossa equipa vai-te contactar para agendar a visita.\n2. Finaliza a inscrição no ginásio.\n3. Começa a treinar!" ),
				'success_btn'    => sanitize_text_field( $form_post['success_btn'] ?? 'VOLTAR AO HORÁRIO' ),
				'whatsapp_number'=> sanitize_text_field( $form_post['whatsapp_number'] ?? '351912335133' ),
				'whatsapp_text'  => sanitize_text_field( $form_post['whatsapp_text'] ?? 'Precisas de ajuda? Fala connosco no WhatsApp' ),

				'email_sender_name'   => sanitize_text_field( $form_post['email_sender_name'] ?? 'Fit&Fun' ),
				'email_sender_email'  => sanitize_email( $form_post['email_sender_email'] ?? get_option('admin_email') ),
				'email_admin_subject' => sanitize_text_field( $form_post['email_admin_subject'] ?? 'Nova Inscrição Fit&Fun - {name}' ),
				'email_admin_body'    => sanitize_textarea_field( $form_post['email_admin_body'] ?? "Recebeste uma nova inscrição através do site:\n\nNome: {name}\nEmail: {email}\nTelefone: {phone}\nPlano: {plan}\n\n{details}" ),
				'email_user_subject'  => sanitize_text_field( $form_post['email_user_subject'] ?? 'Inscrição Fit&Fun Recebida!' ),
				'email_user_body'     => sanitize_textarea_field( $form_post['email_user_body'] ?? "Olá {name}!\n\nA tua inscrição para o plano {plan} foi recebida com sucesso. A nossa equipa entrará em contacto muito brevemente.\n\nObrigado!" ),
			];
			update_option( self::OPTION_FORM, $form_cfg );

			// 3. Plans
			$plans_raw = wp_unslash( $_POST['eweb_plans'] ?? [] );
			$plans_clean = [];
			foreach ( $plans_raw as $p ) {
				if ( empty( $p['name'] ) ) continue;
				$plans_clean[] = [
					'id'       => sanitize_title( $p['name'] ),
					'name'     => sanitize_text_field( $p['name'] ),
					'desc'     => sanitize_text_field( $p['desc'] ),
					'price'    => sanitize_text_field( $p['price'] ),
					'price_old'=> sanitize_text_field( $p['price_old'] ?? '' ),
					'features' => sanitize_textarea_field( $p['features'] ),
					'ribbon'   => sanitize_text_field( $p['ribbon'] ),
				];
			}
			update_option( self::OPTION_PLANS, $plans_clean );

			echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Configurações de Adesão guardadas.', 'eweb-fitness-scheduler' ) . '</p></div>';
		}
	}

	public static function render_page(): void {
		$theming = self::get_theming();
		$form    = self::get_form_config();
		$plans   = self::get_pricing_plans();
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
			.eweb-plan-box { background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; border-left: 4px solid #0ea5e9 !important; margin-bottom: 20px !important; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
			.eweb-plan-box label { font-size: 13px; color: #475569; display: block; margin-bottom: 5px; }
			.eweb-section-title { font-size: 18px; font-weight: 600; color: #0f172a; margin-top: 30px; margin-bottom: 10px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; }
		</style>
		<div class="wrap eweb-admin-wrap">
			<h1><?php esc_html_e( 'Adesão & Leads', 'eweb-fitness-scheduler' ); ?></h1>
			
			<form method="post" action="">
				<?php wp_nonce_field( 'save_eweb_membership', 'eweb_membership_nonce' ); ?>
				
				<div id="poststuff">
					<div id="post-body" class="metabox-holder columns-1">
						<div id="post-body-content">
							
							<!-- THEMING -->
							<div class="postbox">
								<h2 class="hndle"><span><?php esc_html_e( '1. Cores Globais (Theming)', 'eweb-fitness-scheduler' ); ?></span></h2>
								<div class="inside">
									<p class="description">Define as cores principais que serão usadas nos botões e destaques dos planos.</p>
									<table class="form-table">
										<tr>
											<th scope="row"><label><?php esc_html_e( 'Cor Primária', 'eweb-fitness-scheduler' ); ?></label></th>
											<td><input type="text" name="eweb_theming[primary]" value="<?php echo esc_attr( $theming['primary'] ); ?>" class="eweb-color-picker" /></td>
										</tr>
										<tr>
											<th scope="row"><label><?php esc_html_e( 'Cor Secundária (Fundo Escuro)', 'eweb-fitness-scheduler' ); ?></label></th>
											<td><input type="text" name="eweb_theming[secondary]" value="<?php echo esc_attr( $theming['secondary'] ); ?>" class="eweb-color-picker" /></td>
										</tr>
									</table>
								</div>
							</div>

							<!-- FORM CONFIG -->
							<div class="postbox">
								<h2 class="hndle"><span><?php esc_html_e( '2. Formulário de Inscrição (Popup)', 'eweb-fitness-scheduler' ); ?></span></h2>
								<div class="inside">
									<p class="description">Configura para onde vão os emails e quais campos aparecem no popup de inscrição.</p>
									<table class="form-table">
										<tr>
											<th scope="row"><label><?php esc_html_e( 'Email Destinatário', 'eweb-fitness-scheduler' ); ?></label></th>
											<td>
												<input type="text" name="eweb_form[email_to]" value="<?php echo esc_attr( $form['email_to'] ); ?>" class="regular-text" />
												<p class="description"><?php esc_html_e( 'Separe múltiplos emails com vírgulas.', 'eweb-fitness-scheduler' ); ?></p>
											</td>
										</tr>
										<tr>
											<td colspan="2"><hr><strong>Campos Base (Sempre Obrigatórios)</strong></td>
										</tr>
										<tr>
											<th scope="row"><label>Rótulo: Nome</label></th>
											<td><input type="text" name="eweb_form[l_name]" value="<?php echo esc_attr( $form['l_name'] ); ?>" class="regular-text" /></td>
										</tr>
										<tr>
											<th scope="row"><label>Rótulo: Email</label></th>
											<td><input type="text" name="eweb_form[l_email]" value="<?php echo esc_attr( $form['l_email'] ); ?>" class="regular-text" /></td>
										</tr>
										<tr>
											<th scope="row"><label>Rótulo: Telefone</label></th>
											<td><input type="text" name="eweb_form[l_phone]" value="<?php echo esc_attr( $form['l_phone'] ); ?>" class="regular-text" /></td>
										</tr>
										
										<tr>
											<td colspan="2"><hr><strong>Campos Opcionais</strong></td>
										</tr>
										<!-- Birth Date -->
										<tr>
											<th scope="row"><label>Data de Nascimento</label></th>
											<td>
												<input type="text" name="eweb_form[l_birth_date]" value="<?php echo esc_attr( $form['l_birth_date'] ); ?>" placeholder="Rótulo" />
												<select name="eweb_form[f_birth_date]">
													<option value="required" <?php selected( $form['f_birth_date'], 'required' ); ?>>Obrigatório</option>
													<option value="optional" <?php selected( $form['f_birth_date'], 'optional' ); ?>>Opcional</option>
													<option value="off" <?php selected( $form['f_birth_date'], 'off' ); ?>>Desativado</option>
												</select>
											</td>
										</tr>
										<!-- NIF -->
										<tr>
											<th scope="row"><label>NIF</label></th>
											<td>
												<input type="text" name="eweb_form[l_nif]" value="<?php echo esc_attr( $form['l_nif'] ); ?>" placeholder="Rótulo" />
												<select name="eweb_form[f_nif]">
													<option value="required" <?php selected( $form['f_nif'], 'required' ); ?>>Obrigatório</option>
													<option value="optional" <?php selected( $form['f_nif'], 'optional' ); ?>>Opcional</option>
													<option value="off" <?php selected( $form['f_nif'], 'off' ); ?>>Desativado</option>
												</select>
											</td>
										</tr>
										<!-- Profession -->
										<tr>
											<th scope="row"><label>Profissão</label></th>
											<td>
												<input type="text" name="eweb_form[l_profession]" value="<?php echo esc_attr( $form['l_profession'] ); ?>" placeholder="Rótulo" />
												<select name="eweb_form[f_profession]">
													<option value="required" <?php selected( $form['f_profession'], 'required' ); ?>>Obrigatório</option>
													<option value="optional" <?php selected( $form['f_profession'], 'optional' ); ?>>Opcional</option>
													<option value="off" <?php selected( $form['f_profession'], 'off' ); ?>>Desativado</option>
												</select>
											</td>
										</tr>
										
										<tr>
											<td colspan="2"><hr><strong>Campos Extras (Livres)</strong></td>
										</tr>
										<tr>
											<th scope="row"><label>Campo Extra 1</label></th>
											<td>
												<input type="text" name="eweb_form[f_extra_1_name]" placeholder="Nome do Campo (ex: Tamanho T-Shirt)" value="<?php echo esc_attr( $form['f_extra_1_name'] ); ?>" class="regular-text" />
												<select name="eweb_form[f_extra_1_req]">
													<option value="off" <?php selected( $form['f_extra_1_req'], 'off' ); ?>>Desativado</option>
													<option value="optional" <?php selected( $form['f_extra_1_req'], 'optional' ); ?>>Opcional</option>
													<option value="required" <?php selected( $form['f_extra_1_req'], 'required' ); ?>>Obrigatório</option>
												</select>
											</td>
										</tr>
										<tr>
											<th scope="row"><label>Campo Extra 2</label></th>
											<td>
												<input type="text" name="eweb_form[f_extra_2_name]" placeholder="Nome do Campo (ex: Como nos conheceu?)" value="<?php echo esc_attr( $form['f_extra_2_name'] ); ?>" class="regular-text" />
												<select name="eweb_form[f_extra_2_req]">
													<option value="off" <?php selected( $form['f_extra_2_req'], 'off' ); ?>>Desativado</option>
													<option value="optional" <?php selected( $form['f_extra_2_req'], 'optional' ); ?>>Opcional</option>
													<option value="required" <?php selected( $form['f_extra_2_req'], 'required' ); ?>>Obrigatório</option>
												</select>
											</td>
										</tr>
									</table>

									<h3 style="margin-top: 30px;">Mensagem de Sucesso</h3>
									<p class="description">Esta é a mensagem e os passos que o utilizador verá após enviar a inscrição.</p>
									<table class="form-table" role="presentation">
										<tr>
											<th scope="row"><label>Título Principal</label></th>
											<td><input type="text" name="eweb_form[success_title]" value="<?php echo esc_attr( $form['success_title'] ); ?>" class="regular-text" /></td>
										</tr>
										<tr>
											<th scope="row"><label>Subtítulo / Descrição</label></th>
											<td><textarea name="eweb_form[success_desc]" rows="2" class="large-text"><?php echo esc_textarea( $form['success_desc'] ); ?></textarea></td>
										</tr>
										<tr>
											<th scope="row"><label>Próximos Passos</label><br><small>Uma linha por passo.</small></th>
											<td><textarea name="eweb_form[success_steps]" rows="4" class="large-text"><?php echo esc_textarea( $form['success_steps'] ); ?></textarea></td>
										</tr>
										<tr>
											<th scope="row"><label>Botão "Voltar"</label></th>
											<td><input type="text" name="eweb_form[success_btn]" value="<?php echo esc_attr( $form['success_btn'] ); ?>" class="regular-text" /></td>
										</tr>
									</table>

									<h3 style="margin-top: 30px;">Atendimento (WhatsApp)</h3>
									<table class="form-table" role="presentation">
										<tr>
											<th scope="row"><label>Número de WhatsApp</label></th>
											<td>
												<input type="text" name="eweb_form[whatsapp_number]" placeholder="Ex: 351912335133" value="<?php echo esc_attr( $form['whatsapp_number'] ); ?>" class="regular-text" />
												<p class="description">Deve conter o indicativo do país sem o sinal de +.</p>
											</td>
										</tr>
										<tr>
											<th scope="row"><label>Texto de Ajuda</label></th>
											<td><input type="text" name="eweb_form[whatsapp_text]" value="<?php echo esc_attr( $form['whatsapp_text'] ); ?>" class="regular-text" /></td>
										</tr>
									</table>
								</div>
							</div>

							<!-- EMAILS -->
							<div class="postbox">
								<h2 class="hndle"><span><?php esc_html_e( '2.5 Configurações de E-mail', 'eweb-fitness-scheduler' ); ?></span></h2>
								<div class="inside">
									<p class="description">Configure os e-mails automáticos enviados após a inscrição. Pode usar as variáveis dinâmicas: <code>{name}</code>, <code>{email}</code>, <code>{phone}</code>, <code>{plan}</code>, <code>{details}</code>.</p>
									
									<table class="form-table" role="presentation">
										<tr>
											<th scope="row"><label>Remetente (Nome)</label></th>
											<td><input type="text" name="eweb_form[email_sender_name]" value="<?php echo esc_attr( $form['email_sender_name'] ); ?>" class="regular-text" /></td>
										</tr>
										<tr>
											<th scope="row"><label>Remetente (Email)</label></th>
											<td><input type="email" name="eweb_form[email_sender_email]" value="<?php echo esc_attr( $form['email_sender_email'] ); ?>" class="regular-text" /></td>
										</tr>
									</table>

									<h3 style="margin-top: 30px;">Notificação do Administrador</h3>
									<p class="description">Email que o ginásio recebe.</p>
									<table class="form-table" role="presentation">
										<tr>
											<th scope="row"><label>Asunto</label></th>
											<td><input type="text" name="eweb_form[email_admin_subject]" value="<?php echo esc_attr( $form['email_admin_subject'] ); ?>" class="large-text" /></td>
										</tr>
										<tr>
											<th scope="row"><label>Mensagem</label></th>
											<td><textarea name="eweb_form[email_admin_body]" rows="5" class="large-text"><?php echo esc_textarea( $form['email_admin_body'] ); ?></textarea></td>
										</tr>
									</table>

									<h3 style="margin-top: 30px;">Notificação do Cliente (Auto-resposta)</h3>
									<p class="description">Email que o cliente recebe como confirmação. Deixe o assunto em branco para não enviar.</p>
									<table class="form-table" role="presentation">
										<tr>
											<th scope="row"><label>Asunto</label></th>
											<td><input type="text" name="eweb_form[email_user_subject]" value="<?php echo esc_attr( $form['email_user_subject'] ); ?>" class="large-text" /></td>
										</tr>
										<tr>
											<th scope="row"><label>Mensagem</label></th>
											<td><textarea name="eweb_form[email_user_body]" rows="5" class="large-text"><?php echo esc_textarea( $form['email_user_body'] ); ?></textarea></td>
										</tr>
									</table>
								</div>
							</div>

							<!-- PLANS -->
							<div class="postbox">
								<h2 class="hndle"><span><?php esc_html_e( '3. Planos de Preços', 'eweb-fitness-scheduler' ); ?></span></h2>
								<div class="inside">
									<p class="description">Estes planos aparecem no shortcode <code>[eweb_gym_pricing]</code>. Deixe o Nome em branco para remover um plano.</p>
									<div id="eweb-plans-wrapper">
										<?php foreach ( $plans as $i => $p ) : ?>
										<div class="eweb-plan-box" style="background:#fff; padding:15px; border:1px solid #ccd0d4; margin-bottom:15px; border-left:4px solid #0ea5e9;">
											<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px;">
												<div>
													<label><strong>Nome do Plano</strong></label>
													<input type="text" name="eweb_plans[<?php echo $i; ?>][name]" value="<?php echo esc_attr( $p['name'] ); ?>" class="widefat" />
												</div>
												<div>
													<label><strong>Subtítulo/Descrição</strong></label>
													<input type="text" name="eweb_plans[<?php echo $i; ?>][desc]" value="<?php echo esc_attr( $p['desc'] ); ?>" class="widefat" />
												</div>
												<div>
													<label><strong>Preço Final</strong></label>
													<input type="text" name="eweb_plans[<?php echo $i; ?>][price]" value="<?php echo esc_attr( $p['price'] ); ?>" class="widefat" />
												</div>
												<div>
													<label><strong>Preço Antigo (Riscado)</strong></label>
													<input type="text" name="eweb_plans[<?php echo $i; ?>][price_old]" value="<?php echo esc_attr( $p['price_old'] ?? '' ); ?>" placeholder="Ex: 49,90€" class="widefat" />
												</div>
												<div>
													<label><strong>Etiqueta (Ribbon)</strong></label>
													<input type="text" name="eweb_plans[<?php echo $i; ?>][ribbon]" value="<?php echo esc_attr( $p['ribbon'] ); ?>" placeholder="Ex: MAIS PROCURADO" class="widefat" />
												</div>
											</div>
											<div style="margin-top:10px;">
												<label><strong>Benefícios (um por linha)</strong></label>
												<textarea name="eweb_plans[<?php echo $i; ?>][features]" rows="4" class="widefat"><?php echo esc_textarea( $p['features'] ); ?></textarea>
											</div>
										</div>
										<?php endforeach; ?>
										
										<!-- Add new plan -->
										<?php $i = 999; ?>
										<div class="eweb-plan-box" style="background:#f9f9f9; padding:15px; border:1px dashed #ccd0d4; margin-bottom:15px;">
											<p><em>Adicionar Novo Plano:</em></p>
											<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px;">
												<div><input type="text" name="eweb_plans[<?php echo $i; ?>][name]" placeholder="Nome do Plano" class="widefat" /></div>
												<div><input type="text" name="eweb_plans[<?php echo $i; ?>][desc]" placeholder="Subtítulo" class="widefat" /></div>
												<div><input type="text" name="eweb_plans[<?php echo $i; ?>][price]" placeholder="Preço" class="widefat" /></div>
												<div><input type="text" name="eweb_plans[<?php echo $i; ?>][ribbon]" placeholder="Ribbon" class="widefat" /></div>
											</div>
											<div style="margin-top:10px;">
												<textarea name="eweb_plans[<?php echo $i; ?>][features]" rows="3" class="widefat" placeholder="Benefícios..."></textarea>
											</div>
										</div>
									</div>
								</div>
							</div>

						</div>
					</div>
				</div>

				<p class="submit">
					<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Guardar Alterações', 'eweb-fitness-scheduler' ); ?></button>
				</p>
			</form>
		</div>
		<script>
			jQuery(document).ready(function($){
				if($('.eweb-color-picker').length){
					$('.eweb-color-picker').wpColorPicker();
				}
			});
		</script>
		<?php
	}
}
