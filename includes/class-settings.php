<?php
/**
 * Panel de administración moderno con pestañas, vista previa en vivo,
 * importación/exportación JSON segura y sección de soporte.
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Gestiona las opciones y pantallas de administración de WasapChatWP.
 */
final class Settings {

	/**
	 * Pestañas disponibles en el panel principal.
	 *
	 * @var array<string, string>
	 */
	private array $tabs = array();

	/**
	 * Registra los hooks de administración.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_wcwp_export_json', array( $this, 'handle_export_json' ) );
		add_action( 'admin_post_wcwp_import_json', array( $this, 'handle_import_json' ) );
		add_action( 'wp_ajax_wcwp_test_webhook', array( $this, 'handle_test_webhook' ) );
	}

	/**
	 * Inicializa etiquetas traducibles de pestañas.
	 *
	 * @return array<string, string>
	 */
	private function get_tabs(): array {
		if ( empty( $this->tabs ) ) {
			$this->tabs = array(
				'general'      => __( 'General', 'wasapchatwp' ),
				'agents'       => __( 'Agentes', 'wasapchatwp' ),
				'design'       => __( 'Diseño y Widget', 'wasapchatwp' ),
				'woocommerce'  => __( 'WooCommerce', 'wasapchatwp' ),
				'targeting'    => __( 'Reglas y Disparadores', 'wasapchatwp' ),
				'analytics'    => __( 'Analítica / Leads', 'wasapchatwp' ),
				'integrations' => __( 'Integraciones y RGPD', 'wasapchatwp' ),
				'import'       => __( 'Importar / Exportar', 'wasapchatwp' ),
				'support'      => __( 'Soporte / Info', 'wasapchatwp' ),
			);
		}

		return $this->tabs;
	}

	/**
	 * Registra el menú principal y submenús de WasapChatWP.
	 */
	public function register_menus(): void {
		$menu_svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="black"><path d="M12 2a10 10 0 0 0-8.66 15l-1.3 4.76 4.88-1.28A10 10 0 1 0 12 2zm5.19 14.12c-.22.62-1.28 1.18-1.78 1.25-.46.07-1.04.1-1.68-.11-.39-.13-.89-.3-1.54-.58-2.7-1.17-4.46-3.9-4.6-4.08-.13-.18-1.1-1.46-1.1-2.79 0-1.33.7-1.98.94-2.25.25-.27.54-.34.72-.34h.52c.17 0 .39-.06.61.47.23.54.77 1.87.84 2.01.07.14.11.3.02.48-.09.18-.14.29-.27.45-.13.15-.28.34-.4.46-.13.13-.27.28-.12.55.16.27.7 1.15 1.5 1.87 1.03.92 1.9 1.21 2.17 1.34.27.13.43.11.58-.07.16-.18.67-.78.85-1.05.18-.27.36-.22.61-.13.25.09 1.57.74 1.84.88.27.13.45.2.52.31.06.12.06.66-.16 1.28z"/></svg>';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		$menu_icon = 'data:image/svg+xml;base64,' . base64_encode( $menu_svg );

		add_menu_page(
			__( 'WasapChatWP', 'wasapchatwp' ),
			__( 'WasapChatWP', 'wasapchatwp' ),
			'manage_options',
			'wasapchatwp',
			array( $this, 'render_page' ),
			$menu_icon,
			58
		);

		add_submenu_page(
			'wasapchatwp',
			__( 'Ajustes de WasapChatWP', 'wasapchatwp' ),
			__( 'Ajustes', 'wasapchatwp' ),
			'manage_options',
			'wasapchatwp',
			array( $this, 'render_page' )
		);

		add_submenu_page(
			'wasapchatwp',
			__( 'Analítica y Leads', 'wasapchatwp' ),
			__( 'Analítica / Leads', 'wasapchatwp' ),
			'manage_options',
			'wasapchatwp-analytics',
			array( $this, 'render_analytics_redirect' )
		);
	}

	/**
	 * Muestra directamente la pestaña de analítica cuando se accede desde el submenú.
	 */
	public function render_analytics_redirect(): void {
		$_GET['tab'] = 'analytics';
		$this->render_page();
	}

	/**
	 * Registra el grupo de opciones con sanitización centralizada.
	 */
	public function register_settings(): void {
		register_setting(
			'wcwp_settings_group',
			'wcwp_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => Plugin::get_default_settings(),
			)
		);
	}

	/**
	 * Carga estilos y scripts de administración únicamente en las páginas del plugin.
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'toplevel_page_wasapchatwp', 'wasapchatwp_page_wasapchatwp-analytics' ), true ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wcwp-admin', WCWP_PLUGIN_URL . 'assets/css/admin.css', array(), WCWP_VERSION );
		wp_enqueue_script( 'wcwp-admin', WCWP_PLUGIN_URL . 'assets/js/admin.js', array(), WCWP_VERSION, true );

		wp_localize_script(
			'wcwp-admin',
			'wcwpAdmin',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'webhookNonce' => wp_create_nonce( 'wcwp_test_webhook' ),
				'i18n'         => array(
					'testing'      => __( 'Enviando prueba...', 'wasapchatwp' ),
					'selectImage'  => __( 'Seleccionar imagen', 'wasapchatwp' ),
					'useImage'     => __( 'Usar esta imagen', 'wasapchatwp' ),
					'webhookError' => __( 'No se pudo contactar al webhook.', 'wasapchatwp' ),
				),
			)
		);
	}

	/**
	 * Sanitiza todos los campos preservando las opciones de otras pestañas no enviadas.
	 *
	 * @param mixed $input Datos enviados por el formulario.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return Plugin::get_settings();
		}

		$existing = Plugin::get_settings( true );
		$defaults = Plugin::get_default_settings();
		$raw      = is_array( $input ) ? $input : array();
		$section  = isset( $raw['_section'] ) ? sanitize_key( (string) $raw['_section'] ) : 'all';

		$output = $existing;

		if ( 'all' === $section || 'general' === $section ) {
			$output['widget_enabled']           = ! empty( $raw['widget_enabled'] ) ? 1 : 0;
			$output['round_robin_enabled']      = ! empty( $raw['round_robin_enabled'] ) ? 1 : 0;
			$output['default_message']          = isset( $raw['default_message'] ) ? sanitize_textarea_field( (string) $raw['default_message'] ) : $defaults['default_message'];
			$output['delete_data_on_uninstall'] = ! empty( $raw['delete_data_on_uninstall'] ) ? 1 : 0;
		}

		if ( 'all' === $section || 'design' === $section ) {
			$position = isset( $raw['position'] ) ? sanitize_key( (string) $raw['position'] ) : 'right';
			$output['position']          = in_array( $position, array( 'left', 'right' ), true ) ? $position : 'right';
			$output['offset_x_desktop']  = isset( $raw['offset_x_desktop'] ) ? min( 200, absint( $raw['offset_x_desktop'] ) ) : 24;
			$output['offset_y_desktop']  = isset( $raw['offset_y_desktop'] ) ? min( 200, absint( $raw['offset_y_desktop'] ) ) : 24;
			$output['offset_x_mobile']   = isset( $raw['offset_x_mobile'] ) ? min( 120, absint( $raw['offset_x_mobile'] ) ) : 16;
			$output['offset_y_mobile']   = isset( $raw['offset_y_mobile'] ) ? min( 120, absint( $raw['offset_y_mobile'] ) ) : 16;
			$output['primary_color']          = $this->sanitize_hex( (string) ( $raw['primary_color'] ?? '' ), $defaults['primary_color'] );
			$output['header_bg_color']        = $this->sanitize_hex( (string) ( $raw['header_bg_color'] ?? '' ), $defaults['header_bg_color'] );
			$output['header_text_color']      = $this->sanitize_hex( (string) ( $raw['header_text_color'] ?? '' ), $defaults['header_text_color'] );
			$output['header_title']           = isset( $raw['header_title'] ) ? sanitize_text_field( (string) $raw['header_title'] ) : $defaults['header_title'];
			$output['header_subtitle']        = isset( $raw['header_subtitle'] ) ? sanitize_text_field( (string) $raw['header_subtitle'] ) : $defaults['header_subtitle'];
			$output['header_title_size']      = isset( $raw['header_title_size'] ) ? max( 11, min( 32, absint( $raw['header_title_size'] ) ) ) : 16;
			$output['header_title_weight']    = $this->sanitize_font_weight( (string) ( $raw['header_title_weight'] ?? '' ), '700' );
			$output['header_title_color']     = $this->sanitize_hex( (string) ( $raw['header_title_color'] ?? '' ), $output['header_text_color'] );
			$output['header_subtitle_size']   = isset( $raw['header_subtitle_size'] ) ? max( 10, min( 24, absint( $raw['header_subtitle_size'] ) ) ) : 12;
			$output['header_subtitle_weight'] = $this->sanitize_font_weight( (string) ( $raw['header_subtitle_weight'] ?? '' ), '400' );
			$output['header_subtitle_color']  = $this->sanitize_hex( (string) ( $raw['header_subtitle_color'] ?? '' ), $output['header_text_color'] );
			$output['agent_title_size']       = isset( $raw['agent_title_size'] ) ? max( 11, min( 26, absint( $raw['agent_title_size'] ) ) ) : 14;
			$output['agent_title_weight']     = $this->sanitize_font_weight( (string) ( $raw['agent_title_weight'] ?? '' ), '700' );
			$output['agent_title_color']      = $this->sanitize_hex( (string) ( $raw['agent_title_color'] ?? '' ), '#1F2937' );
			$output['agent_subtitle_size']    = isset( $raw['agent_subtitle_size'] ) ? max( 10, min( 22, absint( $raw['agent_subtitle_size'] ) ) ) : 12;
			$output['agent_subtitle_weight']  = $this->sanitize_font_weight( (string) ( $raw['agent_subtitle_weight'] ?? '' ), '400' );
			$output['agent_subtitle_color']   = $this->sanitize_hex( (string) ( $raw['agent_subtitle_color'] ?? '' ), '#6B7280' );
			$output['agent_online_size']      = isset( $raw['agent_online_size'] ) ? max( 10, min( 20, absint( $raw['agent_online_size'] ) ) ) : 12;
			$output['agent_online_weight']    = $this->sanitize_font_weight( (string) ( $raw['agent_online_weight'] ?? '' ), '600' );
			$output['agent_online_color']     = $this->sanitize_hex( (string) ( $raw['agent_online_color'] ?? '' ), '#15803D' );
			$output['agent_offline_size']     = isset( $raw['agent_offline_size'] ) ? max( 10, min( 20, absint( $raw['agent_offline_size'] ) ) ) : 12;
			$output['agent_offline_weight']   = $this->sanitize_font_weight( (string) ( $raw['agent_offline_weight'] ?? '' ), '600' );
			$output['agent_offline_color']    = $this->sanitize_hex( (string) ( $raw['agent_offline_color'] ?? '' ), '#B45309' );
			$output['bubble_text']       = isset( $raw['bubble_text'] ) ? sanitize_text_field( (string) $raw['bubble_text'] ) : $defaults['bubble_text'];
			$output['show_bubble_text']  = ! empty( $raw['show_bubble_text'] ) ? 1 : 0;

			$anim = isset( $raw['animation'] ) ? sanitize_key( (string) $raw['animation'] ) : 'pulse';
			$output['animation'] = in_array( $anim, array( 'none', 'pulse', 'bounce' ), true ) ? $anim : 'pulse';

			$icon_type = isset( $raw['icon_type'] ) ? sanitize_key( (string) $raw['icon_type'] ) : 'whatsapp';
			$output['icon_type']       = in_array( $icon_type, array( 'whatsapp', 'chat', 'custom' ), true ) ? $icon_type : 'whatsapp';
			$output['custom_icon_url'] = isset( $raw['custom_icon_url'] ) ? esc_url_raw( (string) $raw['custom_icon_url'] ) : '';
			$output['z_index']         = isset( $raw['z_index'] ) ? max( 10, min( 2147483647, absint( $raw['z_index'] ) ) ) : 99999;
		}

		if ( 'all' === $section || 'woocommerce' === $section ) {
			$allowed_hooks = array(
				'woocommerce_after_add_to_cart_button',
				'woocommerce_before_add_to_cart_button',
				'woocommerce_single_product_summary',
				'woocommerce_product_meta_end',
			);
			$hook_pos = isset( $raw['wc_product_position'] ) ? sanitize_key( (string) $raw['wc_product_position'] ) : 'woocommerce_after_add_to_cart_button';

			$output['wc_product_enabled']      = ! empty( $raw['wc_product_enabled'] ) ? 1 : 0;
			$output['wc_product_position']     = in_array( $hook_pos, $allowed_hooks, true ) ? $hook_pos : 'woocommerce_after_add_to_cart_button';
			$output['wc_product_button_text']  = isset( $raw['wc_product_button_text'] ) ? sanitize_text_field( (string) $raw['wc_product_button_text'] ) : $defaults['wc_product_button_text'];
			$output['wc_product_message']      = isset( $raw['wc_product_message'] ) ? sanitize_textarea_field( (string) $raw['wc_product_message'] ) : $defaults['wc_product_message'];
			$output['wc_replace_add_to_cart']  = ! empty( $raw['wc_replace_add_to_cart'] ) ? 1 : 0;
			$output['wc_replace_product_ids']  = $this->sanitize_id_csv( (string) ( $raw['wc_replace_product_ids'] ?? '' ) );
			$output['wc_replace_category_ids'] = isset( $raw['wc_replace_category_ids'] ) && is_array( $raw['wc_replace_category_ids'] )
				? array_values( array_unique( array_filter( array_map( 'absint', $raw['wc_replace_category_ids'] ) ) ) )
				: array();
			$output['wc_cart_enabled']         = ! empty( $raw['wc_cart_enabled'] ) ? 1 : 0;
			$output['wc_cart_button_text']     = isset( $raw['wc_cart_button_text'] ) ? sanitize_text_field( (string) $raw['wc_cart_button_text'] ) : $defaults['wc_cart_button_text'];
			$output['wc_cart_message']         = isset( $raw['wc_cart_message'] ) ? sanitize_textarea_field( (string) $raw['wc_cart_message'] ) : $defaults['wc_cart_message'];
			$output['wc_thankyou_enabled']     = ! empty( $raw['wc_thankyou_enabled'] ) ? 1 : 0;
			$output['wc_thankyou_button_text'] = isset( $raw['wc_thankyou_button_text'] ) ? sanitize_text_field( (string) $raw['wc_thankyou_button_text'] ) : $defaults['wc_thankyou_button_text'];
			$output['wc_thankyou_message']     = isset( $raw['wc_thankyou_message'] ) ? sanitize_textarea_field( (string) $raw['wc_thankyou_message'] ) : $defaults['wc_thankyou_message'];
			$output['wc_agent_id']             = isset( $raw['wc_agent_id'] ) ? absint( $raw['wc_agent_id'] ) : 0;
		}

		if ( 'all' === $section || 'targeting' === $section ) {
			$vis = isset( $raw['user_visibility'] ) ? sanitize_key( (string) $raw['user_visibility'] ) : 'all';

			$output['show_desktop']            = ! empty( $raw['show_desktop'] ) ? 1 : 0;
			$output['show_tablet']             = ! empty( $raw['show_tablet'] ) ? 1 : 0;
			$output['show_mobile']             = ! empty( $raw['show_mobile'] ) ? 1 : 0;
			$output['user_visibility']         = in_array( $vis, array( 'all', 'logged_in', 'guests' ), true ) ? $vis : 'all';
			$output['include_pages']           = $this->sanitize_id_csv( (string) ( $raw['include_pages'] ?? '' ) );
			$output['exclude_pages']           = $this->sanitize_id_csv( (string) ( $raw['exclude_pages'] ?? '' ) );
			$output['wc_target_categories']    = isset( $raw['wc_target_categories'] ) && is_array( $raw['wc_target_categories'] )
				? array_values( array_unique( array_filter( array_map( 'absint', $raw['wc_target_categories'] ) ) ) )
				: array();
			$output['target_languages']        = isset( $raw['target_languages'] ) ? sanitize_text_field( (string) $raw['target_languages'] ) : '';
			$output['trigger_delay']           = isset( $raw['trigger_delay'] ) ? min( 300, absint( $raw['trigger_delay'] ) ) : 0;
			$output['trigger_scroll']          = isset( $raw['trigger_scroll'] ) ? min( 100, absint( $raw['trigger_scroll'] ) ) : 0;
			$output['trigger_exit_intent']     = ! empty( $raw['trigger_exit_intent'] ) ? 1 : 0;
			$output['trigger_frequency_hours'] = isset( $raw['trigger_frequency_hours'] ) ? max( 1, min( 720, absint( $raw['trigger_frequency_hours'] ) ) ) : 24;
		}

		if ( 'all' === $section || 'integrations' === $section ) {
			$output['prechat_enabled']         = ! empty( $raw['prechat_enabled'] ) ? 1 : 0;
			$output['prechat_require_name']    = ! empty( $raw['prechat_require_name'] ) ? 1 : 0;
			$output['prechat_require_email']   = ! empty( $raw['prechat_require_email'] ) ? 1 : 0;
			$output['prechat_require_message'] = ! empty( $raw['prechat_require_message'] ) ? 1 : 0;
			$output['prechat_button_text']     = isset( $raw['prechat_button_text'] ) ? sanitize_text_field( (string) $raw['prechat_button_text'] ) : $defaults['prechat_button_text'];
			$output['gdpr_enabled']            = ! empty( $raw['gdpr_enabled'] ) ? 1 : 0;
			$output['gdpr_text']               = isset( $raw['gdpr_text'] ) ? wp_kses_post( (string) $raw['gdpr_text'] ) : $defaults['gdpr_text'];
			$output['gdpr_policy_url']         = isset( $raw['gdpr_policy_url'] ) ? esc_url_raw( (string) $raw['gdpr_policy_url'] ) : '';
			$output['track_ga4']               = ! empty( $raw['track_ga4'] ) ? 1 : 0;
			$output['track_gtm']               = ! empty( $raw['track_gtm'] ) ? 1 : 0;
			$output['track_meta_pixel']        = ! empty( $raw['track_meta_pixel'] ) ? 1 : 0;
			$event_name                        = isset( $raw['track_event_name'] ) ? preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $raw['track_event_name'] ) : 'wasapchatwp_click';
			$output['track_event_name']        = '' !== $event_name ? $event_name : 'wasapchatwp_click';

			$webhook_url = isset( $raw['webhook_url'] ) ? esc_url_raw( trim( (string) $raw['webhook_url'] ) ) : '';
			if ( '' !== $webhook_url && ! wp_http_validate_url( $webhook_url ) ) {
				add_settings_error(
					'wcwp_settings',
					'invalid_webhook_url',
					__( 'La URL del Webhook no pasó la validación de seguridad (SSRF) y no fue guardada.', 'wasapchatwp' ),
					'error'
				);
				$webhook_url = '';
			}
			$output['webhook_enabled'] = ! empty( $raw['webhook_enabled'] ) && '' !== $webhook_url ? 1 : 0;
			$output['webhook_url']     = $webhook_url;
			$output['webhook_secret']  = isset( $raw['webhook_secret'] ) ? sanitize_text_field( (string) $raw['webhook_secret'] ) : '';
		}

		Plugin::flush_settings_cache();
		return $output;
	}

	/**
	 * Sanitiza color hexadecimal.
	 */
	private function sanitize_hex( string $color, string $fallback ): string {
		$hex = sanitize_hex_color( $color );
		return is_string( $hex ) && '' !== $hex ? $hex : $fallback;
	}

	/**
	 * Sanitiza grosor tipográfico permitido.
	 */
	private function sanitize_font_weight( string $weight, string $fallback ): string {
		$allowed = array( '300', '400', '500', '600', '700', '800' );
		return in_array( $weight, $allowed, true ) ? $weight : $fallback;
	}

	/**
	 * Sanitiza listas de IDs separadas por comas.
	 */
	private function sanitize_id_csv( string $csv ): string {
		$parts = array_filter( array_map( 'absint', explode( ',', $csv ) ) );
		return implode( ',', array_unique( $parts ) );
	}

	/**
	 * Exporta los ajustes a JSON de forma segura.
	 */
	public function handle_export_json(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'wasapchatwp' ), 403 );
		}

		check_admin_referer( 'wcwp_export_json', 'wcwp_export_nonce' );

		$payload = array(
			'plugin'   => 'wasapchatwp',
			'version'  => WCWP_VERSION,
			'exported' => gmdate( 'c' ),
			'settings' => Plugin::get_settings( true ),
		);

		$filename = 'wasapchatwp-settings-' . gmdate( 'Y-m-d' ) . '.json';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * Importa ajustes desde un archivo JSON validando esquema, MIME y tamaño (sin unserialize).
	 */
	public function handle_import_json(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'wasapchatwp' ), 403 );
		}

		check_admin_referer( 'wcwp_import_json', 'wcwp_import_nonce' );

		$redirect = admin_url( 'admin.php?page=wasapchatwp&tab=import' );

		if ( empty( $_FILES['wcwp_import_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['wcwp_import_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			wp_safe_redirect( add_query_arg( 'wcwp_import', 'missing', $redirect ) );
			exit;
		}

		$file_size = isset( $_FILES['wcwp_import_file']['size'] ) ? (int) $_FILES['wcwp_import_file']['size'] : 0;
		if ( $file_size <= 0 || $file_size > 524288 ) { // Máximo 512 KB.
			wp_safe_redirect( add_query_arg( 'wcwp_import', 'size', $redirect ) );
			exit;
		}

		$file_name = isset( $_FILES['wcwp_import_file']['name'] ) ? sanitize_file_name( (string) $_FILES['wcwp_import_file']['name'] ) : '';
		$ext       = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
		if ( 'json' !== $ext ) {
			wp_safe_redirect( add_query_arg( 'wcwp_import', 'type', $redirect ) );
			exit;
		}

		// Verifica tipo MIME real cuando finfo está disponible.
		$tmp_path = (string) $_FILES['wcwp_import_file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			if ( $finfo ) {
				$mime = finfo_file( $finfo, $tmp_path );
				finfo_close( $finfo );
				if ( is_string( $mime ) && ! in_array( $mime, array( 'application/json', 'text/plain', 'text/json' ), true ) ) {
					wp_safe_redirect( add_query_arg( 'wcwp_import', 'mime', $redirect ) );
					exit;
				}
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = file_get_contents( $tmp_path );
		if ( ! is_string( $contents ) ) {
			wp_safe_redirect( add_query_arg( 'wcwp_import', 'read', $redirect ) );
			exit;
		}

		$decoded = json_decode( $contents, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			wp_safe_redirect( add_query_arg( 'wcwp_import', 'json', $redirect ) );
			exit;
		}

		// Validación de esquema.
		if ( ( $decoded['plugin'] ?? '' ) !== 'wasapchatwp' || ! isset( $decoded['settings'] ) || ! is_array( $decoded['settings'] ) ) {
			wp_safe_redirect( add_query_arg( 'wcwp_import', 'schema', $redirect ) );
			exit;
		}

		$import_data             = $decoded['settings'];
		$import_data['_section'] = 'all';
		$sanitized               = $this->sanitize_settings( $import_data );

		update_option( 'wcwp_settings', $sanitized, false );
		Plugin::flush_settings_cache();

		wp_safe_redirect( add_query_arg( 'wcwp_import', 'success', $redirect ) );
		exit;
	}

	/**
	 * Envía un evento de prueba al Webhook configurado.
	 */
	public function handle_test_webhook(): void {
		check_ajax_referer( 'wcwp_test_webhook', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permisos insuficientes.', 'wasapchatwp' ) ), 403 );
		}

		$settings = Plugin::get_settings( true );
		$url      = (string) ( $settings['webhook_url'] ?? '' );

		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			wp_send_json_error( array( 'message' => __( 'Guarda primero una URL de webhook válida (http/https pública).', 'wasapchatwp' ) ), 400 );
		}

		$body = array(
			'event'      => 'wasapchatwp_test',
			'site'       => home_url(),
			'timestamp'  => gmdate( 'c' ),
			'plugin'     => 'WasapChatWP ' . WCWP_VERSION,
		);

		$headers = array(
			'Content-Type' => 'application/json; charset=utf-8',
		);

		if ( ! empty( $settings['webhook_secret'] ) ) {
			$headers['X-WCWP-Signature'] = hash_hmac( 'sha256', (string) wp_json_encode( $body ), (string) $settings['webhook_secret'] );
		}

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 8,
				'headers' => $headers,
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ), 500 );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		wp_send_json_success(
			array(
				/* translators: %d: Código HTTP recibido. */
				'message' => sprintf( __( 'Webhook probado correctamente. Código HTTP recibido: %d', 'wasapchatwp' ), $code ),
			)
		);
	}

	/**
	 * Renderiza la interfaz principal con pestañas.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs        = $this->get_tabs();
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! array_key_exists( $current_tab, $tabs ) ) {
			$current_tab = 'general';
		}

		$settings = Plugin::get_settings( true );
		?>
		<div class="wrap wcwp-admin-wrap">
			<header class="wcwp-admin-header">
				<div class="wcwp-brand">
					<img class="wcwp-brand-icon" src="<?php echo esc_url( WCWP_PLUGIN_URL . 'assets/images/icon.svg' ); ?>" alt="WasapChatWP" width="44" height="44">
					<div>
						<h1><?php esc_html_e( 'WasapChatWP', 'wasapchatwp' ); ?> <span class="wcwp-ver">v<?php echo esc_html( WCWP_VERSION ); ?></span></h1>
						<p><?php esc_html_e( 'Chat multi-agente de WhatsApp de alto rendimiento para WordPress y WooCommerce.', 'wasapchatwp' ); ?></p>
					</div>
				</div>
				<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=wcwp_agent' ) ); ?>" class="button button-primary">
					+ <?php esc_html_e( 'Nuevo Agente', 'wasapchatwp' ); ?>
				</a>
			</header>

			<?php settings_errors( 'wcwp_settings' ); ?>

			<nav class="nav-tab-wrapper wcwp-tabs" aria-label="<?php esc_attr_e( 'Secciones de WasapChatWP', 'wasapchatwp' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wasapchatwp&tab=' . $slug ) ); ?>"
					   class="nav-tab <?php echo $current_tab === $slug ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="wcwp-tab-body">
				<?php
				switch ( $current_tab ) {
					case 'general':
						$this->render_tab_general( $settings );
						break;
					case 'agents':
						$this->render_tab_agents();
						break;
					case 'design':
						$this->render_tab_design( $settings );
						break;
					case 'woocommerce':
						$this->render_tab_woocommerce( $settings );
						break;
					case 'targeting':
						$this->render_tab_targeting( $settings );
						break;
					case 'analytics':
						Plugin::instance()->analytics->render_dashboard();
						break;
					case 'integrations':
						$this->render_tab_integrations( $settings );
						break;
					case 'import':
						$this->render_tab_import_export();
						break;
					case 'support':
						$this->render_tab_support();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Pestaña General.
	 *
	 * @param array<string, mixed> $s Ajustes actuales.
	 */
	private function render_tab_general( array $s ): void {
		?>
		<form method="post" action="options.php" class="wcwp-card">
			<?php settings_fields( 'wcwp_settings_group' ); ?>
			<input type="hidden" name="wcwp_settings[_section]" value="general">
			<h2><?php esc_html_e( 'Configuración General', 'wasapchatwp' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Activar widget flotante', 'wasapchatwp' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wcwp_settings[widget_enabled]" value="1" <?php checked( ! empty( $s['widget_enabled'] ) ); ?>>
							<?php esc_html_e( 'Mostrar el widget de WhatsApp en el sitio según las reglas configuradas.', 'wasapchatwp' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Rotación Inteligente (Round-Robin)', 'wasapchatwp' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wcwp_settings[round_robin_enabled]" value="1" <?php checked( ! empty( $s['round_robin_enabled'] ) ); ?>>
							<?php esc_html_e( 'Asignar automáticamente un único agente en línea de forma equitativa en cada visita.', 'wasapchatwp' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wcwp_default_message"><?php esc_html_e( 'Mensaje predefinido global', 'wasapchatwp' ); ?></label></th>
					<td>
						<textarea id="wcwp_default_message" name="wcwp_settings[default_message]" rows="3" class="large-text"><?php echo esc_textarea( (string) $s['default_message'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Variables disponibles: {site_name}, {page_title}, {page_url}', 'wasapchatwp' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Limpieza al desinstalar', 'wasapchatwp' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wcwp_settings[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $s['delete_data_on_uninstall'] ) ); ?>>
							<?php esc_html_e( 'Eliminar permanentemente ajustes, agentes y tabla de leads al desinstalar el plugin.', 'wasapchatwp' ); ?>
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Pestaña Agentes (acceso rápido al CPT wcwp_agent).
	 */
	private function render_tab_agents(): void {
		$agents = Plugin::get_agents();
		?>
		<div class="wcwp-card">
			<div class="wcwp-card-head">
				<h2><?php esc_html_e( 'Agentes de WhatsApp', 'wasapchatwp' ); ?></h2>
				<div>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=wcwp_agent' ) ); ?>" class="button"><?php esc_html_e( 'Administrar todos', 'wasapchatwp' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=wcwp_agent' ) ); ?>" class="button button-primary">+ <?php esc_html_e( 'Añadir agente', 'wasapchatwp' ); ?></a>
				</div>
			</div>

			<?php if ( empty( $agents ) ) : ?>
				<div class="wcwp-empty-state">
					<p><strong><?php esc_html_e( 'Aún no has creado ningún agente.', 'wasapchatwp' ); ?></strong></p>
					<p><?php esc_html_e( 'WasapChatWP inicia limpio sin datos de relleno. Crea tu primer agente para que el widget flotante y los botones estén activos.', 'wasapchatwp' ); ?></p>
					<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=wcwp_agent' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Crear primer agente', 'wasapchatwp' ); ?></a>
				</div>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Nombre', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Cargo', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'WhatsApp', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Estado Actual', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Shortcode', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Acciones', 'wasapchatwp' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $agents as $agent ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $agent['name'] ); ?></strong></td>
								<td><?php echo esc_html( $agent['role'] ?: '—' ); ?></td>
								<td>+<?php echo esc_html( $agent['wa_phone'] ); ?></td>
								<td>
									<span class="wcwp-badge <?php echo $agent['is_online'] ? 'wcwp-badge-online' : 'wcwp-badge-offline'; ?>">
										<?php echo esc_html( $agent['status_label'] ); ?>
									</span>
								</td>
								<td><code>[wcwp_button id="<?php echo (int) $agent['id']; ?>"]</code></td>
								<td>
									<a href="<?php echo esc_url( get_edit_post_link( (int) $agent['id'] ) ?: '' ); ?>" class="button button-small"><?php esc_html_e( 'Editar', 'wasapchatwp' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Pestaña Diseño y Widget con Vista Previa en Tiempo Real.
	 *
	 * @param array<string, mixed> $s Ajustes actuales.
	 */
	private function render_tab_design( array $s ): void {
		?>
		<div class="wcwp-design-layout">
			<form method="post" action="options.php" class="wcwp-card wcwp-design-form">
				<?php settings_fields( 'wcwp_settings_group' ); ?>
				<input type="hidden" name="wcwp_settings[_section]" value="design">
				<h2><?php esc_html_e( 'Personalización del Widget Flotante', 'wasapchatwp' ); ?></h2>

				<table class="form-table">
					<tr>
						<th scope="row"><label for="wcwp_position"><?php esc_html_e( 'Posición', 'wasapchatwp' ); ?></label></th>
						<td>
							<select id="wcwp_position" name="wcwp_settings[position]" data-preview="position">
								<option value="right" <?php selected( $s['position'], 'right' ); ?>><?php esc_html_e( 'Inferior derecha', 'wasapchatwp' ); ?></option>
								<option value="left" <?php selected( $s['position'], 'left' ); ?>><?php esc_html_e( 'Inferior izquierda', 'wasapchatwp' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Desplazamiento Escritorio (px)', 'wasapchatwp' ); ?></th>
						<td>
							X: <input type="number" min="0" max="200" name="wcwp_settings[offset_x_desktop]" value="<?php echo esc_attr( (string) $s['offset_x_desktop'] ); ?>" class="small-text">
							Y: <input type="number" min="0" max="200" name="wcwp_settings[offset_y_desktop]" value="<?php echo esc_attr( (string) $s['offset_y_desktop'] ); ?>" class="small-text">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Desplazamiento Móvil (px)', 'wasapchatwp' ); ?></th>
						<td>
							X: <input type="number" min="0" max="120" name="wcwp_settings[offset_x_mobile]" value="<?php echo esc_attr( (string) $s['offset_x_mobile'] ); ?>" class="small-text">
							Y: <input type="number" min="0" max="120" name="wcwp_settings[offset_y_mobile]" value="<?php echo esc_attr( (string) $s['offset_y_mobile'] ); ?>" class="small-text">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Colores', 'wasapchatwp' ); ?></th>
						<td class="wcwp-color-grid">
							<label>
								<?php esc_html_e( 'Principal / Burbuja', 'wasapchatwp' ); ?>
								<input type="color" name="wcwp_settings[primary_color]" value="<?php echo esc_attr( (string) $s['primary_color'] ); ?>" data-preview="primary_color">
							</label>
							<label>
								<?php esc_html_e( 'Fondo Encabezado', 'wasapchatwp' ); ?>
								<input type="color" name="wcwp_settings[header_bg_color]" value="<?php echo esc_attr( (string) $s['header_bg_color'] ); ?>" data-preview="header_bg_color">
							</label>
							<label>
								<?php esc_html_e( 'Texto Encabezado', 'wasapchatwp' ); ?>
								<input type="color" name="wcwp_settings[header_text_color]" value="<?php echo esc_attr( (string) $s['header_text_color'] ); ?>" data-preview="header_text_color">
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wcwp_header_title"><?php esc_html_e( 'Título del encabezado', 'wasapchatwp' ); ?></label></th>
						<td><input type="text" id="wcwp_header_title" name="wcwp_settings[header_title]" value="<?php echo esc_attr( (string) $s['header_title'] ); ?>" class="regular-text" data-preview="header_title"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wcwp_header_subtitle"><?php esc_html_e( 'Subtítulo del encabezado', 'wasapchatwp' ); ?></label></th>
						<td><input type="text" id="wcwp_header_subtitle" name="wcwp_settings[header_subtitle]" value="<?php echo esc_attr( (string) $s['header_subtitle'] ); ?>" class="regular-text" data-preview="header_subtitle"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Tipografía del Widget', 'wasapchatwp' ); ?></th>
						<td>
							<?php
							$weights = array(
								'400' => __( 'Normal (400)', 'wasapchatwp' ),
								'500' => __( 'Medio (500)', 'wasapchatwp' ),
								'600' => __( 'Semi-negrita (600)', 'wasapchatwp' ),
								'700' => __( 'Negrita (700)', 'wasapchatwp' ),
								'800' => __( 'Extra negrita (800)', 'wasapchatwp' ),
							);
							$typo_rows = array(
								array(
									'label'  => __( 'Título del widget', 'wasapchatwp' ),
									'prefix' => 'header_title',
									'min'    => 11,
									'max'    => 32,
								),
								array(
									'label'  => __( 'Subtítulo del widget', 'wasapchatwp' ),
									'prefix' => 'header_subtitle',
									'min'    => 10,
									'max'    => 24,
								),
								array(
									'label'  => __( 'Nombre del agente', 'wasapchatwp' ),
									'prefix' => 'agent_title',
									'min'    => 11,
									'max'    => 26,
								),
								array(
									'label'  => __( 'Subtítulo / Cargo del agente', 'wasapchatwp' ),
									'prefix' => 'agent_subtitle',
									'min'    => 10,
									'max'    => 22,
								),
								array(
									'label'  => __( 'Etiqueta "En línea"', 'wasapchatwp' ),
									'prefix' => 'agent_online',
									'min'    => 10,
									'max'    => 20,
								),
								array(
									'label'  => __( 'Etiqueta "Disponible en..." / Offline', 'wasapchatwp' ),
									'prefix' => 'agent_offline',
									'min'    => 10,
									'max'    => 20,
								),
							);
							?>
							<table class="widefat striped wcwp-typo-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Elemento', 'wasapchatwp' ); ?></th>
										<th><?php esc_html_e( 'Tamaño (px)', 'wasapchatwp' ); ?></th>
										<th><?php esc_html_e( 'Grosor', 'wasapchatwp' ); ?></th>
										<th><?php esc_html_e( 'Color', 'wasapchatwp' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $typo_rows as $row ) : ?>
										<?php
										$p = $row['prefix'];
										?>
										<tr>
											<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
											<td>
												<input type="number" min="<?php echo (int) $row['min']; ?>" max="<?php echo (int) $row['max']; ?>" name="wcwp_settings[<?php echo esc_attr( $p . '_size' ); ?>]" value="<?php echo esc_attr( (string) $s[ $p . '_size' ] ); ?>" class="small-text" data-preview="<?php echo esc_attr( $p . '_size' ); ?>">
											</td>
											<td>
												<select name="wcwp_settings[<?php echo esc_attr( $p . '_weight' ); ?>]" data-preview="<?php echo esc_attr( $p . '_weight' ); ?>">
													<?php foreach ( $weights as $w_val => $w_label ) : ?>
														<option value="<?php echo esc_attr( $w_val ); ?>" <?php selected( (string) $s[ $p . '_weight' ], $w_val ); ?>><?php echo esc_html( $w_label ); ?></option>
													<?php endforeach; ?>
												</select>
											</td>
											<td>
												<input type="color" name="wcwp_settings[<?php echo esc_attr( $p . '_color' ); ?>]" value="<?php echo esc_attr( (string) $s[ $p . '_color' ] ); ?>" data-preview="<?php echo esc_attr( $p . '_color' ); ?>">
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wcwp_bubble_text"><?php esc_html_e( 'Texto junto a la burbuja', 'wasapchatwp' ); ?></label></th>
						<td>
							<input type="text" id="wcwp_bubble_text" name="wcwp_settings[bubble_text]" value="<?php echo esc_attr( (string) $s['bubble_text'] ); ?>" class="regular-text" data-preview="bubble_text">
							<br>
							<label>
								<input type="checkbox" name="wcwp_settings[show_bubble_text]" value="1" <?php checked( ! empty( $s['show_bubble_text'] ) ); ?> data-preview="show_bubble_text">
								<?php esc_html_e( 'Mostrar etiqueta flotante al lado del botón', 'wasapchatwp' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wcwp_animation"><?php esc_html_e( 'Animación sutil', 'wasapchatwp' ); ?></label></th>
						<td>
							<select id="wcwp_animation" name="wcwp_settings[animation]" data-preview="animation">
								<option value="pulse" <?php selected( $s['animation'], 'pulse' ); ?>><?php esc_html_e( 'Pulso suave', 'wasapchatwp' ); ?></option>
								<option value="bounce" <?php selected( $s['animation'], 'bounce' ); ?>><?php esc_html_e( 'Rebote sutil', 'wasapchatwp' ); ?></option>
								<option value="none" <?php selected( $s['animation'], 'none' ); ?>><?php esc_html_e( 'Ninguna', 'wasapchatwp' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wcwp_icon_type"><?php esc_html_e( 'Ícono de la burbuja', 'wasapchatwp' ); ?></label></th>
						<td>
							<select id="wcwp_icon_type" name="wcwp_settings[icon_type]" data-preview="icon_type">
								<option value="whatsapp" <?php selected( $s['icon_type'], 'whatsapp' ); ?>><?php esc_html_e( 'WhatsApp clásico (SVG)', 'wasapchatwp' ); ?></option>
								<option value="chat" <?php selected( $s['icon_type'], 'chat' ); ?>><?php esc_html_e( 'Burbuja de chat (SVG)', 'wasapchatwp' ); ?></option>
								<option value="custom" <?php selected( $s['icon_type'], 'custom' ); ?>><?php esc_html_e( 'Imagen personalizada', 'wasapchatwp' ); ?></option>
							</select>
							<div class="wcwp-custom-icon-row" style="margin-top:8px;">
								<input type="url" id="wcwp_custom_icon_url" name="wcwp_settings[custom_icon_url]" value="<?php echo esc_url( (string) $s['custom_icon_url'] ); ?>" class="regular-text" placeholder="https://..." data-preview="custom_icon_url">
								<button type="button" class="button wcwp-upload-url" data-target-input="#wcwp_custom_icon_url"><?php esc_html_e( 'Subir / Elegir', 'wasapchatwp' ); ?></button>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wcwp_z_index"><?php esc_html_e( 'Z-Index', 'wasapchatwp' ); ?></label></th>
						<td><input type="number" id="wcwp_z_index" name="wcwp_settings[z_index]" value="<?php echo esc_attr( (string) $s['z_index'] ); ?>" class="small-text"></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<aside class="wcwp-card wcwp-preview-panel">
				<h3><?php esc_html_e( 'Vista Previa en Tiempo Real', 'wasapchatwp' ); ?></h3>
				<div id="wcwp-live-preview" class="wcwp-preview-stage" data-position="<?php echo esc_attr( (string) $s['position'] ); ?>">
					<div class="wcwp-preview-box">
						<div class="wcwp-preview-header" style="background:<?php echo esc_attr( (string) $s['header_bg_color'] ); ?>;color:<?php echo esc_attr( (string) $s['header_text_color'] ); ?>;">
							<div class="wcwp-preview-title"><?php echo esc_html( (string) $s['header_title'] ); ?></div>
							<div class="wcwp-preview-subtitle"><?php echo esc_html( (string) $s['header_subtitle'] ); ?></div>
						</div>
						<div class="wcwp-preview-body">
							<div class="wcwp-preview-agent">
								<span class="wcwp-preview-avatar">A</span>
								<div>
									<strong class="wcwp-preview-agent-title"><?php esc_html_e( 'Agente de muestra', 'wasapchatwp' ); ?></strong>
									<span class="wcwp-preview-agent-subtitle"><?php esc_html_e( 'Soporte y Ventas', 'wasapchatwp' ); ?></span>
									<small class="wcwp-preview-agent-online"><?php esc_html_e( 'En línea', 'wasapchatwp' ); ?></small>
									<small class="wcwp-preview-agent-offline"><?php esc_html_e( 'Disponible en 2 horas y 15 minutos', 'wasapchatwp' ); ?></small>
								</div>
							</div>
						</div>
					</div>
					<div class="wcwp-preview-trigger-row">
						<span class="wcwp-preview-bubble-label" style="<?php echo empty( $s['show_bubble_text'] ) ? 'display:none;' : ''; ?>">
							<?php echo esc_html( (string) $s['bubble_text'] ); ?>
						</span>
						<span class="wcwp-preview-fab wcwp-anim-<?php echo esc_attr( (string) $s['animation'] ); ?>" style="background:<?php echo esc_attr( (string) $s['primary_color'] ); ?>;">
							<svg viewBox="0 0 32 32" width="26" height="26" fill="#fff" aria-hidden="true"><path d="M16 3C8.83 3 3 8.83 3 16c0 2.5.72 4.83 1.95 6.81L3 29l6.37-1.91A12.92 12.92 0 0 0 16 29c7.17 0 13-5.83 13-13S23.17 3 16 3zm6.75 18.23c-.29.82-1.69 1.57-2.34 1.66-.6.09-1.36.13-2.2-.14-.51-.16-1.16-.38-2-.74-3.51-1.52-5.8-5.05-5.98-5.28-.17-.23-1.43-1.9-1.43-3.63 0-1.72.9-2.57 1.22-2.92.32-.35.7-.44.93-.44.23 0 .47 0 .67.01.22.01.51-.08.8.61.29.7 1 2.43 1.08 2.61.09.17.15.38.03.61-.12.23-.17.38-.35.58-.17.2-.37.45-.52.61-.17.17-.36.36-.15.71.2.35.91 1.5 1.95 2.43 1.34 1.19 2.47 1.56 2.82 1.74.35.17.55.15.76-.09.2-.23.87-1.02 1.11-1.37.23-.35.47-.29.79-.17.32.12 2.04.96 2.39 1.14.35.17.58.26.67.41.08.15.08.85-.21 1.67z"/></svg>
						</span>
					</div>
				</div>
			</aside>
		</div>
		<?php
	}

	/**
	 * Pestaña WooCommerce.
	 *
	 * @param array<string, mixed> $s Ajustes actuales.
	 */
	private function render_tab_woocommerce( array $s ): void {
		$wc_active  = Plugin::is_woocommerce_active();
		$agents     = Plugin::get_agents();
		$categories = $wc_active ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) : array();
		?>
		<form method="post" action="options.php" class="wcwp-card">
			<?php settings_fields( 'wcwp_settings_group' ); ?>
			<input type="hidden" name="wcwp_settings[_section]" value="woocommerce">
			<h2><?php esc_html_e( 'Integración con WooCommerce (Compatible con HPOS)', 'wasapchatwp' ); ?></h2>

			<?php if ( ! $wc_active ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'WooCommerce no está activo actualmente. Puedes preconfigurar estas opciones para cuando lo actives.', 'wasapchatwp' ); ?></p></div>
			<?php endif; ?>

			<table class="form-table">
				<tr>
					<th scope="row"><label for="wcwp_wc_agent_id"><?php esc_html_e( 'Agente para WooCommerce', 'wasapchatwp' ); ?></label></th>
					<td>
						<select id="wcwp_wc_agent_id" name="wcwp_settings[wc_agent_id]">
							<option value="0"><?php esc_html_e( 'Automático (Round-Robin / Primer agente disponible)', 'wasapchatwp' ); ?></option>
							<?php foreach ( $agents as $agent ) : ?>
								<option value="<?php echo (int) $agent['id']; ?>" <?php selected( (int) $s['wc_agent_id'], (int) $agent['id'] ); ?>>
									<?php echo esc_html( $agent['name'] . ' (+' . $agent['wa_phone'] . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Página de Producto', 'wasapchatwp' ); ?></th>
					<td>
						<label><input type="checkbox" name="wcwp_settings[wc_product_enabled]" value="1" <?php checked( ! empty( $s['wc_product_enabled'] ) ); ?>> <?php esc_html_e( 'Mostrar botón de WhatsApp en productos', 'wasapchatwp' ); ?></label>
						<p>
							<select name="wcwp_settings[wc_product_position]">
								<option value="woocommerce_after_add_to_cart_button" <?php selected( $s['wc_product_position'], 'woocommerce_after_add_to_cart_button' ); ?>><?php esc_html_e( 'Después de "Añadir al carrito"', 'wasapchatwp' ); ?></option>
								<option value="woocommerce_before_add_to_cart_button" <?php selected( $s['wc_product_position'], 'woocommerce_before_add_to_cart_button' ); ?>><?php esc_html_e( 'Antes de "Añadir al carrito"', 'wasapchatwp' ); ?></option>
								<option value="woocommerce_single_product_summary" <?php selected( $s['wc_product_position'], 'woocommerce_single_product_summary' ); ?>><?php esc_html_e( 'Debajo del resumen corto', 'wasapchatwp' ); ?></option>
								<option value="woocommerce_product_meta_end" <?php selected( $s['wc_product_position'], 'woocommerce_product_meta_end' ); ?>><?php esc_html_e( 'Debajo de los metadatos del producto', 'wasapchatwp' ); ?></option>
							</select>
						</p>
						<p><input type="text" name="wcwp_settings[wc_product_button_text]" value="<?php echo esc_attr( (string) $s['wc_product_button_text'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Texto del botón', 'wasapchatwp' ); ?>"></p>
						<p><textarea name="wcwp_settings[wc_product_message]" rows="2" class="large-text"><?php echo esc_textarea( (string) $s['wc_product_message'] ); ?></textarea></p>
						<p class="description"><?php esc_html_e( 'Variables: {product_name}, {product_price}, {product_sku}, {product_url}, {site_name}', 'wasapchatwp' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Reemplazar "Añadir al carrito"', 'wasapchatwp' ); ?></th>
					<td>
						<label><input type="checkbox" name="wcwp_settings[wc_replace_add_to_cart]" value="1" <?php checked( ! empty( $s['wc_replace_add_to_cart'] ) ); ?>> <?php esc_html_e( 'Ocultar el botón "Añadir al carrito" y dejar solo WhatsApp en los productos o categorías seleccionadas (si ambos quedan vacíos, aplica a todos).', 'wasapchatwp' ); ?></label>
						<p>
							<input type="text" name="wcwp_settings[wc_replace_product_ids]" value="<?php echo esc_attr( (string) $s['wc_replace_product_ids'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'IDs de producto separados por coma (ej. 12, 45)', 'wasapchatwp' ); ?>">
						</p>
						<?php if ( is_array( $categories ) && ! empty( $categories ) ) : ?>
							<select name="wcwp_settings[wc_replace_category_ids][]" multiple size="4" class="regular-text">
								<?php foreach ( $categories as $cat ) : ?>
									<option value="<?php echo (int) $cat->term_id; ?>" <?php selected( in_array( (int) $cat->term_id, (array) $s['wc_replace_category_ids'], true ) ); ?>>
										<?php echo esc_html( $cat->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Página de Carrito', 'wasapchatwp' ); ?></th>
					<td>
						<label><input type="checkbox" name="wcwp_settings[wc_cart_enabled]" value="1" <?php checked( ! empty( $s['wc_cart_enabled'] ) ); ?>> <?php esc_html_e( 'Mostrar botón de WhatsApp en el carrito', 'wasapchatwp' ); ?></label>
						<p><input type="text" name="wcwp_settings[wc_cart_button_text]" value="<?php echo esc_attr( (string) $s['wc_cart_button_text'] ); ?>" class="regular-text"></p>
						<p><textarea name="wcwp_settings[wc_cart_message]" rows="2" class="large-text"><?php echo esc_textarea( (string) $s['wc_cart_message'] ); ?></textarea></p>
						<p class="description"><?php esc_html_e( 'Variables: {cart_total}, {cart_items}, {site_name}, {page_url}', 'wasapchatwp' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Página de Agradecimiento (Thank You)', 'wasapchatwp' ); ?></th>
					<td>
						<label><input type="checkbox" name="wcwp_settings[wc_thankyou_enabled]" value="1" <?php checked( ! empty( $s['wc_thankyou_enabled'] ) ); ?>> <?php esc_html_e( 'Mostrar botón de confirmación por WhatsApp tras completar pedido', 'wasapchatwp' ); ?></label>
						<p><input type="text" name="wcwp_settings[wc_thankyou_button_text]" value="<?php echo esc_attr( (string) $s['wc_thankyou_button_text'] ); ?>" class="regular-text"></p>
						<p><textarea name="wcwp_settings[wc_thankyou_message]" rows="2" class="large-text"><?php echo esc_textarea( (string) $s['wc_thankyou_message'] ); ?></textarea></p>
						<p class="description"><?php esc_html_e( 'Variables: {order_id}, {site_name}, {page_url}', 'wasapchatwp' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Pestaña Reglas de Visualización y Disparadores.
	 *
	 * @param array<string, mixed> $s Ajustes actuales.
	 */
	private function render_tab_targeting( array $s ): void {
		$categories = Plugin::is_woocommerce_active() ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) : array();
		?>
		<form method="post" action="options.php" class="wcwp-card">
			<?php settings_fields( 'wcwp_settings_group' ); ?>
			<input type="hidden" name="wcwp_settings[_section]" value="targeting">
			<h2><?php esc_html_e( 'Reglas Inteligentes de Visualización y Disparadores', 'wasapchatwp' ); ?></h2>

			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Dispositivos', 'wasapchatwp' ); ?></th>
					<td>
						<label style="margin-right:16px;"><input type="checkbox" name="wcwp_settings[show_desktop]" value="1" <?php checked( ! empty( $s['show_desktop'] ) ); ?>> <?php esc_html_e( 'Escritorio', 'wasapchatwp' ); ?></label>
						<label style="margin-right:16px;"><input type="checkbox" name="wcwp_settings[show_tablet]" value="1" <?php checked( ! empty( $s['show_tablet'] ) ); ?>> <?php esc_html_e( 'Tablet', 'wasapchatwp' ); ?></label>
						<label><input type="checkbox" name="wcwp_settings[show_mobile]" value="1" <?php checked( ! empty( $s['show_mobile'] ) ); ?>> <?php esc_html_e( 'Móvil', 'wasapchatwp' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wcwp_user_visibility"><?php esc_html_e( 'Visibilidad por usuario', 'wasapchatwp' ); ?></label></th>
					<td>
						<select id="wcwp_user_visibility" name="wcwp_settings[user_visibility]">
							<option value="all" <?php selected( $s['user_visibility'], 'all' ); ?>><?php esc_html_e( 'Todos los visitantes', 'wasapchatwp' ); ?></option>
							<option value="logged_in" <?php selected( $s['user_visibility'], 'logged_in' ); ?>><?php esc_html_e( 'Solo usuarios registrados (logueados)', 'wasapchatwp' ); ?></option>
							<option value="guests" <?php selected( $s['user_visibility'], 'guests' ); ?>><?php esc_html_e( 'Solo invitados (no logueados)', 'wasapchatwp' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wcwp_include_pages"><?php esc_html_e( 'Mostrar SOLO en IDs de página/entrada', 'wasapchatwp' ); ?></label></th>
					<td>
						<input type="text" id="wcwp_include_pages" name="wcwp_settings[include_pages]" value="<?php echo esc_attr( (string) $s['include_pages'] ); ?>" class="regular-text" placeholder="Ej. 2, 15, 88">
						<p class="description"><?php esc_html_e( 'Déjalo vacío para mostrar en todo el sitio.', 'wasapchatwp' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wcwp_exclude_pages"><?php esc_html_e( 'Ocultar en IDs de página/entrada', 'wasapchatwp' ); ?></label></th>
					<td><input type="text" id="wcwp_exclude_pages" name="wcwp_settings[exclude_pages]" value="<?php echo esc_attr( (string) $s['exclude_pages'] ); ?>" class="regular-text" placeholder="Ej. 9, 21"></td>
				</tr>
				<?php if ( is_array( $categories ) && ! empty( $categories ) ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Mostrar solo en categorías WooCommerce', 'wasapchatwp' ); ?></th>
						<td>
							<select name="wcwp_settings[wc_target_categories][]" multiple size="4" class="regular-text">
								<?php foreach ( $categories as $cat ) : ?>
									<option value="<?php echo (int) $cat->term_id; ?>" <?php selected( in_array( (int) $cat->term_id, (array) $s['wc_target_categories'], true ) ); ?>>
										<?php echo esc_html( $cat->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><label for="wcwp_target_languages"><?php esc_html_e( 'Idiomas permitidos', 'wasapchatwp' ); ?></label></th>
					<td>
						<input type="text" id="wcwp_target_languages" name="wcwp_settings[target_languages]" value="<?php echo esc_attr( (string) $s['target_languages'] ); ?>" class="regular-text" placeholder="es, en">
						<p class="description"><?php esc_html_e( 'Compatible con WPML, Polylang y TranslatePress. Vacío = todos los idiomas.', 'wasapchatwp' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Disparadores Automáticos (Triggers)', 'wasapchatwp' ); ?></th>
					<td>
						<p>
							<?php esc_html_e( 'Abrir tras (segundos, 0 = desactivado):', 'wasapchatwp' ); ?>
							<input type="number" min="0" max="300" name="wcwp_settings[trigger_delay]" value="<?php echo esc_attr( (string) $s['trigger_delay'] ); ?>" class="small-text">
						</p>
						<p>
							<?php esc_html_e( 'Abrir al hacer scroll (%, 0 = desactivado):', 'wasapchatwp' ); ?>
							<input type="number" min="0" max="100" name="wcwp_settings[trigger_scroll]" value="<?php echo esc_attr( (string) $s['trigger_scroll'] ); ?>" class="small-text">
						</p>
						<p>
							<label><input type="checkbox" name="wcwp_settings[trigger_exit_intent]" value="1" <?php checked( ! empty( $s['trigger_exit_intent'] ) ); ?>> <?php esc_html_e( 'Activar Exit-Intent en escritorio (al mover el cursor fuera de la ventana)', 'wasapchatwp' ); ?></label>
						</p>
						<p>
							<?php esc_html_e( 'Frecuencia máxima (horas en localStorage):', 'wasapchatwp' ); ?>
							<input type="number" min="1" max="720" name="wcwp_settings[trigger_frequency_hours]" value="<?php echo esc_attr( (string) $s['trigger_frequency_hours'] ); ?>" class="small-text">
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Pestaña Integraciones (Pre-Chat, RGPD, GA4/GTM/Pixel y Webhooks).
	 *
	 * @param array<string, mixed> $s Ajustes actuales.
	 */
	private function render_tab_integrations( array $s ): void {
		?>
		<form method="post" action="options.php" class="wcwp-card">
			<?php settings_fields( 'wcwp_settings_group' ); ?>
			<input type="hidden" name="wcwp_settings[_section]" value="integrations">
			<h2><?php esc_html_e( 'Captura de Leads, RGPD, Analítica Externa y Webhooks', 'wasapchatwp' ); ?></h2>

			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Formulario Pre-Chat (Leads)', 'wasapchatwp' ); ?></th>
					<td>
						<label><input type="checkbox" name="wcwp_settings[prechat_enabled]" value="1" <?php checked( ! empty( $s['prechat_enabled'] ) ); ?>> <?php esc_html_e( 'Activar formulario pre-chat globalmente (configurable por agente)', 'wasapchatwp' ); ?></label>
						<p>
							<label style="margin-right:12px;"><input type="checkbox" name="wcwp_settings[prechat_require_name]" value="1" <?php checked( ! empty( $s['prechat_require_name'] ) ); ?>> <?php esc_html_e( 'Nombre obligatorio', 'wasapchatwp' ); ?></label>
							<label style="margin-right:12px;"><input type="checkbox" name="wcwp_settings[prechat_require_email]" value="1" <?php checked( ! empty( $s['prechat_require_email'] ) ); ?>> <?php esc_html_e( 'Email obligatorio', 'wasapchatwp' ); ?></label>
							<label><input type="checkbox" name="wcwp_settings[prechat_require_message]" value="1" <?php checked( ! empty( $s['prechat_require_message'] ) ); ?>> <?php esc_html_e( 'Consulta obligatoria', 'wasapchatwp' ); ?></label>
						</p>
						<p><input type="text" name="wcwp_settings[prechat_button_text]" value="<?php echo esc_attr( (string) $s['prechat_button_text'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Texto del botón enviar', 'wasapchatwp' ); ?>"></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Consentimiento RGPD / GDPR', 'wasapchatwp' ); ?></th>
					<td>
						<label><input type="checkbox" name="wcwp_settings[gdpr_enabled]" value="1" <?php checked( ! empty( $s['gdpr_enabled'] ) ); ?>> <?php esc_html_e( 'Exigir casilla de consentimiento antes de iniciar chat', 'wasapchatwp' ); ?></label>
						<p><input type="text" name="wcwp_settings[gdpr_text]" value="<?php echo esc_attr( (string) $s['gdpr_text'] ); ?>" class="large-text"></p>
						<p><input type="url" name="wcwp_settings[gdpr_policy_url]" value="<?php echo esc_url( (string) $s['gdpr_policy_url'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'URL de Política de Privacidad (https://...)', 'wasapchatwp' ); ?>"></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Seguimiento de Conversiones', 'wasapchatwp' ); ?></th>
					<td>
						<label style="display:block;"><input type="checkbox" name="wcwp_settings[track_ga4]" value="1" <?php checked( ! empty( $s['track_ga4'] ) ); ?>> <?php esc_html_e( 'Google Analytics 4 (gtag)', 'wasapchatwp' ); ?></label>
						<label style="display:block;"><input type="checkbox" name="wcwp_settings[track_gtm]" value="1" <?php checked( ! empty( $s['track_gtm'] ) ); ?>> <?php esc_html_e( 'Google Tag Manager (dataLayer)', 'wasapchatwp' ); ?></label>
						<label style="display:block;"><input type="checkbox" name="wcwp_settings[track_meta_pixel]" value="1" <?php checked( ! empty( $s['track_meta_pixel'] ) ); ?>> <?php esc_html_e( 'Meta Pixel (fbq)', 'wasapchatwp' ); ?></label>
						<p>
							<label for="wcwp_track_event_name"><?php esc_html_e( 'Nombre del evento:', 'wasapchatwp' ); ?></label>
							<input type="text" id="wcwp_track_event_name" name="wcwp_settings[track_event_name]" value="<?php echo esc_attr( (string) $s['track_event_name'] ); ?>" class="regular-text">
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Webhook Asíncrono (n8n, Zapier, Make, CRM)', 'wasapchatwp' ); ?></th>
					<td>
						<label><input type="checkbox" name="wcwp_settings[webhook_enabled]" value="1" <?php checked( ! empty( $s['webhook_enabled'] ) ); ?>> <?php esc_html_e( 'Enviar leads capturados al webhook de forma no bloqueante', 'wasapchatwp' ); ?></label>
						<p><input type="url" name="wcwp_settings[webhook_url]" value="<?php echo esc_url( (string) $s['webhook_url'] ); ?>" class="large-text" placeholder="https://tu-instancia.com/webhook/wasapchatwp"></p>
						<p><input type="text" name="wcwp_settings[webhook_secret]" value="<?php echo esc_attr( (string) $s['webhook_secret'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Clave secreta HMAC opcional (cabecera X-WCWP-Signature)', 'wasapchatwp' ); ?>"></p>
						<p>
							<button type="button" id="wcwp-test-webhook" class="button"><?php esc_html_e( 'Probar Webhook', 'wasapchatwp' ); ?></button>
							<span id="wcwp-webhook-result" class="description" style="margin-left:8px;"></span>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Pestaña Importar / Exportar JSON.
	 */
	private function render_tab_import_export(): void {
		$status = isset( $_GET['wcwp_import'] ) ? sanitize_key( wp_unslash( $_GET['wcwp_import'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'success' === $status ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Configuración importada correctamente.', 'wasapchatwp' ) . '</p></div>';
		} elseif ( '' !== $status ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Error al importar el archivo JSON. Verifica el formato, tamaño (máx. 512 KB) y esquema.', 'wasapchatwp' ) . '</p></div>';
		}
		?>
		<div class="wcwp-grid-2">
			<div class="wcwp-card">
				<h2><?php esc_html_e( 'Exportar Configuración (JSON)', 'wasapchatwp' ); ?></h2>
				<p><?php esc_html_e( 'Descarga una copia de seguridad de todos los ajustes actuales de WasapChatWP en formato JSON seguro.', 'wasapchatwp' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wcwp_export_json">
					<?php wp_nonce_field( 'wcwp_export_json', 'wcwp_export_nonce' ); ?>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Descargar JSON', 'wasapchatwp' ); ?></button>
				</form>
			</div>

			<div class="wcwp-card">
				<h2><?php esc_html_e( 'Importar Configuración (JSON)', 'wasapchatwp' ); ?></h2>
				<p><?php esc_html_e( 'Sube un archivo JSON exportado previamente desde WasapChatWP (máximo 512 KB).', 'wasapchatwp' ); ?></p>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wcwp_import_json">
					<?php wp_nonce_field( 'wcwp_import_json', 'wcwp_import_nonce' ); ?>
					<p><input type="file" name="wcwp_import_file" accept=".json,application/json" required></p>
					<button type="submit" class="button button-secondary"><?php esc_html_e( 'Importar JSON', 'wasapchatwp' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Pestaña discreta de Soporte e Información del Plugin.
	 */
	private function render_tab_support(): void {
		global $wp_version;
		$hpos_status = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
			? __( 'Activo', 'wasapchatwp' )
			: __( 'Inactivo / Legacy', 'wasapchatwp' );
		?>
		<div class="wcwp-grid-2">
			<div class="wcwp-card">
				<h2><?php esc_html_e( 'Información y Soporte', 'wasapchatwp' ); ?></h2>
				<p><strong><?php esc_html_e( 'Plugin:', 'wasapchatwp' ); ?></strong> WasapChatWP v<?php echo esc_html( WCWP_VERSION ); ?></p>
				<p><strong><?php esc_html_e( 'Autor:', 'wasapchatwp' ); ?></strong> Abel Daza</p>
				<p><strong><?php esc_html_e( 'Contacto / Soporte WhatsApp:', 'wasapchatwp' ); ?></strong> <?php echo esc_html( WCWP_SUPPORT_PHONE ); ?></p>
				<p>
					<a href="<?php echo esc_url( WCWP_SUPPORT_URL ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
						<?php esc_html_e( 'Contactar soporte por WhatsApp', 'wasapchatwp' ); ?>
					</a>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wcwp_check_update' ), 'wcwp_check_update', 'wcwp_update_nonce' ) ); ?>" class="button" style="margin-left:6px;">
						<?php esc_html_e( 'Buscar actualizaciones', 'wasapchatwp' ); ?>
					</a>
				</p>
			</div>

			<div class="wcwp-card">
				<h2><?php esc_html_e( 'Estado del Entorno', 'wasapchatwp' ); ?></h2>
				<ul class="wcwp-env-list">
					<li><strong>WordPress:</strong> <?php echo esc_html( $wp_version ); ?></li>
					<li><strong>PHP:</strong> <?php echo esc_html( PHP_VERSION ); ?></li>
					<li><strong>WooCommerce:</strong> <?php echo Plugin::is_woocommerce_active() ? esc_html( defined( 'WC_VERSION' ) ? WC_VERSION : 'Activo' ) : esc_html__( 'No activo', 'wasapchatwp' ); ?></li>
					<li><strong>WooCommerce HPOS:</strong> <?php echo esc_html( $hpos_status ); ?></li>
					<li><strong><?php esc_html_e( 'Zona horaria:', 'wasapchatwp' ); ?></strong> <?php echo esc_html( wp_timezone_string() ); ?></li>
					<li><strong><?php esc_html_e( 'Idioma detectado:', 'wasapchatwp' ); ?></strong> <?php echo esc_html( Plugin::get_current_language() ); ?></li>
				</ul>
			</div>
		</div>
		<?php
	}
}
