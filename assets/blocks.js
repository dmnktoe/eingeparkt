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

	registerBlockType( 'wmds/vehicles', {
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
						{ title: __( 'Display', 'eingeparkt' ), initialOpen: true },
						el( RangeControl, {
							label: __( 'Vehicles per page', 'eingeparkt' ),
							value: attributes.postsPerPage,
							min: 1,
							max: 48,
							onChange: function ( value ) {
								setAttributes( { postsPerPage: value || 6 } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Layout', 'eingeparkt' ),
							value: attributes.layout,
							options: [
								{ label: __( 'Grid', 'eingeparkt' ), value: 'grid' },
								{ label: __( 'List', 'eingeparkt' ), value: 'list' },
							],
							onChange: function ( value ) {
								setAttributes( { layout: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Columns', 'eingeparkt' ),
							value: attributes.columns,
							options: [
								{ label: __( 'Theme default', 'eingeparkt' ), value: '' },
								{ label: '2', value: '2' },
								{ label: '3', value: '3' },
								{ label: '4', value: '4' },
							],
							onChange: function ( value ) {
								setAttributes( { columns: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Title level', 'eingeparkt' ),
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
							label: __( 'Show filters', 'eingeparkt' ),
							checked: !! attributes.filters,
							onChange: function ( value ) {
								setAttributes( { filters: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Pagination', 'eingeparkt' ),
							checked: !! attributes.pagination,
							onChange: function ( value ) {
								setAttributes( { pagination: value } );
							},
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Order', 'eingeparkt' ), initialOpen: false },
						el( TextControl, {
							label: __( 'Order by', 'eingeparkt' ),
							value: attributes.orderby,
							onChange: function ( value ) {
								setAttributes( { orderby: value } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Direction', 'eingeparkt' ),
							value: attributes.order,
							options: [
								{ label: __( 'Descending', 'eingeparkt' ), value: 'DESC' },
								{ label: __( 'Ascending', 'eingeparkt' ), value: 'ASC' },
							],
							onChange: function ( value ) {
								setAttributes( { order: value } );
							},
						} )
					)
				),
				preview( 'wmds/vehicles', attributes )
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'wmds/vehicle-filter', {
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
						{ title: __( 'Filter', 'eingeparkt' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Layout', 'eingeparkt' ),
							value: attributes.layout,
							options: [
								{ label: __( 'Bar', 'eingeparkt' ), value: 'bar' },
								{ label: __( 'Sidebar', 'eingeparkt' ), value: 'sidebar' },
							],
							onChange: function ( value ) {
								setAttributes( { layout: value } );
							},
						} ),
						el( TextControl, {
							label: __( 'Facets', 'eingeparkt' ),
							value: attributes.facets,
							help: __( 'Comma-separated, e.g. make,price,fuel. Empty = all.', 'eingeparkt' ),
							onChange: function ( value ) {
								setAttributes( { facets: value } );
							},
						} ),
						el( TextControl, {
							label: __( 'Heading', 'eingeparkt' ),
							value: attributes.heading,
							onChange: function ( value ) {
								setAttributes( { heading: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show counts', 'eingeparkt' ),
							checked: false !== attributes.counts,
							onChange: function ( value ) {
								setAttributes( { counts: value } );
							},
						} )
					)
				),
				preview( 'wmds/vehicle-filter', attributes )
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'wmds/vehicle-count', {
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
						{ title: __( 'Count', 'eingeparkt' ), initialOpen: true },
						el( ToggleControl, {
							label: __( 'Respect current filters', 'eingeparkt' ),
							checked: false !== attributes.filtered,
							onChange: function ( value ) {
								setAttributes( { filtered: value } );
							},
						} )
					)
				),
				preview( 'wmds/vehicle-count', attributes )
			);
		},
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'wmds/vehicle-enquiry', {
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
						{ title: __( 'Enquiry', 'eingeparkt' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Vehicle ID', 'eingeparkt' ),
							type: 'number',
							value: attributes.vehicle || '',
							help: __( 'Empty = current vehicle.', 'eingeparkt' ),
							onChange: function ( value ) {
								setAttributes( { vehicle: parseInt( value, 10 ) || 0 } );
							},
						} ),
						el( TextControl, {
							label: __( 'Heading', 'eingeparkt' ),
							value: attributes.heading,
							onChange: function ( value ) {
								setAttributes( { heading: value } );
							},
						} )
					)
				),
				preview( 'wmds/vehicle-enquiry', attributes )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
