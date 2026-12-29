/**
 * WasapChatWP - Lógica del Panel de Administración (Vanilla JS ES6+, sin jQuery).
 */
(() => {
	'use strict';

	const SVG_WHATSAPP = '<svg viewBox="0 0 32 32" width="26" height="26" fill="#fff" aria-hidden="true"><path d="M16 3C8.83 3 3 8.83 3 16c0 2.5.72 4.83 1.95 6.81L3 29l6.37-1.91A12.92 12.92 0 0 0 16 29c7.17 0 13-5.83 13-13S23.17 3 16 3zm6.75 18.23c-.29.82-1.69 1.57-2.34 1.66-.6.09-1.36.13-2.2-.14-.51-.16-1.16-.38-2-.74-3.51-1.52-5.8-5.05-5.98-5.28-.17-.23-1.43-1.9-1.43-3.63 0-1.72.9-2.57 1.22-2.92.32-.35.7-.44.93-.44.23 0 .47 0 .67.01.22.01.51-.08.8.61.29.7 1 2.43 1.08 2.61.09.17.15.38.03.61-.12.23-.17.38-.35.58-.17.2-.37.45-.52.61-.17.17-.36.36-.15.71.2.35.91 1.5 1.95 2.43 1.34 1.19 2.47 1.56 2.82 1.74.35.17.55.15.76-.09.2-.23.87-1.02 1.11-1.37.23-.35.47-.29.79-.17.32.12 2.04.96 2.39 1.14.35.17.58.26.67.41.08.15.08.85-.21 1.67z"/></svg>';
	const SVG_CHAT = '<svg viewBox="0 0 24 24" width="24" height="24" fill="#fff" aria-hidden="true"><path d="M20 2H4a2 2 0 0 0-2 2v18l4-4h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2z"/></svg>';

	/**
	 * Vista previa en tiempo real en la pestaña Diseño y Widget.
	 */
	const initLivePreview = () => {
		const stage = document.getElementById('wcwp-live-preview');
		if (!stage) {
			return;
		}

		const header = stage.querySelector('.wcwp-preview-header');
		const titleEl = stage.querySelector('.wcwp-preview-title');
		const subtitleEl = stage.querySelector('.wcwp-preview-subtitle');
		const agentTitleEl = stage.querySelector('.wcwp-preview-agent-title');
		const agentSubEl = stage.querySelector('.wcwp-preview-agent-subtitle');
		const agentOnlineEl = stage.querySelector('.wcwp-preview-agent-online');
		const agentOfflineEl = stage.querySelector('.wcwp-preview-agent-offline');
		const bubbleLabel = stage.querySelector('.wcwp-preview-bubble-label');
		const fab = stage.querySelector('.wcwp-preview-fab');

		const updatePreview = () => {
			const getVal = (key) => {
				const el = document.querySelector(`[data-preview="${key}"]`);
				if (!el) return '';
				return el.type === 'checkbox' ? el.checked : el.value;
			};

			stage.dataset.position = getVal('position') || 'right';

			if (header) {
				header.style.background = getVal('header_bg_color') || '#075E54';
				header.style.color = getVal('header_text_color') || '#FFFFFF';
			}
			if (titleEl) {
				titleEl.textContent = getVal('header_title');
				titleEl.style.fontSize = (getVal('header_title_size') || '16') + 'px';
				titleEl.style.fontWeight = getVal('header_title_weight') || '700';
				titleEl.style.color = getVal('header_title_color') || getVal('header_text_color') || '#FFFFFF';
			}
			if (subtitleEl) {
				subtitleEl.textContent = getVal('header_subtitle');
				subtitleEl.style.fontSize = (getVal('header_subtitle_size') || '12') + 'px';
				subtitleEl.style.fontWeight = getVal('header_subtitle_weight') || '400';
				subtitleEl.style.color = getVal('header_subtitle_color') || getVal('header_text_color') || '#FFFFFF';
			}
			if (agentTitleEl) {
				agentTitleEl.style.fontSize = (getVal('agent_title_size') || '14') + 'px';
				agentTitleEl.style.fontWeight = getVal('agent_title_weight') || '700';
				agentTitleEl.style.color = getVal('agent_title_color') || '#1F2937';
			}
			if (agentSubEl) {
				agentSubEl.style.fontSize = (getVal('agent_subtitle_size') || '12') + 'px';
				agentSubEl.style.fontWeight = getVal('agent_subtitle_weight') || '400';
				agentSubEl.style.color = getVal('agent_subtitle_color') || '#6B7280';
			}
			if (agentOnlineEl) {
				agentOnlineEl.style.fontSize = (getVal('agent_online_size') || '12') + 'px';
				agentOnlineEl.style.fontWeight = getVal('agent_online_weight') || '600';
				agentOnlineEl.style.color = getVal('agent_online_color') || '#15803D';
			}
			if (agentOfflineEl) {
				agentOfflineEl.style.fontSize = (getVal('agent_offline_size') || '12') + 'px';
				agentOfflineEl.style.fontWeight = getVal('agent_offline_weight') || '600';
				agentOfflineEl.style.color = getVal('agent_offline_color') || '#B45309';
			}
			if (bubbleLabel) {
				bubbleLabel.textContent = getVal('bubble_text');
				bubbleLabel.style.display = getVal('show_bubble_text') ? '' : 'none';
			}
			if (fab) {
				fab.style.background = getVal('primary_color') || '#25D366';
				fab.classList.remove('wcwp-anim-none', 'wcwp-anim-pulse', 'wcwp-anim-bounce');
				fab.classList.add('wcwp-anim-' + (getVal('animation') || 'pulse'));

				const iconType = getVal('icon_type');
				const customUrl = getVal('custom_icon_url');
				if (iconType === 'custom' && customUrl) {
					fab.innerHTML = '';
					const img = document.createElement('img');
					img.src = customUrl;
					img.alt = '';
					fab.appendChild(img);
				} else if (iconType === 'chat') {
					fab.innerHTML = SVG_CHAT;
				} else {
					fab.innerHTML = SVG_WHATSAPP;
				}
			}
		};

		document.querySelectorAll('[data-preview]').forEach((input) => {
			input.addEventListener('input', updatePreview);
			input.addEventListener('change', updatePreview);
		});

		updatePreview();
	};

	/**
	 * Integración con la biblioteca de medios de WordPress para avatares e íconos.
	 */
	const initMediaUploaders = () => {
		if (typeof wp === 'undefined' || !wp.media) {
			return;
		}

		document.querySelectorAll('.wcwp-upload-media').forEach((btn) => {
			btn.addEventListener('click', (e) => {
				e.preventDefault();
				const inputSel = btn.getAttribute('data-target-input');
				const previewSel = btn.getAttribute('data-target-preview');
				const input = inputSel ? document.querySelector(inputSel) : null;
				const preview = previewSel ? document.querySelector(previewSel) : null;

				const frame = wp.media({
					title: (window.wcwpAdmin && window.wcwpAdmin.i18n.selectImage) || 'Seleccionar imagen',
					button: { text: (window.wcwpAdmin && window.wcwpAdmin.i18n.useImage) || 'Usar imagen' },
					multiple: false,
					library: { type: 'image' },
				});

				frame.on('select', () => {
					const attachment = frame.state().get('selection').first().toJSON();
					if (input) input.value = attachment.id || '';
					if (preview && attachment.url) {
						preview.src = attachment.url;
						preview.style.display = '';
					}
					const removeBtn = btn.parentElement ? btn.parentElement.querySelector('.wcwp-remove-media') : null;
					if (removeBtn) removeBtn.style.display = '';
				});

				frame.open();
			});
		});

		document.querySelectorAll('.wcwp-remove-media').forEach((btn) => {
			btn.addEventListener('click', (e) => {
				e.preventDefault();
				const inputSel = btn.getAttribute('data-target-input');
				const previewSel = btn.getAttribute('data-target-preview');
				const input = inputSel ? document.querySelector(inputSel) : null;
				const preview = previewSel ? document.querySelector(previewSel) : null;

				if (input) input.value = '';
				if (preview) {
					preview.src = '';
					preview.style.display = 'none';
				}
				btn.style.display = 'none';
			});
		});

		document.querySelectorAll('.wcwp-upload-url').forEach((btn) => {
			btn.addEventListener('click', (e) => {
				e.preventDefault();
				const inputSel = btn.getAttribute('data-target-input');
				const input = inputSel ? document.querySelector(inputSel) : null;

				const frame = wp.media({
					title: (window.wcwpAdmin && window.wcwpAdmin.i18n.selectImage) || 'Seleccionar imagen',
					multiple: false,
					library: { type: 'image' },
				});

				frame.on('select', () => {
					const attachment = frame.state().get('selection').first().toJSON();
					if (input && attachment.url) {
						input.value = attachment.url;
						input.dispatchEvent(new Event('input', { bubbles: true }));
					}
				});

				frame.open();
			});
		});
	};

	/**
	 * Botón de prueba de Webhook.
	 */
	const initWebhookTest = () => {
		const btn = document.getElementById('wcwp-test-webhook');
		const result = document.getElementById('wcwp-webhook-result');
		if (!btn || !result || !window.wcwpAdmin) {
			return;
		}

		btn.addEventListener('click', async () => {
			btn.disabled = true;
			result.textContent = window.wcwpAdmin.i18n.testing;

			try {
				const formData = new FormData();
				formData.append('action', 'wcwp_test_webhook');
				formData.append('nonce', window.wcwpAdmin.webhookNonce);

				const res = await fetch(window.wcwpAdmin.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData,
				});
				const json = await res.json();
				result.textContent = (json.data && json.data.message) || window.wcwpAdmin.i18n.webhookError;
			} catch (err) {
				result.textContent = window.wcwpAdmin.i18n.webhookError;
			} finally {
				btn.disabled = false;
			}
		});
	};

	/**
	 * Vista previa en vivo del metabox Button Style en el editor de agentes.
	 */
	const initAgentButtonPreview = () => {
		const preview = document.getElementById('wcwp-agent-btn-preview');
		if (!preview) {
			return;
		}

		const labelOut = preview.querySelector('[data-btn-preview-label]');
		const inputs = document.querySelectorAll('[data-btn-preview]');

		const update = () => {
			const labelIn = document.querySelector('[data-btn-preview="label"]');
			const styleIn = document.querySelector('[data-btn-preview="style"]');
			const bgIn = document.querySelector('[data-btn-preview="bg"]');
			const colorIn = document.querySelector('[data-btn-preview="color"]');

			const style = styleIn ? styleIn.value : 'round';
			const bg = bgIn ? bgIn.value : '#25D366';
			const color = colorIn ? colorIn.value : '#FFFFFF';

			if (labelOut && labelIn) {
				labelOut.textContent = labelIn.value.trim() || 'Chatear ahora';
			}

			preview.classList.remove('wcwp-admin-sc-round', 'wcwp-admin-sc-square', 'wcwp-admin-sc-outline');
			preview.classList.add('wcwp-admin-sc-' + style);

			if (style === 'outline') {
				preview.style.backgroundColor = 'transparent';
				preview.style.color = bg;
				preview.style.borderColor = bg;
			} else {
				preview.style.backgroundColor = bg;
				preview.style.color = color;
				preview.style.borderColor = bg;
			}
		};

		inputs.forEach((el) => {
			el.addEventListener('input', update);
			el.addEventListener('change', update);
		});
		update();
	};

	document.addEventListener('DOMContentLoaded', () => {
		initLivePreview();
		initAgentButtonPreview();
		initMediaUploaders();
		initWebhookTest();
	});
})();
