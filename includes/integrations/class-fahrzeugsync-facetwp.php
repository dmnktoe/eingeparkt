<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Facetwp {
	public static function init() {
		if ( ! self::active() ) {
			return;
		}

		add_filter( 'facetwp_facet_sources', array( __CLASS__, 'sources' ) );
		add_filter( 'facetwp_sort_options', array( __CLASS__, 'sort_options' ), 10, 2 );
		add_action( 'fahrzeugsync_vehicle_stored', array( __CLASS__, 'index_post' ) );
	}

	/** @return bool */
	public static function active() {
		return defined( 'FACETWP_VERSION' ) || function_exists( 'FWP' );
	}

	/** @return string */
	public static function version() {
		return defined( 'FACETWP_VERSION' ) ? (string) FACETWP_VERSION : '';
	}

	/** @return bool */
	public static function reindexes() {
		return Fahrzeugsync_Settings::flag( 'facetwp_reindex' );
	}

	/**
	 * @param array $sources
	 * @return array
	 */
	public static function sources( $sources ) {
		$sources = is_array( $sources ) ? $sources : array();

		$sources['fahrzeugsync'] = array(
			'label'   => 'mobile.de',
			'weight'  => 5,
			'choices' => self::choices( Fahrzeugsync_Facets::definitions(), self::extra() ),
		);

		return $sources;
	}

	/**
	 * @param array $definitions
	 * @param array $extra
	 * @return array<string, string>
	 */
	public static function choices( array $definitions, array $extra = array() ) {
		$choices = array();

		foreach ( $definitions as $facet ) {
			$meta = isset( $facet['meta'] ) ? (string) $facet['meta'] : '';
			if ( '' === $meta ) {
				continue;
			}

			$choices[ 'cf/' . $meta ] = isset( $facet['label'] ) ? (string) $facet['label'] : $meta;
		}

		foreach ( $extra as $meta => $label ) {
			$key = 'cf/' . $meta;
			if ( ! isset( $choices[ $key ] ) ) {
				$choices[ $key ] = (string) $label;
			}
		}

		return $choices;
	}

	/** @return array<string, string> */
	public static function extra() {
		return array(
			'make_key'         => __( 'Make (key)', 'fahrzeugsync' ),
			'vehicleListingID' => __( 'Listing number', 'fahrzeugsync' ),
			'emissionClass'    => __( 'Emission class', 'fahrzeugsync' ),
			'emissionSticker'  => __( 'Emissions sticker', 'fahrzeugsync' ),
			'door_count'       => __( 'Doors', 'fahrzeugsync' ),
			'num_seats'        => __( 'Seats', 'fahrzeugsync' ),
			'owners'           => __( 'Previous owners', 'fahrzeugsync' ),
			'interior_type'    => __( 'Interior', 'fahrzeugsync' ),
			'seller'           => __( 'Seller', 'fahrzeugsync' ),
		);
	}

	/**
	 * @param array $options
	 * @param array $params
	 * @return array
	 */
	public static function sort_options( $options, $params = array() ) {
		unset( $params );

		return array_merge(
			is_array( $options ) ? $options : array(),
			self::sorts( Fahrzeugsync_Facets::sorts() )
		);
	}

	/**
	 * @param array $sorts
	 * @return array<string, array{label:string,query_args:array}>
	 */
	public static function sorts( array $sorts ) {
		$options = array();

		foreach ( $sorts as $key => $sort ) {
			$meta  = isset( $sort['meta'] ) ? (string) $sort['meta'] : '';
			$order = isset( $sort['order'] ) ? (string) $sort['order'] : 'DESC';

			$args = ( '' === $meta )
				? array(
					'orderby' => 'date',
					'order'   => $order,
				)
				: array(
					'orderby'  => ( 'NUMERIC' === ( isset( $sort['type'] ) ? $sort['type'] : '' ) ) ? 'meta_value_num' : 'meta_value',
					'meta_key' => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- sorting by meta is what the option is for.
					'order'    => $order,
				);

			$options[ 'fahrzeugsync_' . str_replace( '-', '_', (string) $key ) ] = array(
				'label'      => isset( $sort['label'] ) ? (string) $sort['label'] : (string) $key,
				'query_args' => $args,
			);
		}

		return $options;
	}

	/** @param int $post_id */
	public static function index_post( $post_id ) {
		$post_id = (int) $post_id;

		if ( ! $post_id || ! self::reindexes() || ! function_exists( 'FWP' ) ) {
			return;
		}

		$fwp = FWP();

		if ( ! is_object( $fwp ) || ! isset( $fwp->indexer ) || ! is_object( $fwp->indexer ) ) {
			return;
		}

		$fwp->indexer->index( $post_id );
	}
}
