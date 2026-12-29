<?php
/**
 * Plantilla reutilizable para botones de WhatsApp (Shortcode, WooCommerce, Gutenberg).
 *
 * Variables disponibles desde Shortcodes::render_button():
 * - array  $agent
 * - string $style (solid|outline)
 * - string $align (left|center|right)
 * - string $text
 * - bool   $show_icon
 * - string $source
 * - string $wa_url
 *
 * @package WasapChatWP
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wcwp-btn-wrap wcwp-align-<?php echo esc_attr( $align ); ?>">
	<a href="<?php echo esc_url( $wa_url ); ?>"
	   target="_blank"
	   rel="noopener noreferrer"
	   class="wcwp-btn wcwp-btn-<?php echo esc_attr( $style ); ?>"
	   data-wcwp-button
	   data-agent-id="<?php echo (int) $agent['id']; ?>"
	   data-agent-name="<?php echo esc_attr( (string) $agent['name'] ); ?>"
	   data-source="<?php echo esc_attr( $source ); ?>">
		<?php if ( $show_icon ) : ?>
			<svg viewBox="0 0 32 32" width="18" height="18" fill="currentColor" aria-hidden="true">
				<path d="M16 3C8.83 3 3 8.83 3 16c0 2.5.72 4.83 1.95 6.81L3 29l6.37-1.91A12.92 12.92 0 0 0 16 29c7.17 0 13-5.83 13-13S23.17 3 16 3zm6.75 18.23c-.29.82-1.69 1.57-2.34 1.66-.6.09-1.36.13-2.2-.14-.51-.16-1.16-.38-2-.74-3.51-1.52-5.8-5.05-5.98-5.28-.17-.23-1.43-1.9-1.43-3.63 0-1.72.9-2.57 1.22-2.92.32-.35.7-.44.93-.44.23 0 .47 0 .67.01.22.01.51-.08.8.61.29.7 1 2.43 1.08 2.61.09.17.15.38.03.61-.12.23-.17.38-.35.58-.17.2-.37.45-.52.61-.17.17-.36.36-.15.71.2.35.91 1.5 1.95 2.43 1.34 1.19 2.47 1.56 2.82 1.74.35.17.55.15.76-.09.2-.23.87-1.02 1.11-1.37.23-.35.47-.29.79-.17.32.12 2.04.96 2.39 1.14.35.17.58.26.67.41.08.15.08.85-.21 1.67z"/>
			</svg>
		<?php endif; ?>
		<span><?php echo esc_html( $text ); ?></span>
	</a>
</div>
