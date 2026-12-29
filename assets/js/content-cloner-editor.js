( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.editor || ! wp.editor.PluginPostStatusInfo || ! wp.element || ! wp.i18n ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	function ContentClonerAction() {
		var data = window.landtechExtrasContentClonerEditor || {};

		if ( ! data.duplicateUrl ) {
			return null;
		}

		return el(
			wp.editor.PluginPostStatusInfo,
			{ className: 'landtech-extras-content-cloner' },
			el(
				'a',
				{
					className: 'components-button is-secondary is-small',
					href: data.duplicateUrl
				},
				__( 'Clone', 'landtech-extras-for-elementor' )
			)
		);
	}

	wp.plugins.registerPlugin( 'landtech-extras-content-cloner', {
		render: ContentClonerAction
	} );
} )( window.wp );
