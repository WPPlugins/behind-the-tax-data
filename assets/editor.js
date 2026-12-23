((wp) => {
	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, ToggleControl } = wp.components;
	const { createElement: h } = wp.element;
	const { __ } = wp.i18n;
	const ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;

	const names = {
		deadlines: __('Tax deadlines', 'behind-the-tax-data'),
		figures: __('Key tax figures', 'behind-the-tax-data'),
		calendar: __('Subscribe to calendar', 'behind-the-tax-data'),
	};
	const themes = [
		{ value: 'auto', label: __('Auto', 'behind-the-tax-data') },
		{ value: 'light', label: __('Light', 'behind-the-tax-data') },
		{ value: 'dark', label: __('Dark', 'behind-the-tax-data') },
	];
	const filers = [
		{ value: 'all', label: __('All filer types', 'behind-the-tax-data') },
		{ value: 'individuals', label: __('Individuals', 'behind-the-tax-data') },
		{ value: 'partnerships', label: __('Partnerships', 'behind-the-tax-data') },
		{ value: 's_corporations', label: __('S corporations', 'behind-the-tax-data') },
		{ value: 'c_corporations', label: __('C corporations', 'behind-the-tax-data') },
		{ value: 'estates_trusts', label: __('Estates and trusts', 'behind-the-tax-data') },
		{ value: 'exempt_organizations', label: __('Exempt organizations', 'behind-the-tax-data') },
		{ value: 'employers', label: __('Employers', 'behind-the-tax-data') },
	];

	for (const [widget, title] of Object.entries(names)) {
		const name = 'behind-the-tax-data/' + widget;
		registerBlockType(name, {
			title,
			icon: { deadlines: 'calendar', figures: 'chart-bar', calendar: 'calendar-alt' }[widget],
			edit({ attributes, setAttributes }) {
				return h('div', useBlockProps(),
					h(InspectorControls, null,
						h(PanelBody, { title: __('Widget settings', 'behind-the-tax-data') },
							h(SelectControl, {
								label: __('Theme', 'behind-the-tax-data'),
								options: themes,
								value: attributes.theme,
								onChange: (theme) => setAttributes({ theme }),
							}),
							widget === 'deadlines' && h(SelectControl, {
								label: __('Initial filer type', 'behind-the-tax-data'),
								options: filers,
								value: attributes.filer,
								onChange: (filer) => setAttributes({ filer }),
							}),
							h(ToggleControl, {
								label: __('Show the public Data: Behind the Tax Data credit link', 'behind-the-tax-data'),
								checked: attributes.attribution,
								onChange: (attribution) => setAttributes({ attribution }),
							}),
						),
					),
					h('div', { inert: '' }, h(ServerSideRender, { block: name, attributes })),
				);
			},
			save: () => null,
		});
	}
})(window.wp);
