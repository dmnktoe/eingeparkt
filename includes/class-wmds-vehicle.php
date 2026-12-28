<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Vehicle {
	/** @var int */
	private $post_id;

	/** @var array<string, array> */
	private $meta;

	/** @param int|null $post_id */
	public function __construct( $post_id = null ) {
		$this->post_id = $post_id ? (int) $post_id : (int) get_the_ID();
		$this->meta    = $this->post_id ? (array) get_post_meta( $this->post_id ) : array();
	}

	/**
	 * @param string $key
	 * @param string $default
	 * @return string
	 */
	public function get( $key, $default = '' ) {
		if ( ! isset( $this->meta[ $key ][0] ) ) {
			return $default;
		}
		$value = trim( (string) $this->meta[ $key ][0] );

		return ( '' === $value ) ? $default : $value;
	}

	/**
	 * @param string $key
	 * @return bool
	 */
	public function has( $key ) {
		return '' !== $this->get( $key );
	}

	/** @return int */
	public function id() {
		return $this->post_id;
	}

	/** @return string */
	public function price() {
		$price = $this->get( 'price' );
		if ( '' === $price ) {
			return '';
		}
		$currency = $this->get( 'currency', 'EUR' );

		return $price . ' ' . ( 'EUR' === $currency ? '€' : $currency );
	}

	/** @return string */
	public function previous_price() {
		if ( ! WMDS_Settings::flag( 'price_reduced' ) || ! $this->has( 'price' ) || ! $this->has( 'price_reference' ) ) {
			return '';
		}

		$days = (int) apply_filters( 'wmds_price_reduced_days', 30, $this->post_id );
		if ( ! self::within( $this->get( 'price_reduced' ), $days ) ) {
			return '';
		}

		$currency = $this->get( 'currency', 'EUR' );

		return $this->get( 'price_reference' ) . ' ' . ( 'EUR' === $currency ? '€' : $currency );
	}

	/** @return string */
	public function price_rating() {
		return WMDS_Settings::flag( 'price_rating' ) ? $this->get( 'priceRating_badge' ) : '';
	}

	/** @return string */
	public function price_rating_key() {
		return '' !== $this->price_rating() ? strtolower( str_replace( '_', '-', $this->get( 'priceRating_key' ) ) ) : '';
	}

	/** @return bool */
	public function is_new() {
		if ( ! WMDS_Settings::flag( 'new_badge' ) ) {
			return false;
		}

		return self::within( $this->get( 'creationDate' ), (int) apply_filters( 'wmds_new_vehicle_days', 7, $this->post_id ) );
	}

	/** @return array<int, array{label:string,type:string}> */
	public function signals() {
		$signals = array();

		if ( $this->is_new() ) {
			$signals[] = array(
				'label' => __( 'Just arrived', 'eingeparkt' ),
				'type'  => 'new',
			);
		}
		if ( '' !== $this->previous_price() ) {
			$signals[] = array(
				'label' => __( 'Price reduced', 'eingeparkt' ),
				'type'  => 'reduced',
			);
		}

		$signals = apply_filters( 'wmds_vehicle_signals', $signals, $this->post_id );

		return array_values( array_filter( is_array( $signals ) ? $signals : array(), array( __CLASS__, 'is_signal' ) ) );
	}

	/**
	 * @param mixed $signal
	 * @return bool
	 */
	private static function is_signal( $signal ) {
		foreach ( array( 'label', 'type' ) as $key ) {
			if ( ! is_array( $signal ) || ! isset( $signal[ $key ] ) || ! is_string( $signal[ $key ] ) || '' === $signal[ $key ] ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @param string $day
	 * @param int    $days
	 * @return bool
	 */
	private static function within( $day, $days ) {
		if ( $days < 1 || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $day ) ) {
			return false;
		}

		$age = ( strtotime( current_time( 'Y-m-d' ) . ' 00:00:00 UTC' ) - strtotime( $day . ' 00:00:00 UTC' ) ) / 86400;

		return $age >= 0 && $age < $days;
	}

	/** @return string */
	public function vat_note() {
		if ( 'false' === $this->get( 'vatable' ) ) {
			return __( 'VAT not reclaimable', 'eingeparkt' );
		}
		$rate = $this->get( 'vat_rate' );

		if ( '' === $rate ) {
			return __( 'incl. VAT', 'eingeparkt' );
		}

		/* translators: %s: VAT rate as a number, e.g. 19. */
		return sprintf( __( 'incl. %s%% VAT', 'eingeparkt' ), self::plain_rate( $rate ) );
	}

	/**
	 * @param string $rate
	 * @return string
	 */
	private static function plain_rate( $rate ) {
		$rate = (string) $rate;

		if ( false === strpbrk( $rate, '.,' ) ) {
			return $rate;
		}

		return rtrim( rtrim( $rate, '0' ), '.,' );
	}

	/** @return string */
	public function mileage() {
		if ( ! $this->has( 'mileage' ) ) {
			return '';
		}

		/* translators: %s: mileage, already formatted with separators. */
		return sprintf( __( '%s km', 'eingeparkt' ), $this->get( 'mileage' ) );
	}

	/** @return string */
	public function power() {
		$kw = (int) $this->get( 'power' );
		if ( ! $kw ) {
			return '';
		}

		/* translators: 1: power in kilowatts, 2: the same power in metric horsepower. */
		return sprintf( __( '%1$d kW (%2$d hp)', 'eingeparkt' ), $kw, (int) round( $kw * 1.35962 ) );
	}

	/** @return string */
	public function first_registration() {
		return self::month( $this->get( 'firstRegistration' ) );
	}

	/** @return string */
	public function emission_sticker_url() {
		return WMDS_Stickers::url( $this->sticker_key() );
	}

	/** @return string */
	public function emission_sticker_label() {
		return WMDS_Stickers::label( $this->sticker_key() );
	}

	/** @return string */
	private function sticker_key() {
		$key = $this->get( 'emissionSticker_key' );

		return '' !== $key ? $key : $this->get( 'emissionSticker' );
	}

	/** @return string */
	public function inspection() {
		if ( $this->has( 'nextInspection' ) ) {
			/* translators: %s: expiry month and year, e.g. 11.2027. */
			return sprintf( __( 'Inspection valid until %s', 'eingeparkt' ), self::month( $this->get( 'nextInspection' ) ) );
		}

		return $this->get( 'newHuAu' );
	}

	/** @return string */
	public function availability() {
		return $this->get( 'available_from' );
	}

	/** @return string */
	public function availability_note() {
		if ( 'true' === $this->get( 'available_now' ) ) {
			return __( 'Available immediately', 'eingeparkt' );
		}

		$from = $this->availability();
		if ( '' === $from ) {
			return '';
		}

		/* translators: %s: a date, e.g. 01.09.2026. */
		return sprintf( __( 'Available from %s', 'eingeparkt' ), $from );
	}

	/** @return array<string, string> */
	public function highlights() {
		$highlights = array();
		foreach ( $this->facts() as $fact ) {
			$highlights[ $fact['label'] ] = $fact['value'];
		}

		return $highlights;
	}

	/** @return array<string, array{label:string,value:string}> */
	public function facts() {
		$facts = array(
			'mileage'      => array( __( 'Mileage', 'eingeparkt' ), $this->mileage() ),
			'registration' => array( __( 'First registration', 'eingeparkt' ), $this->first_registration() ),
			'power'        => array( __( 'Power', 'eingeparkt' ), $this->power() ),
			'gearbox'      => array( __( 'Transmission', 'eingeparkt' ), $this->get( 'gearbox' ) ),
			'fuel'         => array( __( 'Fuel', 'eingeparkt' ), $this->get( 'fuel' ) ),
		);

		$out = array();
		foreach ( $facts as $key => $fact ) {
			if ( '' !== (string) $fact[1] ) {
				$out[ $key ] = array(
					'label' => $fact[0],
					'value' => (string) $fact[1],
				);
			}
		}

		return $out;
	}

	/** @return WMDS_Energy */
	public function energy() {
		return new WMDS_Energy( $this );
	}

	/**
	 * @param bool $with_energy
	 * @return array<string, array<string, string>>
	 */
	public function specifications( $with_energy = true ) {
		$groups = array(
			__( 'Vehicle', 'eingeparkt' )               => array(
				__( 'Body type', 'eingeparkt' )          => $this->get( 'category' ),
				__( 'Condition', 'eingeparkt' )          => $this->get( 'condition' ),
				__( 'First registration', 'eingeparkt' ) => $this->first_registration(),
				__( 'Model year', 'eingeparkt' )         => $this->get( 'construction-year' ),
				__( 'Mileage', 'eingeparkt' )            => $this->mileage(),
				__( 'Previous owners', 'eingeparkt' )    => $this->get( 'owners' ),
				__( 'Inspection', 'eingeparkt' )         => $this->inspection(),
			),
			__( 'Engine & transmission', 'eingeparkt' ) => array(
				__( 'Power', 'eingeparkt' )        => $this->power(),
				__( 'Transmission', 'eingeparkt' ) => $this->get( 'gearbox' ),
				__( 'Fuel', 'eingeparkt' )         => $this->get( 'fuel' ),
				__( 'Displacement', 'eingeparkt' ) => $this->unit( 'cubic_capacity', __( 'cm³', 'eingeparkt' ) ),
			),
			__( 'Exterior & interior', 'eingeparkt' )   => array(
				__( 'Exterior colour', 'eingeparkt' ) => $this->get( 'exteriorColor' ),
				__( 'Paint name', 'eingeparkt' )      => $this->get( 'manufacturer_color_name' ),
				__( 'Interior', 'eingeparkt' )        => trim( $this->get( 'interior_type' ) . ' ' . $this->get( 'interior_color' ) ),
				__( 'Doors', 'eingeparkt' )           => $this->get( 'door_count' ),
				__( 'Seats', 'eingeparkt' )           => $this->get( 'num_seats' ),
			),
			__( 'Energy & environment', 'eingeparkt' )  => array_merge(
				$with_energy ? $this->energy()->rows() : array(),
				array(
					__( 'Emission class', 'eingeparkt' )   => $this->get( 'emissionClass' ),
					__( 'Emissions sticker', 'eingeparkt' ) => $this->get( 'emissionSticker' ),
					__( 'Battery capacity', 'eingeparkt' ) => $this->unit( 'batteryCapacity', __( 'kWh', 'eingeparkt' ) ),
				)
			),
			__( 'Other', 'eingeparkt' )                 => array(
				__( 'Listing number', 'eingeparkt' ) => $this->get( 'vehicleListingID' ),
				__( 'Schwacke code', 'eingeparkt' )  => $this->get( 'schwacke-code' ),
			),
		);

		foreach ( $groups as $name => $rows ) {
			$rows = array_filter( $rows );
			if ( $rows ) {
				$groups[ $name ] = $rows;
			} else {
				unset( $groups[ $name ] );
			}
		}

		return $groups;
	}

	/** @return string[] */
	public function features() {
		$out = array();

		$keys = isset( $this->meta['feature_keys'] )
			? array_filter( explode( ',', $this->get( 'feature_keys' ) ) )
			: WMDS_Json_Mapper::feature_keys();

		foreach ( $keys as $key ) {
			$label = $this->get( $key );
			if ( '' !== $label ) {
				$out[] = $label;
			}
		}

		sort( $out );

		return $out;
	}

	/** @return string[] */
	public function warnings() {
		$out = array();

		if ( 'true' === $this->get( 'damageUnrepaired' ) ) {
			$out[] = __( 'Damaged, unrepaired', 'eingeparkt' );
		}
		if ( 'false' === $this->get( 'roadWorthy' ) ) {
			$out[] = __( 'Not roadworthy', 'eingeparkt' );
		}

		return $out;
	}

	/** @return string */
	public function seller() {
		return $this->get( 'seller' );
	}

	/** @return string */
	public function seller_email() {
		return $this->get( 'seller_email' );
	}

	/** @return string */
	public function seller_phone() {
		$number = $this->get( 'seller_phone_number' );
		if ( '' === $number ) {
			return '';
		}

		$country = $this->get( 'seller_phone_country_calling_code' );
		$area    = $this->get( 'seller_phone_area_code' );

		if ( '' === $country ) {
			return trim( $area . ' ' . $number );
		}

		return trim( '+' . $country . ' ' . ltrim( $area, '0' ) . ' ' . $number );
	}

	/** @return string */
	public function logo_url() {
		if ( ! class_exists( 'WMDS_Logos' ) ) {
			return '';
		}
		$key = $this->get( 'make_key', $this->get( 'make' ) );

		return $key ? WMDS_Logos::url( $key ) : '';
	}

	/**
	 * @param string $size
	 * @return array<int, array{url:string,thumb:string,full:string,alt:string}>
	 */
	public function images( $size = 'large' ) {
		if ( ! $this->post_id ) {
			return array();
		}

		$attachments = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_parent'    => $this->post_id,
				'posts_per_page' => -1,
				'orderby'        => 'menu_order ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);

		$out = array();
		foreach ( $attachments as $id ) {
			$full = wp_get_attachment_image_url( $id, $size );
			if ( ! $full ) {
				continue;
			}
			$thumb    = wp_get_attachment_image_url( $id, 'medium' );
			$original = wp_get_attachment_image_url( $id, 'full' );

			$out[] = array(
				'url'   => $full,
				'thumb' => $thumb ? $thumb : $full,
				'full'  => $original ? $original : $full,
				'alt'   => get_the_title( $this->post_id ),
			);
		}

		return $out;
	}

	/**
	 * @param string $key
	 * @param string $unit
	 * @return string
	 */
	private function unit( $key, $unit ) {
		$value = $this->get( $key );

		return ( '' === $value ) ? '' : $value . ' ' . $unit;
	}

	/**
	 * @param string $value
	 * @return string
	 */
	private static function month( $value ) {
		return WMDS_Date::month_year( $value );
	}
}
