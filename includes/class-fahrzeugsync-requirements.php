<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fahrzeugsync_Requirements {
	const OK   = 'ok';
	const WARN = 'warn';
	const FAIL = 'fail';

	const MIN_PHP = '7.0';
	const MIN_WP  = '5.8';

	const SUPPORTED_PHP    = '8.2';
	const WANTED_EXECUTION = 120;
	const WANTED_MEMORY    = 134217728;

	/** @return array<int,array{key:string,group:string,label:string,value:string,status:string,hint:string}> */
	public static function all() {
		return array_merge(
			self::platform(),
			self::extensions(),
			self::limits(),
			self::wordpress(),
			Fahrzeugsync_Smtp::checks()
		);
	}

	/** @return array{fail:int,warn:int,ok:int} */
	public static function tally() {
		$tally = array(
			'fail' => 0,
			'warn' => 0,
			'ok'   => 0,
		);

		foreach ( self::all() as $check ) {
			++$tally[ $check['status'] ];
		}

		return $tally;
	}

	/** @return array */
	private static function platform() {
		$checks = array();

		$php       = PHP_VERSION;
		$too_old   = version_compare( $php, self::MIN_PHP, '<' );
		$unpatched = version_compare( $php, self::SUPPORTED_PHP, '<' );

		$checks[] = self::check(
			'php',
			__( 'Platform', 'fahrzeugsync' ),
			__( 'PHP version', 'fahrzeugsync' ),
			$php,
			$too_old ? self::FAIL : ( $unpatched ? self::WARN : self::OK ),
			$too_old
				? sprintf(
					/* translators: %s: minimum PHP version. */
					__( 'The plugin needs at least PHP %s.', 'fahrzeugsync' ),
					self::MIN_PHP
				)
				: ( $unpatched
					? sprintf(
						/* translators: %s: oldest PHP version still receiving security fixes. */
						__( 'This PHP version no longer receives security updates. Please ask your host for PHP %s or later.', 'fahrzeugsync' ),
						self::SUPPORTED_PHP
					)
					: '' )
		);

		$wp     = self::wp_version();
		$wp_old = version_compare( $wp, self::MIN_WP, '<' );

		$checks[] = self::check(
			'wp',
			__( 'Platform', 'fahrzeugsync' ),
			__( 'WordPress version', 'fahrzeugsync' ),
			$wp,
			$wp_old ? self::FAIL : self::OK,
			$wp_old
				? sprintf(
					/* translators: %s: minimum WordPress version. */
					__( 'The plugin needs at least WordPress %s.', 'fahrzeugsync' ),
					self::MIN_WP
				)
				: ''
		);

		return $checks;
	}

	/** @return array */
	private static function extensions() {
		$extensions = array(
			'json'     => array( self::FAIL, __( 'Required to process the API responses.', 'fahrzeugsync' ) ),
			'openssl'  => array( self::FAIL, __( 'Needed for the HTTPS calls to mobile.de.', 'fahrzeugsync' ) ),
			'curl'     => array( self::WARN, __( 'Without this extension, WordPress uses PHP streams, which is slower.', 'fahrzeugsync' ) ),
			'mbstring' => array( self::WARN, __( 'Without this extension, umlauts in descriptions may be corrupted when text is shortened.', 'fahrzeugsync' ) ),
		);

		$checks = array();

		foreach ( $extensions as $name => $rule ) {
			list( $level, $hint ) = $rule;

			$loaded   = extension_loaded( $name );
			$checks[] = self::check(
				'ext-' . $name,
				__( 'PHP extensions', 'fahrzeugsync' ),
				$name,
				$loaded ? __( 'available', 'fahrzeugsync' ) : __( 'missing', 'fahrzeugsync' ),
				$loaded ? self::OK : $level,
				$loaded ? '' : $hint
			);
		}

		$editor = extension_loaded( 'imagick' ) || extension_loaded( 'gd' );

		$checks[] = self::check(
			'image-editor',
			__( 'PHP extensions', 'fahrzeugsync' ),
			__( 'Image processing', 'fahrzeugsync' ),
			$editor
				? ( extension_loaded( 'imagick' ) ? 'Imagick' : 'GD' )
				: __( 'missing', 'fahrzeugsync' ),
			$editor ? self::OK : self::FAIL,
			$editor ? '' : __( 'Without GD or Imagick, WordPress cannot make the thumbnail sizes for vehicle images.', 'fahrzeugsync' )
		);

		return $checks;
	}

	/** @return array */
	private static function limits() {
		$checks = array();

		$execution = (int) ini_get( 'max_execution_time' );
		$liftable  = self::can_lift_execution_limit();

		if ( 0 === $execution ) {
			$status = self::OK;
			$value  = __( 'no limit', 'fahrzeugsync' );
			$hint   = '';
		} elseif ( $execution >= self::WANTED_EXECUTION || $liftable ) {
			$status = self::OK;
			$value  = $execution . ' s';
			$hint   = $liftable && $execution < self::WANTED_EXECUTION
				? __( 'Low, but the plugin can increase it for the duration of a run.', 'fahrzeugsync' )
				: '';
		} else {
			$status = self::WARN;
			$value  = $execution . ' s';
			$hint   = sprintf(
				/* translators: %d: seconds of execution time worth having. */
				__( 'set_time_limit() is disabled on this server. A run is therefore interrupted after a few vehicles and continued in the next one. With %d seconds, a complete batch can be processed in one run.', 'fahrzeugsync' ),
				self::WANTED_EXECUTION
			);
		}

		$checks[] = self::check(
			'execution-time',
			__( 'Limits', 'fahrzeugsync' ),
			__( 'Execution time', 'fahrzeugsync' ),
			$value,
			$status,
			$hint
		);

		$memory = self::bytes( ini_get( 'memory_limit' ) );
		$enough = ( $memory <= 0 || $memory >= self::WANTED_MEMORY );

		$checks[] = self::check(
			'memory',
			__( 'Limits', 'fahrzeugsync' ),
			__( 'Memory limit', 'fahrzeugsync' ),
			$memory > 0 ? size_format( $memory ) : __( 'no limit', 'fahrzeugsync' ),
			$enough ? self::OK : self::WARN,
			$enough ? '' : sprintf(
				/* translators: %s: recommended memory limit. */
				__( 'Below %s, there may not be enough memory to resize large vehicle photos.', 'fahrzeugsync' ),
				size_format( self::WANTED_MEMORY )
			)
		);

		return $checks;
	}

	/** @return array */
	private static function wordpress() {
		$checks = array();

		$uploads  = wp_upload_dir();
		$writable = empty( $uploads['error'] ) && wp_is_writable( $uploads['basedir'] );

		$checks[] = self::check(
			'uploads',
			__( 'WordPress', 'fahrzeugsync' ),
			__( 'Uploads folder', 'fahrzeugsync' ),
			$writable ? __( 'writable', 'fahrzeugsync' ) : __( 'not writable', 'fahrzeugsync' ),
			$writable ? self::OK : self::FAIL,
			$writable ? '' : __( 'Vehicle images are stored in the media library, which requires write access.', 'fahrzeugsync' )
		);

		$permalinks = (string) get_option( 'permalink_structure', '' );
		$pretty     = ( '' !== $permalinks );

		$checks[] = self::check(
			'permalinks',
			__( 'WordPress', 'fahrzeugsync' ),
			__( 'Permalinks', 'fahrzeugsync' ),
			$pretty ? __( 'pretty', 'fahrzeugsync' ) : __( 'plain', 'fahrzeugsync' ),
			$pretty ? self::OK : self::WARN,
			$pretty ? '' : __( 'Vehicle pages work without it, but their addresses remain numeric.', 'fahrzeugsync' )
		);

		$rewrite = self::rewrite();

		$checks[] = self::check(
			'rewrite',
			__( 'WordPress', 'fahrzeugsync' ),
			__( 'URL rewriting', 'fahrzeugsync' ),
			$rewrite['value'],
			$rewrite['status'],
			$rewrite['hint']
		);

		$cron_off = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;

		$checks[] = self::check(
			'cron',
			__( 'WordPress', 'fahrzeugsync' ),
			__( 'WP-Cron', 'fahrzeugsync' ),
			$cron_off ? __( 'disabled', 'fahrzeugsync' ) : __( 'enabled', 'fahrzeugsync' ),
			self::OK,
			$cron_off
				? __( 'The recommended setting, as long as a system cron calls wp-cron.php regularly.', 'fahrzeugsync' )
				: __( 'Runs are triggered by page views and are delayed on sites with little traffic.', 'fahrzeugsync' )
		);

		$checks[] = self::outbound();

		return $checks;
	}

	/** @return array{value:string,status:string,hint:string} */
	private static function rewrite() {
		if ( ! empty( $GLOBALS['is_nginx'] ) ) {
			return array(
				'value'  => 'nginx',
				'status' => self::OK,
				'hint'   => __( 'URL rewriting is handled by the server configuration.', 'fahrzeugsync' ),
			);
		}

		if ( ! function_exists( 'apache_get_modules' ) ) {
			return array(
				'value'  => __( 'not detectable', 'fahrzeugsync' ),
				'status' => self::OK,
				'hint'   => __( 'The server does not report its modules. If vehicle pages open, URL rewriting works.', 'fahrzeugsync' ),
			);
		}

		$loaded = in_array( 'mod_rewrite', apache_get_modules(), true );

		return array(
			'value'  => $loaded ? __( 'mod_rewrite active', 'fahrzeugsync' ) : __( 'mod_rewrite missing', 'fahrzeugsync' ),
			'status' => $loaded ? self::OK : self::WARN,
			'hint'   => $loaded ? '' : __( 'Without this module, pretty permalinks for vehicle pages do not work.', 'fahrzeugsync' ),
		);
	}

	/** @return array */
	private static function outbound() {
		$hosts   = array( 'services.mobile.de', 'api.github.com' );
		$blocked = array();

		foreach ( $hosts as $host ) {
			if ( self::host_blocked( $host ) ) {
				$blocked[] = $host;
			}
		}

		return self::check(
			'outbound',
			__( 'WordPress', 'fahrzeugsync' ),
			__( 'Outbound requests', 'fahrzeugsync' ),
			$blocked ? __( 'blocked', 'fahrzeugsync' ) : __( 'allowed', 'fahrzeugsync' ),
			$blocked ? self::FAIL : self::OK,
			$blocked
				? sprintf(
					/* translators: %s: comma-separated list of host names. */
					__( 'WP_HTTP_BLOCK_EXTERNAL is set and these hosts are not in WP_ACCESSIBLE_HOSTS: %s', 'fahrzeugsync' ),
					implode( ', ', $blocked )
				)
				: ''
		);
	}

	/**
	 * @param string $host
	 * @return bool
	 */
	private static function host_blocked( $host ) {
		if ( ! defined( 'WP_HTTP_BLOCK_EXTERNAL' ) || ! WP_HTTP_BLOCK_EXTERNAL ) {
			return false;
		}

		if ( ! defined( 'WP_ACCESSIBLE_HOSTS' ) ) {
			return true;
		}

		foreach ( array_map( 'trim', explode( ',', WP_ACCESSIBLE_HOSTS ) ) as $allowed ) {
			if ( '' === $allowed ) {
				continue;
			}
			if ( $allowed === $host ) {
				return false;
			}
			if ( 0 === strpos( $allowed, '*.' ) && self::ends_with( $host, substr( $allowed, 1 ) ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @param string $haystack
	 * @param string $needle
	 * @return bool
	 */
	private static function ends_with( $haystack, $needle ) {
		$length = strlen( $needle );

		return 0 === $length || substr( $haystack, -$length ) === $needle;
	}

	/** @return bool */
	private static function can_lift_execution_limit() {
		$disabled = array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) );

		return function_exists( 'set_time_limit' ) && ! in_array( 'set_time_limit', $disabled, true );
	}

	/**
	 * @param string $value
	 * @return int
	 */
	public static function bytes( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return 0;
		}
		if ( '-1' === $value ) {
			return -1;
		}

		$unit   = strtolower( substr( $value, -1 ) );
		$number = (int) $value;

		if ( 'g' === $unit ) {
			return $number * 1024 * 1024 * 1024;
		}
		if ( 'm' === $unit ) {
			return $number * 1024 * 1024;
		}
		if ( 'k' === $unit ) {
			return $number * 1024;
		}

		return $number;
	}

	/** @return string */
	private static function wp_version() {
		return isset( $GLOBALS['wp_version'] ) ? (string) $GLOBALS['wp_version'] : '';
	}

	/**
	 * @param string $key
	 * @param string $group
	 * @param string $label
	 * @param string $value
	 * @param string $status
	 * @param string $hint
	 * @return array
	 */
	private static function check( $key, $group, $label, $value, $status, $hint = '' ) {
		return array(
			'key'    => $key,
			'group'  => $group,
			'label'  => $label,
			'value'  => (string) $value,
			'status' => $status,
			'hint'   => (string) $hint,
		);
	}
}
