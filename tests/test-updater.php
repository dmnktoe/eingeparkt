<?php

require_once __DIR__ . '/bootstrap.php';

if ( ! defined( 'FAHRZEUGSYNC_VERSION' ) ) {
	define( 'FAHRZEUGSYNC_VERSION', '1.0.0' );
}

if ( ! defined( 'FAHRZEUGSYNC_FILE' ) ) {
	define( 'FAHRZEUGSYNC_FILE', '/wp-content/plugins/fahrzeugsync/fahrzeugsync.php' );
}

if ( ! defined( 'FAHRZEUGSYNC_DIR' ) ) {
	define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );
}

if ( ! defined( 'FAHRZEUGSYNC_URL' ) ) {
	define( 'FAHRZEUGSYNC_URL', 'https://example.invalid/wp-content/plugins/fahrzeugsync/' );
}

if ( ! function_exists( 'plugin_basename' ) ) {
	function plugin_basename( $file ) {
		return ltrim( substr( $file, strpos( $file, 'plugins/' ) + 8 ), '/' );
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
		return true;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return true;
	}
}

if ( ! function_exists( 'wp_doing_cron' ) ) {
	function wp_doing_cron() {
		return ! empty( $GLOBALS['fahrzeugsync_test_cron'] );
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $key ) {
		unset( $GLOBALS['fahrzeugsync_test_transients'][ $key ] );

		return true;
	}
}

$GLOBALS['fahrzeugsync_http_calls'] = 0;
$GLOBALS['fahrzeugsync_http_body']  = '';
$GLOBALS['fahrzeugsync_http_code']  = 200;

if ( ! function_exists( 'wp_remote_get' ) ) {
	function wp_remote_get( $url, $args = array() ) {
		++$GLOBALS['fahrzeugsync_http_calls'];

		return array(
			'code' => $GLOBALS['fahrzeugsync_http_code'],
			'body' => $GLOBALS['fahrzeugsync_http_body'],
		);
	}

	function wp_remote_retrieve_response_code( $response ) {
		return isset( $response['code'] ) ? $response['code'] : 0;
	}

	function wp_remote_retrieve_body( $response ) {
		return isset( $response['body'] ) ? $response['body'] : '';
	}
}

require_once __DIR__ . '/../includes/class-fahrzeugsync-updater.php';

/**
 * @param array $overrides
 * @return string
 */
function release_json( array $overrides = array() ) {
	$data = array_merge(
		array(
			'tag_name'     => 'v2.1.0',
			'draft'        => false,
			'prerelease'   => false,
			'published_at' => '2026-08-01T10:00:00Z',
			'body'         => "## New\n- Something\n\nRequires PHP: 7.2\nTested up to: 6.9\n",
			'assets'       => array(
				array(
					'name'                 => 'fahrzeugsync.zip',
					'browser_download_url' => 'https://github.com/x/y/releases/download/v2.1.0/fahrzeugsync.zip',
				),
			),
		),
		$overrides
	);

	return json_encode( $data );
}

fahrzeugsync_section( 'A valid release is evaluated' );

$release = Fahrzeugsync_Updater::parse( 200, release_json() );

fahrzeugsync_assert( 'recognised', true, is_array( $release ) );
fahrzeugsync_assert( 'version without the v', '2.1.0', $release['version'] );
fahrzeugsync_assert_contains( 'package is the asset', 'fahrzeugsync.zip', $release['package'] );
fahrzeugsync_assert( 'date', '2026-08-01T10:00:00Z', $release['date'] );
fahrzeugsync_assert( 'Requires PHP read from the notes', '7.2', $release['requires_php'] );
fahrzeugsync_assert( 'Tested up to read from the notes', '6.9', $release['tested'] );
fahrzeugsync_assert( 'Requires at least falls back to the default', '5.8', $release['requires'] );

fahrzeugsync_section( 'No attached ZIP means no update' );

fahrzeugsync_assert( 'no assets', false, Fahrzeugsync_Updater::parse( 200, release_json( array( 'assets' => array() ) ) ) );
fahrzeugsync_assert(
	'an asset that is not the plugin',
	false,
	Fahrzeugsync_Updater::parse(
		200,
		release_json(
			array(
				'assets' => array(
					array(
						'name'                 => 'notes.pdf',
						'browser_download_url' => 'https://example.invalid/x.pdf',
					),
				),
			)
		)
	)
);

fahrzeugsync_section( 'Drafts and pre-releases are skipped' );

fahrzeugsync_assert( 'draft', false, Fahrzeugsync_Updater::parse( 200, release_json( array( 'draft' => true ) ) ) );
fahrzeugsync_assert( 'prerelease', false, Fahrzeugsync_Updater::parse( 200, release_json( array( 'prerelease' => true ) ) ) );

fahrzeugsync_section( 'Unusable responses' );

fahrzeugsync_assert( 'HTTP 404', false, Fahrzeugsync_Updater::parse( 404, '{}' ) );
fahrzeugsync_assert( 'Rate Limit', false, Fahrzeugsync_Updater::parse( 403, '{"message":"API rate limit exceeded"}' ) );
fahrzeugsync_assert( 'network error', false, Fahrzeugsync_Updater::parse( 0, '' ) );
fahrzeugsync_assert( 'not JSON', false, Fahrzeugsync_Updater::parse( 200, '<html>' ) );
fahrzeugsync_assert( 'no tag_name', false, Fahrzeugsync_Updater::parse( 200, '{"assets":[]}' ) );
fahrzeugsync_assert(
	'tag without a version number',
	false,
	Fahrzeugsync_Updater::parse( 200, release_json( array( 'tag_name' => 'nightly' ) ) )
);

fahrzeugsync_section( 'Tag spellings' );

foreach ( array(
	'v2.1.0' => '2.1.0',
	'V2.1.0' => '2.1.0',
	'2.1.0'  => '2.1.0',
	'v3'     => '3',
) as $tag => $expected ) {
	$r = Fahrzeugsync_Updater::parse( 200, release_json( array( 'tag_name' => $tag ) ) );
	fahrzeugsync_assert( $tag, $expected, $r['version'] );
}

fahrzeugsync_section( 'Release notes become plain HTML' );

$html = Fahrzeugsync_Updater::changelog( "## Fixed\n- First item\n- Second item\n\nAn **important** note." );

fahrzeugsync_assert_contains( 'heading', '<h3>Fixed</h3>', $html );
fahrzeugsync_assert_contains( 'list', '<ul><li>First item</li><li>Second item</li></ul>', $html );
fahrzeugsync_assert_contains( 'paragraph', '<p>An <strong>important</strong> note.</p>', $html );

fahrzeugsync_assert_contains( 'empty notes', 'No notes', Fahrzeugsync_Updater::changelog( '' ) );
fahrzeugsync_assert_contains( 'whitespace only', 'No notes', Fahrzeugsync_Updater::changelog( "  \n " ) );

/**
 * @param string $version
 * @param string $installed
 */
function fahrzeugsync_seed_lookup( $version, $installed = '1.0.0' ) {
	set_transient(
		Fahrzeugsync_Updater::CACHE,
		array(
			'installed' => $installed,
			'checked'   => 1,
			'error'     => '',
			'release'   => array(
				'version'      => $version,
				'package'      => 'https://example.invalid/fahrzeugsync.zip',
				'date'         => '2026-07-31T12:22:05Z',
				'changelog'    => '',
				'requires'     => '5.8',
				'requires_php' => '7.0',
				'tested'       => '6.9',
			),
		),
		3600
	);
}

Fahrzeugsync_Updater::init();

$basename = 'fahrzeugsync/fahrzeugsync.php';

fahrzeugsync_section( 'What WordPress is handed' );

fahrzeugsync_seed_lookup( '2.1.0' );
$update = Fahrzeugsync_Updater::check( false, array(), $basename );

fahrzeugsync_assert( 'version', '2.1.0', $update['version'] );
fahrzeugsync_assert( 'new_version alongside it', '2.1.0', $update['new_version'] );
fahrzeugsync_assert( 'the WordPress version it needs', '5.8', $update['requires'] );
fahrzeugsync_assert( 'the PHP version it needs', '7.0', $update['requires_php'] );
fahrzeugsync_assert( 'slug', 'fahrzeugsync', $update['slug'] );
fahrzeugsync_assert( 'plugin file', $basename, $update['plugin'] );
fahrzeugsync_assert_contains( 'ZIP', 'fahrzeugsync.zip', $update['package'] );
fahrzeugsync_assert( 'a different plugin is left alone', false, Fahrzeugsync_Updater::check( false, array(), 'other/other.php' ) );
fahrzeugsync_assert(
	'the icon address changes with the icon, so no browser keeps an old one',
	FAHRZEUGSYNC_URL . 'assets/icon.svg?ver=' . substr( md5_file( FAHRZEUGSYNC_DIR . 'assets/icon.svg' ), 0, 8 ),
	$update['icons']['svg']
);

fahrzeugsync_section( 'A cached lookup cannot hide a new release' );

$GLOBALS['fahrzeugsync_http_code'] = 200;
$GLOBALS['fahrzeugsync_http_body'] = release_json( array( 'tag_name' => 'v2.0.0' ) );

fahrzeugsync_seed_lookup( '1.0.2' );
$GLOBALS['fahrzeugsync_http_calls'] = 0;
$update                             = Fahrzeugsync_Updater::check( false, array(), $basename );

fahrzeugsync_assert( 'a lookup of the hour is reused', 0, $GLOBALS['fahrzeugsync_http_calls'] );
fahrzeugsync_assert( 'and answers with what it holds', '1.0.2', $update['version'] );

$_GET['force-check']                = '1';
$GLOBALS['fahrzeugsync_http_calls'] = 0;
$update                             = Fahrzeugsync_Updater::check( false, array(), $basename );
unset( $_GET['force-check'] );

fahrzeugsync_assert( '"Check again" gets past it', 1, $GLOBALS['fahrzeugsync_http_calls'] );
fahrzeugsync_assert( 'and finds the release published since', '2.0.0', $update['version'] );

fahrzeugsync_seed_lookup( '1.0.2', '0.9.0' );
$GLOBALS['fahrzeugsync_http_calls'] = 0;
Fahrzeugsync_Updater::check( false, array(), $basename );

fahrzeugsync_assert( 'a lookup from before an update is discarded', 1, $GLOBALS['fahrzeugsync_http_calls'] );

set_transient( Fahrzeugsync_Updater::CACHE, 'error', 900 );
$GLOBALS['fahrzeugsync_http_calls'] = 0;
Fahrzeugsync_Updater::check( false, array(), $basename );

fahrzeugsync_assert( 'so is what the earlier version cached', 1, $GLOBALS['fahrzeugsync_http_calls'] );

fahrzeugsync_section( 'A check that found nothing says why' );

fahrzeugsync_assert_contains( 'rate limit', 'rate limit', Fahrzeugsync_Updater::reason( 403, '' ) );
fahrzeugsync_assert_contains( 'other status codes', 'HTTP 500', Fahrzeugsync_Updater::reason( 500, '' ) );
fahrzeugsync_assert_contains( 'unreachable', 'could not be reached', Fahrzeugsync_Updater::reason( 0, '', 'cURL error 6' ) );
fahrzeugsync_assert_contains(
	'pre-release',
	'pre-release',
	Fahrzeugsync_Updater::reason( 200, release_json( array( 'prerelease' => true ) ) )
);
fahrzeugsync_assert_contains(
	'no ZIP attached',
	'does not contain an installable ZIP',
	Fahrzeugsync_Updater::reason( 200, release_json( array( 'assets' => array() ) ) )
);

Fahrzeugsync_Updater::flush();
$GLOBALS['fahrzeugsync_http_code'] = 403;
$GLOBALS['fahrzeugsync_http_body'] = '{"message":"API rate limit exceeded"}';

fahrzeugsync_assert( 'no update is claimed', false, Fahrzeugsync_Updater::check( false, array(), $basename ) );

$state = Fahrzeugsync_Updater::state();

fahrzeugsync_assert_contains( 'the reason is kept for the admin', 'rate limit', $state['error'] );
fahrzeugsync_assert( 'and no version is claimed with it', '', $state['version'] );

Fahrzeugsync_Updater::flush();

fahrzeugsync_assert( 'flushing leaves nothing behind', '', Fahrzeugsync_Updater::state()['error'] );

fahrzeugsync_section( 'The update is written into the transient as well' );

fahrzeugsync_seed_lookup( '2.0.1' );

$transient = Fahrzeugsync_Updater::inject( (object) array( 'last_checked' => time() ) );

fahrzeugsync_assert( 'listed as an update', true, isset( $transient->response[ $basename ] ) );
fahrzeugsync_assert( 'with the new version', '2.0.1', $transient->response[ $basename ]->new_version );
fahrzeugsync_assert_contains( 'and the ZIP to install', '.zip', $transient->response[ $basename ]->package );
fahrzeugsync_assert( 'not also filed as current', false, isset( $transient->no_update[ $basename ] ) );

fahrzeugsync_section( 'Being up to date is reported as such' );

fahrzeugsync_seed_lookup( '1.0.0' );

$transient = Fahrzeugsync_Updater::inject( (object) array( 'last_checked' => time() ) );

fahrzeugsync_assert( 'no update offered', false, isset( $transient->response[ $basename ] ) );
fahrzeugsync_assert( 'filed as current instead', true, isset( $transient->no_update[ $basename ] ) );

fahrzeugsync_section( 'A stale entry from an earlier check is corrected' );

fahrzeugsync_seed_lookup( '2.0.1' );

$stale = (object) array(
	'last_checked' => time(),
	'no_update'    => array( $basename => (object) array( 'new_version' => '1.0.0' ) ),
);

$transient = Fahrzeugsync_Updater::inject( $stale );

fahrzeugsync_assert( 'moved over to the updates', '2.0.1', $transient->response[ $basename ]->new_version );
fahrzeugsync_assert( 'and no longer counted as current', false, isset( $transient->no_update[ $basename ] ) );

fahrzeugsync_section( 'Nothing is invented without a lookup' );

Fahrzeugsync_Updater::flush();
$GLOBALS['fahrzeugsync_http_calls'] = 0;

$untouched = (object) array( 'last_checked' => time() );
$transient = Fahrzeugsync_Updater::inject( $untouched );

fahrzeugsync_assert( 'no HTTP call on an ordinary page', 0, $GLOBALS['fahrzeugsync_http_calls'] );
fahrzeugsync_assert( 'and nothing added', false, isset( $transient->response[ $basename ] ) );

fahrzeugsync_assert( 'a transient that is not an object is passed through', false, Fahrzeugsync_Updater::inject( false ) );

fahrzeugsync_result();
