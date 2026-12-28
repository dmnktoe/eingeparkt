<?php

require_once __DIR__ . '/bootstrap.php';

if ( ! defined( 'WMDS_VERSION' ) ) {
	define( 'WMDS_VERSION', '1.0.0' );
}

if ( ! defined( 'WMDS_FILE' ) ) {
	define( 'WMDS_FILE', '/wp-content/plugins/eingeparkt/eingeparkt.php' );
}

if ( ! defined( 'WMDS_DIR' ) ) {
	define( 'WMDS_DIR', dirname( __DIR__ ) . '/' );
}

if ( ! defined( 'WMDS_URL' ) ) {
	define( 'WMDS_URL', 'https://example.invalid/wp-content/plugins/eingeparkt/' );
}

if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://example.invalid' . $path;
	}
}

if ( ! function_exists( 'untrailingslashit' ) ) {
	function untrailingslashit( $value ) {
		return rtrim( (string) $value, '/' );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $value ) {
		return trim( strip_tags( (string) $value ) );
	}
}

$GLOBALS['wmds_test_options'] = array();

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $key, $default = false ) {
		return isset( $GLOBALS['wmds_test_options'][ $key ] ) ? $GLOBALS['wmds_test_options'][ $key ] : $default;
	}

	function update_option( $key, $value, $autoload = null ) {
		$GLOBALS['wmds_test_options'][ $key ] = $value;

		return true;
	}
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
		return ! empty( $GLOBALS['wmds_test_cron'] );
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $key ) {
		unset( $GLOBALS['wmds_test_transients'][ $key ] );

		return true;
	}
}

if ( ! class_exists( 'WMDS_Status' ) ) {
	class WMDS_Status {
		public static function settings_url( $tab = '' ) {
			return 'https://example.invalid/wp-admin/?tab=' . $tab;
		}
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return $url;
	}
}

$GLOBALS['wmds_http_calls'] = 0;
$GLOBALS['wmds_http_body']  = '';
$GLOBALS['wmds_http_code']  = 200;

if ( ! function_exists( 'wp_remote_get' ) ) {
	function wp_remote_get( $url, $args = array() ) {
		++$GLOBALS['wmds_http_calls'];
		$GLOBALS['wmds_http_last'] = compact( 'url', 'args' );

		return array(
			'code' => $GLOBALS['wmds_http_code'],
			'body' => $GLOBALS['wmds_http_body'],
		);
	}

	function wp_remote_retrieve_response_code( $response ) {
		return isset( $response['code'] ) ? $response['code'] : 0;
	}

	function wp_remote_retrieve_body( $response ) {
		return isset( $response['body'] ) ? $response['body'] : '';
	}
}

require_once __DIR__ . '/../includes/class-wmds-license.php';
require_once __DIR__ . '/../includes/class-wmds-updater.php';

/**
 * @param array      $overrides
 * @param array|null $license
 * @return string
 */
function release_json( array $overrides = array(), $license = array( 'status' => 'active' ) ) {
	$data = array_merge(
		array(
			'tag_name'     => 'v2.1.0',
			'draft'        => false,
			'prerelease'   => false,
			'published_at' => '2026-08-01T10:00:00Z',
			'body'         => "## New\n- Something\n\nRequires PHP: 7.2\nTested up to: 6.9\n",
			'assets'       => array(
				array(
					'name'                 => 'eingeparkt.zip',
					'browser_download_url' => 'https://github.com/x/y/releases/download/v2.1.0/eingeparkt.zip',
				),
			),
		),
		$overrides
	);

	return json_encode(
		array(
			'license' => $license,
			'release' => $data,
		)
	);
}

wmds_section( 'A valid release is evaluated' );

$release = WMDS_Updater::parse( 200, release_json() );

wmds_assert( 'recognised', true, is_array( $release ) );
wmds_assert( 'version without the v', '2.1.0', $release['version'] );
wmds_assert_contains( 'package is the asset', 'eingeparkt.zip', $release['package'] );
wmds_assert( 'date', '2026-08-01T10:00:00Z', $release['date'] );
wmds_assert( 'Requires PHP read from the notes', '7.2', $release['requires_php'] );
wmds_assert( 'Tested up to read from the notes', '6.9', $release['tested'] );
wmds_assert( 'Requires at least falls back to the default', '5.8', $release['requires'] );

wmds_section( 'No attached ZIP means no update' );

wmds_assert( 'no assets', false, WMDS_Updater::parse( 200, release_json( array( 'assets' => array() ) ) ) );
wmds_assert(
	'an asset that is not the plugin',
	false,
	WMDS_Updater::parse(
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

wmds_section( 'Drafts and pre-releases are skipped' );

wmds_assert( 'draft', false, WMDS_Updater::parse( 200, release_json( array( 'draft' => true ) ) ) );
wmds_assert( 'prerelease', false, WMDS_Updater::parse( 200, release_json( array( 'prerelease' => true ) ) ) );

wmds_section( 'Unusable responses' );

wmds_assert( 'HTTP 404', false, WMDS_Updater::parse( 404, '{}' ) );
wmds_assert( 'Rate Limit', false, WMDS_Updater::parse( 403, '{"message":"API rate limit exceeded"}' ) );
wmds_assert( 'network error', false, WMDS_Updater::parse( 0, '' ) );
wmds_assert( 'not JSON', false, WMDS_Updater::parse( 200, '<html>' ) );
wmds_assert( 'no tag_name', false, WMDS_Updater::parse( 200, '{"release":{"assets":[]}}' ) );
wmds_assert(
	'tag without a version number',
	false,
	WMDS_Updater::parse( 200, release_json( array( 'tag_name' => 'nightly' ) ) )
);

wmds_section( 'Tag spellings' );

foreach ( array(
	'v2.1.0' => '2.1.0',
	'V2.1.0' => '2.1.0',
	'2.1.0'  => '2.1.0',
	'v3'     => '3',
) as $tag => $expected ) {
	$r = WMDS_Updater::parse( 200, release_json( array( 'tag_name' => $tag ) ) );
	wmds_assert( $tag, $expected, $r['version'] );
}

wmds_section( 'Release notes become plain HTML' );

$html = WMDS_Updater::changelog( "## Fixed\n- First item\n- Second item\n\nAn **important** note." );

wmds_assert_contains( 'heading', '<h3>Fixed</h3>', $html );
wmds_assert_contains( 'list', '<ul><li>First item</li><li>Second item</li></ul>', $html );
wmds_assert_contains( 'paragraph', '<p>An <strong>important</strong> note.</p>', $html );

wmds_assert_contains( 'empty notes', 'No notes', WMDS_Updater::changelog( '' ) );
wmds_assert_contains( 'whitespace only', 'No notes', WMDS_Updater::changelog( "  \n " ) );

/**
 * @param string $version
 * @param string $installed
 */
function wmds_seed_lookup( $version, $installed = '1.0.0' ) {
	set_transient(
		WMDS_Updater::CACHE,
		array(
			'installed' => $installed,
			'checked'   => 1,
			'error'     => '',
			'release'   => array(
				'version'      => $version,
				'package'      => 'https://example.invalid/eingeparkt.zip',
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

WMDS_Updater::init();

$basename = 'eingeparkt/eingeparkt.php';

wmds_section( 'What WordPress is handed' );

wmds_seed_lookup( '2.1.0' );
$update = WMDS_Updater::check( false, array(), $basename );

wmds_assert( 'version', '2.1.0', $update['version'] );
wmds_assert( 'new_version alongside it', '2.1.0', $update['new_version'] );
wmds_assert( 'the WordPress version it needs', '5.8', $update['requires'] );
wmds_assert( 'the PHP version it needs', '7.0', $update['requires_php'] );
wmds_assert( 'slug', 'eingeparkt', $update['slug'] );
wmds_assert( 'plugin file', $basename, $update['plugin'] );
wmds_assert_contains( 'ZIP', 'eingeparkt.zip', $update['package'] );
wmds_assert( 'a different plugin is left alone', false, WMDS_Updater::check( false, array(), 'other/other.php' ) );
wmds_assert(
	'the icon address changes with the icon, so no browser keeps an old one',
	WMDS_URL . 'assets/icon.svg?ver=' . substr( md5_file( WMDS_DIR . 'assets/icon.svg' ), 0, 8 ),
	$update['icons']['svg']
);

wmds_section( 'A cached lookup cannot hide a new release' );

$GLOBALS['wmds_http_code'] = 200;
$GLOBALS['wmds_http_body'] = release_json( array( 'tag_name' => 'v2.0.0' ) );

wmds_seed_lookup( '1.0.2' );
$GLOBALS['wmds_http_calls'] = 0;
$update                     = WMDS_Updater::check( false, array(), $basename );

wmds_assert( 'a lookup of the hour is reused', 0, $GLOBALS['wmds_http_calls'] );
wmds_assert( 'and answers with what it holds', '1.0.2', $update['version'] );

$_GET['force-check']        = '1';
$GLOBALS['wmds_http_calls'] = 0;
$update                     = WMDS_Updater::check( false, array(), $basename );
unset( $_GET['force-check'] );

wmds_assert( '"Check again" gets past it', 1, $GLOBALS['wmds_http_calls'] );
wmds_assert( 'and finds the release published since', '2.0.0', $update['version'] );

wmds_seed_lookup( '1.0.2', '0.9.0' );
$GLOBALS['wmds_http_calls'] = 0;
WMDS_Updater::check( false, array(), $basename );

wmds_assert( 'a lookup from before an update is discarded', 1, $GLOBALS['wmds_http_calls'] );

set_transient( WMDS_Updater::CACHE, 'error', 900 );
$GLOBALS['wmds_http_calls'] = 0;
WMDS_Updater::check( false, array(), $basename );

wmds_assert( 'so is what the earlier version cached', 1, $GLOBALS['wmds_http_calls'] );

wmds_section( 'A check that found nothing says why' );

wmds_assert_contains( 'refused', 'rejected the request', WMDS_Updater::reason( 429, '' ) );
wmds_assert_contains( 'other status codes', 'HTTP 500', WMDS_Updater::reason( 500, '' ) );
wmds_assert_contains( 'unreachable', 'could not be reached', WMDS_Updater::reason( 0, '', 'cURL error 6' ) );
wmds_assert_contains(
	'pre-release',
	'pre-release',
	WMDS_Updater::reason( 200, release_json( array( 'prerelease' => true ) ) )
);
wmds_assert_contains(
	'no ZIP attached',
	'does not contain an installable ZIP',
	WMDS_Updater::reason( 200, release_json( array( 'assets' => array() ) ) )
);

WMDS_Updater::flush();
$GLOBALS['wmds_http_code'] = 403;
$GLOBALS['wmds_http_body'] = '{"message":"API rate limit exceeded"}';

wmds_assert( 'no update is claimed', false, WMDS_Updater::check( false, array(), $basename ) );

$state = WMDS_Updater::state();

wmds_assert_contains( 'the reason is kept for the admin', 'rejected the request', $state['error'] );
wmds_assert( 'and no version is claimed with it', '', $state['version'] );

WMDS_Updater::flush();

wmds_assert( 'flushing leaves nothing behind', '', WMDS_Updater::state()['error'] );

wmds_section( 'The update is written into the transient as well' );

wmds_seed_lookup( '2.0.1' );

$transient = WMDS_Updater::inject( (object) array( 'last_checked' => time() ) );

wmds_assert( 'listed as an update', true, isset( $transient->response[ $basename ] ) );
wmds_assert( 'with the new version', '2.0.1', $transient->response[ $basename ]->new_version );
wmds_assert_contains( 'and the ZIP to install', '.zip', $transient->response[ $basename ]->package );
wmds_assert( 'not also filed as current', false, isset( $transient->no_update[ $basename ] ) );

wmds_section( 'Without a licence a new version is announced, not installed' );

foreach ( array(
	'no key'       => null,
	'an ended one' => array( 'status' => 'expired' ),
) as $label => $license ) {
	WMDS_Updater::flush();
	$GLOBALS['wmds_http_code'] = 200;
	$GLOBALS['wmds_http_body'] = release_json( array( 'assets' => array() ), $license );
	$update                    = WMDS_Updater::check( false, array(), $basename );

	wmds_assert( $label . ': the version is known', '2.1.0', $update['version'] );
	wmds_assert( $label . ': there is no package', '', $update['package'] );
	wmds_assert( $label . ': WordPress does not try on its own', true, $update['disable_autoupdate'] );
	wmds_assert( $label . ': and it is not an error', '', WMDS_Updater::state()['error'] );
}

ob_start();
WMDS_Updater::license_hint();
wmds_assert_contains( 'the plugin list says where the key goes', 'tab=license', (string) ob_get_clean() );

wmds_section( 'The check carries the key and keeps the licence current' );

update_option(
	WMDS_License::OPTION,
	array(
		'key'    => 'EP-TEST',
		'status' => 'active',
	)
);
WMDS_Updater::flush();
$GLOBALS['wmds_http_body'] = release_json(
	array(),
	array(
		'status' => 'active',
		'plan'   => 'Dealer',
		'sites'  => 1,
		'used'   => 1,
	)
);
$update                    = WMDS_Updater::check( false, array(), $basename );

wmds_assert( 'the key travels in a header', 'Bearer EP-TEST', $GLOBALS['wmds_http_last']['args']['headers']['Authorization'] );
wmds_assert( 'not in the address', false, strpos( $GLOBALS['wmds_http_last']['url'], 'EP-TEST' ) );
wmds_assert_contains( 'the ZIP is there', '.zip', $update['package'] );
wmds_assert( 'updates may run on their own', false, $update['disable_autoupdate'] );
wmds_assert( 'the plan is taken over', 'Dealer', WMDS_License::state()['plan'] );

ob_start();
WMDS_Updater::license_hint();
wmds_assert( 'and the hint is gone', '', (string) ob_get_clean() );

wmds_section( 'Being up to date is reported as such' );

wmds_seed_lookup( '1.0.0' );

$transient = WMDS_Updater::inject( (object) array( 'last_checked' => time() ) );

wmds_assert( 'no update offered', false, isset( $transient->response[ $basename ] ) );
wmds_assert( 'filed as current instead', true, isset( $transient->no_update[ $basename ] ) );

wmds_section( 'A stale entry from an earlier check is corrected' );

wmds_seed_lookup( '2.0.1' );

$stale = (object) array(
	'last_checked' => time(),
	'no_update'    => array( $basename => (object) array( 'new_version' => '1.0.0' ) ),
);

$transient = WMDS_Updater::inject( $stale );

wmds_assert( 'moved over to the updates', '2.0.1', $transient->response[ $basename ]->new_version );
wmds_assert( 'and no longer counted as current', false, isset( $transient->no_update[ $basename ] ) );

wmds_section( 'Nothing is invented without a lookup' );

WMDS_Updater::flush();
$GLOBALS['wmds_http_calls'] = 0;

$untouched = (object) array( 'last_checked' => time() );
$transient = WMDS_Updater::inject( $untouched );

wmds_assert( 'no HTTP call on an ordinary page', 0, $GLOBALS['wmds_http_calls'] );
wmds_assert( 'and nothing added', false, isset( $transient->response[ $basename ] ) );

wmds_assert( 'a transient that is not an object is passed through', false, WMDS_Updater::inject( false ) );

wmds_result();
