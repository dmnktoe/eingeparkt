<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_License {
	const OPTION  = 'wmds_license';
	const SERVER  = 'https://license.yl33ly.dev';
	const PRODUCT = 'eingeparkt';

	const ACTIVE   = 'active';
	const INACTIVE = 'inactive';
	const EXPIRED  = 'expired';
	const UNKNOWN  = 'unknown';

	/** @return string */
	public static function server() {
		return untrailingslashit( defined( 'WMDS_LICENSE_SERVER' ) ? (string) WMDS_LICENSE_SERVER : self::SERVER );
	}

	/** @return string */
	public static function buy_url() {
		return self::server() . '/buy/' . self::PRODUCT;
	}

	/** @return array{key:string,status:string,plan:string,sites:int,used:int,expires:int,ends:bool,manual:bool} */
	public static function state() {
		$stored = get_option( self::OPTION, array() );

		return array_merge(
			array(
				'key'     => '',
				'status'  => '',
				'plan'    => '',
				'sites'   => 0,
				'used'    => 0,
				'expires' => 0,
				'ends'    => false,
				'manual'  => false,
			),
			is_array( $stored ) ? $stored : array()
		);
	}

	/** @return string */
	public static function key() {
		$state = self::state();

		return $state['key'];
	}

	/** @return bool */
	public static function active() {
		$state = self::state();

		return '' !== $state['key'] && self::ACTIVE === $state['status'];
	}

	/**
	 * @param string $key
	 * @return string
	 */
	public static function masked( $key ) {
		return 'EP-•••••-' . substr( (string) $key, -5 );
	}

	/** @return array<string,string> */
	public static function headers() {
		$key = self::key();

		return '' === $key ? array() : array( 'Authorization' => 'Bearer ' . $key );
	}

	/**
	 * @param string $key
	 * @return true|WP_Error
	 */
	public static function activate( $key ) {
		$key = strtoupper( trim( (string) $key ) );
		if ( '' === $key ) {
			return new WP_Error( 'wmds_license_empty', __( 'Enter a licence key.', 'eingeparkt' ) );
		}

		$answer = self::request( 'activate', $key );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		if ( 200 !== $answer['code'] ) {
			if ( self::key() === $key ) {
				self::store( $key, self::verdict( $answer ) );
			}

			return new WP_Error( 'wmds_license_refused', self::reason( $answer['data'], $answer['code'] ) );
		}

		self::store( $key, $answer['data']['license'] );

		return true;
	}

	/** @return true|WP_Error */
	public static function deactivate() {
		$answer = self::request( 'deactivate', self::key() );

		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		if ( ! in_array( $answer['code'], array( 200, 404 ), true ) ) {
			return new WP_Error( 'wmds_license_refused', self::reason( $answer['data'], $answer['code'] ) );
		}

		delete_option( self::OPTION );

		return true;
	}

	/** @return string|WP_Error */
	public static function portal_url() {
		$answer = self::request( 'portal', self::key() );

		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$url = isset( $answer['data']['url'] ) ? (string) $answer['data']['url'] : '';
		if ( 200 !== $answer['code'] || 0 !== strpos( $url, 'https://' ) ) {
			return new WP_Error( 'wmds_license_refused', self::reason( $answer['data'], $answer['code'] ) );
		}

		return $url;
	}

	/** @param mixed $license */
	public static function refresh( $license ) {
		$key = self::key();

		if ( '' !== $key && is_array( $license ) && isset( $license['status'] ) ) {
			self::store( $key, $license );
		}
	}

	/**
	 * @param array{code:int,data:array} $answer
	 * @return array
	 */
	private static function verdict( array $answer ) {
		if ( isset( $answer['data']['license'] ) && is_array( $answer['data']['license'] ) ) {
			return $answer['data']['license'];
		}

		return 404 === $answer['code'] ? array( 'status' => self::UNKNOWN ) : self::state();
	}

	/**
	 * @param string $key
	 * @param array  $license
	 */
	private static function store( $key, array $license ) {
		$known = array( self::ACTIVE, self::INACTIVE, self::EXPIRED, self::UNKNOWN );
		$state = array(
			'key'     => $key,
			'status'  => isset( $license['status'] ) && in_array( $license['status'], $known, true ) ? $license['status'] : self::UNKNOWN,
			'plan'    => isset( $license['plan'] ) ? sanitize_text_field( (string) $license['plan'] ) : '',
			'sites'   => isset( $license['sites'] ) ? (int) $license['sites'] : 0,
			'used'    => isset( $license['used'] ) ? (int) $license['used'] : 0,
			'expires' => isset( $license['expires'] ) ? (int) $license['expires'] : 0,
			'ends'    => ! empty( $license['ends'] ),
			'manual'  => ! empty( $license['manual'] ),
		);

		if ( self::state() !== $state ) {
			update_option( self::OPTION, $state, false );
		}
	}

	/**
	 * @param string $action
	 * @param string $key
	 * @return array{code:int,data:array}|WP_Error
	 */
	private static function request( $action, $key ) {
		$response = wp_remote_post(
			self::server() . '/v1/' . $action,
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'product' => self::PRODUCT,
						'key'     => $key,
						'site'    => home_url( '/' ),
						'version' => WMDS_VERSION,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'wmds_license_offline',
				sprintf(
					/* translators: %s: error message of the failed HTTP request. */
					__( 'The licence server could not be reached: %s', 'eingeparkt' ),
					$response->get_error_message()
				)
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) || ( 200 === $code && 'portal' !== $action && ( ! isset( $data['license'] ) || ! is_array( $data['license'] ) ) ) ) {
			return new WP_Error( 'wmds_license_answer', self::reason( array(), $code ) );
		}

		return array(
			'code' => $code,
			'data' => $data,
		);
	}

	/**
	 * @param array $data
	 * @param int   $code
	 * @return string
	 */
	private static function reason( array $data, $code ) {
		switch ( isset( $data['error'] ) ? $data['error'] : '' ) {
			case 'unknown':
				return __( 'This licence key does not exist. Check it for typing errors.', 'eingeparkt' );

			case 'expired':
				return __( 'This licence has ended.', 'eingeparkt' );

			case 'limit':
				return __( 'This key is already in use on as many sites as the licence covers. Deactivate it on another site first.', 'eingeparkt' );

			default:
				/* translators: %d: HTTP status code. */
				return sprintf( __( 'The licence server gave an unexpected answer (HTTP %d). Please try again later.', 'eingeparkt' ), (int) $code );
		}
	}
}
