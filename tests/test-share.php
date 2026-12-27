<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );

$GLOBALS['fahrzeugsync_test_filters'] = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['fahrzeugsync_test_filters'][ $hook ][] = $callback;

	return true;
}

function apply_filters( $hook, $value ) {
	$args = array_slice( func_get_args(), 1 );

	if ( empty( $GLOBALS['fahrzeugsync_test_filters'][ $hook ] ) ) {
		return $value;
	}

	foreach ( $GLOBALS['fahrzeugsync_test_filters'][ $hook ] as $callback ) {
		$value   = call_user_func_array( $callback, $args );
		$args[0] = $value;
	}

	return $value;
}

require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__ ) . '/includes/class-fahrzeugsync-share.php';

function wp_specialchars_decode( $text, $quote_style = ENT_NOQUOTES ) {
	return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
}

$url   = 'https://example.com/fahrzeuge/audi-a4-avant/';
$title = 'Audi A4 Avant &amp; more';
$links = Fahrzeugsync_Share::links( $url, $title, 7 );

fahrzeugsync_section( 'Three plain links, in a fixed order' );

fahrzeugsync_assert( 'WhatsApp, Facebook, e-mail', array( 'whatsapp', 'facebook', 'email' ), array_keys( $links ) );
fahrzeugsync_assert( 'WhatsApp carries title and address', 'https://wa.me/?text=Audi%20A4%20Avant%20%26%20more%20https%3A%2F%2Fexample.com%2Ffahrzeuge%2Faudi-a4-avant%2F', $links['whatsapp']['url'] );
fahrzeugsync_assert( 'Facebook only the address', 'https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fexample.com%2Ffahrzeuge%2Faudi-a4-avant%2F', $links['facebook']['url'] );
fahrzeugsync_assert_contains( 'the e-mail has the title as its subject', 'mailto:?subject=Audi%20A4%20Avant%20%26%20more&body=', $links['email']['url'] );
fahrzeugsync_assert_contains( 'and the address in its body', rawurlencode( $url ), $links['email']['url'] );
fahrzeugsync_assert( 'a link to another site opens a window', true, Fahrzeugsync_Share::opens_window( $links['facebook']['url'] ) );
fahrzeugsync_assert( 'a mail link does not', false, Fahrzeugsync_Share::opens_window( $links['email']['url'] ) );

fahrzeugsync_section( 'A theme decides what is offered' );

add_filter(
	'fahrzeugsync_share_links',
	function ( $links, $post_id ) {
		unset( $links['facebook'] );
		$links['linkedin'] = array(
			'label' => 'LinkedIn',
			'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=x&post=' . $post_id,
		);
		$links['broken']   = array( 'label' => 'No address' );

		return $links;
	}
);

$filtered = Fahrzeugsync_Share::links( $url, $title, 7 );

fahrzeugsync_assert( 'removed, added, the incomplete one dropped', array( 'whatsapp', 'email', 'linkedin' ), array_keys( $filtered ) );
fahrzeugsync_assert( 'the filter learns which vehicle', 'https://www.linkedin.com/sharing/share-offsite/?url=x&post=7', $filtered['linkedin']['url'] );
fahrzeugsync_assert( 'a link without an icon gets the generic one', 'share', $filtered['linkedin']['icon'] );

fahrzeugsync_result();
