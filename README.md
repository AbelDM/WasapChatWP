# WasapChatWP

Plugin profesional de chat y botón flotante de WhatsApp multi-agente para **WordPress 6.4+** y **WooCommerce 8.0+ (HPOS)**, diseñado con arquitectura OOP PSR-4, rendimiento optimizado sin jQuery y seguridad endurecida.

- **Versión:** `1.0.2`
- **Autor:** Abel Daza
- **Soporte / Contacto WhatsApp:** [+51 994447715](https://wa.me/51994447715)
- **Requisitos:** WordPress 6.4+, PHP 8.1+, WooCommerce 8.0+ (opcional, compatible con HPOS)
- **Licencia:** GPL-2.0-or-later

---

## Características Principales

### Gestión Multi-Agente y Horarios en Tiempo Real
- Custom Post Type privado (`wcwp_agent`) restringido a administradores (`manage_options`), sin datos de relleno al instalar.
- Agentes ilimitados con nombre, cargo/etiqueta, selector de código de país, avatar, mensaje predefinido personalizado y filtro por idioma.
- **Horarios semanales con turnos partidos** (Turno 1 + Turno 2 opcional de lunes a domingo) evaluados en la zona horaria de WordPress (`wp_timezone()`).
- **Contador regresivo en tiempo real** (*"Disponible en X horas y Y minutos"*).
- **Rotación Inteligente (Round-Robin)** para distribuir consultas equitativamente entre agentes en línea.

### Widget Flotante, Shortcodes y Bloque Nativo de Gutenberg
- Widget flotante personalizable con **vista previa en tiempo real** en el panel de administración (posición izquierda/derecha, offsets independientes para escritorio y móvil, colores, animaciones sutiles, ícono SVG o imagen personalizada).
- **Cero dependencias de jQuery**: Vanilla JS (ES6+) + CSS moderno con variables CSS y soporte **RTL** completo.
- **Carga condicional de assets**: los scripts y estilos solo se cargan cuando el widget, shortcode, botón de WooCommerce o bloque está activo en la página actual.
- Shortcodes:
  - `[wcwp_button id="123" style="solid|outline" text="Chatear ahora" align="left|center|right"]`
  - `[wcwp_agents ids="12,15" columns="2" title="Nuestro equipo"]`
- **Bloque nativo de Gutenberg** (`wasapchatwp/whatsapp-button`) con vista previa en vivo en el editor.

### Integración Profunda con WooCommerce (HPOS)
- Botón de WhatsApp en páginas de **Producto** (hook configurable), **Carrito** y **Agradecimiento (Thank You)** usando `wc_get_order()`.
- Opción para **reemplazar o complementar** el botón "Añadir al carrito" en productos o categorías específicas.
- Variables dinámicas soportadas:
  `{product_name}`, `{product_price}`, `{product_sku}`, `{product_url}`, `{cart_total}`, `{cart_items}`, `{order_id}`, `{site_name}`, `{page_title}`, `{page_url}`.

### Conversión, Analítica, RGPD y Webhooks
- **Formulario Pre-Chat (Captura de Leads)** configurable globalmente o por agente, guardado en la tabla `wp_wcwp_leads` con exportación a **CSV** (protegida contra *CSV Formula Injection*).
- **Dashboard interno de KPIs** (clics totales, leads capturados, agente más contactado, tráfico móvil).
- **Seguimiento de conversiones** automático para **Google Analytics 4 (`gtag`)**, **Google Tag Manager (`dataLayer`)** y **Meta Pixel (`fbq`)**.
- **Reglas de visualización (Targeting)** por dispositivo, usuario (logueado/invitado), páginas incluidas/excluidas, categorías WooCommerce e idioma (WPML, Polylang, TranslatePress).
- **Disparadores automáticos (Triggers)**: retardo en segundos, porcentaje de scroll y *exit-intent* en escritorio con control de frecuencia en `localStorage`.
- **Casilla de consentimiento RGPD / GDPR** opcional con enlace a Política de Privacidad.
- **Webhooks asíncronos** (n8n, Zapier, Make, CRM) con validación anti-SSRF (`wp_http_validate_url()`) y firma HMAC-SHA256 opcional (`X-WCWP-Signature`).
- **Importar / Exportar configuración en JSON** con validación de esquema, MIME y tamaño (sin `unserialize()`).

---

## Seguridad Implementada

- `defined( 'ABSPATH' ) || exit;` en todos los archivos PHP.
- Verificación estricta de capacidades (`manage_options`) y nonces en todas las acciones administrativas y endpoints privados.
- Consultas SQL exclusivamente preparadas con `$wpdb->prepare()`.
- Endpoint público `/wp-json/wasapchatwp/v1/track` endurecido con:
  - Validación de cabeceras `Origin` / `Referer`.
  - Campo *honeypot* invisible anti-bot (`wcwp_hp_website`).
  - *Rate limiting* por hash HMAC-SHA256 de IP mediante transients de WordPress.

---

## Instalación

1. Descarga el archivo `wasapchatwp-1.0.2.zip` desde [Releases](https://github.com/AbelDM/WasapChatWP/releases) o [wp-plugins-updates](https://github.com/AbelDM/wp-plugins-updates/tree/main/wasapchatwp).
2. En WordPress ve a **Plugins → Añadir nuevo → Subir plugin**, selecciona el ZIP y actívalo.
3. Crea tu primer agente en **WasapChatWP → Agentes** y personaliza el widget desde **WasapChatWP → Ajustes**.

---

## Actualizaciones Automáticas

WasapChatWP incluye un sistema nativo de actualizaciones automáticas conectado al repositorio central [`AbelDM/wp-plugins-updates`](https://github.com/AbelDM/wp-plugins-updates):

- Manifiesto remoto: `https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/wasapchatwp/info.json`
- Comprobación automática en segundo plano (caché de 12 horas) y enlace manual **Buscar actualizaciones** en la lista de plugins (`plugins.php`) y en **WasapChatWP → Soporte / Info**.

---

## Soporte

¿Necesitas ayuda, personalización o soporte técnico? Contacta directamente con **Abel Daza** por WhatsApp: [+51 994447715](https://wa.me/51994447715).
