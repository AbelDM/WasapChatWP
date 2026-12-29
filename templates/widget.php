<?php
/**
 * Plantilla del widget flotante multi-agente de WasapChatWP.
 *
 * Variables disponibles desde Frontend::render_widget():
 * - array $settings Ajustes del plugin.
 * - array $agents   Lista de agentes activos y formateados.
 *
 * @package WasapChatWP
 */

defined( 'ABSPATH' ) || exit;

$position     = ( 'left' === ( $settings['position'] ?? 'right' ) ) ? 'left' : 'right';
$animation    = (string) ( $settings['animation'] ?? 'pulse' );
$gdpr_enabled = ! empty( $settings['gdpr_enabled'] );
$show_bubble  = ! empty( $settings['show_bubble_text'] ) && '' !== trim( (string) ( $settings['bubble_text'] ?? '' ) );
$inline_vars  = sprintf(
	'--wcwp-primary:%1$s;--wcwp-header-bg:%2$s;--wcwp-header-text:%3$s;--wcwp-offset-x-desktop:%4$dpx;--wcwp-offset-y-desktop:%5$dpx;--wcwp-offset-x-mobile:%6$dpx;--wcwp-offset-y-mobile:%7$dpx;--wcwp-z-index:%8$d;--wcwp-title-size:%9$dpx;--wcwp-title-weight:%10$s;--wcwp-title-color:%11$s;--wcwp-subtitle-size:%12$dpx;--wcwp-subtitle-weight:%13$s;--wcwp-subtitle-color:%14$s;--wcwp-agent-title-size:%15$dpx;--wcwp-agent-title-weight:%16$s;--wcwp-agent-title-color:%17$s;--wcwp-agent-subtitle-size:%18$dpx;--wcwp-agent-subtitle-weight:%19$s;--wcwp-agent-subtitle-color:%20$s;--wcwp-online-size:%21$dpx;--wcwp-online-weight:%22$s;--wcwp-online-color:%23$s;--wcwp-offline-size:%24$dpx;--wcwp-offline-weight:%25$s;--wcwp-offline-color:%26$s;',
	esc_attr( (string) $settings['primary_color'] ),
	esc_attr( (string) $settings['header_bg_color'] ),
	esc_attr( (string) $settings['header_text_color'] ),
	absint( $settings['offset_x_desktop'] ),
	absint( $settings['offset_y_desktop'] ),
	absint( $settings['offset_x_mobile'] ),
	absint( $settings['offset_y_mobile'] ),
	absint( $settings['z_index'] ),
	absint( $settings['header_title_size'] ),
	esc_attr( (string) $settings['header_title_weight'] ),
	esc_attr( (string) $settings['header_title_color'] ),
	absint( $settings['header_subtitle_size'] ),
	esc_attr( (string) $settings['header_subtitle_weight'] ),
	esc_attr( (string) $settings['header_subtitle_color'] ),
	absint( $settings['agent_title_size'] ),
	esc_attr( (string) $settings['agent_title_weight'] ),
	esc_attr( (string) $settings['agent_title_color'] ),
	absint( $settings['agent_subtitle_size'] ),
	esc_attr( (string) $settings['agent_subtitle_weight'] ),
	esc_attr( (string) $settings['agent_subtitle_color'] ),
	absint( $settings['agent_online_size'] ),
	esc_attr( (string) $settings['agent_online_weight'] ),
	esc_attr( (string) $settings['agent_online_color'] ),
	absint( $settings['agent_offline_size'] ),
	esc_attr( (string) $settings['agent_offline_weight'] ),
	esc_attr( (string) $settings['agent_offline_color'] )
);
?>
<div id="wcwp-widget"
     class="wcwp-widget wcwp-pos-<?php echo esc_attr( $position ); ?>"
     style="<?php echo esc_attr( $inline_vars ); ?>"
     data-wcwp-widget
     data-position="<?php echo esc_attr( $position ); ?>"
     aria-live="polite">

	<div class="wcwp-popup" id="wcwp-popup" role="dialog" aria-modal="false" aria-labelledby="wcwp-popup-title" hidden>
		<div class="wcwp-popup-header">
			<div class="wcwp-popup-heading">
				<strong id="wcwp-popup-title" class="wcwp-popup-title"><?php echo esc_html( (string) $settings['header_title'] ); ?></strong>
				<?php if ( '' !== trim( (string) $settings['header_subtitle'] ) ) : ?>
					<p class="wcwp-popup-subtitle"><?php echo esc_html( (string) $settings['header_subtitle'] ); ?></p>
				<?php endif; ?>
			</div>
			<button type="button" class="wcwp-close-btn" data-wcwp-close aria-label="<?php esc_attr_e( 'Cerrar ventana de chat', 'wasapchatwp' ); ?>">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
			</button>
		</div>

		<div class="wcwp-popup-body">
			<?php if ( $gdpr_enabled ) : ?>
				<div class="wcwp-gdpr-box">
					<label class="wcwp-gdpr-label">
						<input type="checkbox" class="wcwp-gdpr-checkbox" data-wcwp-gdpr>
						<span>
							<?php echo wp_kses_post( (string) $settings['gdpr_text'] ); ?>
							<?php if ( ! empty( $settings['gdpr_policy_url'] ) ) : ?>
								<a href="<?php echo esc_url( (string) $settings['gdpr_policy_url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Ver política', 'wasapchatwp' ); ?>
								</a>
							<?php endif; ?>
						</span>
					</label>
					<p class="wcwp-error-msg" data-wcwp-gdpr-error hidden></p>
				</div>
			<?php endif; ?>

			<div class="wcwp-agents-list" data-wcwp-agents-view>
				<?php foreach ( $agents as $agent ) : ?>
					<?php
					$initial    = mb_strtoupper( mb_substr( (string) $agent['name'], 0, 1 ) );
					$is_online  = ! empty( $agent['is_online'] );
					$next_ts    = absint( $agent['next_available_ts'] );
					$status_cls = $is_online ? 'is-online' : 'is-offline';
					?>
					<button type="button"
					        class="wcwp-agent-card <?php echo esc_attr( $status_cls ); ?>"
					        data-wcwp-agent
					        data-agent-id="<?php echo (int) $agent['id']; ?>"
					        data-agent-name="<?php echo esc_attr( (string) $agent['name'] ); ?>"
					        data-phone="<?php echo esc_attr( (string) $agent['wa_phone'] ); ?>"
					        data-message="<?php echo esc_attr( (string) $agent['resolved_message'] ); ?>"
					        data-wa-url="<?php echo esc_url( (string) $agent['wa_url'] ); ?>"
					        data-prechat="<?php echo ! empty( $agent['use_prechat'] ) ? '1' : '0'; ?>"
					        data-online="<?php echo $is_online ? '1' : '0'; ?>"
					        data-next-ts="<?php echo (int) $next_ts; ?>"
					        data-schedule="<?php echo esc_attr( (string) ( $agent['schedule_summary'] ?? '' ) ); ?>">
						<span class="wcwp-agent-avatar">
							<?php if ( ! empty( $agent['avatar_url'] ) ) : ?>
								<img src="<?php echo esc_url( (string) $agent['avatar_url'] ); ?>" alt="<?php echo esc_attr( (string) $agent['name'] ); ?>" width="44" height="44" loading="lazy" decoding="async">
							<?php else : ?>
								<span class="wcwp-agent-initial" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
							<?php endif; ?>
							<span class="wcwp-status-dot <?php echo esc_attr( $status_cls ); ?>" aria-hidden="true"></span>
						</span>
						<span class="wcwp-agent-info">
							<span class="wcwp-agent-name"><?php echo esc_html( (string) $agent['name'] ); ?></span>
							<?php if ( '' !== trim( (string) $agent['role'] ) ) : ?>
								<span class="wcwp-agent-role"><?php echo esc_html( (string) $agent['role'] ); ?></span>
							<?php endif; ?>
							<span class="wcwp-agent-status <?php echo esc_attr( $status_cls ); ?>"
							      <?php if ( ! $is_online && $next_ts > 0 ) : ?>
							          data-wcwp-countdown="<?php echo (int) $next_ts; ?>"
							      <?php endif; ?>>
								<?php echo esc_html( (string) $agent['status_label'] ); ?>
							</span>
						</span>
					</button>
				<?php endforeach; ?>
			</div>

			<form class="wcwp-prechat-form" data-wcwp-prechat-form hidden novalidate>
				<button type="button" class="wcwp-back-btn" data-wcwp-back>&larr; <?php esc_html_e( 'Volver a agentes', 'wasapchatwp' ); ?></button>
				<p class="wcwp-prechat-agent-label" data-wcwp-selected-agent></p>

				<input type="hidden" name="agent_id" value="">
				<!-- Campo honeypot invisible anti-spam -->
				<div class="wcwp-hp-field" aria-hidden="true">
					<label for="wcwp_hp_website">Website</label>
					<input type="text" id="wcwp_hp_website" name="wcwp_hp_website" tabindex="-1" autocomplete="off" value="">
				</div>

				<div class="wcwp-form-group">
					<label for="wcwp-lead-name">
						<?php esc_html_e( 'Tu nombre', 'wasapchatwp' ); ?>
						<?php if ( ! empty( $settings['prechat_require_name'] ) ) : ?><span aria-hidden="true">*</span><?php endif; ?>
					</label>
					<input type="text" id="wcwp-lead-name" name="lead_name" autocomplete="name" <?php echo ! empty( $settings['prechat_require_name'] ) ? 'required' : ''; ?>>
				</div>

				<div class="wcwp-form-group">
					<label for="wcwp-lead-email">
						<?php esc_html_e( 'Correo electrónico', 'wasapchatwp' ); ?>
						<?php if ( ! empty( $settings['prechat_require_email'] ) ) : ?><span aria-hidden="true">*</span><?php endif; ?>
					</label>
					<input type="email" id="wcwp-lead-email" name="lead_email" autocomplete="email" <?php echo ! empty( $settings['prechat_require_email'] ) ? 'required' : ''; ?>>
				</div>

				<div class="wcwp-form-group">
					<label for="wcwp-lead-message">
						<?php esc_html_e( '¿En qué podemos ayudarte?', 'wasapchatwp' ); ?>
						<?php if ( ! empty( $settings['prechat_require_message'] ) ) : ?><span aria-hidden="true">*</span><?php endif; ?>
					</label>
					<textarea id="wcwp-lead-message" name="lead_message" rows="3" <?php echo ! empty( $settings['prechat_require_message'] ) ? 'required' : ''; ?>></textarea>
				</div>

				<p class="wcwp-error-msg" data-wcwp-form-error hidden></p>

				<button type="submit" class="wcwp-submit-btn" data-wcwp-submit>
					<?php echo esc_html( (string) $settings['prechat_button_text'] ); ?>
				</button>
			</form>
		</div>
	</div>

	<div class="wcwp-trigger-row">
		<?php if ( $show_bubble ) : ?>
			<button type="button" class="wcwp-bubble-label" data-wcwp-toggle>
				<?php echo esc_html( (string) $settings['bubble_text'] ); ?>
			</button>
		<?php endif; ?>

		<button type="button"
		        class="wcwp-fab wcwp-anim-<?php echo esc_attr( $animation ); ?>"
		        data-wcwp-toggle
		        aria-expanded="false"
		        aria-controls="wcwp-popup"
		        aria-label="<?php esc_attr_e( 'Abrir chat de WhatsApp', 'wasapchatwp' ); ?>">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG/IMG escapado en Frontend::get_icon_markup().
			echo \WasapChatWP\Frontend::get_icon_markup( $settings );
			?>
		</button>
	</div>
</div>
