document.addEventListener('submit', (event) => {
	const form = event.target;
	if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') {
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
