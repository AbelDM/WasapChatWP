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
	 * Formatea el tiempo restante hasta un timestamp Unix.
	 */
	const formatRemainingTime = (targetSec) => {
		const i18n = cfg.i18n || {};
		const nowSec = Math.floor(Date.now() / 1000);
		const diff = targetSec - nowSec;
		if (diff <= 0) {
			return '';
		}
		const totalMinutes = Math.ceil(diff / 60);
		const hours = Math.floor(totalMinutes / 60);
		const minutes = totalMinutes % 60;

		if (hours > 0) {
			const tpl = i18n.availableInHm || 'Disponible en %1$d horas y %2$d minutos';
			return tpl.replace('%1$d', String(hours)).replace('%2$d', String(minutes));
		}
		if (minutes > 1) {
			const tpl = i18n.availableInM || 'Disponible en %d minutos';
			return tpl.replace('%d', String(minutes));
		}
		return i18n.availableSoon || 'Disponible en menos de 1 minuto';
	};

	/**
	 * Muestra un aviso modal accesible cuando el usuario intenta contactar a un agente Offline.
	 */
	const showOfflineAlert = (agentName, nextTs, scheduleSummary) => {
		const existing = document.getElementById('wcwp-offline-alert');
		if (existing) existing.remove();

		const i18n = cfg.i18n || {};
		const name = agentName || 'Este agente';
		const waitText = nextTs > 0 ? formatRemainingTime(nextTs) : '';
		let bodyText = '';

		if (waitText) {
			const tpl = i18n.offlineWait || '%1$s no está disponible en este momento. %2$s.';
			bodyText = tpl.replace('%1$s', name).replace('%2$s', waitText);
		} else {
			const tpl = i18n.offlineGeneric || '%s no está disponible en este momento. Por favor, inténtalo más tarde.';
			bodyText = tpl.replace('%s', name);
		}

		const overlay = document.createElement('div');
		overlay.id = 'wcwp-offline-alert';
		overlay.className = 'wcwp-offline-alert';
		overlay.setAttribute('role', 'alertdialog');
		overlay.setAttribute('aria-modal', 'true');

		const card = document.createElement('div');
		card.className = 'wcwp-offline-card';

		const icon = document.createElement('div');
		icon.className = 'wcwp-offline-icon';
		icon.setAttribute('aria-hidden', 'true');
		icon.innerHTML = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';

		const title = document.createElement('h4');
		title.className = 'wcwp-offline-title';
		title.textContent = i18n.offlineTitle || 'Agente no disponible';

		const msg = document.createElement('p');
		msg.className = 'wcwp-offline-text';
		msg.textContent = bodyText;

		card.appendChild(icon);
		card.appendChild(title);
		card.appendChild(msg);

		const cleanSchedule = (scheduleSummary || '').trim();
		if (cleanSchedule) {
			const schedBox = document.createElement('div');
			schedBox.className = 'wcwp-offline-schedule';

			const schedTitle = document.createElement('p');
			schedTitle.className = 'wcwp-offline-schedule-title';
			schedTitle.textContent = i18n.scheduleHeading || 'Horario de atención';

			const schedList = document.createElement('ul');
			schedList.className = 'wcwp-offline-schedule-list';
			cleanSchedule.split('\n').forEach((line) => {
				const trimmed = line.trim();
				if (!trimmed) return;
				const li = document.createElement('li');
				li.textContent = trimmed;
				schedList.appendChild(li);
			});

			schedBox.appendChild(schedTitle);
			schedBox.appendChild(schedList);
			card.appendChild(schedBox);
		}

		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'wcwp-offline-close';
		btn.textContent = i18n.closeAlert || 'Entendido';

		const close = () => {
			overlay.remove();
			document.removeEventListener('keydown', onEsc);
		};
		const onEsc = (ev) => {
			if (ev.key === 'Escape') close();
		};

		btn.addEventListener('click', close);
		overlay.addEventListener('click', (ev) => {
			if (ev.target === overlay) close();
		});
		document.addEventListener('keydown', onEsc);

		card.appendChild(btn);
		overlay.appendChild(card);
		document.body.appendChild(overlay);
		btn.focus();
	};

	/**
	 * Verifica si un elemento de agente sigue offline en el instante del clic.
	 */
	const isElementOffline = (el) => {
		if (el.getAttribute('data-online') !== '0') {
			return false;
		}
		const nextTs = parseInt(el.getAttribute('data-next-ts') || '0', 10);
		if (nextTs > 0 && Math.floor(Date.now() / 1000) >= nextTs) {
			el.setAttribute('data-online', '1');
			el.classList.remove('is-offline');
			el.classList.add('is-online');
			return false;
		}
		return true;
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
					const parent = node.closest('[data-online="0"]');
					if (parent) {
						parent.setAttribute('data-online', '1');
						parent.classList.remove('is-offline');
						parent.classList.add('is-online');
					}
					return;
				}

				node.textContent = formatRemainingTime(targetSec);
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
		const bubbleLabel = widget.querySelector('.wcwp-bubble-label');
		let bubbleTimer = null;
		let bubbleHovered = false;

		const scheduleBubbleCycle = (visibleNow) => {
			if (!bubbleLabel) return;
			if (bubbleTimer) window.clearTimeout(bubbleTimer);
			if (isOpen) {
				bubbleLabel.classList.add('is-hidden');
				return;
			}
			if (visibleNow) {
				bubbleLabel.classList.remove('is-hidden');
				bubbleTimer = window.setTimeout(() => {
					if (!bubbleHovered && !isOpen) {
						scheduleBubbleCycle(false);
					} else {
						scheduleBubbleCycle(true);
					}
				}, 5000);
			} else {
				bubbleLabel.classList.add('is-hidden');
				bubbleTimer = window.setTimeout(() => {
					if (!isOpen) scheduleBubbleCycle(true);
				}, 6000);
			}
		};

		if (bubbleLabel) {
			bubbleLabel.classList.add('is-hidden');
			bubbleLabel.addEventListener('mouseenter', () => {
				bubbleHovered = true;
				bubbleLabel.classList.remove('is-hidden');
			});
			bubbleLabel.addEventListener('mouseleave', () => {
				bubbleHovered = false;
			});
			window.setTimeout(() => {
				if (!isOpen) scheduleBubbleCycle(true);
			}, 2000);
		}

		const openPopup = () => {
			if (!popup || isOpen) return;
			popup.hidden = false;
			isOpen = true;
			if (bubbleLabel) bubbleLabel.classList.add('is-hidden');
			toggles.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
		};

		const closePopup = () => {
			if (!popup || !isOpen) return;
			popup.hidden = true;
			isOpen = false;
			toggles.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
			if (bubbleLabel) {
				window.setTimeout(() => {
					if (!isOpen) scheduleBubbleCycle(true);
				}, 4000);
			}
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
				if (isElementOffline(card)) {
					showOfflineAlert(
						card.getAttribute('data-agent-name') || '',
						parseInt(card.getAttribute('data-next-ts') || '0', 10),
						card.getAttribute('data-schedule') || ''
					);
					return;
				}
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
	 * Tracking y control Offline para botones inline (shortcodes, WooCommerce, bloque Gutenberg).
	 */
	const initInlineButtons = () => {
		document.querySelectorAll('[data-wcwp-button]').forEach((btn) => {
			btn.addEventListener('click', (e) => {
				if (isElementOffline(btn)) {
					e.preventDefault();
					showOfflineAlert(
						btn.getAttribute('data-agent-name') || '',
						parseInt(btn.getAttribute('data-next-ts') || '0', 10),
						btn.getAttribute('data-schedule') || ''
					);
					return;
				}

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
