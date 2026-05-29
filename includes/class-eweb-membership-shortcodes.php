<?php
/**
 * Shortcodes for the Membership and Lead system.
 *
 * @package eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

class Eweb_Membership_Shortcodes {

	public static function register(): void {
		add_shortcode( 'eweb_gym_pricing', [ static::class, 'render_pricing' ] );
		// Kept for backward compatibility if they want to render the form explicitly outside the modal
		add_shortcode( 'eweb_gym_registration', [ static::class, 'render_registration' ] );
		
		add_action( 'wp_ajax_eweb_submit_lead', [ static::class, 'handle_lead_submission' ] );
		add_action( 'wp_ajax_nopriv_eweb_submit_lead', [ static::class, 'handle_lead_submission' ] );
	}

	public static function render_pricing( $atts ): string {
		$plans   = Eweb_Membership_Settings::get_pricing_plans();
		$theming = Eweb_Membership_Settings::get_theming();
		$primary = $theming['primary'];
		$secondary = $theming['secondary'];

		ob_start();
		?>
		<style>
			:root {
				--eweb-primary: <?php echo esc_attr( $primary ); ?>;
				--eweb-secondary: <?php echo esc_attr( $secondary ); ?>;
			}
			.eweb-pricing-grid {
				display: grid;
				grid-template-columns: 1fr;
				gap: 1.5rem;
				max-width: 1000px;
				margin: 0 auto;
				font-family: 'Inter', sans-serif;
			}
			@media(min-width: 768px) {
				.eweb-pricing-grid { grid-template-columns: 1fr 1fr; gap: 2rem; }
			}
			.eweb-plan {
				background: #f8fafc;
				border-radius: 1rem;
				padding: 2.5rem 2rem;
				display: flex;
				flex-direction: column;
				position: relative;
				overflow: hidden;
				transition: transform 0.3s ease, box-shadow 0.3s ease;
				box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
			}
			.eweb-plan:hover {
				transform: translateY(-8px);
				box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
			}
			.eweb-plan-highlighted {
				background: var(--eweb-secondary);
				color: #fff;
				border: 2px solid var(--eweb-primary);
			}
			.eweb-ribbon {
				position: absolute;
				top: 1.5rem;
				right: 0;
				background: var(--eweb-primary);
				color: #fff;
				font-family: 'Bebas Neue', sans-serif;
				padding: 0.25rem 1.5rem;
				font-size: 1rem;
				letter-spacing: 1.5px;
				box-shadow: 0 4px 6px rgba(0,0,0,0.1);
			}
			.eweb-plan-title {
				font-family: 'Bebas Neue', sans-serif;
				font-size: 2.8rem;
				line-height: 1.1;
				margin-bottom: 0.5rem;
				text-align: center;
				letter-spacing: 2px;
				color: #0f172a;
			}
			.eweb-plan-highlighted .eweb-plan-title { color: #fff; }
			.eweb-plan-desc {
				text-align: center;
				color: #64748b;
				font-size: 0.95rem;
				margin-bottom: 2rem;
			}
			.eweb-plan-highlighted .eweb-plan-desc { color: #94a3b8; }
			.eweb-plan-price-wrap {
				text-align: center;
				margin-bottom: 2rem;
			}
			.eweb-plan-price-line {
				width: 3rem;
				height: 4px;
				background: var(--eweb-primary);
				margin: 0 auto 1.5rem;
			}
			.eweb-plan-price {
				font-family: 'Bebas Neue', sans-serif;
				font-size: 4.5rem;
				color: var(--eweb-primary);
				line-height: 1;
			}
			.eweb-plan-btn {
				display: block;
				width: 100%;
				text-align: center;
				background: var(--eweb-primary);
				color: #fff;
				font-family: 'Bebas Neue', sans-serif;
				font-size: 1.75rem;
				padding: 1rem;
				border-radius: 0.5rem;
				text-decoration: none;
				letter-spacing: 2px;
				margin-bottom: 2.5rem;
				transition: opacity 0.3s;
				border: none;
				cursor: pointer;
			}
			.eweb-plan-btn:hover { opacity: 0.9; color: #fff; text-decoration: none; }
			.eweb-plan-features {
				list-style: none;
				padding: 0;
				margin: 0;
				flex: 1;
			}
			.eweb-plan-features li {
				display: flex;
				align-items: flex-start;
				gap: 1rem;
				margin-bottom: 1rem;
				color: #334155;
			}
			.eweb-plan-highlighted .eweb-plan-features li { color: #cbd5e1; }
			.eweb-plan-features .check { color: var(--eweb-primary); font-weight: bold; }
			
			/* Modal Styles */
			.eweb-modal-overlay {
				position: fixed;
				top: 0; left: 0; right: 0; bottom: 0;
				background: rgba(15, 23, 42, 0.8);
				backdrop-filter: blur(4px);
				z-index: 99999;
				display: none;
				align-items: center;
				justify-content: center;
				padding: 1rem;
				opacity: 0;
				transition: opacity 0.3s ease;
			}
			.eweb-modal-overlay.active {
				display: flex;
				opacity: 1;
			}
			.eweb-modal-content {
				background: #fff;
				border-radius: 1rem;
				width: 100%;
				max-width: 550px;
				max-height: 90vh;
				overflow-y: auto;
				position: relative;
				transform: translateY(20px);
				transition: transform 0.3s ease;
				box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
			}
			.eweb-modal-overlay.active .eweb-modal-content {
				transform: translateY(0);
			}
			.eweb-modal-close {
				position: absolute;
				top: 1rem;
				right: 1.5rem;
				font-size: 2rem;
				color: #64748b;
				cursor: pointer;
				background: none;
				border: none;
				padding: 0;
				line-height: 1;
			}
			.eweb-modal-close:hover { color: #0f172a; }
		</style>

		<div class="eweb-pricing-grid">
			<?php foreach ( $plans as $plan ) : 
				$is_highlighted = ! empty( $plan['ribbon'] );
				$features = array_filter( array_map( 'trim', explode( "\n", $plan['features'] ) ) );
			?>
			<div class="eweb-plan <?php echo $is_highlighted ? 'eweb-plan-highlighted' : ''; ?>">
				<?php if ( $is_highlighted ) : ?>
					<div class="eweb-ribbon"><?php echo esc_html( $plan['ribbon'] ); ?></div>
				<?php endif; ?>
				
				<div class="eweb-plan-title"><?php echo nl2br( esc_html( $plan['name'] ) ); ?></div>
				<div class="eweb-plan-desc"><?php echo esc_html( $plan['desc'] ); ?></div>
				
				<div class="eweb-plan-price-wrap">
					<div class="eweb-plan-price-line"></div>
					<?php if ( ! empty( $plan['price_old'] ) ) : ?>
						<div style="text-decoration: line-through; opacity: 0.5; font-size: 1.2rem; font-weight: normal; margin-bottom: -5px;"><?php echo esc_html( $plan['price_old'] ); ?></div>
					<?php endif; ?>
					<div class="eweb-plan-price"><?php echo esc_html( $plan['price'] ); ?></div>
					<div class="eweb-plan-desc" style="margin-bottom:0; margin-top:0.25rem;">por mês</div>
				</div>

				<button type="button" onclick="ewebOpenModal('<?php echo esc_attr( $plan['id'] ); ?>')" class="eweb-plan-btn">SELECIONAR &raquo;</button>

				<ul class="eweb-plan-features">
					<?php foreach ( $features as $feat ) : ?>
						<li><span class="check">✓</span> <span><?php echo esc_html( $feat ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php endforeach; ?>
		</div>

		<!-- Hidden Modal Form -->
		<div id="eweb-form-modal" class="eweb-modal-overlay">
			<div class="eweb-modal-content">
				<button type="button" class="eweb-modal-close" onclick="ewebCloseModal()">&times;</button>
				<?php echo self::render_registration_form(); ?>
			</div>
		</div>

		<script>
			function ewebOpenModal(planId) {
				var planSelect = document.getElementById('eweb_plan_selection');
				if (planSelect) {
					planSelect.value = planId;
				} else {
					console.warn('EWEB: Element eweb_plan_selection not found.');
				}
				
				var modal = document.getElementById('eweb-form-modal');
				if (modal) {
					modal.classList.add('active');
					document.body.style.overflow = 'hidden';
				} else {
					console.warn('EWEB: Element eweb-form-modal not found.');
				}
			}
			function ewebCloseModal() {
				var modal = document.getElementById('eweb-form-modal');
				if (modal) {
					modal.classList.remove('active');
					document.body.style.overflow = '';
				}
			}
			// Close on backdrop click
			document.getElementById('eweb-form-modal')?.addEventListener('click', function(e) {
				if(e.target === this) {
					ewebCloseModal();
				}
			});
		</script>
		<?php
		return ob_get_clean();
	}

	public static function render_registration( $atts ): string {
		return self::render_registration_form(true);
	}

	private static function render_registration_form( $standalone = false ): string {
		$form_cfg = Eweb_Membership_Settings::get_form_config();
		$theming  = Eweb_Membership_Settings::get_theming();
		$plans    = Eweb_Membership_Settings::get_pricing_plans();

		ob_start();
		?>
		<style>
			<?php if($standalone) : ?>
			:root {
				--eweb-primary: <?php echo esc_attr( $theming['primary'] ); ?>;
			}
			.eweb-form-wrap {
				box-shadow: 0 4px 6px rgba(0,0,0,0.05);
				margin: 3rem auto;
				border-radius: 1rem;
			}
			<?php endif; ?>
			.eweb-form-wrap {
				max-width: 600px;
				background: #fff;
				padding: 2.5rem 2rem;
				font-family: 'Inter', sans-serif;
			}
			.eweb-form-title {
				font-family: 'Bebas Neue', sans-serif;
				font-size: 2.5rem;
				letter-spacing: 1.5px;
				margin-bottom: 0.5rem;
				color: #0f172a;
				line-height: 1;
			}
			.eweb-form-subtitle {
				color: #64748b;
				margin-bottom: 2rem;
				font-size: 0.95rem;
			}
			.eweb-success-state {
				display: none;
				text-align: center;
				animation: fadeIn 0.4s ease-out forwards;
			}
			.eweb-success-state h3 {
				font-family: 'Bebas Neue', sans-serif;
				font-size: 2.5rem;
				color: var(--eweb-primary);
				letter-spacing: 1.5px;
				margin-bottom: 0.5rem;
				line-height: 1;
			}
			.eweb-success-state .eweb-success-desc {
				color: #64748b;
				margin-bottom: 2rem;
			}
			.eweb-success-state ul {
				text-align: left;
				background: #f1f5f9;
				padding: 1.5rem;
				border-radius: 0.75rem;
				list-style: none;
				margin-bottom: 2rem;
			}
			.eweb-success-state ul li {
				margin-bottom: 0.75rem;
				color: #334155;
				font-size: 0.95rem;
			}
			.eweb-success-state ul li strong {
				color: var(--eweb-primary);
				margin-right: 0.5rem;
			}
			.eweb-success-btn {
				display: block;
				width: 100%;
				padding: 1rem;
				background: var(--eweb-secondary);
				color: #fff;
				text-align: center;
				text-decoration: none;
				border-radius: 0.5rem;
				font-weight: 600;
				margin-bottom: 1rem;
				cursor: pointer;
				border: none;
			}
			.eweb-success-btn:hover { background: #334155; color: #fff; }
			.eweb-whatsapp-link {
				color: var(--eweb-primary);
				text-decoration: none;
				font-size: 0.9rem;
				font-weight: 500;
				display: inline-flex;
				align-items: center;
				gap: 0.5rem;
			}
			.eweb-whatsapp-link:hover { text-decoration: underline; }
			@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
			
			.eweb-form-group { margin-bottom: 1.25rem; }
			.eweb-form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #334155; font-size: 0.9rem; }
			.eweb-form-control {
				box-sizing: border-box;
				width: 100%;
				max-width: 100%;
				padding: 0.75rem 1rem;
				border: 1px solid #cbd5e1;
				border-radius: 0.5rem;
				font-family: inherit;
				background: #f8fafc;
				transition: all 0.2s;
			}
			.eweb-form-control:focus {
				outline: none;
				border-color: var(--eweb-primary);
				background: #fff;
				box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
			}
			.eweb-submit-btn {
				width: 100%;
				background: var(--eweb-primary);
				color: #fff;
				font-family: 'Bebas Neue', sans-serif;
				font-size: 1.5rem;
				padding: 1rem;
				border: none;
				border-radius: 0.5rem;
				cursor: pointer;
				letter-spacing: 1px;
				transition: opacity 0.3s, transform 0.1s;
				margin-top: 1rem;
			}
			.eweb-submit-btn:hover { opacity: 0.9; }
			.eweb-submit-btn:active { transform: scale(0.98); }
			.eweb-submit-btn:disabled { opacity: 0.7; cursor: not-allowed; }
			.eweb-msg { margin-top: 1rem; padding: 1rem; border-radius: 0.5rem; display: none; text-align: center; font-weight: 500; }
			.eweb-msg.success { background: #dcfce7; color: #166534; display: block; }
			.eweb-msg.error { background: #fee2e2; color: #991b1b; display: block; }
			.eweb-hp-wrap { display: none !important; }
		</style>

		<div class="eweb-form-wrap" id="eweb-registration-form">
			<div id="eweb-form-header">
				<h2 class="eweb-form-title">DADOS DE INSCRIÇÃO</h2>
				<p class="eweb-form-subtitle">Preenche os teus dados para completar a inscrição</p>
			</div>

			<form id="eweb-lead-form" method="post">
				<input type="hidden" name="action" value="eweb_submit_lead">
				<?php wp_nonce_field( 'eweb_submit_lead_nonce', 'eweb_nonce' ); ?>
				<!-- Time trap -->
				<input type="hidden" name="eweb_timestamp" value="<?php echo time(); ?>">

				<!-- Honeypot -->
				<div class="eweb-hp-wrap">
					<label>Leave this empty</label>
					<input type="text" name="eweb_website_url" value="" autocomplete="off" tabindex="-1">
				</div>

				<div class="eweb-form-group">
					<label>Plano Escolhido *</label>
					<select name="plan_type" id="eweb_plan_selection" class="eweb-form-control" required>
						<option value="">Selecione um plano...</option>
						<?php foreach ( $plans as $p ) : ?>
							<option value="<?php echo esc_attr( $p['id'] ); ?>"><?php echo esc_html( $p['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="eweb-form-group">
					<label><?php echo esc_html( $form_cfg['l_name'] ); ?> *</label>
					<input type="text" name="full_name" class="eweb-form-control" required>
				</div>

				<div class="eweb-form-group">
					<label><?php echo esc_html( $form_cfg['l_email'] ); ?> *</label>
					<input type="email" name="email" class="eweb-form-control" required>
				</div>

				<div class="eweb-form-group">
					<label><?php echo esc_html( $form_cfg['l_phone'] ); ?> *</label>
					<input type="tel" name="phone" class="eweb-form-control" required>
				</div>

				<?php if ( $form_cfg['f_birth_date'] !== 'off' ) : ?>
				<div class="eweb-form-group">
					<label><?php echo esc_html( $form_cfg['l_birth_date'] ); ?> <?php echo $form_cfg['f_birth_date'] === 'required' ? '*' : ''; ?></label>
					<input type="date" name="birth_date" class="eweb-form-control" <?php echo $form_cfg['f_birth_date'] === 'required' ? 'required' : ''; ?>>
				</div>
				<?php endif; ?>

				<?php if ( $form_cfg['f_nif'] !== 'off' ) : ?>
				<div class="eweb-form-group">
					<label><?php echo esc_html( $form_cfg['l_nif'] ); ?> <?php echo $form_cfg['f_nif'] === 'required' ? '*' : ''; ?></label>
					<input type="text" name="nif" class="eweb-form-control" <?php echo $form_cfg['f_nif'] === 'required' ? 'required' : ''; ?>>
				</div>
				<?php endif; ?>

				<?php if ( $form_cfg['f_profession'] !== 'off' ) : ?>
				<div class="eweb-form-group">
					<label><?php echo esc_html( $form_cfg['l_profession'] ); ?> <?php echo $form_cfg['f_profession'] === 'required' ? '*' : ''; ?></label>
					<input type="text" name="profession" class="eweb-form-control" <?php echo $form_cfg['f_profession'] === 'required' ? 'required' : ''; ?>>
				</div>
				<?php endif; ?>

				<?php if ( $form_cfg['f_extra_1_req'] !== 'off' && ! empty( $form_cfg['f_extra_1_name'] ) ) : ?>
				<div class="eweb-form-group">
					<label><?php echo esc_html( $form_cfg['f_extra_1_name'] ); ?> <?php echo $form_cfg['f_extra_1_req'] === 'required' ? '*' : ''; ?></label>
					<input type="text" name="extra_1" class="eweb-form-control" <?php echo $form_cfg['f_extra_1_req'] === 'required' ? 'required' : ''; ?>>
				</div>
				<?php endif; ?>

				<?php if ( $form_cfg['f_extra_2_req'] !== 'off' && ! empty( $form_cfg['f_extra_2_name'] ) ) : ?>
				<div class="eweb-form-group">
					<label><?php echo esc_html( $form_cfg['f_extra_2_name'] ); ?> <?php echo $form_cfg['f_extra_2_req'] === 'required' ? '*' : ''; ?></label>
					<input type="text" name="extra_2" class="eweb-form-control" <?php echo $form_cfg['f_extra_2_req'] === 'required' ? 'required' : ''; ?>>
				</div>
				<?php endif; ?>

				<div id="eweb-form-msg"></div>

				<button type="submit" class="eweb-submit-btn" id="eweb-submit-btn">INSCREVER-ME &raquo;</button>
			</form>

			<div class="eweb-success-state" id="eweb-success-state">
				<h3><?php echo esc_html( $form_cfg['success_title'] ); ?></h3>
				<p class="eweb-success-desc"><?php echo nl2br( esc_html( $form_cfg['success_desc'] ) ); ?></p>
				<ul>
					<?php
					$steps = explode( "\n", $form_cfg['success_steps'] );
					foreach ( $steps as $step ) {
						$step = trim( $step );
						if ( empty( $step ) ) { continue; }
						// Basic styling for the number if it matches "1." format
						$step = preg_replace( '/^(\d+\.)/', '<strong>$1</strong>', esc_html( $step ) );
						echo '<li>' . $step . '</li>'; // phpcs:ignore
					}
					?>
				</ul>
				<button type="button" class="eweb-success-btn" onclick="window.ewebCloseModal()"><?php echo esc_html( $form_cfg['success_btn'] ); ?></button>
				<?php if ( ! empty( $form_cfg['whatsapp_number'] ) ) : ?>
				<a href="https://wa.me/<?php echo esc_attr( preg_replace( '/[^0-9]/', '', $form_cfg['whatsapp_number'] ) ); ?>" target="_blank" rel="noopener noreferrer" class="eweb-whatsapp-link">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.888-.788-1.487-1.761-1.66-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
					<?php echo esc_html( $form_cfg['whatsapp_text'] ); ?>
				</a>
				<?php endif; ?>
			</div>
		</div>

		<script>
			// Make sure we only bind once
			if (typeof window.ewebMembershipInit === 'undefined') {
				window.ewebMembershipInit = true;

				window.ewebOpenModal = function(planId) {
					var planSelect = document.getElementById('eweb_plan_selection');
					if (planSelect) {
						planSelect.value = planId;
					}
					var modal = document.getElementById('eweb-form-modal');
					if (modal) {
						modal.classList.add('active');
						document.body.style.overflow = 'hidden';
					}
				};

				window.ewebCloseModal = function() {
					var modal = document.getElementById('eweb-form-modal');
					if (modal) {
						modal.classList.remove('active');
						document.body.style.overflow = '';
					}
				};

				document.addEventListener('DOMContentLoaded', function() {
					// Move modal to body to escape Elementor's CSS stacking context (transform/overflow issues)
					var modal = document.getElementById('eweb-form-modal');
					if (modal) {
						document.body.appendChild(modal);
						
						// Close on backdrop click
						modal.addEventListener('click', function(e) {
							if (e.target === this) {
								window.ewebCloseModal();
							}
						});
					}

					// Handle form submission via Vanilla JS Fetch
					var form = document.getElementById('eweb-lead-form');
					if (form) {
						form.addEventListener('submit', function(e) {
							e.preventDefault();
							var btn = document.getElementById('eweb-submit-btn');
							var msg = document.getElementById('eweb-form-msg');

							if (btn) {
								btn.disabled = true;
								btn.innerText = 'A ENVIAR...';
							}
							if (msg) {
								msg.className = 'eweb-msg';
								msg.style.display = 'none';
							}

							var formData = new FormData(form);

							fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
								method: 'POST',
								body: formData,
								headers: {
									'Accept': 'application/json'
								}
							})
							.then(function(response) {
								if (!response.ok) {
									throw new Error('Network response was not ok');
								}
								return response.json();
							})
							.then(function(data) {
								if (msg) {
									if (data.success) {
										// Show Success State
										form.style.display = 'none';
										var formHeader = document.getElementById('eweb-form-header');
										if (formHeader) {
											formHeader.style.display = 'none';
										}
										var successState = document.getElementById('eweb-success-state');
										if (successState) {
											successState.style.display = 'block';
										}

										// Safe Facebook Pixel Tracking
										if (typeof window.fbq === 'function') {
											window.fbq('track', 'Lead');
										}

										// Safe Google Tag Manager / DataLayer Tracking
										window.dataLayer = window.dataLayer || [];
										window.dataLayer.push({
											'event': 'gym_lead_generated',
											'plan': document.getElementById('eweb_plan_selection') ? document.getElementById('eweb_plan_selection').value : 'unknown'
										});

										form.reset();
									} else {
										msg.className = 'eweb-msg error';
										msg.innerHTML = data.data || 'Erro ao submeter.';
										msg.style.display = 'block';
									}
								}
							})
							.catch(function(error) {
								if (msg) {
									msg.className = 'eweb-msg error';
									msg.innerHTML = 'Erro no servidor.';
									msg.style.display = 'block';
								}
							})
							.finally(function() {
								if (btn) {
									btn.disabled = false;
									btn.innerText = 'INSCREVER-ME »';
								}
							});
						});
					}
				});
			}
		</script>
		<?php
		return ob_get_clean();
	}

	public static function handle_lead_submission(): void {
		check_ajax_referer( 'eweb_submit_lead_nonce', 'eweb_nonce' );

		// Honeypot check
		if ( ! empty( $_POST['eweb_website_url'] ) ) {
			wp_send_json_error( 'Spam detectado.' );
		}

		// Time trap check (min 3 seconds to fill form)
		$timestamp = (int) ( $_POST['eweb_timestamp'] ?? 0 );
		if ( time() - $timestamp < 3 ) {
			wp_send_json_error( 'Preenchimento muito rápido. Spam detectado.' );
		}

		global $wpdb;
		$leads_table = $wpdb->prefix . 'eweb_gym_leads';

		$data = [
			'full_name'  => sanitize_text_field( $_POST['full_name'] ?? '' ),
			'email'      => sanitize_email( $_POST['email'] ?? '' ),
			'phone'      => sanitize_text_field( $_POST['phone'] ?? '' ),
			'plan_type'  => sanitize_text_field( $_POST['plan_type'] ?? '' ),
			'birth_date' => sanitize_text_field( $_POST['birth_date'] ?? '' ),
			'nif'        => sanitize_text_field( $_POST['nif'] ?? '' ),
			'profession' => sanitize_text_field( $_POST['profession'] ?? '' ),
			'extra_1'    => sanitize_text_field( $_POST['extra_1'] ?? '' ),
			'extra_2'    => sanitize_text_field( $_POST['extra_2'] ?? '' ),
			'status'     => 'pending',
		];

		if ( empty( $data['full_name'] ) || empty( $data['email'] ) ) {
			wp_send_json_error( 'Nome e Email são obrigatórios.' );
		}

		// Insert into DB
		$inserted = $wpdb->insert( $leads_table, $data );

		if ( ! $inserted ) {
			wp_send_json_error( 'Erro ao gravar os dados. Tente novamente.' );
		}

		// Send Emails
		$form_cfg = Eweb_Membership_Settings::get_form_config();
		
		$vars = [
			'{name}'    => $data['full_name'],
			'{email}'   => $data['email'],
			'{phone}'   => $data['phone'],
			'{plan}'    => $data['plan_type'],
			'{details}' => '',
		];

		if ( $data['nif'] ) $vars['{details}'] .= "<strong>NIF:</strong> {$data['nif']}<br>";
		if ( $data['birth_date'] ) $vars['{details}'] .= "<strong>Data Nascimento:</strong> {$data['birth_date']}<br>";
		if ( $data['profession'] ) $vars['{details}'] .= "<strong>Profissão:</strong> {$data['profession']}<br>";
		if ( $data['extra_1'] ) $vars['{details}'] .= "<strong>{$form_cfg['f_extra_1_name']}:</strong> {$data['extra_1']}<br>";
		if ( $data['extra_2'] ) $vars['{details}'] .= "<strong>{$form_cfg['f_extra_2_name']}:</strong> {$data['extra_2']}<br>";

		$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
		$sender_email = ! empty( $form_cfg['email_sender_email'] ) ? $form_cfg['email_sender_email'] : get_option('admin_email');
		$sender_name  = ! empty( $form_cfg['email_sender_name'] ) ? $form_cfg['email_sender_name'] : 'Fit&Fun';
		$headers[]    = "From: {$sender_name} <{$sender_email}>";

		// Helper to wrap the email body in HTML styles
		$wrap_html = function( $content, $title ) use ( $sender_name ) {
			$bg = '#0ea5e9'; // Primary color
			return "
			<!DOCTYPE html>
			<html lang='pt-PT'>
			<head>
				<meta charset='UTF-8'>
				<meta name='viewport' content='width=device-width, initial-scale=1.0'>
			</head>
			<body style='margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif;'>
				<div style='max-width:600px; margin:40px auto; background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 6px rgba(0,0,0,0.05);'>
					<div style='background-color:{$bg}; padding:30px 20px; text-align:center;'>
						<h1 style='color:#ffffff; margin:0; font-size:24px; font-weight:600; text-transform:uppercase; letter-spacing:1px;'>{$title}</h1>
					</div>
					<div style='padding:40px 30px; color:#334155; font-size:16px; line-height:1.6;'>
						" . nl2br( $content ) . "
					</div>
					<div style='background-color:#f8fafc; padding:20px; text-align:center; color:#94a3b8; font-size:13px; border-top:1px solid #e2e8f0;'>
						Este é um e-mail automático gerado por <strong>{$sender_name}</strong>.<br>
						Por favor, não responda diretamente a este e-mail a menos que solicitado.
					</div>
				</div>
			</body>
			</html>";
		};

		// 1. Admin Email
		$admin_to = $form_cfg['email_to'];
		if ( is_email( $admin_to ) && ! empty( $form_cfg['email_admin_subject'] ) ) {
			$subject = str_replace( array_keys( $vars ), array_values( $vars ), $form_cfg['email_admin_subject'] );
			$raw_body = str_replace( array_keys( $vars ), array_values( $vars ), $form_cfg['email_admin_body'] );
			wp_mail( $admin_to, $subject, $wrap_html( $raw_body, 'Nova Inscrição Recebida' ), $headers );
		}

		// 2. User Email
		if ( is_email( $data['email'] ) && ! empty( $form_cfg['email_user_subject'] ) ) {
			$subject = str_replace( array_keys( $vars ), array_values( $vars ), $form_cfg['email_user_subject'] );
			$raw_body = str_replace( array_keys( $vars ), array_values( $vars ), $form_cfg['email_user_body'] );
			wp_mail( $data['email'], $subject, $wrap_html( $raw_body, 'Detalhes da Inscrição' ), $headers );
		}

		wp_send_json_success( 'Submetido' );
	}
}
