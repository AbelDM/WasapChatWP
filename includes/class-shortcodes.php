<?php
/**
 * Shortcodes y helpers de renderizado de botones/listas de agentes.
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Registra los shortcodes [wcwp_button] y [wcwp_agents].
 */
final class Shortcodes {

	/**
	 * Registra los shortcodes al instanciar.
	 */
	public function __construct() {
		add_shortcode( 'wcwp_button', array( $this, 'shortcode_button' ) );
		add_shortcode( 'wcwp_agents', array( $this, 'shortcode_agents' ) );
	}

	/**
	 * Shortcode [wcwp_button id="123" style="round|square|solid|outline" text="" align="left|center|right" bg="" color="" message="" show_icon="1" show_status="1"].
	 *
	 * @param array<string, mixed>|string $atts Atributos del shortcode.
	 */
	public function shortcode_button( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'          => 0,
				'style'       => '',
				'text'        => '',
				'align'       => 'left',
				'bg'          => '',
				'color'       => '',
				'message'     => '',
				'show_icon'   => '1',
				'show_status' => '1',
			),
			is_array( $atts ) ? $atts : array(),
			'wcwp_button'
		);

		$agent_id = absint( $atts['id'] );
		$agent    = null;

		if ( $agent_id > 0 ) {
			$found = Plugin::get_agents( array( $agent_id ) );
			$agent = $found[0] ?? null;
		} else {
			$all   = Plugin::get_agents();
			$agent = $all[0] ?? null;
		}

		if ( ! $agent ) {
			return '';
		}

		$settings = Plugin::get_settings();
		$raw_msg  = '' !== trim( (string) $atts['message'] )
			? (string) $atts['message']
			: ( '' !== trim( (string) $agent['message'] ) ? (string) $agent['message'] : (string) $settings['default_message'] );

		// Aplica Button Style configurado en el agente si el shortcode no lo sobrescribe.
		$btn_text  = '' !== trim( (string) $atts['text'] )
			? (string) $atts['text']
			: ( '' !== trim( (string) ( $agent['btn_label'] ?? '' ) ) ? (string) $agent['btn_label'] : __( 'Chatear ahora', 'wasapchatwp' ) );
		$btn_style = '' !== trim( (string) $atts['style'] )
			? (string) $atts['style']
			: ( '' !== trim( (string) ( $agent['btn_style'] ?? '' ) ) ? (string) $agent['btn_style'] : 'round' );
		$btn_bg    = '' !== trim( (string) $atts['bg'] )
			? (string) $atts['bg']
			: (string) ( $agent['btn_bg_color'] ?? '' );
		$btn_color = '' !== trim( (string) $atts['color'] )
			? (string) $atts['color']
			: (string) ( $agent['btn_text_color'] ?? '' );

		return self::render_button(
			array(
				'agent'       => $agent,
				'text'        => $btn_text,
				'style'       => $btn_style,
				'align'       => (string) $atts['align'],
				'bg_color'    => $btn_bg,
				'text_color'  => $btn_color,
				'message'     => Plugin::replace_dynamic_vars( $raw_msg ),
				'show_icon'   => '0' !== (string) $atts['show_icon'],
				'show_status' => '0' !== (string) $atts['show_status'],
				'source'      => 'shortcode',
			)
		);
	}

	/**
	 * Shortcode [wcwp_agents ids="12,15" columns="2" title="Habla con nuestro equipo"].
	 *
	 * @param array<string, mixed>|string $atts Atributos del shortcode.
	 */
	public function shortcode_agents( $atts ): string {
		$atts = shortcode_atts(
			array(
				'ids'     => '',
				'columns' => '2',
				'title'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			'wcwp_agents'
		);

		$ids    = '' !== trim( (string) $atts['ids'] ) ? array_filter( array_map( 'absint', explode( ',', (string) $atts['ids'] ) ) ) : array();
		$agents = Plugin::get_agents( $ids );

		if ( empty( $agents ) ) {
			return '';
		}

		// Ordena mostrando siempre primero los agentes Online.
		usort(
			$agents,
			static function ( array $a, array $b ): int {
				return ( ! empty( $b['is_online'] ) ? 1 : 0 ) <=> ( ! empty( $a['is_online'] ) ? 1 : 0 );
			}
		);

		Frontend::enqueue_assets();

		$cols     = max( 1, min( 3, absint( $atts['columns'] ) ) );
		$settings = Plugin::get_settings();

		ob_start();
		if ( '' !== trim( (string) $atts['title'] ) ) {
			echo '<h3 class="wcwp-agents-heading">' . esc_html( (string) $atts['title'] ) . '</h3>';
		}
		echo '<div class="wcwp-agents-grid wcwp-agents-grid-' . (int) $cols . '">';
		foreach ( $agents as $agent ) {
			$raw_msg   = '' !== trim( (string) $agent['message'] ) ? (string) $agent['message'] : (string) $settings['default_message'];
			$wa_url    = Plugin::build_wa_url( (string) $agent['wa_phone'], Plugin::replace_dynamic_vars( $raw_msg ) );
			$initial   = mb_strtoupper( mb_substr( (string) $agent['name'], 0, 1 ) );
			$is_online = ! empty( $agent['is_online'] );
			$next_ts   = absint( $agent['next_available_ts'] ?? 0 );
			$cls       = $is_online ? 'is-online' : 'is-offline';
			?>
			<a href="<?php echo esc_url( $wa_url ); ?>"
			   target="_blank"
			   rel="noopener noreferrer"
			   class="wcwp-agent-card <?php echo esc_attr( $cls ); ?>"
			   data-wcwp-button
			   data-agent-id="<?php echo (int) $agent['id']; ?>"
			   data-agent-name="<?php echo esc_attr( (string) $agent['name'] ); ?>"
			   data-source="shortcode_list"
			   data-online="<?php echo $is_online ? '1' : '0'; ?>"
			   data-next-ts="<?php echo (int) $next_ts; ?>"
			   data-schedule="<?php echo esc_attr( (string) ( $agent['schedule_summary'] ?? '' ) ); ?>">
				<span class="wcwp-agent-avatar">
					<?php if ( ! empty( $agent['avatar_url'] ) ) : ?>
						<img src="<?php echo esc_url( (string) $agent['avatar_url'] ); ?>" alt="<?php echo esc_attr( (string) $agent['name'] ); ?>" width="44" height="44" loading="lazy" decoding="async">
					<?php else : ?>
						<span class="wcwp-agent-initial" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
					<?php endif; ?>
					<span class="wcwp-status-dot <?php echo esc_attr( $cls ); ?>" aria-hidden="true"></span>
				</span>
				<span class="wcwp-agent-info">
					<span class="wcwp-agent-name"><?php echo esc_html( (string) $agent['name'] ); ?></span>
					<?php if ( '' !== trim( (string) $agent['role'] ) ) : ?>
						<span class="wcwp-agent-role"><?php echo esc_html( (string) $agent['role'] ); ?></span>
					<?php endif; ?>
					<span class="wcwp-agent-status <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( (string) $agent['status_label'] ); ?></span>
				</span>
			</a>
			<?php
		}
		echo '</div>';

		return (string) ob_get_clean();
	}

	/**
	 * Renderiza un botón individual usando templates/button.php y encola assets bajo demanda.
	 *
	 * @param array<string, mixed> $args Parámetros del botón.
	 */
	public static function render_button( array $args ): string {
		$agent = isset( $args['agent'] ) && is_array( $args['agent'] ) ? $args['agent'] : null;
		if ( ! $agent || empty( $agent['wa_phone'] ) ) {
			return '';
		}

		Frontend::enqueue_assets();

		$allowed_styles = array( 'round', 'square', 'solid', 'outline' );
		$style          = in_array( (string) ( $args['style'] ?? 'round' ), $allowed_styles, true ) ? (string) $args['style'] : 'round';
		$align          = in_array( (string) ( $args['align'] ?? 'left' ), array( 'left', 'center', 'right' ), true ) ? (string) $args['align'] : 'left';
		$text           = '' !== trim( (string) ( $args['text'] ?? '' ) ) ? (string) $args['text'] : __( 'Chatear ahora', 'wasapchatwp' );
		$message        = (string) ( $args['message'] ?? '' );
		$show_icon      = ! isset( $args['show_icon'] ) || (bool) $args['show_icon'];
		$show_status    = ! empty( $args['show_status'] );
		$source         = sanitize_key( (string) ( $args['source'] ?? 'button' ) );
		$settings       = Plugin::get_settings();
		$bg_raw         = sanitize_hex_color( (string) ( $args['bg_color'] ?? '' ) );
		$text_raw       = sanitize_hex_color( (string) ( $args['text_color'] ?? '' ) );
		$bg_color       = is_string( $bg_raw ) && '' !== $bg_raw ? $bg_raw : (string) $settings['primary_color'];
		$text_color     = is_string( $text_raw ) && '' !== $text_raw ? $text_raw : '#FFFFFF';
		$wa_url         = Plugin::build_wa_url( (string) $agent['wa_phone'], $message );

		if ( '' === $wa_url ) {
			return '';
		}

		$template = WCWP_PLUGIN_DIR . 'templates/button.php';
		if ( ! is_readable( $template ) ) {
			return '';
		}

		ob_start();
		include $template;
		return (string) ob_get_clean();
	}
}
