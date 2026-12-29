<?php
/**
 * Limpieza de datos al desinstalar WasapChatWP.
 *
 * Solo elimina tablas, agentes y opciones si el administrador activó
 * explícitamente la opción "Eliminar todos los datos al desinstalar".
 *
 * @package WasapChatWP
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wcwp_cleanup_site = static function (): void {
	$settings = get_option( 'wcwp_settings', array() );

	if ( empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	global $wpdb;

	// 1. Eliminar todos los agentes (CPT wcwp_agent) y sus metadatos.
	$agent_ids = get_posts(
		array(
			'post_type'      => 'wcwp_agent',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	if ( ! empty( $agent_ids ) ) {
		foreach ( $agent_ids as $agent_id ) {
			wp_delete_post( (int) $agent_id, true );
		}
	}

	// 2. Eliminar tabla personalizada de leads y analítica.
	$table_name = $wpdb->prefix . 'wcwp_leads';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( "DROP TABLE IF EXISTS `{$table_name}`" );

	// 3. Eliminar opciones del plugin.
	delete_option( 'wcwp_settings' );
	delete_option( 'wcwp_db_version' );
	delete_option( 'wcwp_round_robin_index' );

	// 4. Eliminar transients de rate-limiting.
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
};

if ( is_multisite() ) {
	$wcwp_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $wcwp_site_ids as $wcwp_site_id ) {
		switch_to_blog( (int) $wcwp_site_id );
		$wcwp_cleanup_site();
		restore_current_blog();
	}
} else {
	$wcwp_cleanup_site();
}
