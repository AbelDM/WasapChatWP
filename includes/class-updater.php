<?php
/**
 * Sistema de actualizaciones automáticas desde GitHub (wp-plugins-updates).
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Conecta WasapChatWP con el repositorio central de manifiestos de actualizaciones.
 */
final class Updater {

	/**
	 * Clave del transient para cachear el manifiesto remoto.
	 */
	private const CACHE_KEY = 'wcwp_remote_update_info';

	/**
	 * Tiempo de caché en segundos (12 horas).
	 */
	private const CACHE_TTL = 43200;

	/**
	 * Registra los hooks de actualización nativa de WordPress.
	 */
	public function __construct() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'purge_cache' ), 10, 2 );
		add_filter( 'plugin_action_links_' . WCWP_PLUGIN_BASENAME, array( $this, 'add_check_update_link' ) );
		add_action( 'admin_post_wcwp_check_update', array( $this, 'handle_manual_check' ) );
		add_action( 'admin_notices', array( $this, 'render_manual_check_notice' ) );
	}

	/**
	 * Obtiene el manifiesto info.json desde GitHub con caché en transient.
	 *
	 * @param bool $force_refresh Si es true, ignora la caché.
	 * @return object|null
	 */
	public function get_remote_info( bool $force_refresh = false ): ?object {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_object( $cached ) ) {
				return $cached;
			}
			if ( 'error' === $cached ) {
				return null;
			}
		}

		if ( ! wp_http_validate_url( WCWP_UPDATE_URL ) ) {
			return null;
		}

		$response = wp_remote_get(
			WCWP_UPDATE_URL,
			array(
				'timeout'   => 10,
				'sslverify' => true,
				'headers'   => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			set_transient( self::CACHE_KEY, 'error', 1800 );
			return null;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body );

		if ( ! is_object( $data ) || empty( $data->version ) || empty( $data->download_url ) ) {
			set_transient( self::CACHE_KEY, 'error', 1800 );
			return null;
		}

		set_transient( self::CACHE_KEY, $data, self::CACHE_TTL );
		return $data;
	}

	/**
	 * Inyecta la actualización disponible en el transient nativo de WordPress.
	 *
	 * @param mixed $transient Objeto transient de actualizaciones de plugins.
	 * @return mixed
	 */
	public function check_for_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$remote = $this->get_remote_info();
		if ( ! $remote ) {
			return $transient;
		}

		$is_newer    = version_compare( WCWP_VERSION, (string) $remote->version, '<' );
		$wp_ok       = empty( $remote->requires ) || version_compare( get_bloginfo( 'version' ), (string) $remote->requires, '>=' );
		$php_ok      = empty( $remote->requires_php ) || version_compare( PHP_VERSION, (string) $remote->requires_php, '>=' );
		$download_ok = wp_http_validate_url( (string) $remote->download_url );

		$icons = $this->get_plugin_icons( $remote );

		$item               = new \stdClass();
		$item->slug         = 'wasapchatwp';
		$item->plugin       = WCWP_PLUGIN_BASENAME;
		$item->new_version  = sanitize_text_field( (string) $remote->version );
		$item->url          = esc_url_raw( (string) ( $remote->homepage ?? 'https://github.com/AbelDM/WasapChatWP' ) );
		$item->package      = esc_url_raw( (string) $remote->download_url );
		$item->tested       = sanitize_text_field( (string) ( $remote->tested ?? '' ) );
		$item->requires     = sanitize_text_field( (string) ( $remote->requires ?? '' ) );
		$item->requires_php = sanitize_text_field( (string) ( $remote->requires_php ?? '' ) );
		$item->icons        = $icons;

		if ( $is_newer && $wp_ok && $php_ok && $download_ok ) {
			$transient->response[ WCWP_PLUGIN_BASENAME ] = $item;
			unset( $transient->no_update[ WCWP_PLUGIN_BASENAME ] );
		} else {
			unset( $transient->response[ WCWP_PLUGIN_BASENAME ] );
			$transient->no_update[ WCWP_PLUGIN_BASENAME ] = $item;
		}

		return $transient;
	}

	/**
	 * Proporciona los detalles de la versión para el modal nativo de WordPress ("Ver detalles").
	 *
	 * @param mixed  $result Resultado actual.
	 * @param string $action Acción solicitada.
	 * @param object $args   Argumentos de la solicitud.
	 * @return mixed
	 */
	public function plugin_info( $result, string $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || ( $args->slug ?? '' ) !== 'wasapchatwp' ) {
			return $result;
		}

		$remote = $this->get_remote_info();
		if ( ! $remote ) {
			return $result;
		}

		$info                = new \stdClass();
		$info->name          = sanitize_text_field( (string) ( $remote->name ?? 'WasapChatWP' ) );
		$info->slug          = 'wasapchatwp';
		$info->version       = sanitize_text_field( (string) $remote->version );
		$info->author        = wp_kses_post( (string) ( $remote->author ?? 'Abel Daza' ) );
		$info->homepage      = esc_url_raw( (string) ( $remote->homepage ?? 'https://github.com/AbelDM/WasapChatWP' ) );
		$info->requires      = sanitize_text_field( (string) ( $remote->requires ?? '6.4' ) );
		$info->tested        = sanitize_text_field( (string) ( $remote->tested ?? '' ) );
		$info->requires_php  = sanitize_text_field( (string) ( $remote->requires_php ?? '8.1' ) );
		$info->last_updated  = sanitize_text_field( (string) ( $remote->last_updated ?? '' ) );
		$info->download_link = esc_url_raw( (string) $remote->download_url );
		$info->icons         = $this->get_plugin_icons( $remote );
		$info->sections      = array();

		if ( isset( $remote->sections ) && is_object( $remote->sections ) ) {
			foreach ( get_object_vars( $remote->sections ) as $key => $html ) {
				$info->sections[ sanitize_key( $key ) ] = wp_kses_post( (string) $html );
			}
		}

		return $info;
	}

	/**
	 * Limpia la caché tras completar una actualización del plugin.
	 *
	 * @param \WP_Upgrader         $upgrader Instancia del actualizador.
	 * @param array<string, mixed> $options  Opciones del proceso.
	 */
	public function purge_cache( $upgrader, array $options ): void {
		if ( 'update' === ( $options['action'] ?? '' ) && 'plugin' === ( $options['type'] ?? '' ) ) {
			delete_transient( self::CACHE_KEY );
		}
	}

	/**
	 * Añade enlace directo "Buscar actualización" en plugins.php.
	 *
	 * @param array<int, string> $links Enlaces actuales.
	 * @return array<int, string>
	 */
	public function add_check_update_link( array $links ): array {
		$check_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=wcwp_check_update' ),
			'wcwp_check_update',
			'wcwp_update_nonce'
		);

		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $check_url ),
			esc_html__( 'Buscar actualizaciones', 'wasapchatwp' )
		);

		return $links;
	}

	/**
	 * Devuelve el mapa de íconos del plugin para WordPress (plugins.php, update-core.php y modal).
	 *
	 * @param object $remote Manifiesto remoto.
	 * @return array<string, string>
	 */
	private function get_plugin_icons( object $remote ): array {
		$fallback = esc_url_raw( WCWP_PLUGIN_URL . 'assets/images/icon.svg' );

		if ( isset( $remote->icons ) && is_object( $remote->icons ) ) {
			$icons = array();
			foreach ( array( 'svg', '2x', '1x', 'default' ) as $size ) {
				if ( ! empty( $remote->icons->$size ) && wp_http_validate_url( (string) $remote->icons->$size ) ) {
					$icons[ $size ] = esc_url_raw( (string) $remote->icons->$size );
				}
			}
			if ( ! empty( $icons ) ) {
				return $icons;
			}
		}

		return array(
			'svg'     => $fallback,
			'1x'      => $fallback,
			'2x'      => $fallback,
			'default' => $fallback,
		);
	}

	/**
	 * Procesa la comprobación manual de actualizaciones.
	 */
	public function handle_manual_check(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para comprobar actualizaciones.', 'wasapchatwp' ), 403 );
		}

		check_admin_referer( 'wcwp_check_update', 'wcwp_update_nonce' );

		delete_transient( self::CACHE_KEY );
		$remote = $this->get_remote_info( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();

		$status = 'error';
		$ver    = '';

		if ( $remote && ! empty( $remote->version ) ) {
			$ver    = sanitize_text_field( (string) $remote->version );
			$status = version_compare( WCWP_VERSION, $ver, '<' ) ? 'available' : 'latest';
		}

		$referer  = wp_get_referer();
		$redirect = $referer ? $referer : admin_url( 'plugins.php' );

		wp_safe_redirect(
			add_query_arg(
				array(
					'wcwp_update_status' => $status,
					'wcwp_remote_ver'    => $ver,
				),
				$redirect
			)
		);
		exit;
	}

	/**
	 * Muestra el aviso inmediato tras una comprobación manual.
	 */
	public function render_manual_check_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['wcwp_update_status'] ) ? sanitize_key( wp_unslash( $_GET['wcwp_update_status'] ) ) : '';
		if ( '' === $status ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$remote_ver = isset( $_GET['wcwp_remote_ver'] ) ? sanitize_text_field( wp_unslash( $_GET['wcwp_remote_ver'] ) ) : '';

		if ( 'available' === $status ) {
			printf(
				'<div class="notice notice-info is-dismissible"><p>%s</p></div>',
				sprintf(
					/* translators: %s: Nueva versión disponible. */
					esc_html__( 'WasapChatWP: Nueva versión %s disponible. Puedes actualizarla directamente desde la lista de plugins.', 'wasapchatwp' ),
					'<strong>' . esc_html( $remote_ver ) . '</strong>'
				)
			);
		} elseif ( 'latest' === $status ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				sprintf(
					/* translators: %s: Versión instalada. */
					esc_html__( 'WasapChatWP está actualizado (v%s).', 'wasapchatwp' ),
					esc_html( WCWP_VERSION )
				)
			);
		} else {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'WasapChatWP: No se pudo consultar el servidor de actualizaciones en este momento.', 'wasapchatwp' ) . '</p></div>';
		}
	}
}
