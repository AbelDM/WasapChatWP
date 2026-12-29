<?php
/**
 * Integración profunda con WooCommerce (compatible con HPOS).
 *
 * @package WasapChatWP
 */

namespace WasapChatWP;

defined( 'ABSPATH' ) || exit;

/**
 * Añade botones de WhatsApp con variables dinámicas en producto, carrito y Thank You.
 */
final class WooCommerce {

	/**
	 * Registra los hooks cuando WooCommerce está activo.
	 */
	public function __construct() {
		add_action( 'wp', array( $this, 'init_hooks' ) );
	}

	/**
	 * Configura hooks de WooCommerce dinámicamente según los ajustes guardados.
	 */
	public function init_hooks(): void {
		if ( is_admin() || ! Plugin::is_woocommerce_active() ) {
			return;
		}

		$settings = Plugin::get_settings();

		// 1. Página de producto.
		if ( ! empty( $settings['wc_product_enabled'] ) ) {
			$hook_pos = (string) ( $settings['wc_product_position'] ?? 'woocommerce_after_add_to_cart_button' );
			$priority = 'woocommerce_single_product_summary' === $hook_pos ? 25 : 30;
			add_action( $hook_pos, array( $this, 'render_product_button' ), $priority );

			if ( ! empty( $settings['wc_replace_add_to_cart'] ) ) {
				add_action( 'woocommerce_single_product_summary', array( $this, 'maybe_replace_single_add_to_cart' ), 1 );
				add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'maybe_replace_loop_add_to_cart' ), 20, 2 );
			}
		}

		// 2. Página de carrito.
		if ( ! empty( $settings['wc_cart_enabled'] ) ) {
			add_action( 'woocommerce_proceed_to_cart', array( $this, 'render_cart_button' ), 25 );
			add_action( 'woocommerce_proceed_to_checkout', array( $this, 'render_cart_button' ), 25 );
		}

		// 3. Página de agradecimiento (Thank You) - HPOS compatible.
		if ( ! empty( $settings['wc_thankyou_enabled'] ) ) {
			add_action( 'woocommerce_thankyou', array( $this, 'render_thankyou_button' ), 15 );
		}
	}

	/**
	 * Obtiene el agente configurado para WooCommerce (o automático / Round-Robin).
	 *
	 * @return array<string, mixed>|null
	 */
	private function get_wc_agent(): ?array {
		$settings = Plugin::get_settings();
		$agent_id = absint( $settings['wc_agent_id'] ?? 0 );

		if ( $agent_id > 0 ) {
			$agents = Plugin::get_agents( array( $agent_id ) );
			if ( ! empty( $agents[0] ) ) {
				return $agents[0];
			}
		}

		$all = Plugin::get_agents();
		if ( empty( $all ) ) {
			return null;
		}

		if ( ! empty( $settings['round_robin_enabled'] ) ) {
			return Plugin::pick_round_robin_agent( $all );
		}

		return $all[0];
	}

	/**
	 * Determina si un producto debe reemplazar el botón "Añadir al carrito".
	 */
	private function should_replace_product( \WC_Product $product ): bool {
		$settings = Plugin::get_settings();
		if ( empty( $settings['wc_replace_add_to_cart'] ) ) {
			return false;
		}

		$raw_ids   = trim( (string) ( $settings['wc_replace_product_ids'] ?? '' ) );
		$prod_ids  = '' !== $raw_ids ? array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) ) : array();
		$cat_ids   = isset( $settings['wc_replace_category_ids'] ) && is_array( $settings['wc_replace_category_ids'] )
			? array_filter( array_map( 'absint', $settings['wc_replace_category_ids'] ) )
			: array();

		// Si ambos filtros están vacíos, reemplaza en todos los productos.
		if ( empty( $prod_ids ) && empty( $cat_ids ) ) {
			return true;
		}

		$pid = (int) $product->get_id();
		if ( ! empty( $prod_ids ) && in_array( $pid, $prod_ids, true ) ) {
			return true;
		}

		if ( ! empty( $cat_ids ) && has_term( $cat_ids, 'product_cat', $pid ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Remueve el formulario "Añadir al carrito" en producto individual y muestra el botón WhatsApp.
	 */
	public function maybe_replace_single_add_to_cart(): void {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		if ( ! $this->should_replace_product( $product ) ) {
			return;
		}

		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_product_button' ), 30 );
	}

	/**
	 * Reemplaza el botón "Añadir al carrito" en listados/archivos de tienda si corresponde.
	 *
	 * @param string      $html    HTML original del botón.
	 * @param \WC_Product $product Producto actual.
	 */
	public function maybe_replace_loop_add_to_cart( string $html, $product ): string {
		if ( ! $product instanceof \WC_Product || ! $this->should_replace_product( $product ) ) {
			return $html;
		}

		$btn = $this->build_product_button_html( $product );
		return '' !== $btn ? $btn : $html;
	}

	/**
	 * Renderiza el botón de WhatsApp en la página de producto.
	 */
	public function render_product_button(): void {
		static $rendered = false;
		if ( $rendered ) {
			return;
		}

		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$html = $this->build_product_button_html( $product );
		if ( '' !== $html ) {
			$rendered = true;
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado dentro de Shortcodes::render_button().
			echo $html;
		}
	}

	/**
	 * Construye el HTML del botón para un producto específico.
	 */
	private function build_product_button_html( \WC_Product $product ): string {
		$agent = $this->get_wc_agent();
		if ( ! $agent ) {
			return '';
		}

		$settings = Plugin::get_settings();
		$price    = wp_strip_all_tags( wc_price( (float) $product->get_price() ) );
		$message  = Plugin::replace_dynamic_vars(
			(string) $settings['wc_product_message'],
			array(
				'{product_name}'  => $product->get_name(),
				'{product_price}' => html_entity_decode( $price, ENT_QUOTES, 'UTF-8' ),
				'{product_sku}'   => $product->get_sku() ?: __( 'N/A', 'wasapchatwp' ),
				'{product_url}'   => (string) get_permalink( $product->get_id() ),
			)
		);

		return Shortcodes::render_button(
			array(
				'agent'     => $agent,
				'text'      => (string) $settings['wc_product_button_text'],
				'style'     => 'solid',
				'align'     => 'left',
				'message'   => $message,
				'show_icon' => true,
				'source'    => 'woocommerce_product',
			)
		);
	}

	/**
	 * Renderiza el botón de WhatsApp en la página de carrito.
	 */
	public function render_cart_button(): void {
		static $cart_rendered = false;
		if ( $cart_rendered || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		$agent = $this->get_wc_agent();
		if ( ! $agent ) {
			return;
		}

		$items_list = array();
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$prod = $cart_item['data'] ?? null;
			if ( $prod instanceof \WC_Product ) {
				$qty          = absint( $cart_item['quantity'] ?? 1 );
				$items_list[] = sprintf( '%dx %s', $qty, $prod->get_name() );
			}
		}

		$total    = html_entity_decode( wp_strip_all_tags( WC()->cart->get_total() ), ENT_QUOTES, 'UTF-8' );
		$settings = Plugin::get_settings();
		$message  = Plugin::replace_dynamic_vars(
			(string) $settings['wc_cart_message'],
			array(
				'{cart_total}' => $total,
				'{cart_items}' => implode( ', ', $items_list ),
			)
		);

		$cart_rendered = true;
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado dentro de Shortcodes::render_button().
		echo Shortcodes::render_button(
			array(
				'agent'     => $agent,
				'text'      => (string) $settings['wc_cart_button_text'],
				'style'     => 'solid',
				'align'     => 'left',
				'message'   => $message,
				'show_icon' => true,
				'source'    => 'woocommerce_cart',
			)
		);
	}

	/**
	 * Renderiza el botón en la página Thank You usando wc_get_order() (100% HPOS-safe).
	 *
	 * @param int $order_id ID del pedido.
	 */
	public function render_thankyou_button( int $order_id ): void {
		if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$agent = $this->get_wc_agent();
		if ( ! $agent ) {
			return;
		}

		$settings = Plugin::get_settings();
		$message  = Plugin::replace_dynamic_vars(
			(string) $settings['wc_thankyou_message'],
			array(
				'{order_id}'   => (string) $order->get_order_number(),
				'{cart_total}' => html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' ),
			)
		);

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado dentro de Shortcodes::render_button().
		echo Shortcodes::render_button(
			array(
				'agent'     => $agent,
				'text'      => (string) $settings['wc_thankyou_button_text'],
				'style'     => 'solid',
				'align'     => 'left',
				'message'   => $message,
				'show_icon' => true,
				'source'    => 'woocommerce_thankyou',
			)
		);
	}
}
