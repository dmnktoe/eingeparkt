<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Catalog {
	/** @return array<int, array{tag:string,title:string,description:string,example:string}> */
	public static function shortcodes() {
		return array(
			array(
				'tag'         => 'vehicles',
				'title'       => __( 'Vehicle list', 'fahrzeugsync' ),
				'description' => __( 'A list or grid from the synced inventory.', 'fahrzeugsync' ),
				'example'     => '[vehicles posts_per_page="12" layout="grid" filters="yes"]',
			),
			array(
				'tag'         => 'vehicle-filter',
				'title'       => __( 'Vehicle filter', 'fahrzeugsync' ),
				'description' => __( 'Filter controls for the inventory.', 'fahrzeugsync' ),
				'example'     => '[vehicle-filter layout="sidebar" facets="make,price,fuel"]',
			),
			array(
				'tag'         => 'vehicle-count',
				'title'       => __( 'Vehicle count', 'fahrzeugsync' ),
				'description' => __( 'Number of vehicles matching the current filters.', 'fahrzeugsync' ),
				'example'     => '[vehicle-count]',
			),
			array(
				'tag'         => 'vehicle-enquiry',
				'title'       => __( 'Vehicle enquiry', 'fahrzeugsync' ),
				'description' => __( 'Enquiry form for the current vehicle.', 'fahrzeugsync' ),
				'example'     => '[vehicle-enquiry]',
			),
			array(
				'tag'         => 'vehicle-logo',
				'title'       => __( 'Manufacturer logo', 'fahrzeugsync' ),
				'description' => __( 'Logo for a make, or for the vehicle in the loop.', 'fahrzeugsync' ),
				'example'     => '[vehicle-logo make="Audi"]',
			),
			array(
				'tag'         => 'emission-sticker',
				'title'       => __( 'Emission sticker', 'fahrzeugsync' ),
				'description' => __( 'German emission sticker for the current vehicle.', 'fahrzeugsync' ),
				'example'     => '[emission-sticker]',
			),
		);
	}

	/** @return array<int, array{name:string,title:string,description:string}> */
	public static function blocks() {
		$out = array();

		foreach ( Fahrzeugsync_Blocks::definitions() as $name => $definition ) {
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
				'id'          => Fahrzeugsync_Dashboard::WIDGET,
				'title'       => __( 'fahrzeugsync — newest vehicles', 'fahrzeugsync' ),
				'where'       => __( 'WordPress dashboard', 'fahrzeugsync' ),
				'description' => __( 'Newest synced vehicles and the current sync status.', 'fahrzeugsync' ),
			),
		);
	}
}
