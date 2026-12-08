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
