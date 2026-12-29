<?php
/**
 * Custom Post Type privado para gestión multi-agente de WasapChatWP.
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Registra el CPT wcwp_agent y sus metaboxes de perfil, horarios y targeting.
 */
final class Agents_CPT {

	/**
	 * Registra los hooks del CPT.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_wcwp_agent', array( $this, 'save_meta' ), 10, 2 );
		add_filter( 'manage_wcwp_agent_posts_columns', array( $this, 'custom_columns' ) );
		add_action( 'manage_wcwp_agent_posts_custom_column', array( $this, 'render_custom_column' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_cpt_assets' ) );
	}

	/**
	 * Registra el Custom Post Type privado wcwp_agent.
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'               => __( 'Agentes de WhatsApp', 'wasapchatwp' ),
			'singular_name'      => __( 'Agente', 'wasapchatwp' ),
			'menu_name'          => __( 'Agentes', 'wasapchatwp' ),
			'add_new'            => __( 'Añadir agente', 'wasapchatwp' ),
			'add_new_item'       => __( 'Añadir nuevo agente', 'wasapchatwp' ),
			'edit_item'          => __( 'Editar agente', 'wasapchatwp' ),
			'new_item'           => __( 'Nuevo agente', 'wasapchatwp' ),
			'view_item'          => __( 'Ver agente', 'wasapchatwp' ),
			'search_items'       => __( 'Buscar agentes', 'wasapchatwp' ),
			'not_found'          => __( 'No se encontraron agentes. Crea el primero para activar el chat.', 'wasapchatwp' ),
			'not_found_in_trash' => __( 'No hay agentes en la papelera.', 'wasapchatwp' ),
		);

		register_post_type(
			'wcwp_agent',
			array(
				'labels'              => $labels,
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => 'wasapchatwp',
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'show_in_rest'        => false,
				'supports'            => array( 'title', 'page-attributes' ),
				'capability_type'     => 'post',
				'capabilities'        => array(
					'edit_post'          => 'manage_options',
					'read_post'          => 'manage_options',
					'delete_post'        => 'manage_options',
					'edit_posts'         => 'manage_options',
					'edit_others_posts'  => 'manage_options',
					'publish_posts'      => 'manage_options',
					'read_private_posts' => 'manage_options',
					'create_posts'       => 'manage_options',
				),
				'map_meta_cap'        => false,
			)
		);
	}

	/**
	 * Carga el selector de medios y estilos solo en pantallas del CPT wcwp_agent.
	 */
	public function enqueue_cpt_assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || 'wcwp_agent' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wcwp-admin', WCWP_PLUGIN_URL . 'assets/css/admin.css', array(), WCWP_VERSION );
		wp_enqueue_script( 'wcwp-admin', WCWP_PLUGIN_URL . 'assets/js/admin.js', array(), WCWP_VERSION, true );
	}

	/**
	 * Añade metaboxes al editor del agente.
	 */
	public function add_meta_boxes(): void {
		add_meta_box(
			'wcwp_agent_details',
			__( 'Información del Agente de WhatsApp', 'wasapchatwp' ),
			array( $this, 'render_details_metabox' ),
			'wcwp_agent',
			'normal',
			'high'
		);

		add_meta_box(
			'wcwp_agent_button_style',
			__( 'Button Style (Estilo del Botón Shortcode)', 'wasapchatwp' ),
			array( $this, 'render_button_style_metabox' ),
			'wcwp_agent',
			'normal',
			'high'
		);

		add_meta_box(
			'wcwp_agent_schedule',
			__( 'Horarios de Disponibilidad (Turnos Partidos)', 'wasapchatwp' ),
			array( $this, 'render_schedule_metabox' ),
			'wcwp_agent',
			'normal',
			'default'
		);

		add_meta_box(
			'wcwp_agent_shortcode',
			__( 'Shortcode Directo', 'wasapchatwp' ),
			array( $this, 'render_shortcode_metabox' ),
			'wcwp_agent',
			'side',
			'default'
		);
	}

	/**
	 * Códigos telefónicos frecuentes para selector de país.
	 *
	 * @return array<string, string>
	 */
	private function get_country_codes(): array {
		return array(
			'+51'  => 'Perú (+51)',
			'+52'  => 'México (+52)',
			'+34'  => 'España (+34)',
			'+57'  => 'Colombia (+57)',
			'+54'  => 'Argentina (+54)',
			'+56'  => 'Chile (+56)',
			'+593' => 'Ecuador (+593)',
			'+591' => 'Bolivia (+591)',
			'+595' => 'Paraguay (+595)',
			'+598' => 'Uruguay (+598)',
			'+58'  => 'Venezuela (+58)',
			'+502' => 'Guatemala (+502)',
			'+503' => 'El Salvador (+503)',
			'+504' => 'Honduras (+504)',
			'+505' => 'Nicaragua (+505)',
			'+506' => 'Costa Rica (+506)',
			'+507' => 'Panamá (+507)',
			'+1'   => 'Estados Unidos / Canadá (+1)',
			'+55'  => 'Brasil (+55)',
			'+44'  => 'Reino Unido (+44)',
			'+33'  => 'Francia (+33)',
			'+49'  => 'Alemania (+49)',
			'+39'  => 'Italia (+39)',
			'+351' => 'Portugal (+351)',
			''     => __( 'Otro (escribir código completo en el número)', 'wasapchatwp' ),
		);
	}

	/**
	 * Renderiza el metabox de perfil del agente.
	 */
	public function render_details_metabox( \WP_Post $post ): void {
		wp_nonce_field( 'wcwp_save_agent_meta', 'wcwp_agent_nonce' );

		$role          = (string) get_post_meta( $post->ID, '_wcwp_role', true );
		$country_code  = (string) get_post_meta( $post->ID, '_wcwp_country_code', true );
		$phone         = (string) get_post_meta( $post->ID, '_wcwp_phone', true );
		$message       = (string) get_post_meta( $post->ID, '_wcwp_message', true );
		$status_mode   = (string) get_post_meta( $post->ID, '_wcwp_status_mode', true );
		$avatar_id     = absint( get_post_meta( $post->ID, '_wcwp_avatar_id', true ) );
		$prechat_mode  = (string) get_post_meta( $post->ID, '_wcwp_prechat_mode', true );
		$in_rr         = get_post_meta( $post->ID, '_wcwp_in_round_robin', true );
		$languages     = (string) get_post_meta( $post->ID, '_wcwp_languages', true );

		if ( '' === $status_mode ) {
			$status_mode = 'always';
		}
		if ( '' === $prechat_mode ) {
			$prechat_mode = 'inherit';
		}
		$in_rr_checked = '' === $in_rr ? true : (bool) $in_rr;
		$avatar_url    = $avatar_id > 0 ? (string) wp_get_attachment_image_url( $avatar_id, 'thumbnail' ) : '';
		?>
		<div class="wcwp-metabox-grid">
			<p class="wcwp-field">
				<label for="wcwp_role"><strong><?php esc_html_e( 'Cargo / Etiqueta', 'wasapchatwp' ); ?></strong></label>
				<input type="text" id="wcwp_role" name="wcwp_role" value="<?php echo esc_attr( $role ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Ej. Soporte Técnico, Ventas', 'wasapchatwp' ); ?>">
			</p>

			<p class="wcwp-field">
				<label for="wcwp_country_code"><strong><?php esc_html_e( 'Número de WhatsApp', 'wasapchatwp' ); ?></strong></label>
				<span class="wcwp-phone-row">
					<select id="wcwp_country_code" name="wcwp_country_code">
						<?php foreach ( $this->get_country_codes() as $code => $label ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $country_code, $code ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<input type="tel" id="wcwp_phone" name="wcwp_phone" value="<?php echo esc_attr( $phone ); ?>" class="regular-text" placeholder="994447715" pattern="[0-9+\s\-]+" required>
				</span>
				<span class="description"><?php esc_html_e( 'Solo dígitos y opcionalmente +. Se normalizará automáticamente para enlaces wa.me.', 'wasapchatwp' ); ?></span>
			</p>

			<p class="wcwp-field">
				<label for="wcwp_status_mode"><strong><?php esc_html_e( 'Estado de disponibilidad', 'wasapchatwp' ); ?></strong></label>
				<select id="wcwp_status_mode" name="wcwp_status_mode">
					<option value="always" <?php selected( $status_mode, 'always' ); ?>><?php esc_html_e( 'Siempre disponible', 'wasapchatwp' ); ?></option>
					<option value="schedule" <?php selected( $status_mode, 'schedule' ); ?>><?php esc_html_e( 'Según horario semanal', 'wasapchatwp' ); ?></option>
					<option value="online" <?php selected( $status_mode, 'online' ); ?>><?php esc_html_e( 'Forzar En línea', 'wasapchatwp' ); ?></option>
					<option value="offline" <?php selected( $status_mode, 'offline' ); ?>><?php esc_html_e( 'Forzar Desconectado', 'wasapchatwp' ); ?></option>
				</select>
			</p>

			<p class="wcwp-field">
				<label><strong><?php esc_html_e( 'Avatar / Foto del agente', 'wasapchatwp' ); ?></strong></label>
				<span class="wcwp-avatar-uploader">
					<input type="hidden" id="wcwp_avatar_id" name="wcwp_avatar_id" value="<?php echo esc_attr( (string) $avatar_id ); ?>">
					<img id="wcwp_avatar_preview" src="<?php echo esc_url( $avatar_url ); ?>" alt="" style="width:56px;height:56px;border-radius:50%;object-fit:cover;<?php echo '' === $avatar_url ? 'display:none;' : ''; ?>">
					<button type="button" class="button wcwp-upload-media" data-target-input="#wcwp_avatar_id" data-target-preview="#wcwp_avatar_preview"><?php esc_html_e( 'Seleccionar imagen', 'wasapchatwp' ); ?></button>
					<button type="button" class="button wcwp-remove-media" data-target-input="#wcwp_avatar_id" data-target-preview="#wcwp_avatar_preview" style="<?php echo '' === $avatar_url ? 'display:none;' : ''; ?>"><?php esc_html_e( 'Quitar', 'wasapchatwp' ); ?></button>
				</span>
			</p>

			<p class="wcwp-field wcwp-field-full">
				<label for="wcwp_message"><strong><?php esc_html_e( 'Mensaje predefinido personalizado', 'wasapchatwp' ); ?></strong></label>
				<textarea id="wcwp_message" name="wcwp_message" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'Si se deja vacío, usará el mensaje global. Variables: {site_name}, {page_title}, {page_url}', 'wasapchatwp' ); ?>"><?php echo esc_textarea( $message ); ?></textarea>
			</p>

			<p class="wcwp-field">
				<label for="wcwp_prechat_mode"><strong><?php esc_html_e( 'Formulario Pre-Chat (Captura de Leads)', 'wasapchatwp' ); ?></strong></label>
				<select id="wcwp_prechat_mode" name="wcwp_prechat_mode">
					<option value="inherit" <?php selected( $prechat_mode, 'inherit' ); ?>><?php esc_html_e( 'Heredar configuración global', 'wasapchatwp' ); ?></option>
					<option value="enabled" <?php selected( $prechat_mode, 'enabled' ); ?>><?php esc_html_e( 'Activado para este agente', 'wasapchatwp' ); ?></option>
					<option value="disabled" <?php selected( $prechat_mode, 'disabled' ); ?>><?php esc_html_e( 'Desactivado para este agente', 'wasapchatwp' ); ?></option>
				</select>
			</p>

			<p class="wcwp-field">
				<label for="wcwp_languages"><strong><?php esc_html_e( 'Idiomas permitidos (opcional)', 'wasapchatwp' ); ?></strong></label>
				<input type="text" id="wcwp_languages" name="wcwp_languages" value="<?php echo esc_attr( $languages ); ?>" class="regular-text" placeholder="es, en, pt">
				<span class="description"><?php esc_html_e( 'Códigos ISO separados por coma (WPML/Polylang/TranslatePress). Vacío = todos.', 'wasapchatwp' ); ?></span>
			</p>

			<p class="wcwp-field wcwp-field-full">
				<label>
					<input type="checkbox" name="wcwp_in_round_robin" value="1" <?php checked( $in_rr_checked ); ?>>
					<?php esc_html_e( 'Incluir este agente en la rotación equitativa (Round-Robin)', 'wasapchatwp' ); ?>
				</label>
			</p>
		</div>
		<?php
	}

	/**
	 * Renderiza el metabox Button Style (solo aplica al botón shortcode de este agente).
	 */
	public function render_button_style_metabox( \WP_Post $post ): void {
		$btn_label      = (string) get_post_meta( $post->ID, '_wcwp_btn_label', true );
		$btn_style      = (string) get_post_meta( $post->ID, '_wcwp_btn_style', true );
		$btn_bg_color   = (string) get_post_meta( $post->ID, '_wcwp_btn_bg_color', true );
		$btn_text_color = (string) get_post_meta( $post->ID, '_wcwp_btn_text_color', true );

		if ( '' === $btn_style ) {
			$btn_style = 'round';
		}
		if ( '' === $btn_bg_color ) {
			$btn_bg_color = '#25D366';
		}
		if ( '' === $btn_text_color ) {
			$btn_text_color = '#FFFFFF';
		}

		$agent = Plugin::format_agent( $post );
		?>
		<p class="description">
			<?php esc_html_e( 'Esta configuración aplica únicamente al botón generado con el shortcode de este agente (ej. [wcwp_button id="..."]).', 'wasapchatwp' ); ?>
		</p>
		<div class="wcwp-metabox-grid" style="margin-top:12px;">
			<p class="wcwp-field">
				<label for="wcwp_btn_label"><strong><?php esc_html_e( 'Button Label (Texto del botón)', 'wasapchatwp' ); ?></strong></label>
				<input type="text" id="wcwp_btn_label" name="wcwp_btn_label" value="<?php echo esc_attr( $btn_label ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Ej. ¿Necesitas ayuda? Chatea conmigo', 'wasapchatwp' ); ?>" data-btn-preview="label">
			</p>

			<p class="wcwp-field">
				<label for="wcwp_btn_style"><strong><?php esc_html_e( 'Button Style (Forma del botón)', 'wasapchatwp' ); ?></strong></label>
				<select id="wcwp_btn_style" name="wcwp_btn_style" data-btn-preview="style">
					<option value="round" <?php selected( $btn_style, 'round' ); ?>><?php esc_html_e( 'Redondeado (Round / Pill)', 'wasapchatwp' ); ?></option>
					<option value="square" <?php selected( $btn_style, 'square' ); ?>><?php esc_html_e( 'Cuadrado (Square)', 'wasapchatwp' ); ?></option>
					<option value="outline" <?php selected( $btn_style, 'outline' ); ?>><?php esc_html_e( 'Contorno (Outline)', 'wasapchatwp' ); ?></option>
				</select>
			</p>

			<p class="wcwp-field">
				<label for="wcwp_btn_bg_color"><strong><?php esc_html_e( 'Button Background Color', 'wasapchatwp' ); ?></strong></label>
				<input type="color" id="wcwp_btn_bg_color" name="wcwp_btn_bg_color" value="<?php echo esc_attr( $btn_bg_color ); ?>" data-btn-preview="bg">
			</p>

			<p class="wcwp-field">
				<label for="wcwp_btn_text_color"><strong><?php esc_html_e( 'Button Text Color', 'wasapchatwp' ); ?></strong></label>
				<input type="color" id="wcwp_btn_text_color" name="wcwp_btn_text_color" value="<?php echo esc_attr( $btn_text_color ); ?>" data-btn-preview="color">
			</p>

			<div class="wcwp-field wcwp-field-full">
				<label><strong><?php esc_html_e( 'Vista previa del botón shortcode', 'wasapchatwp' ); ?></strong></label>
				<div class="wcwp-btn-preview-box">
					<span id="wcwp-agent-btn-preview"
					      class="wcwp-admin-sc-btn wcwp-admin-sc-<?php echo esc_attr( $btn_style ); ?> <?php echo ! empty( $agent['is_online'] ) ? 'is-online' : 'is-offline'; ?>"
					      style="background-color:<?php echo esc_attr( ! empty( $agent['is_online'] ) ? $btn_bg_color : '#f1f5f9' ); ?>;color:<?php echo esc_attr( ! empty( $agent['is_online'] ) ? $btn_text_color : '#1e293b' ); ?>;border-color:<?php echo esc_attr( ! empty( $agent['is_online'] ) ? $btn_bg_color : '#cbd5e1' ); ?>;<?php echo empty( $agent['is_online'] ) ? 'border-style:dashed;' : ''; ?>">
						<?php if ( ! empty( $agent['avatar_url'] ) ) : ?>
							<img src="<?php echo esc_url( (string) $agent['avatar_url'] ); ?>" alt="" style="width:46px;height:46px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,0.8);<?php echo empty( $agent['is_online'] ) ? 'filter:grayscale(85%);' : ''; ?>">
						<?php endif; ?>
						<span class="wcwp-admin-sc-main" style="flex-direction:column;align-items:flex-start;gap:2px;">
							<small style="opacity:0.9;"><?php echo esc_html( '' !== trim( (string) $agent['name'] ) ? (string) $agent['name'] : __( 'Nombre del agente', 'wasapchatwp' ) ); ?></small>
							<strong data-btn-preview-label><?php echo esc_html( '' !== $btn_label ? $btn_label : __( 'Chatear ahora', 'wasapchatwp' ) ); ?></strong>
							<span class="wcwp-admin-sc-status <?php echo ! empty( $agent['is_online'] ) ? 'is-online' : 'is-offline'; ?>">
								<?php echo ! empty( $agent['is_online'] ) ? esc_html__( 'Online', 'wasapchatwp' ) : esc_html__( 'Offline', 'wasapchatwp' ); ?>
							</span>
						</span>
					</span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renderiza el metabox de horarios semanales con soporte de turnos partidos.
	 */
	public function render_schedule_metabox( \WP_Post $post ): void {
		$schedule = get_post_meta( $post->ID, '_wcwp_schedule', true );
		if ( ! is_array( $schedule ) ) {
			$schedule = array();
		}

		$days = array(
			'mon' => __( 'Lunes', 'wasapchatwp' ),
			'tue' => __( 'Martes', 'wasapchatwp' ),
			'wed' => __( 'Miércoles', 'wasapchatwp' ),
			'thu' => __( 'Jueves', 'wasapchatwp' ),
			'fri' => __( 'Viernes', 'wasapchatwp' ),
			'sat' => __( 'Sábado', 'wasapchatwp' ),
			'sun' => __( 'Domingo', 'wasapchatwp' ),
		);

		$tz_string = wp_timezone_string();
		?>
		<p class="description">
			<?php
			printf(
				/* translators: %s: Zona horaria de WordPress. */
				esc_html__( 'Zona horaria activa de WordPress: %s. El Turno 2 es opcional para horarios partidos (ej. mañana y tarde).', 'wasapchatwp' ),
				'<strong>' . esc_html( $tz_string ) . '</strong>'
			);
			?>
		</p>
		<table class="widefat striped wcwp-schedule-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Día', 'wasapchatwp' ); ?></th>
					<th><?php esc_html_e( 'Activo', 'wasapchatwp' ); ?></th>
					<th><?php esc_html_e( 'Turno 1 (Inicio - Fin)', 'wasapchatwp' ); ?></th>
					<th><?php esc_html_e( 'Turno 2 Opcional (Inicio - Fin)', 'wasapchatwp' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $days as $key => $label ) :
					$day      = isset( $schedule[ $key ] ) && is_array( $schedule[ $key ] ) ? $schedule[ $key ] : array();
					$enabled  = ! empty( $day['enabled'] );
					$s1_start = isset( $day['s1_start'] ) ? (string) $day['s1_start'] : '09:00';
					$s1_end   = isset( $day['s1_end'] ) ? (string) $day['s1_end'] : '18:00';
					$s2_start = isset( $day['s2_start'] ) ? (string) $day['s2_start'] : '';
					$s2_end   = isset( $day['s2_end'] ) ? (string) $day['s2_end'] : '';
					?>
					<tr>
						<td><strong><?php echo esc_html( $label ); ?></strong></td>
						<td>
							<input type="checkbox" name="wcwp_schedule[<?php echo esc_attr( $key ); ?>][enabled]" value="1" <?php checked( $enabled ); ?>>
						</td>
						<td>
							<input type="time" name="wcwp_schedule[<?php echo esc_attr( $key ); ?>][s1_start]" value="<?php echo esc_attr( $s1_start ); ?>">
							&ndash;
							<input type="time" name="wcwp_schedule[<?php echo esc_attr( $key ); ?>][s1_end]" value="<?php echo esc_attr( $s1_end ); ?>">
						</td>
						<td>
							<input type="time" name="wcwp_schedule[<?php echo esc_attr( $key ); ?>][s2_start]" value="<?php echo esc_attr( $s2_start ); ?>">
							&ndash;
							<input type="time" name="wcwp_schedule[<?php echo esc_attr( $key ); ?>][s2_end]" value="<?php echo esc_attr( $s2_end ); ?>">
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Renderiza el metabox lateral con el shortcode del agente.
	 */
	public function render_shortcode_metabox( \WP_Post $post ): void {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Guarda el agente para generar su shortcode.', 'wasapchatwp' ) . '</p>';
			return;
		}
		$shortcode = sprintf( '[wcwp_button id="%d"]', (int) $post->ID );
		?>
		<p><?php esc_html_e( 'Usa este shortcode en cualquier página, entrada o widget:', 'wasapchatwp' ); ?></p>
		<input type="text" readonly class="widefat code" value="<?php echo esc_attr( $shortcode ); ?>" onclick="this.select();">
		<?php
	}

	/**
	 * Guarda los metadatos del agente con verificación estricta de nonce, permisos y sanitización.
	 */
	public function save_meta( int $post_id, \WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( 'wcwp_agent' !== $post->post_type ) {
			return;
		}

		if ( ! isset( $_POST['wcwp_agent_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcwp_agent_nonce'] ) ), 'wcwp_save_agent_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$role         = isset( $_POST['wcwp_role'] ) ? sanitize_text_field( wp_unslash( $_POST['wcwp_role'] ) ) : '';
		$country_code = isset( $_POST['wcwp_country_code'] ) ? Plugin::sanitize_phone_display( sanitize_text_field( wp_unslash( $_POST['wcwp_country_code'] ) ) ) : '';
		$phone        = isset( $_POST['wcwp_phone'] ) ? Plugin::sanitize_phone_display( sanitize_text_field( wp_unslash( $_POST['wcwp_phone'] ) ) ) : '';
		$message      = isset( $_POST['wcwp_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wcwp_message'] ) ) : '';
		$avatar_id    = isset( $_POST['wcwp_avatar_id'] ) ? absint( $_POST['wcwp_avatar_id'] ) : 0;
		$languages    = isset( $_POST['wcwp_languages'] ) ? sanitize_text_field( wp_unslash( $_POST['wcwp_languages'] ) ) : '';
		$in_rr        = isset( $_POST['wcwp_in_round_robin'] ) ? 1 : 0;

		$allowed_status = array( 'always', 'schedule', 'online', 'offline' );
		$status_mode    = isset( $_POST['wcwp_status_mode'] ) ? sanitize_key( wp_unslash( $_POST['wcwp_status_mode'] ) ) : 'always';
		if ( ! in_array( $status_mode, $allowed_status, true ) ) {
			$status_mode = 'always';
		}

		$allowed_prechat = array( 'inherit', 'enabled', 'disabled' );
		$prechat_mode    = isset( $_POST['wcwp_prechat_mode'] ) ? sanitize_key( wp_unslash( $_POST['wcwp_prechat_mode'] ) ) : 'inherit';
		if ( ! in_array( $prechat_mode, $allowed_prechat, true ) ) {
			$prechat_mode = 'inherit';
		}

		// Sanitiza horario semanal.
		$clean_schedule = array();
		$valid_days     = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );
		$raw_schedule   = isset( $_POST['wcwp_schedule'] ) && is_array( $_POST['wcwp_schedule'] ) ? wp_unslash( $_POST['wcwp_schedule'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		foreach ( $valid_days as $day ) {
			$row                    = isset( $raw_schedule[ $day ] ) && is_array( $raw_schedule[ $day ] ) ? $raw_schedule[ $day ] : array();
			$clean_schedule[ $day ] = array(
				'enabled'  => ! empty( $row['enabled'] ) ? 1 : 0,
				's1_start' => $this->sanitize_time( (string) ( $row['s1_start'] ?? '' ) ),
				's1_end'   => $this->sanitize_time( (string) ( $row['s1_end'] ?? '' ) ),
				's2_start' => $this->sanitize_time( (string) ( $row['s2_start'] ?? '' ) ),
				's2_end'   => $this->sanitize_time( (string) ( $row['s2_end'] ?? '' ) ),
			);
		}

		$allowed_btn_style = array( 'round', 'square', 'outline' );
		$btn_style         = isset( $_POST['wcwp_btn_style'] ) ? sanitize_key( wp_unslash( $_POST['wcwp_btn_style'] ) ) : 'round';
		if ( ! in_array( $btn_style, $allowed_btn_style, true ) ) {
			$btn_style = 'round';
		}

		$btn_label      = isset( $_POST['wcwp_btn_label'] ) ? sanitize_text_field( wp_unslash( $_POST['wcwp_btn_label'] ) ) : '';
		$btn_bg_raw     = isset( $_POST['wcwp_btn_bg_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['wcwp_btn_bg_color'] ) ) : '';
		$btn_text_raw   = isset( $_POST['wcwp_btn_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['wcwp_btn_text_color'] ) ) : '';
		$btn_bg_color   = is_string( $btn_bg_raw ) && '' !== $btn_bg_raw ? $btn_bg_raw : '#25D366';
		$btn_text_color = is_string( $btn_text_raw ) && '' !== $btn_text_raw ? $btn_text_raw : '#FFFFFF';

		update_post_meta( $post_id, '_wcwp_btn_label', $btn_label );
		update_post_meta( $post_id, '_wcwp_btn_style', $btn_style );
		update_post_meta( $post_id, '_wcwp_btn_bg_color', $btn_bg_color );
		update_post_meta( $post_id, '_wcwp_btn_text_color', $btn_text_color );

		update_post_meta( $post_id, '_wcwp_role', $role );
		update_post_meta( $post_id, '_wcwp_country_code', $country_code );
		update_post_meta( $post_id, '_wcwp_phone', $phone );
		update_post_meta( $post_id, '_wcwp_message', $message );
		update_post_meta( $post_id, '_wcwp_status_mode', $status_mode );
		update_post_meta( $post_id, '_wcwp_avatar_id', $avatar_id );
		update_post_meta( $post_id, '_wcwp_prechat_mode', $prechat_mode );
		update_post_meta( $post_id, '_wcwp_in_round_robin', $in_rr );
		update_post_meta( $post_id, '_wcwp_languages', $languages );
		update_post_meta( $post_id, '_wcwp_schedule', $clean_schedule );
	}

	/**
	 * Valida y sanitiza un valor horario HH:MM.
	 */
	private function sanitize_time( string $time ): string {
		$time = trim( $time );
		return preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time ) ? $time : '';
	}

	/**
	 * Columnas personalizadas en la tabla de agentes.
	 *
	 * @param array<string, string> $columns Columnas originales.
	 * @return array<string, string>
	 */
	public function custom_columns( array $columns ): array {
		return array(
			'cb'           => $columns['cb'] ?? '<input type="checkbox" />',
			'title'        => __( 'Agente', 'wasapchatwp' ),
			'wcwp_role'    => __( 'Cargo', 'wasapchatwp' ),
			'wcwp_phone'   => __( 'WhatsApp', 'wasapchatwp' ),
			'wcwp_status'  => __( 'Disponibilidad', 'wasapchatwp' ),
			'wcwp_sc'      => __( 'Shortcode', 'wasapchatwp' ),
			'date'         => $columns['date'] ?? __( 'Fecha', 'wasapchatwp' ),
		);
	}

	/**
	 * Renderiza cada columna personalizada.
	 */
	public function render_custom_column( string $column, int $post_id ): void {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$agent = Plugin::format_agent( $post );

		switch ( $column ) {
			case 'wcwp_role':
				echo esc_html( $agent['role'] ?: '—' );
				break;
			case 'wcwp_phone':
				echo esc_html( '+' . $agent['wa_phone'] );
				break;
			case 'wcwp_status':
				$class = $agent['is_online'] ? 'wcwp-badge-online' : 'wcwp-badge-offline';
				printf(
					'<span class="wcwp-badge %s">%s</span>',
					esc_attr( $class ),
					esc_html( $agent['status_label'] )
				);
				break;
			case 'wcwp_sc':
				printf(
					'<code>[wcwp_button id="%d"]</code>',
					(int) $post_id
				);
				break;
		}
	}
}
