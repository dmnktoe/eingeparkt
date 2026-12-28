<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Logos {
	const FOLDER = 'wmds-logos';

	/** @var array<string, string>|null */
	private static $index = null;

	/** @var array<int, string[]> */
	private static $synonyms = array(
		array( 'vw', 'volkswagen' ),
	);

	/**
	 * @param string $make_key
	 * @return string
	 */
	public static function url( $make_key ) {
		$needle = self::normalize( $make_key );
		if ( '' === $needle ) {
			return '';
		}

		$file = self::find( self::index(), $needle );
		if ( '' === $file ) {
			return apply_filters( 'wmds_logo_url', '', $make_key );
		}

		$url = trailingslashit( self::url_base() ) . rawurlencode( $file );

		return apply_filters( 'wmds_logo_url', $url, $make_key );
	}

	/**
	 * @param string $value
	 * @return string
	 */
	public static function normalize( $value ) {
		$value = (string) $value;
		if ( '' === trim( $value ) ) {
			return '';
		}

		$value = strtr(
			$value,
			array(
				'ä' => 'ae',
				'ö' => 'oe',
				'ü' => 'ue',
				'ß' => 'ss',
				'Ä' => 'ae',
				'Ö' => 'oe',
				'Ü' => 'ue',
				'ë' => 'e',
				'é' => 'e',
				'è' => 'e',
				'ê' => 'e',
				'á' => 'a',
				'à' => 'a',
				'â' => 'a',
				'å' => 'a',
				'í' => 'i',
				'ì' => 'i',
				'î' => 'i',
				'ó' => 'o',
				'ò' => 'o',
				'ô' => 'o',
				'ø' => 'o',
				'ú' => 'u',
				'ù' => 'u',
				'û' => 'u',
				'ç' => 'c',
				'ñ' => 'n',
				'š' => 's',
				'ž' => 'z',
			)
		);

		$value = strtolower( $value );

		return preg_replace( '/[^a-z0-9]/', '', $value );
	}

	/**
	 * @param array<string, string> $index
	 * @param string                $needle
	 * @return string
	 */
	private static function find( array $index, $needle ) {
		if ( isset( $index[ $needle ] ) ) {
			return $index[ $needle ];
		}

		foreach ( self::$synonyms as $group ) {
			if ( ! in_array( $needle, $group, true ) ) {
				continue;
			}
			foreach ( $group as $alias ) {
				if ( isset( $index[ $alias ] ) ) {
					return $index[ $alias ];
				}
			}
		}

		return '';
	}

	/** @return array<string, string> */
	private static function index() {
		if ( null !== self::$index ) {
			return self::$index;
		}

		self::$index = array();

		$dir = self::dir();
		if ( ! is_dir( $dir ) ) {
			return self::$index;
		}

		foreach ( (array) scandir( $dir ) as $file ) {
			if ( ! preg_match( '/\.(png|svg|jpe?g|webp)$/i', (string) $file ) ) {
				continue;
			}
			$key = self::normalize( pathinfo( $file, PATHINFO_FILENAME ) );
			if ( '' !== $key ) {
				self::$index[ $key ] = $file;
			}
		}

		return self::$index;
	}

	/** @return string */
	private static function dir() {
		$uploads = wp_upload_dir();
		return trailingslashit( $uploads['basedir'] ) . self::FOLDER . '/';
	}

	/** @return string */
	private static function url_base() {
		$uploads = wp_upload_dir();
		return trailingslashit( $uploads['baseurl'] ) . self::FOLDER;
	}

	public static function flush() {
		self::$index = null;
	}
}

/**
 * @param array  $atts
 * @param string $content
 * @param string $tag
 * @return string
 */
function wmds_shortcode_logo( $atts, $content = null, $tag = 'vehicle-logo' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- the signature WordPress calls a shortcode with.
	$atts = shortcode_atts(
		array(
			'make'  => '',
			'width' => '40',
			'class' => '',
		),
		$atts,
		$tag
	);

	$make = $atts['make'];
	if ( '' === $make ) {
		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return '';
		}
		$make = get_post_meta( $post_id, 'make_key', true );
		if ( '' === $make ) {
			$make = get_post_meta( $post_id, 'make', true );
		}
	}

	$url = WMDS_Logos::url( $make );
	if ( '' === $url ) {
		return '';
	}

	return sprintf(
		'<img src="%s" alt="%s" class="%s" style="width:%spx;height:auto">',
		esc_url( $url ),
		esc_attr( $make ),
		esc_attr( trim( 'wmds-logo ' . $atts['class'] ) ),
		esc_attr( (int) $atts['width'] )
	);
}
add_shortcode( 'vehicle-logo', 'wmds_shortcode_logo' );
