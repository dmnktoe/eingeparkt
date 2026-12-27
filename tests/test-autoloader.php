<?php

require_once __DIR__ . '/bootstrap.php';

define( 'FAHRZEUGSYNC_DIR', dirname( __DIR__ ) . '/' );

require_once __DIR__ . '/../includes/class-fahrzeugsync-autoloader.php';

/**
 * @param string $class
 * @return string
 */
function fahrzeugsync_autoload_target( $class ) {
	$file = 'class-' . str_replace( '_', '-', strtolower( $class ) ) . '.php';

	foreach ( Fahrzeugsync_Autoloader::dirs() as $dir ) {
		$path = FAHRZEUGSYNC_DIR . 'includes/' . $dir . $file;
		if ( is_readable( $path ) ) {
			return $path;
		}
	}

	return '';
}

fahrzeugsync_section( 'Every class file in the tree is reachable by its name' );

$files = array();

foreach ( Fahrzeugsync_Autoloader::dirs() as $fahrzeugsync_dir ) {
	$files = array_merge( $files, glob( FAHRZEUGSYNC_DIR . 'includes/' . $fahrzeugsync_dir . 'class-fahrzeugsync-*.php' ) );
}

fahrzeugsync_assert( 'the loader looks in every directory that holds classes', 3, count( Fahrzeugsync_Autoloader::dirs() ) );

fahrzeugsync_assert( 'there are class files to check', true, count( $files ) > 20 );

$unreachable = array();

foreach ( $files as $file ) {
	$source = (string) file_get_contents( $file );

	if ( ! preg_match( '/^class (FAHRZEUGSYNC_\w+)/m', $source, $m ) ) {
		continue;
	}

	if ( fahrzeugsync_autoload_target( $m[1] ) !== $file ) {
		$unreachable[] = $m[1] . ' (' . basename( $file ) . ')';
	}
}

fahrzeugsync_assert( 'every class is found under the name it declares', array(), $unreachable );

fahrzeugsync_section( 'And nothing else is' );

fahrzeugsync_assert( 'a class from another plugin is ignored', '', fahrzeugsync_autoload_target( 'WP_Query' ) );
fahrzeugsync_assert( 'a FAHRZEUGSYNC class that does not exist resolves to nothing', '', fahrzeugsync_autoload_target( 'Fahrzeugsync_Does_Not_Exist' ) );

fahrzeugsync_assert(
	'asking for a class that does not exist does not fatal',
	null,
	Fahrzeugsync_Autoloader::load( 'Fahrzeugsync_Does_Not_Exist' )
);
fahrzeugsync_assert(
	'and neither does asking for somebody else\'s',
	null,
	Fahrzeugsync_Autoloader::load( 'Some_Other_Plugin_Thing' )
);

fahrzeugsync_section( 'A file that acts when it loads is loaded on purpose' );

$header = (string) file_get_contents( FAHRZEUGSYNC_DIR . 'fahrzeugsync.php' );

foreach ( array( 'logos', 'stickers' ) as $eager ) {
	fahrzeugsync_assert_contains(
		sprintf( 'class-fahrzeugsync-%s.php is required outright', $eager ),
		'includes/class-fahrzeugsync-' . $eager . ".php'",
		$header
	);
}

foreach ( array( 'logos', 'stickers' ) as $eager ) {
	fahrzeugsync_assert_contains(
		sprintf( 'because class-fahrzeugsync-%s.php registers a shortcode when it loads', $eager ),
		'add_shortcode(',
		(string) file_get_contents( FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-' . $eager . '.php' )
	);
}

fahrzeugsync_section( 'The plugin header no longer keeps a list to forget' );

fahrzeugsync_assert(
	'only the files that cannot be autoloaded are required',
	3,
	preg_match_all( "/require_once FAHRZEUGSYNC_DIR \. 'includes\//", $header )
);

fahrzeugsync_assert_contains(
	'the WP-CLI file is required when WP-CLI runs',
	"require_once FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-cli.php'",
	(string) file_get_contents( FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-plugin.php' )
);

fahrzeugsync_assert_contains(
	'and the WP-CLI file is one of them, because it registers its command at file level',
	'WP_CLI::add_command(',
	(string) file_get_contents( FAHRZEUGSYNC_DIR . 'includes/class-fahrzeugsync-cli.php' )
);

fahrzeugsync_result();
