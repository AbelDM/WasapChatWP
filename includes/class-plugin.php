<?php
/**
 * Orquestador principal de WasapChatWP.
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Clase singleton que inicializa todos los módulos del plugin y provee helpers compartidos.
 */
final class Plugin {

	/**
	 * Instancia única.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Módulos instanciados.
	 */
	public Agents_CPT $agents_cpt;
	public Settings $settings;
	public Analytics $analytics;
	public Frontend $frontend;
	public Shortcodes $shortcodes;
	public WooCommerce $woocommerce;
	public Gutenberg $gutenberg;
	public Updater $updater;

	/**
	 * Caché en memoria de los ajustes.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $cached_settings = null;

	/**
	 * Obtiene la instancia única del plugin.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor privado.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ), 1 );
		add_filter( 'plugin_action_links_' . WCWP_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );

		$this->agents_cpt  = new Agents_CPT();
		$this->analytics   = new Analytics();
		$this->settings    = new Settings();
		$this->frontend    = new Frontend();
		$this->shortcodes  = new Shortcodes();
		$this->woocommerce = new WooCommerce();
		$this->gutenberg   = new Gutenberg();
		$this->updater     = new Updater();
	}

	/**
	 * Carga el dominio de traducciones.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'wasapchatwp',
			false,
			dirname( WCWP_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Agrega enlace rápido de Ajustes en la lista de plugins.
	 *
	 * @param array<int, string> $links Enlaces actuales.
	 * @return array<int, string>
	 */
	public function plugin_action_links( array $links ): array {
		$settings_url = admin_url( 'admin.php?page=wasapchatwp' );
		$custom_link  = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $settings_url ),
			esc_html__( 'Ajustes', 'wasapchatwp' )
		);

		array_unshift( $links, $custom_link );
		return $links;
	}

	/**
	 * Valores por defecto seguros para la configuración del plugin.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings(): array {
		return array(
			// General.
			'widget_enabled'           => 1,
			'round_robin_enabled'      => 0,
			'default_message'          => __( 'Hola, estoy visitando {page_title} ({page_url}) y me gustaría recibir más información.', 'wasapchatwp' ),
			'delete_data_on_uninstall' => 0,

			// Diseño y Widget.
			'position'                 => 'right',
			'offset_x_desktop'         => 24,
			'offset_y_desktop'         => 24,
			'offset_x_mobile'          => 16,
			'offset_y_mobile'          => 16,
			'primary_color'            => '#25D366',
			'header_bg_color'          => '#075E54',
			'header_text_color'        => '#FFFFFF',
			'header_title'             => __( '¡Hola! ¿En qué podemos ayudarte?', 'wasapchatwp' ),
			'header_subtitle'          => __( 'Nuestro equipo suele responder en pocos minutos.', 'wasapchatwp' ),
			'header_title_size'        => 16,
			'header_title_weight'      => '700',
			'header_title_color'       => '#FFFFFF',
			'header_subtitle_size'     => 12,
			'header_subtitle_weight'   => '400',
			'header_subtitle_color'    => '#FFFFFF',
			'agent_title_size'         => 14,
			'agent_title_weight'       => '700',
			'agent_title_color'        => '#1F2937',
			'agent_subtitle_size'      => 12,
			'agent_subtitle_weight'    => '400',
			'agent_subtitle_color'     => '#6B7280',
			'agent_online_size'        => 12,
			'agent_online_weight'      => '600',
			'agent_online_color'       => '#15803D',
			'agent_offline_size'       => 12,
			'agent_offline_weight'     => '600',
			'agent_offline_color'      => '#B45309',
			'bubble_text'              => __( '¿Necesitas ayuda?', 'wasapchatwp' ),
			'show_bubble_text'         => 1,
			'animation'                => 'pulse',
			'icon_type'                => 'whatsapp',
			'custom_icon_url'          => '',
			'z_index'                  => 99999,

			// WooCommerce.
			'wc_product_enabled'       => 0,
			'wc_product_position'      => 'woocommerce_after_add_to_cart_button',
			'wc_product_button_text'   => __( 'Consultar por WhatsApp', 'wasapchatwp' ),
			'wc_product_message'       => __( 'Hola, quiero consultar sobre el producto {product_name} (SKU: {product_sku}, Precio: {product_price}). Enlace: {product_url}', 'wasapchatwp' ),
			'wc_replace_add_to_cart'   => 0,
			'wc_replace_product_ids'   => '',
			'wc_replace_category_ids'  => array(),
			'wc_cart_enabled'          => 0,
			'wc_cart_button_text'      => __( 'Finalizar o consultar carrito por WhatsApp', 'wasapchatwp' ),
			'wc_cart_message'          => __( 'Hola, tengo estos productos en mi carrito ({cart_items}) por un total de {cart_total}.', 'wasapchatwp' ),
			'wc_thankyou_enabled'      => 0,
			'wc_thankyou_button_text'  => __( 'Confirmar pedido por WhatsApp', 'wasapchatwp' ),
			'wc_thankyou_message'      => __( 'Hola, acabo de realizar el pedido #{order_id} en {site_name}.', 'wasapchatwp' ),
			'wc_agent_id'              => 0,

			// Reglas y Disparadores.
			'show_desktop'             => 1,
			'show_tablet'              => 1,
			'show_mobile'              => 1,
			'user_visibility'          => 'all',
			'include_pages'            => '',
			'exclude_pages'            => '',
			'wc_target_categories'     => array(),
			'target_languages'         => '',
			'trigger_delay'            => 0,
			'trigger_scroll'           => 0,
			'trigger_exit_intent'      => 0,
			'trigger_frequency_hours'  => 24,

			// Pre-Chat, RGPD, Tracking y Webhooks.
			'prechat_enabled'          => 0,
			'prechat_require_name'     => 1,
			'prechat_require_email'    => 0,
			'prechat_require_message'  => 1,
			'prechat_button_text'      => __( 'Iniciar conversación', 'wasapchatwp' ),
			'gdpr_enabled'             => 0,
			'gdpr_text'                => __( 'Acepto la Política de Privacidad para iniciar el chat.', 'wasapchatwp' ),
			'gdpr_policy_url'          => '',
			'track_ga4'                => 1,
			'track_gtm'                => 1,
			'track_meta_pixel'         => 0,
			'track_event_name'         => 'wasapchatwp_click',
			'webhook_enabled'          => 0,
			'webhook_url'              => '',
			'webhook_secret'           => '',
		);
	}

	/**
	 * Obtiene los ajustes combinados con los valores por defecto.
	 *
	 * @param bool $fresh Si es true, omite la caché en memoria.
	 * @return array<string, mixed>
	 */
	public static function get_settings( bool $fresh = false ): array {
		if ( ! $fresh && null !== self::$cached_settings ) {
			return self::$cached_settings;
		}

		$saved = get_option( 'wcwp_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		self::$cached_settings = wp_parse_args( $saved, self::get_default_settings() );
		return self::$cached_settings;
	}

	/**
	 * Invalida la caché en memoria de ajustes.
	 */
	public static function flush_settings_cache(): void {
		self::$cached_settings = null;
	}

	/**
	 * Sanitiza un número de teléfono dejando solo dígitos (sin +) para wa.me.
	 */
	public static function sanitize_phone_for_wa( string $country_code, string $phone ): string {
		$combined = trim( $country_code ) . trim( $phone );
		$digits   = preg_replace( '/[^0-9]/', '', $combined );
		return is_string( $digits ) ? $digits : '';
	}

	/**
	 * Sanitiza un número telefónico conservando + inicial y dígitos.
	 */
	public static function sanitize_phone_display( string $phone ): string {
		$clean = preg_replace( '/[^0-9+]/', '', $phone );
		return is_string( $clean ) ? $clean : '';
	}

	/**
	 * Construye una URL segura de WhatsApp (https://wa.me/...).
	 */
	public static function build_wa_url( string $phone_digits, string $message = '' ): string {
		$digits = preg_replace( '/[^0-9]/', '', $phone_digits );
		if ( empty( $digits ) ) {
			return '';
		}

		$url = 'https://wa.me/' . $digits;
		if ( '' !== trim( $message ) ) {
			$url .= '?text=' . rawurlencode( $message );
		}

		return $url;
	}

	/**
	 * Verifica si WooCommerce está activo.
	 */
	public static function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Detecta el idioma actual compatible con WPML, Polylang y TranslatePress.
	 */
	public static function get_current_language(): string {
		if ( defined( 'ICL_LANGUAGE_CODE' ) && is_string( ICL_LANGUAGE_CODE ) ) {
			return strtolower( sanitize_key( ICL_LANGUAGE_CODE ) );
		}

		if ( function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language( 'slug' );
			if ( is_string( $lang ) && '' !== $lang ) {
				return strtolower( sanitize_key( $lang ) );
			}
		}

		$locale = get_locale();
		$parts  = explode( '_', $locale );
		return strtolower( sanitize_key( $parts[0] ?? 'es' ) );
	}

	/**
	 * Obtiene la lista estructurada de agentes publicados.
	 *
	 * @param array<int, int> $ids Opcional: filtrar por IDs específicos.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_agents( array $ids = array() ): array {
		$args = array(
			'post_type'      => 'wcwp_agent',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			),
			'no_found_rows'  => true,
		);

		if ( ! empty( $ids ) ) {
			$args['post__in'] = array_map( 'absint', $ids );
			$args['orderby']  = 'post__in';
		}

		$posts  = get_posts( $args );
		$agents = array();

		foreach ( $posts as $post ) {
			$agent = self::format_agent( $post );
			if ( ! empty( $agent['wa_phone'] ) ) {
				$agents[] = $agent;
			}
		}

		return $agents;
	}

	/**
	 * Formatea un post de agente con sus metadatos y disponibilidad en tiempo real.
	 *
	 * @param \WP_Post $post Post del agente.
	 * @return array<string, mixed>
	 */
	public static function format_agent( \WP_Post $post ): array {
		$id            = (int) $post->ID;
		$country_code  = (string) get_post_meta( $id, '_wcwp_country_code', true );
		$phone         = (string) get_post_meta( $id, '_wcwp_phone', true );
		$role          = (string) get_post_meta( $id, '_wcwp_role', true );
		$message       = (string) get_post_meta( $id, '_wcwp_message', true );
		$status_mode   = (string) get_post_meta( $id, '_wcwp_status_mode', true );
		$avatar_id     = absint( get_post_meta( $id, '_wcwp_avatar_id', true ) );
		$prechat_mode  = (string) get_post_meta( $id, '_wcwp_prechat_mode', true );
		$in_rr         = get_post_meta( $id, '_wcwp_in_round_robin', true );
		$schedule      = get_post_meta( $id, '_wcwp_schedule', true );
		$target_langs  = (string) get_post_meta( $id, '_wcwp_languages', true );
		$btn_label     = (string) get_post_meta( $id, '_wcwp_btn_label', true );
		$btn_style     = (string) get_post_meta( $id, '_wcwp_btn_style', true );
		$btn_bg_color  = (string) get_post_meta( $id, '_wcwp_btn_bg_color', true );
		$btn_txt_color = (string) get_post_meta( $id, '_wcwp_btn_text_color', true );

		if ( '' === $btn_style ) {
			$btn_style = 'round';
		}

		if ( '' === $status_mode ) {
			$status_mode = 'always';
		}
		if ( '' === $prechat_mode ) {
			$prechat_mode = 'inherit';
		}
		if ( ! is_array( $schedule ) ) {
			$schedule = array();
		}

		$avatar_url = '';
		if ( $avatar_id > 0 ) {
			$img = wp_get_attachment_image_url( $avatar_id, 'thumbnail' );
			if ( is_string( $img ) ) {
				$avatar_url = $img;
			}
		}

		$availability = self::evaluate_agent_availability( $status_mode, $schedule );

		return array(
			'id'                => $id,
			'name'              => get_the_title( $post ),
			'role'              => $role,
			'country_code'      => $country_code,
			'phone'             => $phone,
			'wa_phone'          => self::sanitize_phone_for_wa( $country_code, $phone ),
			'message'           => $message,
			'status_mode'       => $status_mode,
			'avatar_id'         => $avatar_id,
			'avatar_url'        => $avatar_url,
			'prechat_mode'      => $prechat_mode,
			'in_round_robin'    => '' === $in_rr ? true : (bool) $in_rr,
			'schedule'          => $schedule,
			'languages'         => $target_langs,
			'is_online'         => $availability['is_online'],
			'next_available_ts' => $availability['next_available_ts'],
			'status_label'      => $availability['status_label'],
			'schedule_summary'  => 'schedule' === $status_mode ? self::format_schedule_summary( $schedule ) : '',
			'btn_label'         => $btn_label,
			'btn_style'         => $btn_style,
			'btn_bg_color'      => $btn_bg_color,
			'btn_text_color'    => $btn_txt_color,
		);
	}

	/**
	 * Evalúa si un agente está disponible en el instante actual según la zona horaria de WordPress
	 * y calcula el próximo timestamp Unix de apertura para el contador regresivo.
	 *
	 * @param string               $status_mode Modo: always, online, offline, schedule.
	 * @param array<string, mixed> $schedule    Horario semanal con turnos partidos.
	 * @return array{is_online: bool, next_available_ts: int, status_label: string}
	 */
	public static function evaluate_agent_availability( string $status_mode, array $schedule ): array {
		if ( 'always' === $status_mode || 'online' === $status_mode ) {
			return array(
				'is_online'         => true,
				'next_available_ts' => 0,
				'status_label'      => __( 'En línea', 'wasapchatwp' ),
			);
		}

		if ( 'offline' === $status_mode ) {
			return array(
				'is_online'         => false,
				'next_available_ts' => 0,
				'status_label'      => __( 'Desconectado', 'wasapchatwp' ),
			);
		}

		$tz       = wp_timezone();
		$now      = new \DateTimeImmutable( 'now', $tz );
		$day_map  = array(
			1 => 'mon',
			2 => 'tue',
			3 => 'wed',
			4 => 'thu',
			5 => 'fri',
			6 => 'sat',
			7 => 'sun',
		);
		$today_k  = $day_map[ (int) $now->format( 'N' ) ];
		$now_ts   = $now->getTimestamp();

		// Comprueba si hoy está dentro de algún turno (turno 1 o turno 2).
		if ( ! empty( $schedule[ $today_k ]['enabled'] ) ) {
			$shifts = self::extract_day_shifts( $schedule[ $today_k ] );
			foreach ( $shifts as $shift ) {
				$start = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $now->format( 'Y-m-d' ) . ' ' . $shift[0], $tz );
				$end   = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $now->format( 'Y-m-d' ) . ' ' . $shift[1], $tz );

				if ( $start && $end && $now_ts >= $start->getTimestamp() && $now_ts <= $end->getTimestamp() ) {
					return array(
						'is_online'         => true,
						'next_available_ts' => 0,
						'status_label'      => __( 'En línea', 'wasapchatwp' ),
					);
				}
			}
		}

		// Busca la próxima apertura en los siguientes 7 días.
		$next_ts = 0;
		for ( $offset = 0; $offset <= 7; $offset++ ) {
			$candidate_date = $now->modify( '+' . $offset . ' days' );
			$candidate_key  = $day_map[ (int) $candidate_date->format( 'N' ) ];

			if ( empty( $schedule[ $candidate_key ]['enabled'] ) ) {
				continue;
			}

			$shifts = self::extract_day_shifts( $schedule[ $candidate_key ] );
			foreach ( $shifts as $shift ) {
				$start = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $candidate_date->format( 'Y-m-d' ) . ' ' . $shift[0], $tz );
				if ( $start && $start->getTimestamp() > $now_ts ) {
					if ( 0 === $next_ts || $start->getTimestamp() < $next_ts ) {
						$next_ts = $start->getTimestamp();
					}
				}
			}

			if ( $next_ts > 0 ) {
				break;
			}
		}

		return array(
			'is_online'         => false,
			'next_available_ts' => $next_ts,
			'status_label'      => __( 'Fuera de horario', 'wasapchatwp' ),
		);
	}

	/**
	 * Extrae pares válidos [inicio, fin] de un día del horario.
	 *
	 * @param array<string, mixed> $day_config Configuración del día.
	 * @return array<int, array{0: string, 1: string}>
	 */
	private static function extract_day_shifts( array $day_config ): array {
		$shifts = array();
		$pairs  = array(
			array( $day_config['s1_start'] ?? '', $day_config['s1_end'] ?? '' ),
			array( $day_config['s2_start'] ?? '', $day_config['s2_end'] ?? '' ),
		);

		foreach ( $pairs as $pair ) {
			if (
				preg_match( '/^\d{2}:\d{2}$/', (string) $pair[0] ) &&
				preg_match( '/^\d{2}:\d{2}$/', (string) $pair[1] ) &&
				$pair[1] > $pair[0]
			) {
				$shifts[] = array( (string) $pair[0], (string) $pair[1] );
			}
		}

		return $shifts;
	}

	/**
	 * Genera un resumen legible del horario semanal agrupando días consecutivos con el mismo horario.
	 *
	 * @param array<string, mixed> $schedule Horario semanal.
	 */
	public static function format_schedule_summary( array $schedule ): string {
		$day_labels = array(
			'mon' => __( 'Lun', 'wasapchatwp' ),
			'tue' => __( 'Mar', 'wasapchatwp' ),
			'wed' => __( 'Mié', 'wasapchatwp' ),
			'thu' => __( 'Jue', 'wasapchatwp' ),
			'fri' => __( 'Vie', 'wasapchatwp' ),
			'sat' => __( 'Sáb', 'wasapchatwp' ),
			'sun' => __( 'Dom', 'wasapchatwp' ),
		);

		$ordered_keys = array_keys( $day_labels );
		$groups       = array();
		$prev_pos     = -2;

		foreach ( $ordered_keys as $pos => $key ) {
			if ( empty( $schedule[ $key ]['enabled'] ) ) {
				continue;
			}
			$shifts = self::extract_day_shifts( $schedule[ $key ] );
			if ( empty( $shifts ) ) {
				continue;
			}
			$hours_str = implode(
				' / ',
				array_map(
					static fn( array $s ): string => $s[0] . ' - ' . $s[1],
					$shifts
				)
			);
			$label    = $day_labels[ $key ];
			$last_idx = count( $groups ) - 1;

			if ( $last_idx >= 0 && $groups[ $last_idx ]['hours'] === $hours_str && $pos === $prev_pos + 1 ) {
				$groups[ $last_idx ]['end'] = $label;
			} else {
				$groups[] = array(
					'start' => $label,
					'end'   => $label,
					'hours' => $hours_str,
				);
			}
			$prev_pos = $pos;
		}

		$lines = array();
		foreach ( $groups as $g ) {
			$day_range = $g['start'] === $g['end'] ? $g['start'] : $g['start'] . '–' . $g['end'];
			$lines[]   = $day_range . ': ' . $g['hours'];
		}

		return implode( "\n", $lines );
	}

	/**
	 * Selecciona un agente usando rotación equitativa (Round-Robin) entre agentes disponibles.
	 *
	 * @param array<int, array<string, mixed>> $agents Lista de agentes.
	 * @return array<string, mixed>|null
	 */
	public static function pick_round_robin_agent( array $agents ): ?array {
		$eligible = array_values(
			array_filter(
				$agents,
				static function ( array $agent ): bool {
					return ! empty( $agent['is_online'] ) && ! empty( $agent['in_round_robin'] );
				}
			)
		);

		if ( empty( $eligible ) ) {
			$eligible = array_values(
				array_filter(
					$agents,
					static function ( array $agent ): bool {
						return ! empty( $agent['in_round_robin'] );
					}
				)
			);
		}

		if ( empty( $eligible ) ) {
			return $agents[0] ?? null;
		}

		$index  = absint( get_option( 'wcwp_round_robin_index', 0 ) );
		$picked = $eligible[ $index % count( $eligible ) ];

		update_option( 'wcwp_round_robin_index', ( $index + 1 ) % 100000, false );

		return $picked;
	}

	/**
	 * Reemplaza variables dinámicas en plantillas de mensaje.
	 *
	 * @param string               $template Plantilla con placeholders.
	 * @param array<string, string> $extra   Variables adicionales (ej. WooCommerce).
	 */
	public static function replace_dynamic_vars( string $template, array $extra = array() ): string {
		$page_title = wp_get_document_title();
		$page_url   = self::get_current_url();

		$vars = array_merge(
			array(
				'{site_name}'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'{page_title}'    => wp_specialchars_decode( $page_title, ENT_QUOTES ),
				'{page_url}'      => $page_url,
				'{product_name}'  => '',
				'{product_price}' => '',
				'{product_sku}'   => '',
				'{product_url}'   => '',
				'{cart_total}'    => '',
				'{cart_items}'    => '',
				'{order_id}'      => '',
			),
			$extra
		);

		return strtr( $template, $vars );
	}

	/**
	 * Obtiene la URL actual de forma segura.
	 */
	public static function get_current_url(): string {
		if ( is_singular() ) {
			$permalink = get_permalink();
			if ( is_string( $permalink ) ) {
				return $permalink;
			}
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return home_url( $request_uri );
	}
}
