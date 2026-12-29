<?php
/**
 * Renderizado frontend, reglas de visibilidad, carga condicional de assets y triggers.
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Controla el widget flotante y los assets del frontend sin dependencias de jQuery.
 */
final class Frontend {

	/**
	 * Bandera para evitar encolar assets más de una vez.
	 */
	private static bool $assets_enqueued = false;

	/**
	 * Agentes filtrados listos para el widget en la página actual.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $widget_agents = array();

	/**
	 * Registra los hooks del frontend.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_widget_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_widget' ), 25 );
	}

	/**
	 * Encola los assets del frontend bajo demanda (llamado por widget, shortcodes, WC o bloque).
	 */
	public static function enqueue_assets(): void {
		if ( self::$assets_enqueued ) {
			return;
		}
		self::$assets_enqueued = true;

		$settings = Plugin::get_settings();

		wp_enqueue_style(
			'wcwp-frontend',
			WCWP_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			WCWP_VERSION
		);

		$css_vars = sprintf(
			':root{--wcwp-primary:%1$s;--wcwp-header-bg:%2$s;--wcwp-header-text:%3$s;--wcwp-offset-x-desktop:%4$dpx;--wcwp-offset-y-desktop:%5$dpx;--wcwp-offset-x-mobile:%6$dpx;--wcwp-offset-y-mobile:%7$dpx;--wcwp-z-index:%8$d;}',
			esc_attr( (string) $settings['primary_color'] ),
			esc_attr( (string) $settings['header_bg_color'] ),
			esc_attr( (string) $settings['header_text_color'] ),
			absint( $settings['offset_x_desktop'] ),
			absint( $settings['offset_y_desktop'] ),
			absint( $settings['offset_x_mobile'] ),
			absint( $settings['offset_y_mobile'] ),
			absint( $settings['z_index'] )
		);
		wp_add_inline_style( 'wcwp-frontend', $css_vars );

		wp_enqueue_script(
			'wcwp-frontend',
			WCWP_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			WCWP_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script(
			'wcwp-frontend',
			'wcwpConfig',
			array(
				'restUrl'         => esc_url_raw( rest_url( 'wasapchatwp/v1/track' ) ),
				'pageUrl'         => esc_url_raw( Plugin::get_current_url() ),
				'pageTitle'       => wp_specialchars_decode( wp_get_document_title(), ENT_QUOTES ),
				'showDesktop'     => ! empty( $settings['show_desktop'] ),
				'showTablet'      => ! empty( $settings['show_tablet'] ),
				'showMobile'      => ! empty( $settings['show_mobile'] ),
				'gdprEnabled'     => ! empty( $settings['gdpr_enabled'] ),
				'triggers'        => array(
					'delay'          => absint( $settings['trigger_delay'] ),
					'scroll'         => absint( $settings['trigger_scroll'] ),
					'exitIntent'     => ! empty( $settings['trigger_exit_intent'] ),
					'frequencyHours' => max( 1, absint( $settings['trigger_frequency_hours'] ) ),
				),
				'tracking'        => array(
					'ga4'       => ! empty( $settings['track_ga4'] ),
					'gtm'       => ! empty( $settings['track_gtm'] ),
					'metaPixel' => ! empty( $settings['track_meta_pixel'] ),
					'eventName' => (string) $settings['track_event_name'],
				),
				'i18n'            => array(
					/* translators: 1: Horas, 2: Minutos. */
					'availableInHm'   => __( 'Disponible en %1$d horas y %2$d minutos', 'wasapchatwp' ),
					/* translators: %d: Minutos. */
					'availableInM'    => __( 'Disponible en %d minutos', 'wasapchatwp' ),
					'availableSoon'   => __( 'Disponible en menos de 1 minuto', 'wasapchatwp' ),
					'onlineNow'       => __( 'En línea', 'wasapchatwp' ),
					'gdprRequired'    => __( 'Debes aceptar la Política de Privacidad antes de iniciar el chat.', 'wasapchatwp' ),
					'fillRequired'    => __( 'Por favor, completa los campos obligatorios.', 'wasapchatwp' ),
					'invalidEmail'    => __( 'Introduce un correo electrónico válido.', 'wasapchatwp' ),
					'sending'         => __( 'Conectando...', 'wasapchatwp' ),
					/* translators: 1: Nombre del agente, 2: Tiempo restante. */
					'offlineWait'     => __( '%1$s no está disponible en este momento. %2$s.', 'wasapchatwp' ),
					/* translators: %s: Nombre del agente. */
					'offlineGeneric'  => __( '%s no está disponible en este momento. Por favor, inténtalo más tarde.', 'wasapchatwp' ),
					'offlineTitle'    => __( 'Agente no disponible', 'wasapchatwp' ),
					'scheduleHeading' => __( 'Horario de atención', 'wasapchatwp' ),
					'closeAlert'      => __( 'Entendido', 'wasapchatwp' ),
				),
			)
		);
	}

	/**
	 * Evalúa si el widget flotante debe mostrarse en la página actual y encola assets solo entonces.
	 */
	public function maybe_enqueue_widget_assets(): void {
		if ( is_admin() ) {
			return;
		}

		if ( ! $this->should_display_widget() ) {
			return;
		}

		$this->widget_agents = $this->resolve_widget_agents();
		if ( empty( $this->widget_agents ) ) {
			return;
		}

		self::enqueue_assets();
	}

	/**
	 * Evalúa todas las reglas de targeting (activación, usuario, páginas, categorías WC, idioma).
	 */
	public function should_display_widget(): bool {
		$settings = Plugin::get_settings();

		if ( empty( $settings['widget_enabled'] ) ) {
			return false;
		}

		// Visibilidad por sesión de usuario.
		$user_vis = (string) ( $settings['user_visibility'] ?? 'all' );
		if ( 'logged_in' === $user_vis && ! is_user_logged_in() ) {
			return false;
		}
		if ( 'guests' === $user_vis && is_user_logged_in() ) {
			return false;
		}

		// Filtro por idioma (WPML / Polylang / TranslatePress).
		$target_langs = trim( (string) ( $settings['target_languages'] ?? '' ) );
		if ( '' !== $target_langs ) {
			$allowed_langs = array_filter( array_map( static fn( string $l ): string => strtolower( trim( $l ) ), explode( ',', $target_langs ) ) );
			if ( ! empty( $allowed_langs ) && ! in_array( Plugin::get_current_language(), $allowed_langs, true ) ) {
				return false;
			}
		}

		$current_id = get_queried_object_id();

		// Páginas excluidas.
		$exclude_raw = trim( (string) ( $settings['exclude_pages'] ?? '' ) );
		if ( '' !== $exclude_raw && $current_id > 0 ) {
			$exclude_ids = array_map( 'absint', explode( ',', $exclude_raw ) );
			if ( in_array( $current_id, $exclude_ids, true ) ) {
				return false;
			}
		}

		// Páginas incluidas.
		$include_raw = trim( (string) ( $settings['include_pages'] ?? '' ) );
		if ( '' !== $include_raw ) {
			$include_ids = array_filter( array_map( 'absint', explode( ',', $include_raw ) ) );
			if ( ! empty( $include_ids ) && ( $current_id <= 0 || ! in_array( $current_id, $include_ids, true ) ) ) {
				return false;
			}
		}

		// Categorías de WooCommerce.
		$target_cats = isset( $settings['wc_target_categories'] ) && is_array( $settings['wc_target_categories'] )
			? array_filter( array_map( 'absint', $settings['wc_target_categories'] ) )
			: array();

		if ( ! empty( $target_cats ) && Plugin::is_woocommerce_active() ) {
			$matched = false;
			if ( function_exists( 'is_product_category' ) && is_product_category( $target_cats ) ) {
				$matched = true;
			} elseif ( function_exists( 'is_product' ) && is_product() && $current_id > 0 && has_term( $target_cats, 'product_cat', $current_id ) ) {
				$matched = true;
			}
			if ( ! $matched ) {
				return false;
			}
		}

		return (bool) apply_filters( 'wcwp_should_display_widget', true, $settings );
	}

	/**
	 * Filtra los agentes por idioma y aplica Round-Robin si está activado.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function resolve_widget_agents(): array {
		$settings     = Plugin::get_settings();
		$agents       = Plugin::get_agents();
		$current_lang = Plugin::get_current_language();

		$filtered = array();
		foreach ( $agents as $agent ) {
			$agent_langs = trim( (string) ( $agent['languages'] ?? '' ) );
			if ( '' !== $agent_langs ) {
				$allowed = array_filter( array_map( static fn( string $l ): string => strtolower( trim( $l ) ), explode( ',', $agent_langs ) ) );
				if ( ! empty( $allowed ) && ! in_array( $current_lang, $allowed, true ) ) {
					continue;
				}
			}

			$raw_msg = '' !== trim( (string) $agent['message'] )
				? (string) $agent['message']
				: (string) $settings['default_message'];

			$agent['resolved_message'] = Plugin::replace_dynamic_vars( $raw_msg );
			$agent['wa_url']           = Plugin::build_wa_url( (string) $agent['wa_phone'], $agent['resolved_message'] );

			$prechat_enabled = ! empty( $settings['prechat_enabled'] );
			if ( 'enabled' === $agent['prechat_mode'] ) {
				$prechat_enabled = true;
			} elseif ( 'disabled' === $agent['prechat_mode'] ) {
				$prechat_enabled = false;
			}
			$agent['use_prechat'] = $prechat_enabled;

			$filtered[] = $agent;
		}

		if ( ! empty( $settings['round_robin_enabled'] ) && count( $filtered ) > 1 ) {
			$picked = Plugin::pick_round_robin_agent( $filtered );
			return $picked ? array( $picked ) : array();
		}

		// Ordena mostrando siempre primero los agentes Online (conservando el orden relativo).
		usort(
			$filtered,
			static function ( array $a, array $b ): int {
				$a_on = ! empty( $a['is_online'] ) ? 1 : 0;
				$b_on = ! empty( $b['is_online'] ) ? 1 : 0;
				return $b_on <=> $a_on;
			}
		);

		return $filtered;
	}

	/**
	 * Imprime la plantilla del widget flotante en wp_footer.
	 */
	public function render_widget(): void {
		if ( is_admin() || empty( $this->widget_agents ) ) {
			return;
		}

		$settings = Plugin::get_settings();
		$agents   = $this->widget_agents;

		$template = WCWP_PLUGIN_DIR . 'templates/widget.php';
		if ( is_readable( $template ) ) {
			include $template;
		}
	}

	/**
	 * Devuelve el SVG seguro del ícono de burbuja.
	 */
	public static function get_icon_markup( array $settings ): string {
		$icon_type = (string) ( $settings['icon_type'] ?? 'whatsapp' );

		if ( 'custom' === $icon_type && ! empty( $settings['custom_icon_url'] ) ) {
			return sprintf(
				'<img src="%s" alt="" class="wcwp-custom-icon" width="28" height="28" loading="lazy" decoding="async">',
				esc_url( (string) $settings['custom_icon_url'] )
			);
		}

		if ( 'chat' === $icon_type ) {
			return '<svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M20 2H4a2 2 0 0 0-2 2v18l4-4h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2z"/></svg>';
		}

		return '<svg viewBox="0 0 32 32" width="28" height="28" fill="currentColor" aria-hidden="true"><path d="M16 3C8.83 3 3 8.83 3 16c0 2.5.72 4.83 1.95 6.81L3 29l6.37-1.91A12.92 12.92 0 0 0 16 29c7.17 0 13-5.83 13-13S23.17 3 16 3zm6.75 18.23c-.29.82-1.69 1.57-2.34 1.66-.6.09-1.36.13-2.2-.14-.51-.16-1.16-.38-2-.74-3.51-1.52-5.8-5.05-5.98-5.28-.17-.23-1.43-1.9-1.43-3.63 0-1.72.9-2.57 1.22-2.92.32-.35.7-.44.93-.44.23 0 .47 0 .67.01.22.01.51-.08.8.61.29.7 1 2.43 1.08 2.61.09.17.15.38.03.61-.12.23-.17.38-.35.58-.17.2-.37.45-.52.61-.17.17-.36.36-.15.71.2.35.91 1.5 1.95 2.43 1.34 1.19 2.47 1.56 2.82 1.74.35.17.55.15.76-.09.2-.23.87-1.02 1.11-1.37.23-.35.47-.29.79-.17.32.12 2.04.96 2.39 1.14.35.17.58.26.67.41.08.15.08.85-.21 1.67z"/></svg>';
	}
}
