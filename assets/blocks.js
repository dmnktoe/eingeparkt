( function ( wp ) {
	'use strict';

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var ServerSideRender = wp.serverSideRender;
	var __ = wp.i18n.__;

	function preview( name, attributes ) {
		return el(
			wp.components.Disabled,
			null,
			el( ServerSideRender, {
				block: name,
				attributes: attributes,
			} )
		);
	}

	registerBlockType( 'fahrzeugsync/vehicles', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Display', 'fahrzeugsync' ), initialOpen: true },
						el( RangeControl, {
							label: __( 'Vehicles per page', 'fahrzeugsync' ),
							value: attributes.postsPerPage,
							min: 1,
							max: 48,
							onChange: function ( value ) {
								setAttributes( { postsPerPage: value || 6 } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Layout', 'fahrzeugsync' ),
							value: attributes.layout,
							options: [
								{ label: __( 'Grid', 'fahrzeugsync' ), value: 'grid' },
								{ label: __( 'List', 'fahrzeugsync' ), value: 'list' },
							],
							onChange: function ( value ) {
								setAttributes( { layout: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Columns', 'fahrzeugsync' ),
							value: attributes.columns,
							options: [
								{ label: __( 'Theme default', 'fahrzeugsync' ), value: '' },
								{ label: '2', value: '2' },
								{ label: '3', value: '3' },
								{ label: '4', value: '4' },
							],
							onChange: function ( value ) {
								setAttributes( { columns: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Title level', 'fahrzeugsync' ),
							value: attributes.heading,
							options: [
								{ label: 'H2', value: 'h2' },
								{ label: 'H3', value: 'h3' },
								{ label: 'H4', value: 'h4' },
							],
							onChange: function ( value ) {
								setAttributes( { heading: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show filters', 'fahrzeugsync' ),
							checked: !! attributes.filters,
							onChange: function ( value ) {
								setAttributes( { filters: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Pagination', 'fahrzeugsync' ),
							checked: !! attributes.pagination,
							onChange: function ( value ) {
								setAttributes( { pagination: value } );
							},
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Order', 'fahrzeugsync' ), initialOpen: false },
						el( TextControl, {
							label: __( 'Order by', 'fahrzeugsync' ),
							value: attributes.orderby,
							onChange: function ( value ) {
								setAttributes( { orderby: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Direction', 'fahrzeugsync' ),
							value: attributes.order,
							options: [
								{ label: __( 'Descending', 'fahrzeugsync' ), value: 'DESC' },
								{ label: __( 'Ascending', 'fahrzeugsync' ), value: 'ASC' },
							],
							onChange: function ( value ) {
								setAttributes( { order: value } );
							},
						} )
					)
				),
				preview( 'fahrzeugsync/vehicles', attributes )
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'fahrzeugsync/vehicle-filter', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Filter', 'fahrzeugsync' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Layout', 'fahrzeugsync' ),
							value: attributes.layout,
							options: [
								{ label: __( 'Bar', 'fahrzeugsync' ), value: 'bar' },
								{ label: __( 'Sidebar', 'fahrzeugsync' ), value: 'sidebar' },
							],
							onChange: function ( value ) {
								setAttributes( { layout: value } );
							},
						} ),
						el( TextControl, {
							label: __( 'Facets', 'fahrzeugsync' ),
							value: attributes.facets,
							help: __( 'Comma-separated, e.g. make,price,fuel. Empty = all.', 'fahrzeugsync' ),
							onChange: function ( value ) {
								setAttributes( { facets: value } );
							},
						} ),
						el( TextControl, {
							label: __( 'Heading', 'fahrzeugsync' ),
							value: attributes.heading,
							onChange: function ( value ) {
								setAttributes( { heading: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show counts', 'fahrzeugsync' ),
							checked: false !== attributes.counts,
							onChange: function ( value ) {
								setAttributes( { counts: value } );
							},
						} )
					)
				),
				preview( 'fahrzeugsync/vehicle-filter', attributes )
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'fahrzeugsync/vehicle-count', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Count', 'fahrzeugsync' ), initialOpen: true },
						el( ToggleControl, {
							label: __( 'Respect current filters', 'fahrzeugsync' ),
							checked: false !== attributes.filtered,
							onChange: function ( value ) {
								setAttributes( { filtered: value } );
							},
						} )
					)
				),
				preview( 'fahrzeugsync/vehicle-count', attributes )
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'fahrzeugsync/vehicle-enquiry', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Enquiry', 'fahrzeugsync' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Vehicle ID', 'fahrzeugsync' ),
							type: 'number',
							value: attributes.vehicle || '',
							help: __( 'Empty = current vehicle.', 'fahrzeugsync' ),
							onChange: function ( value ) {
								setAttributes( { vehicle: parseInt( value, 10 ) || 0 } );
							},
						} ),
						el( TextControl, {
							label: __( 'Heading', 'fahrzeugsync' ),
							value: attributes.heading,
							onChange: function ( value ) {
								setAttributes( { heading: value } );
							},
						} )
					)
				),
				preview( 'fahrzeugsync/vehicle-enquiry', attributes )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
