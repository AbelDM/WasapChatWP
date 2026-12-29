<?php
/**
 * Bloque nativo de Gutenberg con vista previa en vivo para WasapChatWP.
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Registra el bloque wasapchatwp/whatsapp-button con renderizado del lado del servidor.
 */
final class Gutenberg {

	/**
	 * Registra el hook de inicialización del bloque.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Registra el script, estilos y bloque dinámico de Gutenberg.
	 */
	public function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'wcwp-gutenberg-block',
			WCWP_PLUGIN_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
			WCWP_VERSION,
			true
		);

		wp_register_style(
			'wcwp-frontend-editor',
			WCWP_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			WCWP_VERSION
		);

		register_block_type(
			'wasapchatwp/whatsapp-button',
			array(
				'api_version'     => 3,
				'editor_script'   => 'wcwp-gutenberg-block',
				'editor_style'    => 'wcwp-frontend-editor',
				'render_callback' => array( $this, 'render_block' ),
				'attributes'      => array(
					'agentId'  => array(
						'type'    => 'number',
						'default' => 0,
					),
					'style'    => array(
						'type'    => 'string',
						'default' => 'solid',
					),
					'text'     => array(
						'type'    => 'string',
						'default' => __( 'Chatear por WhatsApp', 'wasapchatwp' ),
					),
					'align'    => array(
						'type'    => 'string',
						'default' => 'left',
					),
					'showIcon' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'message'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Renderiza el bloque en el frontend reutilizando Shortcodes::render_button().
	 *
	 * @param array<string, mixed> $attributes Atributos del bloque.
	 */
	public function render_block( array $attributes ): string {
		$agent_id = absint( $attributes['agentId'] ?? 0 );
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
		$raw_msg  = ! empty( $attributes['message'] )
			? (string) $attributes['message']
			: ( '' !== trim( (string) $agent['message'] ) ? (string) $agent['message'] : (string) $settings['default_message'] );

		return Shortcodes::render_button(
			array(
				'agent'     => $agent,
				'text'      => (string) ( $attributes['text'] ?? __( 'Chatear por WhatsApp', 'wasapchatwp' ) ),
				'style'     => (string) ( $attributes['style'] ?? 'solid' ),
				'align'     => (string) ( $attributes['align'] ?? 'left' ),
				'message'   => Plugin::replace_dynamic_vars( $raw_msg ),
				'show_icon' => isset( $attributes['showIcon'] ) ? (bool) $attributes['showIcon'] : true,
				'source'    => 'gutenberg_block',
			)
		);
	}
}
