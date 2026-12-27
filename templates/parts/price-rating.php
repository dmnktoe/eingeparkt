<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fahrzeugsync_args    = isset( $args ) && is_array( $args ) ? $args : array();
$fahrzeugsync_vehicle = ( isset( $fahrzeugsync_args['vehicle'] ) && $fahrzeugsync_args['vehicle'] instanceof Fahrzeugsync_Vehicle ) ? $fahrzeugsync_args['vehicle'] : new Fahrzeugsync_Vehicle();

if ( '' === $fahrzeugsync_vehicle->price_rating() ) {
	return;
}
?>
<span class="fahrzeugsync-rating fahrzeugsync-rating--<?php echo esc_attr( $fahrzeugsync_vehicle->price_rating_key() ); ?>">
	<span class="fahrzeugsync-rating__meter" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
	<span class="fahrzeugsync-rating__label"><?php echo esc_html( $fahrzeugsync_vehicle->price_rating() ); ?></span>
</span>
