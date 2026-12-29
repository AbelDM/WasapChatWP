/**
 * WasapChatWP - Frontend Vanilla JS (ES6+, cero dependencias de jQuery).
 * Maneja horarios/contadores regresivos, RGPD, Pre-Chat, triggers y eventos GA4/GTM/Meta Pixel.
 */
(() => {
	'use strict';

	const cfg = window.wcwpConfig || {};

	/**
	 * Detecta tipo de dispositivo por ancho de viewport.
	 */
	const getDeviceType = () => {
		const w = window.innerWidth || document.documentElement.clientWidth || 1024;
		if (w <= 767) return 'mobile';
		if (w <= 1024) return 'tablet';
		return 'desktop';
	};

	/**
	 * Dispara eventos de conversión en GA4 (gtag), GTM (dataLayer) y Meta Pixel (fbq).
	 */
	const dispatchConversionEvent = (payload) => {
		const tracking = cfg.tracking || {};
		const eventName = tracking.eventName || 'wasapchatwp_click';

		if (tracking.ga4 && typeof window.gtag === 'function') {
			window.gtag('event', eventName, {
				event_category: 'WhatsApp',
				event_label: payload.agent_name || '',
				agent_id: payload.agent_id || 0,
				source: payload.source || 'widget',
				device: payload.device || getDeviceType(),
			});
		}

		if (tracking.gtm) {
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({
				event: eventName,
				wcwp_agent_id: payload.agent_id || 0,
				wcwp_agent_name: payload.agent_name || '',
				wcwp_source: payload.source || 'widget',
				wcwp_device: payload.device || getDeviceType(),
			});
		}

		if (tracking.metaPixel && typeof window.fbq === 'function') {
			window.fbq('trackCustom', eventName, {
				agent_id: payload.agent_id || 0,
				agent_name: payload.agent_name || '',
				source: payload.source || 'widget',
			});
		}
	};

	/**
	 * Registra el clic o lead en la REST API interna de WordPress.
	 */
	const sendTrackRequest = async (data, useBeacon = false) => {
		if (!cfg.restUrl) return;

		const body = JSON.stringify({
			...data,
			page_url: cfg.pageUrl || window.location.href,
			page_title: cfg.pageTitle || document.title,
			device: getDeviceType(),
		});

		if (useBeacon && navigator.sendBeacon) {
			const blob = new Blob([body], { type: 'application/json' });
			navigator.sendBeacon(cfg.restUrl, blob);
			return;
		}

		try {
			await fetch(cfg.restUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body,
				keepalive: true,
			});
		} catch (e) {
			// Silencioso para no bloquear la redirección a WhatsApp.
		}
	};

	/**
	 * Actualiza los contadores regresivos de disponibilidad en tiempo real.
	 */
	const initCountdowns = (root) => {
		const nodes = root.querySelectorAll('[data-wcwp-countdown]');
		if (!nodes.length) return;

		const i18n = cfg.i18n || {};

		const tick = () => {
			const nowSec = Math.floor(Date.now() / 1000);
			nodes.forEach((node) => {
				const targetSec = parseInt(node.getAttribute('data-wcwp-countdown') || '0', 10);
				if (!targetSec) return;

				const diff = targetSec - nowSec;
				if (diff <= 0) {
					node.textContent = i18n.onlineNow || 'En línea';
					node.classList.remove('is-offline');
					node.classList.add('is-online');
					node.removeAttribute('data-wcwp-countdown');
					return;
				}

				const totalMinutes = Math.ceil(diff / 60);
				const hours = Math.floor(totalMinutes / 60);
				const minutes = totalMinutes % 60;

				if (hours > 0) {
					const tpl = i18n.availableInHm || 'Disponible en %1$d horas y %2$d minutos';
					node.textContent = tpl.replace('%1$d', String(hours)).replace('%2$d', String(minutes));
				} else if (minutes > 1) {
					const tpl = i18n.availableInM || 'Disponible en %d minutos';
					node.textContent = tpl.replace('%d', String(minutes));
				} else {
					node.textContent = i18n.availableSoon || 'Disponible en menos de 1 minuto';
				}
			});
		};

		tick();
		window.setInterval(tick, 30000);
	};

	/**
	 * Controla la frecuencia de disparo automático en localStorage.
	 */
	const canAutoTrigger = () => {
		const hours = (cfg.triggers && cfg.triggers.frequencyHours) || 24;
		try {
			const last = parseInt(window.localStorage.getItem('wcwp_last_trigger') || '0', 10);
			if (!last) return true;
			return Date.now() - last > hours * 3600 * 1000;
		} catch (e) {
			return true;
		}
	};

	const markAutoTriggered = () => {
		try {
			window.localStorage.setItem('wcwp_last_trigger', String(Date.now()));
		} catch (e) {
			// Ignora restricciones de almacenamiento privado.
		}
	};

	/**
	 * Inicializa el widget flotante principal.
	 */
	const initWidget = () => {
		const widget = document.querySelector('[data-wcwp-widget]');
		if (!widget) return;

		// Respeta reglas de visibilidad por dispositivo.
		const device = getDeviceType();
		if (
			(device === 'desktop' && cfg.showDesktop === false) ||
			(device === 'tablet' && cfg.showTablet === false) ||
			(device === 'mobile' && cfg.showMobile === false)
		) {
			widget.remove();
			return;
		}

		const popup = widget.querySelector('#wcwp-popup');
		const toggles = widget.querySelectorAll('[data-wcwp-toggle]');
		const closeBtn = widget.querySelector('[data-wcwp-close]');
		const agentsView = widget.querySelector('[data-wcwp-agents-view]');
		const prechatForm = widget.querySelector('[data-wcwp-prechat-form]');
		const backBtn = widget.querySelector('[data-wcwp-back]');
		const gdprCheck = widget.querySelector('[data-wcwp-gdpr]');
		const gdprError = widget.querySelector('[data-wcwp-gdpr-error]');
		const formError = widget.querySelector('[data-wcwp-form-error]');
		const selectedAgentLabel = widget.querySelector('[data-wcwp-selected-agent]');

		let activeAgent = null;
		let isOpen = false;

		const openPopup = () => {
			if (!popup || isOpen) return;
			popup.hidden = false;
			isOpen = true;
			toggles.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
		};

		const closePopup = () => {
			if (!popup || !isOpen) return;
			popup.hidden = true;
			isOpen = false;
			toggles.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
		};

		toggles.forEach((btn) => {
			btn.addEventListener('click', () => (isOpen ? closePopup() : openPopup()));
		});

		if (closeBtn) {
			closeBtn.addEventListener('click', closePopup);
		}

		document.addEventListener('keydown', (e) => {
			if (e.key === 'Escape' && isOpen) closePopup();
		});

		const checkGdpr = () => {
			if (!cfg.gdprEnabled || !gdprCheck) return true;
			if (!gdprCheck.checked) {
				if (gdprError) {
					gdprError.textContent = (cfg.i18n && cfg.i18n.gdprRequired) || 'Debes aceptar la Política de Privacidad.';
					gdprError.hidden = false;
				}
				gdprCheck.focus();
				return false;
			}
			if (gdprError) gdprError.hidden = true;
			return true;
		};

		if (gdprCheck && gdprError) {
			gdprCheck.addEventListener('change', () => {
				if (gdprCheck.checked) gdprError.hidden = true;
			});
		}

		widget.querySelectorAll('[data-wcwp-agent]').forEach((card) => {
			card.addEventListener('click', () => {
				if (!checkGdpr()) return;

				const agentData = {
					id: parseInt(card.getAttribute('data-agent-id') || '0', 10),
					name: card.getAttribute('data-agent-name') || '',
					phone: card.getAttribute('data-phone') || '',
					message: card.getAttribute('data-message') || '',
					waUrl: card.getAttribute('data-wa-url') || '',
					usePrechat: card.getAttribute('data-prechat') === '1',
				};

				if (agentData.usePrechat && prechatForm && agentsView) {
					activeAgent = agentData;
					agentsView.hidden = true;
					prechatForm.hidden = false;
					if (selectedAgentLabel) {
						selectedAgentLabel.textContent = agentData.name;
					}
					const idInput = prechatForm.querySelector('input[name="agent_id"]');
					if (idInput) idInput.value = String(agentData.id);
					return;
				}

				const payload = {
					event_type: 'click',
					agent_id: agentData.id,
					agent_name: agentData.name,
					source: 'widget',
				};

				dispatchConversionEvent(payload);
				sendTrackRequest(payload, true);

				if (agentData.waUrl) {
					window.open(agentData.waUrl, '_blank', 'noopener,noreferrer');
				}
			});
		});

		if (backBtn && prechatForm && agentsView) {
			backBtn.addEventListener('click', () => {
				prechatForm.hidden = true;
				agentsView.hidden = false;
				if (formError) formError.hidden = true;
			});
		}

		if (prechatForm) {
			prechatForm.addEventListener('submit', async (e) => {
				e.preventDefault();
				if (!activeAgent || !checkGdpr()) return;

				const nameEl = prechatForm.querySelector('input[name="lead_name"]');
				const emailEl = prechatForm.querySelector('input[name="lead_email"]');
				const msgEl = prechatForm.querySelector('textarea[name="lead_message"]');
				const hpEl = prechatForm.querySelector('input[name="wcwp_hp_website"]');
				const submitBtn = prechatForm.querySelector('[data-wcwp-submit]');

				const nameVal = nameEl ? nameEl.value.trim() : '';
				const emailVal = emailEl ? emailEl.value.trim() : '';
				const msgVal = msgEl ? msgEl.value.trim() : '';
				const hpVal = hpEl ? hpEl.value.trim() : '';

				if (
					(nameEl && nameEl.required && !nameVal) ||
					(emailEl && emailEl.required && !emailVal) ||
					(msgEl && msgEl.required && !msgVal)
				) {
					if (formError) {
						formError.textContent = (cfg.i18n && cfg.i18n.fillRequired) || 'Completa los campos obligatorios.';
						formError.hidden = false;
					}
					return;
				}

				if (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
					if (formError) {
						formError.textContent = (cfg.i18n && cfg.i18n.invalidEmail) || 'Correo electrónico inválido.';
						formError.hidden = false;
					}
					return;
				}

				if (formError) formError.hidden = true;
				const origText = submitBtn ? submitBtn.textContent : '';
				if (submitBtn) {
					submitBtn.disabled = true;
					submitBtn.textContent = (cfg.i18n && cfg.i18n.sending) || 'Conectando...';
				}

				const payload = {
					event_type: 'lead',
					agent_id: activeAgent.id,
					agent_name: activeAgent.name,
					lead_name: nameVal,
					lead_email: emailVal,
					lead_message: msgVal,
					wcwp_hp_website: hpVal,
					source: 'prechat',
				};

				dispatchConversionEvent(payload);
				await sendTrackRequest(payload, false);

				const composedParts = [];
				if (nameVal) composedParts.push(`Nombre: ${nameVal}`);
				if (emailVal) composedParts.push(`Email: ${emailVal}`);
				if (msgVal) composedParts.push(msgVal);
				else if (activeAgent.message) composedParts.push(activeAgent.message);

				const finalUrl = `https://wa.me/${activeAgent.phone}?text=${encodeURIComponent(composedParts.join('\n'))}`;

				if (submitBtn) {
					submitBtn.disabled = false;
					submitBtn.textContent = origText;
				}

				window.open(finalUrl, '_blank', 'noopener,noreferrer');
			});
		}

		initCountdowns(widget);

		// Disparadores automáticos (tiempo, scroll, exit-intent) con control de frecuencia.
		const triggers = cfg.triggers || {};
		if (canAutoTrigger()) {
			const fireTrigger = () => {
				if (isOpen || !canAutoTrigger()) return;
				openPopup();
				markAutoTriggered();
			};

			if (triggers.delay > 0) {
				window.setTimeout(fireTrigger, triggers.delay * 1000);
			}

			if (triggers.scroll > 0) {
				const onScroll = () => {
					const scrollTop = window.scrollY || document.documentElement.scrollTop;
					const docHeight = document.documentElement.scrollHeight - window.innerHeight;
					if (docHeight <= 0) return;
					const pct = (scrollTop / docHeight) * 100;
					if (pct >= triggers.scroll) {
						fireTrigger();
						window.removeEventListener('scroll', onScroll);
					}
				};
				window.addEventListener('scroll', onScroll, { passive: true });
			}

			if (triggers.exitIntent && device === 'desktop') {
				const onMouseLeave = (e) => {
					if (e.clientY <= 0) {
						fireTrigger();
						document.removeEventListener('mouseleave', onMouseLeave);
					}
				};
				document.addEventListener('mouseleave', onMouseLeave);
			}
		}
	};

	/**
	 * Tracking para botones inline (shortcodes, WooCommerce, bloque Gutenberg).
	 */
	const initInlineButtons = () => {
		document.querySelectorAll('[data-wcwp-button]').forEach((btn) => {
			btn.addEventListener('click', () => {
				const payload = {
					event_type: 'click',
					agent_id: parseInt(btn.getAttribute('data-agent-id') || '0', 10),
					agent_name: btn.getAttribute('data-agent-name') || '',
					source: btn.getAttribute('data-source') || 'button',
				};
				dispatchConversionEvent(payload);
				sendTrackRequest(payload, true);
			});
		});
	};

	document.addEventListener('DOMContentLoaded', () => {
		initWidget();
		initInlineButtons();
		initCountdowns(document);
	});
})();
