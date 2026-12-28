<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Catalog {
	/** @return array<int, array{tag:string,title:string,description:string,example:string}> */
	public static function shortcodes() {
		return array(
			array(
				'tag'         => 'vehicles',
				'title'       => __( 'Vehicle list', 'eingeparkt' ),
				'description' => __( 'A list or grid from the synced inventory.', 'eingeparkt' ),
				'example'     => '[vehicles posts_per_page="12" layout="grid" filters="yes"]',
			),
			array(
				'tag'         => 'vehicle-filter',
				'title'       => __( 'Vehicle filter', 'eingeparkt' ),
				'description' => __( 'Filter controls for the inventory.', 'eingeparkt' ),
				'example'     => '[vehicle-filter layout="sidebar" facets="make,price,fuel"]',
			),
			array(
				'tag'         => 'vehicle-count',
				'title'       => __( 'Vehicle count', 'eingeparkt' ),
				'description' => __( 'Number of vehicles matching the current filters.', 'eingeparkt' ),
				'example'     => '[vehicle-count]',
			),
			array(
				'tag'         => 'vehicle-enquiry',
				'title'       => __( 'Vehicle enquiry', 'eingeparkt' ),
				'description' => __( 'Enquiry form for the current vehicle.', 'eingeparkt' ),
				'example'     => '[vehicle-enquiry]',
			),
			array(
				'tag'         => 'vehicle-logo',
				'title'       => __( 'Manufacturer logo', 'eingeparkt' ),
				'description' => __( 'Logo for a make, or for the vehicle in the loop.', 'eingeparkt' ),
				'example'     => '[vehicle-logo make="Audi"]',
			),
			array(
				'tag'         => 'emission-sticker',
				'title'       => __( 'Emission sticker', 'eingeparkt' ),
				'description' => __( 'German emission sticker for the current vehicle.', 'eingeparkt' ),
				'example'     => '[emission-sticker]',
			),
		);
	}

	/** @return array<int, array{name:string,title:string,description:string}> */
	public static function blocks() {
		$out = array();

		foreach ( WMDS_Blocks::definitions() as $name => $definition ) {
			$out[] = array(
				'name'        => $name,
				'title'       => $definition['title'],
				'description' => $definition['description'],
			);
		}

		return $out;
	}

	/** @return array<int, array{id:string,title:string,where:string,description:string}> */
	public static function widgets() {
		return array(
			array(
				'id'          => WMDS_Dashboard::WIDGET,
				'title'       => __( 'eingeparkt — newest vehicles', 'eingeparkt' ),
				'where'       => __( 'WordPress dashboard', 'eingeparkt' ),
				'description' => __( 'Newest synced vehicles and the current sync status.', 'eingeparkt' ),
			),
		);
	}
}
