<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-client.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-refdata.php';

fahrzeugsync_section( 'Search URL: prefers the documented customerId' );

$client = new Fahrzeugsync_Client( 'user', 'pass', '12345678', 'MUSTERHAENDLER' );
$url    = $client->search_url( 1, 100 );

fahrzeugsync_assert_contains( 'customerId set', 'customerId=12345678', $url );
fahrzeugsync_assert( 'dealer NOT set', false, strpos( $url, 'dealer=' ) );
fahrzeugsync_assert_contains( 'page size', 'page.size=100', $url );
fahrzeugsync_assert_contains( 'page number', 'page.number=1', $url );

fahrzeugsync_section( 'Search URL: falls back to dealer when no seller ID is present' );

$fallback = new Fahrzeugsync_Client( 'user', 'pass', '', 'MUSTERHAENDLER' );
$url_fb   = $fallback->search_url();
fahrzeugsync_assert_contains( 'dealer set', 'dealer=MUSTERHAENDLER', $url_fb );
fahrzeugsync_assert( 'customerId NOT set', false, strpos( $url_fb, 'customerId=' ) );

fahrzeugsync_section( 'Search URL: no double encoding' );

$umlaut = new Fahrzeugsync_Client( 'user', 'pass', '', 'AUTO & MEHR' );
fahrzeugsync_assert_contains( 'encoded once', 'dealer=AUTO%20%26%20MEHR', $umlaut->search_url() );
fahrzeugsync_assert( 'not encoded twice', false, strpos( $umlaut->search_url(), '%2520' ) );

fahrzeugsync_section( 'Search URL: page size is clamped to the API maximum' );

fahrzeugsync_assert_contains( '500 -> 100', 'page.size=100', $client->search_url( 1, 500 ) );
fahrzeugsync_assert_contains( '0 -> 1', 'page.size=1', $client->search_url( 1, 0 ) );
fahrzeugsync_assert_contains( 'page 0 -> 1', 'page.number=1', $client->search_url( 0, 50 ) );

fahrzeugsync_section( 'Search URL: incremental sync sets the time filter and sorting' );

$inc = $client->search_url( 1, 100, '2026-07-30T10:00:00+02:00' );
fahrzeugsync_assert_contains( 'time filter set', 'modificationTime.min=', $inc );
fahrzeugsync_assert_contains( 'plus sign encoded', '%2B02%3A00', $inc );
fahrzeugsync_assert_contains( 'sorted ascending', 'sort.order=ASCENDING', $inc );
fahrzeugsync_assert( 'no raw plus in the URL', false, strpos( $inc, '+' ) );
fahrzeugsync_assert( 'no raw colon in the offset', false, strpos( $inc, '00:00' ) );

$utc = $client->search_url( 1, 100, '2026-07-30T10:00:00+00:00' );
fahrzeugsync_assert_contains( 'UTC offset encoded too', 'modificationTime.min=2026-07-30T10%3A00%3A00%2B00%3A00', $utc );

fahrzeugsync_assert( 'no sorting without a time filter', false, strpos( $client->search_url(), 'sort.field' ) );

fahrzeugsync_section( 'Response: valid search result' );

$ok = Fahrzeugsync_Client::interpret( 200, '{"total":143,"currentPage":1,"maxPages":2,"pageSize":100,"ads":[{"mobileAdId":"424776053"}]}' );
fahrzeugsync_assert( 'no error', false, is_wp_error( $ok ) );
fahrzeugsync_assert( 'total read', 143, $ok['total'] );
fahrzeugsync_assert( 'contains one ad', 1, count( $ok['ads'] ) );

fahrzeugsync_section( 'Response: HTTP errors become WP_Error, never a fatal' );

$e401 = Fahrzeugsync_Client::interpret( 401, '' );
fahrzeugsync_assert( '401 is a WP_Error', true, is_wp_error( $e401 ) );
fahrzeugsync_assert_contains( '401 carries a hint', 'check the credentials', $e401->get_error_message() );

$body406 = '{"detail":"Acceptable representations: [application/xml, application/vnd.de.mobile.api+xml, application/vnd.de.mobile.api+json].","instance":"/search","status":406,"title":"Not Acceptable"}';
$e406    = Fahrzeugsync_Client::interpret( 406, $body406 );
fahrzeugsync_assert( '406 is a WP_Error', true, is_wp_error( $e406 ) );
fahrzeugsync_assert_contains( '406 states the reason', 'Not Acceptable', $e406->get_error_message() );
fahrzeugsync_assert_contains( '406 lists the accepted formats', 'Acceptable representations', $e406->get_error_message() );

$body400 = '{"errors":[{"key":"invalid-search-parameter","message":"Invalid search parameter","args":[{"key":"field","value":"customerId"},{"key":"code","value":"typeMismatch"}]}]}';
$e400    = Fahrzeugsync_Client::interpret( 400, $body400 );
fahrzeugsync_assert( '400 is a WP_Error', true, is_wp_error( $e400 ) );
fahrzeugsync_assert_contains( '400 states the key', 'invalid-search-parameter', $e400->get_error_message() );
fahrzeugsync_assert_contains( '400 states the field', 'field=customerId', $e400->get_error_message() );

fahrzeugsync_section( 'Response: broken or empty bodies' );

fahrzeugsync_assert( 'empty body', true, is_wp_error( Fahrzeugsync_Client::interpret( 200, '   ' ) ) );
fahrzeugsync_assert( 'not JSON', true, is_wp_error( Fahrzeugsync_Client::interpret( 200, '<html>Maintenance</html>' ) ) );
fahrzeugsync_assert( 'JSON scalar instead of an object', true, is_wp_error( Fahrzeugsync_Client::interpret( 200, '"just a string"' ) ) );
fahrzeugsync_assert( 'error list despite HTTP 200', true, is_wp_error( Fahrzeugsync_Client::interpret( 200, '{"errors":[{"key":"deprecated-parameter"}]}' ) ) );

fahrzeugsync_section( 'Response: an empty but valid result is not an error' );

$empty = Fahrzeugsync_Client::interpret( 200, '{"total":0,"currentPage":1,"maxPages":1,"pageSize":100,"ads":[]}' );
fahrzeugsync_assert( 'no error', false, is_wp_error( $empty ) );
fahrzeugsync_assert( 'total 0', 0, $empty['total'] );

fahrzeugsync_section( 'Refdata: a real /refdata/gearboxes response' );

$gearboxes = '{"values":[{"name":"MANUAL_GEAR","description":"Schaltgetriebe","url":"https://services.mobile.de/refdata/gearboxes/MANUAL_GEAR"},{"name":"SEMIAUTOMATIC_GEAR","description":"Halbautomatik","url":"https://services.mobile.de/refdata/gearboxes/SEMIAUTOMATIC_GEAR"},{"name":"AUTOMATIC_GEAR","description":"Automatik","url":"https://services.mobile.de/refdata/gearboxes/AUTOMATIC_GEAR"}]}';
$parsed    = Fahrzeugsync_Refdata::parse( $gearboxes );

fahrzeugsync_assert( 'three entries', 3, count( $parsed ) );
fahrzeugsync_assert( 'MANUAL_GEAR', 'Schaltgetriebe', $parsed['MANUAL_GEAR'] );
fahrzeugsync_assert( 'AUTOMATIC_GEAR', 'Automatik', $parsed['AUTOMATIC_GEAR'] );

fahrzeugsync_section( 'Refdata: unusable responses yield an empty table' );

fahrzeugsync_assert( 'not JSON', array(), Fahrzeugsync_Refdata::parse( '<html>' ) );
fahrzeugsync_assert( 'values missing', array(), Fahrzeugsync_Refdata::parse( '{"foo":1}' ) );
fahrzeugsync_assert( 'entry without a description is dropped', array(), Fahrzeugsync_Refdata::parse( '{"values":[{"name":"X"}]}' ) );

fahrzeugsync_section( 'Refdata: falls back to the key when the table is missing' );

class Fahrzeugsync_Refdata_Stub extends Fahrzeugsync_Refdata {
	protected function fetch( $path ) {
		if ( 'gearboxes' === $path ) {
			return array( 'MANUAL_GEAR' => 'Schaltgetriebe' );
		}
		return array();
	}
}

$rd = new Fahrzeugsync_Refdata_Stub( 'de' );
fahrzeugsync_assert( 'known key is translated', 'Schaltgetriebe', $rd->label( 'gearbox', 'MANUAL_GEAR' ) );
fahrzeugsync_assert( 'an unknown key is shown in readable form', 'Dual Clutch', $rd->label( 'gearbox', 'DUAL_CLUTCH' ) );
fahrzeugsync_assert( 'a hyphenated make keeps its hyphen', 'Mercedes-Benz', Fahrzeugsync_Refdata::readable( 'MERCEDES-BENZ' ) );
fahrzeugsync_assert( 'a short name stays as it is', 'BMW', Fahrzeugsync_Refdata::readable( 'BMW' ) );
fahrzeugsync_assert( 'a label is not touched', 'Part leather', Fahrzeugsync_Refdata::readable( 'Part leather' ) );
fahrzeugsync_assert( 'table unreachable -> readable key', 'Diesel', $rd->label( 'fuel', 'DIESEL' ) );
fahrzeugsync_assert( 'unknown field -> unchanged', 'ANYTHING', $rd->label( 'nosuchfield', 'ANYTHING' ) );
fahrzeugsync_assert( 'empty value stays empty', '', $rd->label( 'gearbox', '' ) );

fahrzeugsync_section( 'Refdata: class-dependent tables receive the vehicleClass' );

class Fahrzeugsync_Refdata_Path extends Fahrzeugsync_Refdata {
	public $seen = array();
	protected function fetch( $path ) {
		$this->seen[] = $path;
		return array();
	}
}

$path_spy = new Fahrzeugsync_Refdata_Path( 'de' );
$path_spy->label( 'make', 'AUDI', 'Car' );
$path_spy->label( 'category', 'EstateCar', 'Motorbike' );
fahrzeugsync_assert( 'make path carries the class', 'classes/Car/makes', $path_spy->seen[0] );
fahrzeugsync_assert( 'category path carries the class', 'classes/Motorbike/categories', $path_spy->seen[1] );

fahrzeugsync_result();
