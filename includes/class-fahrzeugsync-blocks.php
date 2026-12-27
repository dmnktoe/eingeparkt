<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Blocks {
	const HANDLE = 'fahrzeugsync-blocks';

	const CATEGORY = 'fahrzeugsync';

	/** @var string[] */
	private static $styled = array(
		'fahrzeugsync/vehicles',
		'fahrzeugsync/vehicle-filter',
		'fahrzeugsync/vehicle-count',
		'fahrzeugsync/vehicle-enquiry',
	);

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'block_categories_all', array( __CLASS__, 'category' ), 10, 2 );
	}

	/**
	 * @param array[]                 $categories
	 * @param WP_Block_Editor_Context $context
	 * @return array[]
	 */
	public static function category( $categories, $context ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WordPress passes both.
		foreach ( $categories as $category ) {
			if ( isset( $category['slug'] ) && self::CATEGORY === $category['slug'] ) {
				return $categories;
			}
		}

		$categories[] = array(
			'slug'  => self::CATEGORY,
			'title' => 'fahrzeugsync',
			'icon'  => 'car',
		);

		return $categories;
	}

	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		Fahrzeugsync_Templates::register();

		wp_register_script(
			self::HANDLE,
			FAHRZEUGSYNC_URL . 'assets/blocks.js',
			array(
				'wp-blocks',
				'wp-element',
				'wp-components',
				'wp-block-editor',
				'wp-server-side-render',
				'wp-i18n',
			),
			FAHRZEUGSYNC_VERSION,
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( self::HANDLE, 'fahrzeugsync', FAHRZEUGSYNC_DIR . 'languages' );
		}

		foreach ( self::definitions() as $name => $definition ) {
			register_block_type(
				$name,
				array(
					'api_version'     => 2,
					'title'           => $definition['title'],
					'description'     => $definition['description'],
					'category'        => self::CATEGORY,
					'icon'            => $definition['icon'],
					'keywords'        => $definition['keywords'],
					'attributes'      => $definition['attributes'],
					'supports'        => array(
						'html' => false,
					),
					'editor_script'   => self::HANDLE,
					'editor_style'    => Fahrzeugsync_Templates::HANDLE,
					'render_callback' => $definition['render'],
				)
			);
		}
	}

	/** @return array<string, array> */
	public static function definitions() {
		return array(
			'fahrzeugsync/vehicles'        => array(
				'title'       => __( 'Vehicles', 'fahrzeugsync' ),
				'description' => __( 'A list of vehicles from the synced inventory.', 'fahrzeugsync' ),
				'icon'        => 'car',
				'keywords'    => array( 'vehicle', 'inventory', 'mobile.de', 'cars' ),
				'attributes'  => array(
					'postsPerPage' => array(
						'type'    => 'number',
						'default' => 6,
					),
					'columns'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'layout'       => array(
						'type'    => 'string',
						'default' => 'grid',
					),
					'filters'      => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'pagination'   => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'heading'      => array(
						'type'    => 'string',
						'default' => 'h3',
					),
					'orderby'      => array(
						'type'    => 'string',
						'default' => 'date',
					),
					'order'        => array(
						'type'    => 'string',
						'default' => 'DESC',
					),
				),
				'render'      => array( __CLASS__, 'render_vehicles' ),
			),
			'fahrzeugsync/vehicle-filter'  => array(
				'title'       => __( 'Vehicle filter', 'fahrzeugsync' ),
				'description' => __( 'Filter controls for the vehicle inventory.', 'fahrzeugsync' ),
				'icon'        => 'filter',
				'keywords'    => array( 'filter', 'facets', 'search' ),
				'attributes'  => array(
					'facets'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'layout'  => array(
						'type'    => 'string',
						'default' => 'bar',
					),
					'counts'  => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'heading' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render'      => array( __CLASS__, 'render_filter' ),
			),
			'fahrzeugsync/vehicle-count'   => array(
				'title'       => __( 'Vehicle count', 'fahrzeugsync' ),
				'description' => __( 'Number of vehicles remaining with the current filters.', 'fahrzeugsync' ),
				'icon'        => 'editor-ol',
				'keywords'    => array( 'count', 'number' ),
				'attributes'  => array(
					'filtered' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'render'      => array( __CLASS__, 'render_count' ),
			),
			'fahrzeugsync/vehicle-enquiry' => array(
				'title'       => __( 'Vehicle enquiry', 'fahrzeugsync' ),
				'description' => __( 'An enquiry form for a vehicle.', 'fahrzeugsync' ),
				'icon'        => 'email',
				'keywords'    => array( 'enquiry', 'form', 'contact' ),
				'attributes'  => array(
					'vehicle' => array(
						'type'    => 'number',
						'default' => 0,
					),
					'heading' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render'      => array( __CLASS__, 'render_enquiry' ),
			),
		);
	}

	/** @return string[] */
	public static function styled_names() {
		return self::$styled;
	}

	/**
	 * @param array $attributes
	 * @return string
	 */
	public static function render_vehicles( $attributes ) {
		$atts = array(
			'posts_per_page' => isset( $attributes['postsPerPage'] ) ? (string) (int) $attributes['postsPerPage'] : '6',
			'columns'        => isset( $attributes['columns'] ) ? (string) $attributes['columns'] : '',
			'layout'         => isset( $attributes['layout'] ) ? (string) $attributes['layout'] : 'grid',
			'filters'        => ! empty( $attributes['filters'] ) ? 'yes' : 'no',
			'pagination'     => ! empty( $attributes['pagination'] ) ? 'yes' : 'no',
			'heading'        => isset( $attributes['heading'] ) ? (string) $attributes['heading'] : 'h3',
			'orderby'        => isset( $attributes['orderby'] ) ? (string) $attributes['orderby'] : 'date',
			'order'          => isset( $attributes['order'] ) ? (string) $attributes['order'] : 'DESC',
		);

		return Fahrzeugsync_Templates::shortcode( $atts );
	}

	/**
	 * @param array $attributes
	 * @return string
	 */
	public static function render_filter( $attributes ) {
		return Fahrzeugsync_Facets::shortcode(
			array(
				'facets'  => isset( $attributes['facets'] ) ? (string) $attributes['facets'] : '',
				'layout'  => isset( $attributes['layout'] ) ? (string) $attributes['layout'] : 'bar',
				'counts'  => empty( $attributes['counts'] ) ? 'no' : 'yes',
				'heading' => isset( $attributes['heading'] ) ? (string) $attributes['heading'] : '',
			)
		);
	}

	/**
	 * @param array $attributes
	 * @return string
	 */
	public static function render_count( $attributes ) {
		return Fahrzeugsync_Facets::shortcode_count(
			array(
				'filtered' => empty( $attributes['filtered'] ) ? 'no' : 'yes',
			)
		);
	}

	/**
	 * @param array $attributes
	 * @return string
	 */
	public static function render_enquiry( $attributes ) {
		return Fahrzeugsync_Lead_Form::shortcode(
			array(
				'vehicle' => isset( $attributes['vehicle'] ) ? (int) $attributes['vehicle'] : 0,
				'heading' => isset( $attributes['heading'] ) ? (string) $attributes['heading'] : '',
			)
		);
	}
}
