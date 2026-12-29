<?php
/**
 * Plugin Name:       WasapChatWP
 * Plugin URI:        https://github.com/AbelDM/WasapChatWP
 * Description:       Plugin profesional de chat y botón flotante de WhatsApp multi-agente para WordPress y WooCommerce, con horarios en tiempo real, captura de leads, analítica y rendimiento optimizado sin jQuery.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Abel Daza
 * Author URI:        https://wa.me/51994447715
 * Update URI:        https://github.com/AbelDM/wp-plugins-updates
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wasapchatwp
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   9.6
 *
 * @package WasapChatWP
 */

defined( 'ABSPATH' ) || exit;

define( 'WCWP_VERSION', '1.0.0' );
define( 'WCWP_PLUGIN_FILE', __FILE__ );
define( 'WCWP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCWP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WCWP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'WCWP_DB_VERSION', '1.0.0' );
define( 'WCWP_SUPPORT_PHONE', '+51 994447715' );
define( 'WCWP_SUPPORT_URL', 'https://wa.me/51994447715' );
define( 'WCWP_UPDATE_URL', 'https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/wasapchatwp/info.json' );

/**
 * Autoloader PSR-4 adaptado a convenciones de archivos de WordPress (class-*.php).
 */
spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'WasapChatWP\\';
		$len    = strlen( $prefix );

		if ( strncmp( $prefix, $class_name, $len ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class_name, $len );
		$parts          = explode( '\\', $relative_class );
		$class_segment  = array_pop( $parts );
		$file_name      = 'class-' . strtolower( str_replace( '_', '-', $class_segment ) ) . '.php';

		$sub_dir = '';
		if ( ! empty( $parts ) ) {
			$sub_dir = strtolower( implode( DIRECTORY_SEPARATOR, $parts ) ) . DIRECTORY_SEPARATOR;
		}

		$file = WCWP_PLUGIN_DIR . 'includes' . DIRECTORY_SEPARATOR . $sub_dir . $file_name;

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Declara compatibilidad con WooCommerce HPOS (High-Performance Order Storage).
 */
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Rutina de activación del plugin.
 */
register_activation_hook(
	__FILE__,
	static function (): void {
		if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
			deactivate_plugins( plugin_basename( __FILE__ ) );
			wp_die(
				esc_html__( 'WasapChatWP requiere PHP 8.1 o superior.', 'wasapchatwp' ),
				esc_html__( 'Error de activación', 'wasapchatwp' ),
				array( 'back_link' => true )
			);
		}

		\WasapChatWP\Analytics::create_table();

		if ( false === get_option( 'wcwp_settings' ) ) {
			add_option( 'wcwp_settings', \WasapChatWP\Plugin::get_default_settings(), '', 'no' );
		}

		update_option( 'wcwp_db_version', WCWP_DB_VERSION, false );
	}
);

/**
 * Rutina de desactivación del plugin.
 */
register_deactivation_hook(
	__FILE__,
	static function (): void {
		// Limpia transients temporales de rate-limiting sin borrar configuración ni leads.
		global $wpdb;
		$like_transient = $wpdb->esc_like( '_transient_wcwp_rl_' ) . '%';
		$like_timeout   = $wpdb->esc_like( '_transient_timeout_wcwp_rl_' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$like_transient,
				$like_timeout
			)
		);
	}
);

/**
 * Inicialización principal del plugin.
 */
add_action(
	'plugins_loaded',
	static function (): void {
		\WasapChatWP\Plugin::instance();
	}
);
