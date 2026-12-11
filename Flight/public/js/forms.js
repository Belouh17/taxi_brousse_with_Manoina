document.addEventListener('submit', (event) => {
	const form = event.target;
	if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') {
		return;
	}

	if (form.hasAttribute('data-network-resilient')) {
		event.preventDefault();
		submitResilientForm(form);
		return;
	}

	if (form.dataset.submitting === 'true') {
		event.preventDefault();
		return;
	}

	form.dataset.submitting = 'true';
	form.classList.add('is-submitting');
	form.setAttribute('aria-busy', 'true');
	form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
		button.disabled = true;
		button.setAttribute('aria-label', 'Envoi en cours');
	});
});

const submitResilientForm = async (form) => {
	if (form.dataset.submitting === 'true') {
		return;
	}

	const status = form.querySelector('[data-network-status]');
	const submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
	if (status) {
		status.hidden = false;
	}
	if (!navigator.onLine) {
		if (status) {
			status.textContent = 'Connexion indisponible. Vos données sont conservées; reconnectez-vous puis réessayez.';
		}
		if (submitButton) {
			submitButton.value = 'Réessayer';
			submitButton.textContent = 'Réessayer';
		}
		return;
	}

	form.dataset.submitting = 'true';
	form.classList.add('is-submitting');
	form.setAttribute('aria-busy', 'true');
	if (submitButton) {
		submitButton.disabled = true;
	}
	if (status) {
		status.textContent = 'Envoi en cours…';
	}

	try {
		const response = await fetch(form.action, {
			method: 'POST',
			body: new FormData(form),
			credentials: 'same-origin',
			headers: { Accept: 'text/html' },
		});
		const html = await response.text();
		if (response.redirected) {
			window.location.assign(response.url);
			return;
		}
		const parsedResponse = new DOMParser().parseFromString(html, 'text/html');
		const nextMain = parsedResponse.querySelector('main');
		const currentMain = document.querySelector('main');
		if (nextMain && currentMain) {
			currentMain.replaceWith(nextMain);
			document.title = parsedResponse.title;
			initializeReservationLines();
			return;
		}
		document.open();
		document.write(html);
		document.close();
	} catch (error) {
		form.dataset.submitting = 'false';
		form.classList.remove('is-submitting');
		form.removeAttribute('aria-busy');
		if (submitButton) {
			submitButton.disabled = false;
			submitButton.value = 'Réessayer';
			submitButton.textContent = 'Réessayer';
		}
		if (status) {
			status.textContent = navigator.onLine
				? 'La requête n’a pas abouti. Vos données sont conservées; vérifiez votre connexion et réessayez.'
				: 'Connexion perdue. Vos données sont conservées; reconnectez-vous puis réessayez.';
		}
	}
};

window.addEventListener('offline', () => {
	document.querySelectorAll('[data-network-status]').forEach((status) => {
		status.hidden = false;
		status.textContent = 'Vous êtes hors ligne. Les données saisies restent dans le formulaire.';
	});
});

window.addEventListener('online', () => {
	document.querySelectorAll('[data-network-status]').forEach((status) => {
		status.hidden = false;
		status.textContent = 'Connexion rétablie. Vous pouvez réessayer l’envoi.';
	});
});

document.querySelectorAll('form[data-debounce-search]').forEach((form) => {
	const search = form.querySelector('input[type="search"]');
	if (!(search instanceof HTMLInputElement)) {
		return;
	}

	let timer;
	search.addEventListener('input', () => {
		window.clearTimeout(timer);
		timer = window.setTimeout(() => {
			if (typeof form.requestSubmit === 'function') {
				form.requestSubmit();
			} else {
				form.submit();
			}
		}, 450);
	});
});

const initializeReservationLines = () => {
	document.querySelectorAll('[data-reservation-lines]').forEach((container) => {
		const addButton = document.querySelector('[data-add-line]');
		if (!(addButton instanceof HTMLButtonElement)) {
			return;
		}

		addButton.addEventListener('click', () => {
			const firstLine = container.querySelector('[data-reservation-line]');
			if (!(firstLine instanceof HTMLElement)) {
				return;
			}
			const clone = firstLine.cloneNode(true);
			clone.querySelectorAll('input').forEach((input) => {
				input.value = input.getAttribute('name') === 'poids_bagage_kg[]' ? '0' : '';
			});
			const departure = clone.querySelector('select');
			if (departure instanceof HTMLSelectElement) {
				departure.selectedIndex = 0;
			}
			container.appendChild(clone);
		});

		container.addEventListener('click', (event) => {
			const button = event.target instanceof Element ? event.target.closest('[data-remove-line]') : null;
			if (!(button instanceof HTMLElement)) {
				return;
			}
			const lines = container.querySelectorAll('[data-reservation-line]');
			if (lines.length > 1) {
				button.closest('[data-reservation-line]').remove();
			}
		});
	});
};

initializeReservationLines();
