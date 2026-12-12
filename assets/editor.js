/* Block editor: the Smarfle before & after block, drawn by the server (the same renderer as on the page). */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;
	var data = window.smarfleBeforeAfter || { services: [], cities: [], connected: false };
	function options( all, names ) {
		return [ { label: all, value: '' } ].concat(
			names.map( function ( n ) {
				return { label: n, value: n };
			} )
		);
	}

	wp.blocks.registerBlockType( 'smarfle/before-after', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Before & after', 'smarfle-before-after' ) },
						el( c.TextControl, { label: __( 'Heading', 'smarfle-before-after' ), value: a.heading, onChange: function ( v ) { set( { heading: v } ); } } ),
						el( c.SelectControl, {
							label: __( 'Layout', 'smarfle-before-after' ),
							value: a.layout,
							options: [
								{ label: __( 'Side by side', 'smarfle-before-after' ), value: 'pairs' },
								{ label: __( 'Drag to compare', 'smarfle-before-after' ), value: 'slider' },
							],
							onChange: function ( v ) { set( { layout: v } ); },
						} ),
						el( c.RangeControl, { label: __( 'Jobs shown at first', 'smarfle-before-after' ), help: __( 'Visitors can press "Show more photos" for the rest.', 'smarfle-before-after' ), value: a.count, min: 1, max: 24, onChange: function ( v ) { set( { count: v } ); } } ),
						el( c.SelectControl, { label: __( 'Only this service', 'smarfle-before-after' ), help: __( 'By itself, a service page shows jobs of that service first.', 'smarfle-before-after' ), value: a.service, options: options( __( 'Every service', 'smarfle-before-after' ), data.services ), onChange: function ( v ) { set( { service: v } ); } } ),
						el( c.SelectControl, { label: __( 'Only this area', 'smarfle-before-after' ), value: a.city, options: options( __( 'Every area', 'smarfle-before-after' ), data.cities ), onChange: function ( v ) { set( { city: v } ); } } ),
						el( c.ToggleControl, { label: __( 'Service and area filters', 'smarfle-before-after' ), checked: a.showFilters, onChange: function ( v ) { set( { showFilters: v } ); } } ),
						el( c.ToggleControl, { label: __( 'Service, area and month under each job', 'smarfle-before-after' ), checked: a.showCaptions, onChange: function ( v ) { set( { showCaptions: v } ); } } )
					)
				),
				el( SSR, { block: 'smarfle/before-after', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
