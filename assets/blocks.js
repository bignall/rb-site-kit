/* RB Site Kit blocks: drawn on the server, with a few settings in the sidebar. */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;

	function preview( name, attrs, empty ) {
		return el( SSR, {
			block: name,
			attributes: attrs,
			EmptyResponsePlaceholder: function () {
				return el( c.Placeholder, { label: empty.label, instructions: empty.text } );
			},
		} );
	}

	wp.blocks.registerBlockType( 'rb-site-kit/share', {
		apiVersion: 3,
		title: __( 'Share links', 'rb-site-kit' ),
		description: __( 'Links to share this page on social media, by email or by copying the link.', 'rb-site-kit' ),
		icon: 'share',
		category: 'widgets',
		attributes: { label: { type: 'string' }, networks: { type: 'string', default: '' } },
		edit: function ( props ) {
			var a = props.attributes;
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Share links', 'rb-site-kit' ) },
						el( c.TextControl, {
							label: __( 'Label', 'rb-site-kit' ),
							help: __( 'Leave empty to use the label from Settings → Site Kit.', 'rb-site-kit' ),
							value: a.label || '',
							onChange: function ( v ) { props.setAttributes( { label: v || undefined } ); },
						} ),
						el( c.TextControl, {
							label: __( 'Networks', 'rb-site-kit' ),
							help: __( 'Comma list, e.g. facebook, x, bluesky, threads, linkedin, pinterest, whatsapp, reddit, email. Empty uses the settings.', 'rb-site-kit' ),
							value: a.networks,
							onChange: function ( v ) { props.setAttributes( { networks: v } ); },
						} )
					)
				),
				preview( 'rb-site-kit/share', a, { label: __( 'Share links', 'rb-site-kit' ), text: __( 'Share links show on published posts.', 'rb-site-kit' ) } )
			);
		},
		save: function () { return null; },
	} );

	wp.blocks.registerBlockType( 'rb-site-kit/support', {
		apiVersion: 3,
		title: __( 'Support box', 'rb-site-kit' ),
		description: __( 'Your "Support my work" box, from Settings → Site Kit → Support.', 'rb-site-kit' ),
		icon: 'heart',
		category: 'widgets',
		attributes: { compact: { type: 'boolean', default: false } },
		edit: function ( props ) {
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Support box', 'rb-site-kit' ) },
						el( c.ToggleControl, {
							label: __( 'Buttons only', 'rb-site-kit' ),
							checked: !! props.attributes.compact,
							onChange: function ( v ) { props.setAttributes( { compact: v } ); },
						} )
					)
				),
				preview( 'rb-site-kit/support', props.attributes, { label: __( 'Support box', 'rb-site-kit' ), text: __( 'Add support links under Settings → Site Kit → Support.', 'rb-site-kit' ) } )
			);
		},
		save: function () { return null; },
	} );

	wp.blocks.registerBlockType( 'rb-site-kit/legal-links', {
		apiVersion: 3,
		title: __( 'Legal links', 'rb-site-kit' ),
		description: __( 'Links to your published legal pages, for the footer.', 'rb-site-kit' ),
		icon: 'shield',
		category: 'widgets',
		edit: function () {
			return el( 'div', be.useBlockProps(),
				preview( 'rb-site-kit/legal-links', {}, { label: __( 'Legal links', 'rb-site-kit' ), text: __( 'Links show once the legal pages are published.', 'rb-site-kit' ) } )
			);
		},
		save: function () { return null; },
	} );
} )( window.wp );
