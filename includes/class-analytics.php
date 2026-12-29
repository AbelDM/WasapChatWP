<?php
/**
 * Analítica interna, captura de leads (wp_wcwp_leads), REST API endurecida,
 * Webhooks SSRF-safe y exportación CSV.
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Gestiona la tabla personalizada, endpoints REST, rate limiting, webhooks y dashboard KPI.
 */
final class Analytics {

	/**
	 * Límite de peticiones por IP en la ventana de tiempo.
	 */
	private const RATE_LIMIT_MAX    = 20;
	private const RATE_LIMIT_WINDOW = 600; // 10 minutos.

	/**
	 * Registra endpoints REST y acciones administrativas.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_post_wcwp_export_csv', array( $this, 'handle_export_csv' ) );
	}

	/**
	 * Nombre de la tabla personalizada con prefijo de WordPress.
	 */
	public static function get_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'wcwp_leads';
	}

	/**
	 * Crea o actualiza la tabla wp_wcwp_leads mediante dbDelta.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			event_type VARCHAR(20) NOT NULL DEFAULT 'click',
			agent_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			agent_name VARCHAR(150) NOT NULL DEFAULT '',
			lead_name VARCHAR(150) NOT NULL DEFAULT '',
			lead_email VARCHAR(190) NOT NULL DEFAULT '',
			lead_message TEXT NULL,
			page_url VARCHAR(500) NOT NULL DEFAULT '',
			page_title VARCHAR(255) NOT NULL DEFAULT '',
			device VARCHAR(20) NOT NULL DEFAULT 'desktop',
			source VARCHAR(50) NOT NULL DEFAULT 'widget',
			ip_hash CHAR(64) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_event_type (event_type),
			KEY idx_agent_id (agent_id),
			KEY idx_created_at (created_at),
			KEY idx_device (device)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Registra las rutas de la REST API.
	 */
	public function register_routes(): void {
		// Endpoint público protegido contra spam (honeypot + rate-limit + Origin/Referer).
		register_rest_route(
			'wasapchatwp/v1',
			'/track',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_track_request' ),
				'permission_callback' => '__return_true',
			)
		);

		// Endpoint privado para el bloque de Gutenberg (solo administradores con X-WP-Nonce).
		register_rest_route(
			'wasapchatwp/v1',
			'/agents',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'handle_get_agents' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Devuelve la lista simplificada de agentes para el selector de Gutenberg.
	 */
	public function handle_get_agents(): \WP_REST_Response {
		$agents = Plugin::get_agents();
		$list   = array();

		foreach ( $agents as $agent ) {
			$list[] = array(
				'id'   => (int) $agent['id'],
				'name' => (string) $agent['name'],
				'role' => (string) $agent['role'],
			);
		}

		return new \WP_REST_Response( $list, 200 );
	}

	/**
	 * Procesa registros de clics y leads del formulario Pre-Chat.
	 */
	public function handle_track_request( \WP_REST_Request $request ): \WP_REST_Response {
		// 1. Validación de Origin / Referer cuando está presente.
		if ( ! $this->validate_origin_referer( $request ) ) {
			return new \WP_REST_Response( array( 'status' => 'forbidden_origin' ), 403 );
		}

		// 2. Protección Honeypot anti-bot.
		$honeypot = (string) $request->get_param( 'wcwp_hp_website' );
		if ( '' !== trim( $honeypot ) ) {
			// Respuesta silenciosa 200 para no revelar la trampa al bot.
			return new \WP_REST_Response( array( 'status' => 'ok' ), 200 );
		}

		// 3. Rate Limiting por hash de IP mediante transients.
		$ip_hash = $this->get_client_ip_hash();
		if ( $this->is_rate_limited( $ip_hash ) ) {
			return new \WP_REST_Response( array( 'status' => 'rate_limited' ), 429 );
		}

		// 4. Sanitización estricta de entrada.
		$event_type = sanitize_key( (string) $request->get_param( 'event_type' ) );
		if ( ! in_array( $event_type, array( 'click', 'lead' ), true ) ) {
			$event_type = 'click';
		}

		$agent_id     = absint( $request->get_param( 'agent_id' ) );
		$agent_name   = mb_substr( sanitize_text_field( (string) $request->get_param( 'agent_name' ) ), 0, 150 );
		$lead_name    = mb_substr( sanitize_text_field( (string) $request->get_param( 'lead_name' ) ), 0, 150 );
		$lead_email   = mb_substr( sanitize_email( (string) $request->get_param( 'lead_email' ) ), 0, 190 );
		$lead_message = mb_substr( sanitize_textarea_field( (string) $request->get_param( 'lead_message' ) ), 0, 2000 );
		$page_url     = mb_substr( esc_url_raw( (string) $request->get_param( 'page_url' ) ), 0, 500 );
		$page_title   = mb_substr( sanitize_text_field( (string) $request->get_param( 'page_title' ) ), 0, 255 );
		$device       = sanitize_key( (string) $request->get_param( 'device' ) );
		$source       = mb_substr( sanitize_key( (string) $request->get_param( 'source' ) ), 0, 50 );

		if ( ! in_array( $device, array( 'desktop', 'tablet', 'mobile' ), true ) ) {
			$device = 'desktop';
		}

		if ( '' === $source ) {
			$source = 'widget';
		}

		// 5. Inserción preparada en wp_wcwp_leads.
		global $wpdb;
		$table_name = self::get_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table_name,
			array(
				'event_type'   => $event_type,
				'agent_id'     => $agent_id,
				'agent_name'   => $agent_name,
				'lead_name'    => $lead_name,
				'lead_email'   => $lead_email,
				'lead_message' => $lead_message,
				'page_url'     => $page_url,
				'page_title'   => $page_title,
				'device'       => $device,
				'source'       => $source,
				'ip_hash'      => $ip_hash,
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		$insert_id = (int) $wpdb->insert_id;

		// 6. Disparo asíncrono de Webhook (solo leads, validado contra SSRF).
		if ( 'lead' === $event_type ) {
			$this->dispatch_webhook(
				array(
					'lead_id'      => $insert_id,
					'event'        => 'wasapchatwp_lead',
					'agent_id'     => $agent_id,
					'agent_name'   => $agent_name,
					'lead_name'    => $lead_name,
					'lead_email'   => $lead_email,
					'lead_message' => $lead_message,
					'page_url'     => $page_url,
					'page_title'   => $page_title,
					'device'       => $device,
					'site'         => home_url(),
					'created_at'   => gmdate( 'c' ),
				)
			);
		}

		return new \WP_REST_Response(
			array(
				'status' => 'ok',
				'id'     => $insert_id,
			),
			200
		);
	}

	/**
	 * Valida que Origin o Referer coincidan con el host del sitio cuando están presentes.
	 */
	private function validate_origin_referer( \WP_REST_Request $request ): bool {
		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_string( $site_host ) || '' === $site_host ) {
			return true;
		}

		$origin  = $request->get_header( 'origin' );
		$referer = $request->get_header( 'referer' );

		if ( is_string( $origin ) && '' !== $origin ) {
			$origin_host = wp_parse_url( $origin, PHP_URL_HOST );
			if ( ! is_string( $origin_host ) || strtolower( $origin_host ) !== strtolower( $site_host ) ) {
				return false;
			}
		}

		if ( is_string( $referer ) && '' !== $referer ) {
			$ref_host = wp_parse_url( $referer, PHP_URL_HOST );
			if ( ! is_string( $ref_host ) || strtolower( $ref_host ) !== strtolower( $site_host ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Genera un hash SHA-256 anónimo de la IP del visitante (privacidad RGPD + rate limit).
	 */
	private function get_client_ip_hash(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		return hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
	}

	/**
	 * Rate limiter basado en transients de WordPress.
	 */
	private function is_rate_limited( string $ip_hash ): bool {
		$key   = 'wcwp_rl_' . substr( $ip_hash, 0, 24 );
		$count = absint( get_transient( $key ) );

		if ( $count >= self::RATE_LIMIT_MAX ) {
			return true;
		}

		set_transient( $key, $count + 1, self::RATE_LIMIT_WINDOW );
		return false;
	}

	/**
	 * Envía el lead al Webhook de forma asíncrona no bloqueante validando contra SSRF.
	 *
	 * @param array<string, mixed> $payload Datos del lead.
	 */
	private function dispatch_webhook( array $payload ): void {
		$settings = Plugin::get_settings();
		if ( empty( $settings['webhook_enabled'] ) || empty( $settings['webhook_url'] ) ) {
			return;
		}

		$url = (string) $settings['webhook_url'];
		if ( ! wp_http_validate_url( $url ) ) {
			return;
		}

		$json_body = (string) wp_json_encode( $payload );
		$headers   = array(
			'Content-Type' => 'application/json; charset=utf-8',
		);

		if ( ! empty( $settings['webhook_secret'] ) ) {
			$headers['X-WCWP-Signature'] = hash_hmac( 'sha256', $json_body, (string) $settings['webhook_secret'] );
		}

		wp_remote_post(
			$url,
			array(
				'timeout'  => 5,
				'blocking' => false,
				'headers'  => $headers,
				'body'     => $json_body,
			)
		);
	}

	/**
	 * Exporta los registros de wp_wcwp_leads a CSV con protección contra CSV Formula Injection.
	 */
	public function handle_export_csv(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para exportar leads.', 'wasapchatwp' ), 403 );
		}

		check_admin_referer( 'wcwp_export_csv', 'wcwp_csv_nonce' );

		global $wpdb;
		$table_name = self::get_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, event_type, agent_name, lead_name, lead_email, lead_message, page_url, device, source, created_at FROM {$table_name} ORDER BY id DESC LIMIT %d",
				5000
			),
			ARRAY_A
		);

		$filename = 'wasapchatwp-leads-' . gmdate( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		// BOM UTF-8 para correcta apertura en Excel.
		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv( $output, array( 'ID', 'Tipo', 'Agente', 'Nombre', 'Email', 'Mensaje', 'Página', 'Dispositivo', 'Origen', 'Fecha' ) );

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				fputcsv(
					$output,
					array(
						(int) $row['id'],
						$this->escape_csv_cell( (string) $row['event_type'] ),
						$this->escape_csv_cell( (string) $row['agent_name'] ),
						$this->escape_csv_cell( (string) $row['lead_name'] ),
						$this->escape_csv_cell( (string) $row['lead_email'] ),
						$this->escape_csv_cell( (string) $row['lead_message'] ),
						$this->escape_csv_cell( (string) $row['page_url'] ),
						$this->escape_csv_cell( (string) $row['device'] ),
						$this->escape_csv_cell( (string) $row['source'] ),
						$this->escape_csv_cell( (string) $row['created_at'] ),
					)
				);
			}
		}

		fclose( $output );
		exit;
	}

	/**
	 * Previene CSV Injection (Excel formulas) anteponiendo comilla simple a prefijos peligrosos.
	 */
	private function escape_csv_cell( string $value ): string {
		$value = str_replace( array( "\r", "\n" ), ' ', $value );
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Renderiza el Dashboard de Analítica y Leads en el panel de administración.
	 */
	public function render_dashboard(): void {
		global $wpdb;
		$table_name = self::get_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_clicks = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE event_type = %s", 'click' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_leads = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE event_type = %s", 'lead' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$mobile_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE device = %s", 'mobile' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$top_agent = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT agent_name, COUNT(*) AS total FROM {$table_name} WHERE agent_name != %s GROUP BY agent_name ORDER BY total DESC LIMIT 1",
				''
			),
			ARRAY_A
		);

		$filter = isset( $_GET['event_type'] ) ? sanitize_key( wp_unslash( $_GET['event_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $filter, array( 'click', 'lead' ), true ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$recent = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table_name} WHERE event_type = %s ORDER BY id DESC LIMIT %d",
					$filter,
					50
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$recent = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table_name} ORDER BY id DESC LIMIT %d",
					50
				),
				ARRAY_A
			);
		}

		$total_events = $total_clicks + $total_leads;
		$mobile_pct   = $total_events > 0 ? round( ( $mobile_count / $total_events ) * 100 ) : 0;
		?>
		<div class="wcwp-card">
			<div class="wcwp-card-head">
				<h2><?php esc_html_e( 'Analítica de Conversiones y Leads', 'wasapchatwp' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wcwp_export_csv">
					<?php wp_nonce_field( 'wcwp_export_csv', 'wcwp_csv_nonce' ); ?>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Exportar CSV', 'wasapchatwp' ); ?></button>
				</form>
			</div>

			<div class="wcwp-kpi-grid">
				<div class="wcwp-kpi-card">
					<div class="wcwp-kpi-label"><?php esc_html_e( 'Clics Totales', 'wasapchatwp' ); ?></div>
					<div class="wcwp-kpi-value"><?php echo (int) $total_clicks; ?></div>
				</div>
				<div class="wcwp-kpi-card">
					<div class="wcwp-kpi-label"><?php esc_html_e( 'Leads Pre-Chat', 'wasapchatwp' ); ?></div>
					<div class="wcwp-kpi-value"><?php echo (int) $total_leads; ?></div>
				</div>
				<div class="wcwp-kpi-card">
					<div class="wcwp-kpi-label"><?php esc_html_e( 'Agente más contactado', 'wasapchatwp' ); ?></div>
					<div class="wcwp-kpi-value" style="font-size:18px;"><?php echo esc_html( $top_agent['agent_name'] ?? '—' ); ?></div>
				</div>
				<div class="wcwp-kpi-card">
					<div class="wcwp-kpi-label"><?php esc_html_e( 'Tráfico Móvil', 'wasapchatwp' ); ?></div>
					<div class="wcwp-kpi-value"><?php echo (int) $mobile_pct; ?>%</div>
				</div>
			</div>

			<p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wasapchatwp&tab=analytics' ) ); ?>" class="button <?php echo '' === $filter ? 'button-primary' : ''; ?>"><?php esc_html_e( 'Todos', 'wasapchatwp' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wasapchatwp&tab=analytics&event_type=lead' ) ); ?>" class="button <?php echo 'lead' === $filter ? 'button-primary' : ''; ?>"><?php esc_html_e( 'Solo Leads', 'wasapchatwp' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wasapchatwp&tab=analytics&event_type=click' ) ); ?>" class="button <?php echo 'click' === $filter ? 'button-primary' : ''; ?>"><?php esc_html_e( 'Solo Clics', 'wasapchatwp' ); ?></a>
			</p>

			<?php if ( empty( $recent ) ) : ?>
				<div class="wcwp-empty-state">
					<p><?php esc_html_e( 'Todavía no hay registros de clics ni leads capturados.', 'wasapchatwp' ); ?></p>
				</div>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Fecha', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Tipo', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Agente', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Lead (Nombre / Email)', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Consulta', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Página', 'wasapchatwp' ); ?></th>
							<th><?php esc_html_e( 'Dispositivo', 'wasapchatwp' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $recent as $row ) : ?>
							<tr>
								<td><?php echo esc_html( (string) $row['created_at'] ); ?></td>
								<td><span class="wcwp-badge <?php echo 'lead' === $row['event_type'] ? 'wcwp-badge-online' : ''; ?>"><?php echo esc_html( strtoupper( (string) $row['event_type'] ) ); ?></span></td>
								<td><?php echo esc_html( (string) $row['agent_name'] ); ?></td>
								<td>
									<?php echo esc_html( (string) $row['lead_name'] ?: '—' ); ?>
									<?php if ( ! empty( $row['lead_email'] ) ) : ?>
										<br><small><?php echo esc_html( (string) $row['lead_email'] ); ?></small>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( wp_trim_words( (string) $row['lead_message'], 14 ) ?: '—' ); ?></td>
								<td>
									<?php if ( ! empty( $row['page_url'] ) ) : ?>
										<a href="<?php echo esc_url( (string) $row['page_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( wp_trim_words( (string) ( $row['page_title'] ?: $row['page_url'] ), 6 ) ); ?></a>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( ucfirst( (string) $row['device'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
