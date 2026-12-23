(() => {
	document.querySelectorAll('.behindtaxdata-widget [data-behindtaxdata-copy]').forEach((button) => {
		button.hidden = false;
	});

	document.addEventListener('change', (event) => {
		if (!event.target.matches('.behindtaxdata-widget [data-behindtaxdata-filer]')) {
			return;
		}
		const widget = event.target.closest('.behindtaxdata-widget');
		const filer = event.target.value;
		let visible = false;
		for (const row of widget.querySelectorAll('[data-behindtaxdata-filers]')) {
			const filers = row.dataset.behindtaxdataFilers.split(' ');
			row.hidden = !filers.includes(filer);
			visible ||= !row.hidden;
		}
		widget.querySelector('[data-behindtaxdata-empty]').hidden = visible;
	});

	document.addEventListener('click', async (event) => {
		const button = event.target.closest('.behindtaxdata-widget [data-behindtaxdata-copy]');
		if (!button) {
			return;
		}
		const feed = button.closest('.behindtaxdata-feed');
		const field = feed.querySelector('input');
		const status = feed.querySelector('[role="status"]');
		try {
			await navigator.clipboard.writeText(field.value);
			status.textContent = status.dataset.behindtaxdataCopied;
		} catch {
			field.focus();
			field.select();
			status.textContent = status.dataset.behindtaxdataManual;
		}
	});
})();
