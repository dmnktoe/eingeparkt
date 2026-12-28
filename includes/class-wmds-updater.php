<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Updater {
	const REPO  = 'dmnktoe/eingeparkt';
	const HOST  = 'github.com';
	const CACHE = 'wmds_release';

	const TTL_OK    = 3600;
	const TTL_ERROR = 900;

	/** @var string */
	private static $basename = '';

	/** @var string */
	private static $slug = '';

	public static function init() {
		self::$basename = plugin_basename( WMDS_FILE );
		self::$slug     = dirname( self::$basename );

		add_filter( 'update_plugins_' . self::HOST, array( __CLASS__, 'check' ), 10, 3 );
		add_filter( 'site_transient_update_plugins', array( __CLASS__, 'inject' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'details' ), 10, 3 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'after_update' ), 10, 2 );
		add_action( 'in_plugin_update_message-' . self::$basename, array( __CLASS__, 'license_hint' ) );
		add_action( 'after_plugin_row_' . self::$basename, array( __CLASS__, 'row_notice' ) );
	}

	/**
	 * @param array|false $update
	 * @param array       $plugin_data
	 * @param string      $plugin_file
	 * @return array|false
	 */
	public static function check( $update, $plugin_data, $plugin_file ) {
		if ( $plugin_file !== self::$basename ) {
			return $update;
		}

		$release = self::release();
		if ( ! $release ) {
			return $update;
		}

		return self::item( $release );
	}

	/**
	 * @param array $release
	 * @return array
	 */
	private static function item( array $release ) {
		return array(
			'id'                 => self::HOST . '/' . self::REPO,
			'slug'               => self::$slug,
			'plugin'             => self::$basename,
			'version'            => $release['version'],
			'new_version'        => $release['version'],
			'url'                => 'https://' . self::HOST . '/' . self::REPO,
			'package'            => $release['package'],
			'tested'             => $release['tested'],
			'requires'           => $release['requires'],
			'requires_php'       => $release['requires_php'],
			'icons'              => self::icons(),

			'disable_autoupdate' => '' === $release['package'],
		);
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	public static function inject( $value ) {
		if ( ! is_object( $value ) || '' === self::$basename ) {
			return $value;
		}

		$cached  = get_transient( self::CACHE );
		$release = self::usable( $cached )
			? ( is_array( $cached['release'] ) ? $cached['release'] : false )
			: ( self::checking() ? self::release() : false );

		if ( ! $release ) {
			return $value;
		}

		if ( ! isset( $value->response ) || ! is_array( $value->response ) ) {
			$value->response = array();
		}
		if ( ! isset( $value->no_update ) || ! is_array( $value->no_update ) ) {
			$value->no_update = array();
		}

		$item = (object) self::item( $release );

		if ( version_compare( $release['version'], WMDS_VERSION, '>' ) ) {
			$value->response[ self::$basename ] = $item;
			unset( $value->no_update[ self::$basename ] );
		} else {
			$value->no_update[ self::$basename ] = $item;
			unset( $value->response[ self::$basename ] );
		}

		return $value;
	}

	/** @return bool */
	private static function checking() {
		if ( self::forced() || wp_doing_cron() ) {
			return true;
		}

		$pagenow = isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';

		return in_array( $pagenow, array( 'update-core.php', 'plugins.php', 'update.php' ), true );
	}

	/** @return array<string,string> */
	private static function icons() {
		$file = WMDS_DIR . 'assets/icon.svg';
		$url  = WMDS_URL . 'assets/icon.svg';

		if ( is_readable( $file ) ) {
			$url .= '?ver=' . substr( (string) md5_file( $file ), 0, 8 );
		}

		return array(
			'svg'     => $url,
			'default' => $url,
		);
	}

	/**
	 * @param false|object|array $result
	 * @param string             $action
	 * @param object             $args
	 * @return false|object|array
	 */
	public static function details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || $args->slug !== self::$slug ) {
			return $result;
		}

		$release = self::release();
		if ( ! $release ) {
			return $result;
		}

		return (object) array(
			'name'          => 'eingeparkt',
			'slug'          => self::$slug,
			'version'       => $release['version'],
			'author'        => '<a href="https://yl33ly.dev">yl33ly</a>',
			'homepage'      => 'https://' . self::HOST . '/' . self::REPO,
			'requires'      => $release['requires'],
			'requires_php'  => $release['requires_php'],
			'tested'        => $release['tested'],
			'last_updated'  => $release['date'],
			'download_link' => $release['package'],
			'icons'         => self::icons(),
			'sections'      => array(
				'description' => wpautop( esc_html__( 'Synchronises a dealer\'s vehicle inventory from the mobile.de Search API into a "fahrzeuge" custom post type. Brings its own filters, templates, blocks and shortcodes, and works with existing theme templates.', 'eingeparkt' ) ),
				'changelog'   => $release['changelog'],
			),
		);
	}

	/**
	 * @param WP_Upgrader $upgrader
	 * @param array       $extra
	 */
	public static function after_update( $upgrader, $extra ) {
		if ( empty( $extra['action'] ) || 'update' !== $extra['action'] ) {
			return;
		}
		if ( empty( $extra['type'] ) || 'plugin' !== $extra['type'] ) {
			return;
		}
		if ( empty( $extra['plugins'] ) || ! in_array( self::$basename, (array) $extra['plugins'], true ) ) {
			return;
		}

		self::flush();
		if ( class_exists( 'WMDS_Refdata' ) ) {
			WMDS_Refdata::flush();
		}
	}

	public static function flush() {
		delete_transient( self::CACHE );

		self::$asked = false;
	}

	/** @return array{version:string,error:string,checked:int} */
	public static function state() {
		$cached = get_transient( self::CACHE );

		if ( ! is_array( $cached ) || ! array_key_exists( 'release', $cached ) ) {
			return array(
				'version' => '',
				'error'   => '',
				'checked' => 0,
			);
		}

		return array(
			'version' => isset( $cached['release']['version'] ) ? (string) $cached['release']['version'] : '',
			'error'   => isset( $cached['error'] ) ? (string) $cached['error'] : '',
			'checked' => isset( $cached['checked'] ) ? (int) $cached['checked'] : 0,
		);
	}

	/** @return bool */
	public static function forced() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads a flag out of a WordPress-built URL; nothing here changes state.
		$forced = is_admin() && isset( $_GET['force-check'] );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$forced = true;
		}

		return (bool) apply_filters( 'wmds_force_update_check', $forced );
	}

	/**
	 * @param mixed $cached
	 * @return bool
	 */
	private static function usable( $cached ) {
		if ( ! is_array( $cached ) || ! array_key_exists( 'release', $cached ) ) {
			return false;
		}

		if ( ! isset( $cached['installed'] ) || WMDS_VERSION !== $cached['installed'] ) {
			return false;
		}

		return ! self::forced();
	}

	/** @var bool */
	private static $asked = false;

	/** @return array|false */
	private static function release() {
		$cached = get_transient( self::CACHE );

		if ( self::usable( $cached ) || ( self::$asked && is_array( $cached ) && array_key_exists( 'release', $cached ) && isset( $cached['installed'] ) && WMDS_VERSION === $cached['installed'] ) ) {
			return is_array( $cached['release'] ) ? $cached['release'] : false;
		}

		self::$asked = true;

		$response = wp_remote_get(
			add_query_arg(
				array(
					'product' => WMDS_License::PRODUCT,
					'site'    => rawurlencode( home_url( '/' ) ),
					'version' => WMDS_VERSION,
				),
				WMDS_License::server() . '/v1/update'
			),
			array(
				'timeout' => 15,
				'headers' => WMDS_License::headers(),
			)
		);

		$failed = is_wp_error( $response );
		$code   = $failed ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$body   = $failed ? '' : (string) wp_remote_retrieve_body( $response );

		$parsed = self::parse( $code, $body );
		$answer = json_decode( $body, true );

		if ( 200 === $code && isset( $answer['license'] ) ) {
			WMDS_License::refresh( $answer['license'] );
		}

		set_transient(
			self::CACHE,
			array(
				'installed' => WMDS_VERSION,
				'checked'   => time(),
				'release'   => $parsed,
				'error'     => $parsed ? '' : self::reason( $code, $body, $failed ? $response->get_error_message() : '' ),
			),
			$parsed ? self::TTL_OK : self::TTL_ERROR
		);

		return $parsed;
	}

	/**
	 * @param int    $code
	 * @param string $body
	 * @param string $transport
	 * @return string
	 */
	public static function reason( $code, $body, $transport = '' ) {
		if ( '' !== $transport ) {
			/* translators: %s: error message of the failed HTTP request. */
			return sprintf( __( 'The update server could not be reached: %s', 'eingeparkt' ), $transport );
		}

		if ( 403 === (int) $code || 429 === (int) $code ) {
			return __( 'The update server rejected the request. Please try again later.', 'eingeparkt' );
		}

		if ( 200 !== (int) $code ) {
			/* translators: %d: HTTP status code the update server answered with. */
			return sprintf( __( 'The update server answered with HTTP %d.', 'eingeparkt' ), (int) $code );
		}

		$answer = json_decode( (string) $body, true );
		$data   = isset( $answer['release'] ) ? $answer['release'] : null;

		if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
			return __( 'The update server did not return a release.', 'eingeparkt' );
		}

		if ( ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return __( 'The latest release is a draft or pre-release and is skipped.', 'eingeparkt' );
		}

		return __( 'The latest release does not contain an installable ZIP file.', 'eingeparkt' );
	}

	public static function license_hint() {
		if ( WMDS_License::active() ) {
			return;
		}

		printf(
			' <a href="%s">%s</a>',
			esc_url( WMDS_Status::settings_url( 'license' ) ),
			esc_html__( 'Enter a licence key to install new versions.', 'eingeparkt' )
		);
	}

	/** @param string $plugin_file */
	public static function row_notice( $plugin_file ) {
		if ( $plugin_file !== self::$basename ) {
			return;
		}

		$state = self::state();
		if ( '' === $state['error'] ) {
			return;
		}

		$columns = 4;
		if ( isset( $GLOBALS['wp_list_table'] ) && method_exists( $GLOBALS['wp_list_table'], 'get_column_count' ) ) {
			$columns = $GLOBALS['wp_list_table']->get_column_count();
		}

		printf(
			'<tr class="plugin-update-tr"><td colspan="%d" class="plugin-update colspanchange"><div class="update-message notice inline notice-warning notice-alt"><p>%s</p></div></td></tr>',
			absint( $columns ),
			sprintf(
				/* translators: %s: reason the update check failed. */
				esc_html__( 'The update check failed, so no new version can be offered here: %s', 'eingeparkt' ),
				esc_html( $state['error'] )
			)
		);
	}

	/**
	 * @param int    $code
	 * @param string $body
	 * @return array|false
	 */
	public static function parse( $code, $body ) {
		if ( 200 !== (int) $code ) {
			return false;
		}

		$answer = json_decode( (string) $body, true );
		$data   = isset( $answer['release'] ) ? $answer['release'] : null;
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
			return false;
		}

		if ( ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return false;
		}

		$version = ltrim( (string) $data['tag_name'], 'vV' );
		if ( ! preg_match( '/^\d+(\.\d+)*/', $version ) ) {
			return false;
		}

		$package  = self::asset( $data );
		$licensed = isset( $answer['license']['status'] ) && WMDS_License::ACTIVE === $answer['license']['status'];
		if ( '' === $package && $licensed ) {
			return false;
		}

		$notes = isset( $data['body'] ) ? (string) $data['body'] : '';

		return array(
			'version'      => $version,
			'package'      => $package,
			'date'         => isset( $data['published_at'] ) ? (string) $data['published_at'] : '',
			'changelog'    => self::changelog( $notes ),
			'requires'     => self::header( $notes, 'Requires at least', '5.8' ),
			'requires_php' => self::header( $notes, 'Requires PHP', '7.0' ),
			'tested'       => self::header( $notes, 'Tested up to', '' ),
		);
	}

	/**
	 * @param array $data
	 * @return string
	 */
	private static function asset( array $data ) {
		if ( empty( $data['assets'] ) || ! is_array( $data['assets'] ) ) {
			return '';
		}

		foreach ( $data['assets'] as $asset ) {
			if ( ! is_array( $asset ) || empty( $asset['name'] ) || empty( $asset['browser_download_url'] ) ) {
				continue;
			}
			if ( preg_match( '/^eingeparkt.*\.zip$/i', (string) $asset['name'] ) ) {
				return (string) $asset['browser_download_url'];
			}
		}

		return '';
	}

	/**
	 * @param string $notes
	 * @param string $label
	 * @param string $default
	 * @return string
	 */
	private static function header( $notes, $label, $default ) {
		if ( preg_match( '/^\s*' . preg_quote( $label, '/' ) . '\s*:\s*(\S+)\s*$/mi', $notes, $m ) ) {
			return $m[1];
		}
		return $default;
	}

	/**
	 * @param string $notes
	 * @return string
	 */
	public static function changelog( $notes ) {
		$notes = trim( (string) $notes );
		if ( '' === $notes ) {
			return '<p>' . esc_html__( 'No notes for this version.', 'eingeparkt' ) . '</p>';
		}

		$notes = wp_kses_post( $notes );
		$html  = '';
		$list  = array();

		foreach ( preg_split( '/\r\n|\r|\n/', $notes ) as $line ) {
			$line = trim( $line );

			if ( preg_match( '/^(#{1,6})\s+(.*)$/', $line, $m ) ) {
				$html .= self::flush_list( $list );
				$level = min( 4, max( 3, strlen( $m[1] ) ) );
				$html .= sprintf( '<h%d>%s</h%d>', $level, $m[2], $level );
				continue;
			}

			if ( preg_match( '/^[-*]\s+(.*)$/', $line, $m ) ) {
				$list[] = $m[1];
				continue;
			}

			$html .= self::flush_list( $list );
			if ( '' !== $line ) {
				$html .= '<p>' . $line . '</p>';
			}
		}

		$html = $html . self::flush_list( $list );

		return preg_replace( '/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html );
	}

	/**
	 * @param string[] $list
	 * @return string
	 */
	private static function flush_list( array &$list ) {
		if ( ! $list ) {
			return '';
		}
		$html = '<ul><li>' . implode( '</li><li>', $list ) . '</li></ul>';
		$list = array();
		return $html;
	}
}
