/**
 * WasapChatWP - Bloque nativo de Gutenberg con vista previa en vivo (sin necesidad de build step).
 */
((wp) => {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { createElement: el, useEffect, useState, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, TextareaControl, ToggleControl } = wp.components;
	const apiFetch = wp.apiFetch;
	const { __ } = wp.i18n;

	const WhatsAppSvg = () =>
		el(
			'svg',
			{ viewBox: '0 0 32 32', width: 18, height: 18, fill: 'currentColor', 'aria-hidden': 'true' },
			el('path', {
				d: 'M16 3C8.83 3 3 8.83 3 16c0 2.5.72 4.83 1.95 6.81L3 29l6.37-1.91A12.92 12.92 0 0 0 16 29c7.17 0 13-5.83 13-13S23.17 3 16 3zm6.75 18.23c-.29.82-1.69 1.57-2.34 1.66-.6.09-1.36.13-2.2-.14-.51-.16-1.16-.38-2-.74-3.51-1.52-5.8-5.05-5.98-5.28-.17-.23-1.43-1.9-1.43-3.63 0-1.72.9-2.57 1.22-2.92.32-.35.7-.44.93-.44.23 0 .47 0 .67.01.22.01.51-.08.8.61.29.7 1 2.43 1.08 2.61.09.17.15.38.03.61-.12.23-.17.38-.35.58-.17.2-.37.45-.52.61-.17.17-.36.36-.15.71.2.35.91 1.5 1.95 2.43 1.34 1.19 2.47 1.56 2.82 1.74.35.17.55.15.76-.09.2-.23.87-1.02 1.11-1.37.23-.35.47-.29.79-.17.32.12 2.04.96 2.39 1.14.35.17.58.26.67.41.08.15.08.85-.21 1.67z',
			})
		);

	registerBlockType('wasapchatwp/whatsapp-button', {
		title: __('Botón de WhatsApp (WasapChatWP)', 'wasapchatwp'),
		description: __('Inserta un botón de chat de WhatsApp conectado a tus agentes con vista previa en vivo.', 'wasapchatwp'),
		icon: 'format-chat',
		category: 'widgets',
		keywords: ['whatsapp', 'chat', 'wasapchatwp', 'contacto'],
		attributes: {
			agentId: { type: 'number', default: 0 },
			style: { type: 'string', default: 'solid' },
			text: { type: 'string', default: __('Chatear por WhatsApp', 'wasapchatwp') },
			align: { type: 'string', default: 'left' },
			showIcon: { type: 'boolean', default: true },
			message: { type: 'string', default: '' },
		},

		edit: (props) => {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps();
			const [agents, setAgents] = useState([]);

			useEffect(() => {
				apiFetch({ path: '/wasapchatwp/v1/agents' })
					.then((data) => {
						if (Array.isArray(data)) {
							setAgents(data);
						}
					})
					.catch(() => {});
			}, []);

			const agentOptions = [
				{ label: __('Automático (primer agente disponible)', 'wasapchatwp'), value: 0 },
				...agents.map((a) => ({
					label: a.role ? `${a.name} (${a.role})` : a.name,
					value: a.id,
				})),
			];

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Configuración del Botón', 'wasapchatwp'), initialOpen: true },
						el(SelectControl, {
							label: __('Agente', 'wasapchatwp'),
							value: attributes.agentId,
							options: agentOptions,
							onChange: (val) => setAttributes({ agentId: parseInt(val, 10) || 0 }),
						}),
						el(TextControl, {
							label: __('Texto del botón', 'wasapchatwp'),
							value: attributes.text,
							onChange: (val) => setAttributes({ text: val }),
						}),
						el(SelectControl, {
							label: __('Estilo', 'wasapchatwp'),
							value: attributes.style,
							options: [
								{ label: __('Sólido', 'wasapchatwp'), value: 'solid' },
								{ label: __('Contorno (Outline)', 'wasapchatwp'), value: 'outline' },
							],
							onChange: (val) => setAttributes({ style: val }),
						}),
						el(SelectControl, {
							label: __('Alineación', 'wasapchatwp'),
							value: attributes.align,
							options: [
								{ label: __('Izquierda', 'wasapchatwp'), value: 'left' },
								{ label: __('Centro', 'wasapchatwp'), value: 'center' },
								{ label: __('Derecha', 'wasapchatwp'), value: 'right' },
							],
							onChange: (val) => setAttributes({ align: val }),
						}),
						el(ToggleControl, {
							label: __('Mostrar ícono de WhatsApp', 'wasapchatwp'),
							checked: attributes.showIcon,
							onChange: (val) => setAttributes({ showIcon: val }),
						}),
						el(TextareaControl, {
							label: __('Mensaje personalizado (opcional)', 'wasapchatwp'),
							value: attributes.message,
							help: __('Variables: {site_name}, {page_title}, {page_url}', 'wasapchatwp'),
							onChange: (val) => setAttributes({ message: val }),
						})
					)
				),
				el(
					'div',
					blockProps,
					el(
						'div',
						{ className: `wcwp-btn-wrap wcwp-align-${attributes.align}` },
						el(
							'span',
							{ className: `wcwp-btn wcwp-btn-${attributes.style}` },
							attributes.showIcon ? el(WhatsAppSvg) : null,
							el('span', null, attributes.text || __('Chatear por WhatsApp', 'wasapchatwp'))
						)
					)
				)
			);
		},

		save: () => null,
	});
})(window.wp);
