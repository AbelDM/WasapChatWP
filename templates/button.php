<?php
/**
 * Plantilla reutilizable para botones de WhatsApp (Shortcode, WooCommerce, Gutenberg).
 *
 * Variables disponibles desde Shortcodes::render_button():
 * - array  $agent
 * - string $style (round|square|solid|outline)
 * - string $align (left|center|right)
 * - string $text
 * - string $bg_color
 * - string $text_color
 * - bool   $show_icon
 * - bool   $show_status
 * - string $source
 * - string $wa_url
 *
 * @package WasapChatWP
 */

defined( 'ABSPATH' ) || exit;

$is_online    = ! empty( $agent['is_online'] );
$next_ts      = absint( $agent['next_available_ts'] ?? 0 );
$status_cls   = $is_online ? 'is-online' : 'is-offline';
$status_txt   = $is_online ? __( 'Online', 'wasapchatwp' ) : __( 'Offline', 'wasapchatwp' );
$is_shortcode = ( 'shortcode' === $source );
$initial      = mb_strtoupper( mb_substr( (string) ( $agent['name'] ?? 'A' ), 0, 1 ) );
$inline_css   = sprintf(
	'--wcwp-btn-bg:%1$s;--wcwp-btn-color:%2$s;',
	esc_attr( $bg_color ),
	esc_attr( $text_color )
);
?>
<div class="wcwp-btn-wrap wcwp-align-<?php echo esc_attr( $align ); ?>" style="<?php echo esc_attr( $inline_css ); ?>">
	<a href="<?php echo esc_url( $wa_url ); ?>"
	   target="_blank"
	   rel="noopener noreferrer"
	   class="wcwp-btn wcwp-btn-<?php echo esc_attr( $style ); ?> <?php echo esc_attr( $status_cls ); ?> <?php echo $is_shortcode ? 'wcwp-btn-agent-card' : ''; ?>"
	   data-wcwp-button
	   data-agent-id="<?php echo (int) $agent['id']; ?>"
	   data-agent-name="<?php echo esc_attr( (string) $agent['name'] ); ?>"
	   data-source="<?php echo esc_attr( $source ); ?>"
	   data-online="<?php echo $is_online ? '1' : '0'; ?>"
	   data-next-ts="<?php echo (int) $next_ts; ?>"
	   data-schedule="<?php echo esc_attr( (string) ( $agent['schedule_summary'] ?? '' ) ); ?>">
		<?php if ( $show_icon ) : ?>
			<span class="wcwp-btn-icon <?php echo $is_shortcode ? 'wcwp-btn-icon-lg' : ''; ?>" aria-hidden="true">
				<?php if ( $is_shortcode && ! empty( $agent['avatar_url'] ) ) : ?>
					<img src="<?php echo esc_url( (string) $agent['avatar_url'] ); ?>" alt="<?php echo esc_attr( (string) $agent['name'] ); ?>" width="54" height="54" loading="lazy" decoding="async">
				<?php elseif ( $is_shortcode ) : ?>
					<span class="wcwp-btn-avatar-initial"><?php echo esc_html( $initial ); ?></span>
				<?php else : ?>
					<svg viewBox="0 0 32 32" width="20" height="20" fill="currentColor" aria-hidden="true">
						<path d="M16 3C8.83 3 3 8.83 3 16c0 2.5.72 4.83 1.95 6.81L3 29l6.37-1.91A12.92 12.92 0 0 0 16 29c7.17 0 13-5.83 13-13S23.17 3 16 3zm6.75 18.23c-.29.82-1.69 1.57-2.34 1.66-.6.09-1.36.13-2.2-.14-.51-.16-1.16-.38-2-.74-3.51-1.52-5.8-5.05-5.98-5.28-.17-.23-1.43-1.9-1.43-3.63 0-1.72.9-2.57 1.22-2.92.32-.35.7-.44.93-.44.23 0 .47 0 .67.01.22.01.51-.08.8.61.29.7 1 2.43 1.08 2.61.09.17.15.38.03.61-.12.23-.17.38-.35.58-.17.2-.37.45-.52.61-.17.17-.36.36-.15.71.2.35.91 1.5 1.95 2.43 1.34 1.19 2.47 1.56 2.82 1.74.35.17.55.15.76-.09.2-.23.87-1.02 1.11-1.37.23-.35.47-.29.79-.17.32.12 2.04.96 2.39 1.14.35.17.58.26.67.41.08.15.08.85-.21 1.67z"/>
					</svg>
				<?php endif; ?>
				<?php if ( $is_shortcode ) : ?>
					<span class="wcwp-btn-avatar-dot <?php echo esc_attr( $status_cls ); ?>"></span>
				<?php endif; ?>
			</span>
		<?php endif; ?>
		<span class="wcwp-btn-content">
			<?php if ( $is_shortcode ) : ?>
				<span class="wcwp-btn-agent-header">
					<span class="wcwp-btn-agent-name"><?php echo esc_html( (string) $agent['name'] ); ?></span>
					<?php if ( '' !== trim( (string) ( $agent['role'] ?? '' ) ) ) : ?>
						<span class="wcwp-btn-agent-role">&bull; <?php echo esc_html( (string) $agent['role'] ); ?></span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
			<span class="wcwp-btn-label"><?php echo esc_html( $text ); ?></span>
			<?php if ( $show_status ) : ?>
				<span class="wcwp-btn-status-row">
					<span class="wcwp-btn-status-badge <?php echo esc_attr( $status_cls ); ?>">
						<span class="wcwp-btn-status-dot" aria-hidden="true"></span>
						<span><?php echo esc_html( $status_txt ); ?></span>
					</span>
					<?php if ( ! $is_online && $next_ts > 0 ) : ?>
						<span class="wcwp-btn-countdown" data-wcwp-countdown="<?php echo (int) $next_ts; ?>">
							<?php echo esc_html( (string) $agent['status_label'] ); ?>
						</span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</span>
	</a>
</div>
