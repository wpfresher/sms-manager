<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Phone number formatting and validation.
 *
 * Numbers are converted to E.164 (+ followed by the country calling code and the national number),
 * which is what every supported gateway expects.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Phone {

	/**
	 * Format a phone number to the international E.164 format.
	 *
	 * Removes spaces, dashes, brackets and dots, converts a leading 00 to +, and
	 * removes the national trunk prefix 0 before adding the country calling code.
	 *
	 * @param string $phone_number Phone number.
	 * @param string $country Two-letter country code, used when the number has no + or 00 prefix.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function format( $phone_number, $country = '' ) {
		$phone_number = trim( (string) $phone_number );
		$has_plus     = 0 === strpos( $phone_number, '+' );
		$digits       = preg_replace( '/\D+/', '', $phone_number );

		if ( '' === $digits ) {
			$formatted = '';
		} elseif ( $has_plus ) {
			$formatted = '+' . $digits;
		} elseif ( 0 === strpos( $digits, '00' ) ) {
			$formatted = '+' . substr( $digits, 2 );
		} else {
			$country_code = self::get_calling_code( (string) $country );

			if ( empty( $country_code ) ) {
				$formatted = $digits;
			} elseif ( 4 === strlen( $country_code ) && '1' === $country_code[0] && 10 === strlen( $digits ) ) {
				// North American numbers written with their area code, for example 809 555 0100 in the Dominican Republic.
				$formatted = '+1' . $digits;
			} elseif ( 0 === strpos( $digits, $country_code ) && strlen( $digits ) > 10 && '0' !== $digits[0] ) {
				// The number already starts with the calling code, just without the +.
				$formatted = '+' . $digits;
			} else {
				// Italy, San Marino and Vatican City keep the leading zero in international format.
				$national  = in_array( strtoupper( (string) $country ), array( 'IT', 'SM', 'VA' ), true ) ? $digits : ltrim( $digits, '0' );
				$formatted = '+' . $country_code . $national;
			}
		}

		/**
		 * Filter the formatted phone number.
		 *
		 * @param string $formatted    The formatted phone number.
		 * @param string $phone_number The original phone number.
		 * @param string $country      The country code.
		 *
		 * @since 1.4.0
		 */
		return apply_filters( 'smsm_formatted_phone_number', $formatted, $phone_number, $country );
	}

	/**
	 * Check whether a number is a valid E.164 number.
	 *
	 * The number must start with +, have 8 to 15 digits, begin with a known country calling code and,
	 * since 2.1.0, fit the numbering plan of a country that uses that code.
	 *
	 * @param string $phone The phone number.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public static function is_valid( $phone ) {
		$phone = (string) $phone;
		$valid = (bool) preg_match( '/^\+[1-9]\d{7,14}$/', $phone );

		if ( $valid ) {
			$codes = array_flip( array_unique( self::get_calling_codes() ) );
			$valid = false;
			for ( $i = 1; $i <= 4; $i++ ) {
				if ( isset( $codes[ substr( $phone, 1, $i ) ] ) ) {
					$valid = true;
					break;
				}
			}

			if ( $valid && self::has_plan( $phone ) ) {
				$valid = ! empty( self::get_countries( $phone ) );
			}
		}

		/**
		 * Filter whether a phone number is valid.
		 *
		 * @param bool   $valid Whether the number is valid.
		 * @param string $phone The phone number.
		 *
		 * @since 2.0.0
		 */
		return (bool) apply_filters( 'smsm_is_valid_phone_number', $valid, $phone );
	}

	/**
	 * Get the national number patterns, keyed by two-letter country code.
	 *
	 * @since 2.1.0
	 * @return array Country => array( calling code, pattern, leading digits ).
	 */
	protected static function get_plans() {
		static $plans = null;

		if ( null === $plans ) {
			$plans = require __DIR__ . '/phone-data.php';
		}

		return $plans;
	}

	/**
	 * Whether the calling code of a number belongs to a country with a known numbering plan.
	 *
	 * @param string $phone E.164 phone number.
	 *
	 * @since 2.1.0
	 * @return bool
	 */
	protected static function has_plan( $phone ) {
		foreach ( self::get_plans() as $plan ) {
			if ( 0 === strpos( $phone, '+' . $plan[0] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the countries a number can belong to.
	 *
	 * Countries that share a calling code are told apart by their leading digits where possible, so
	 * +1 876 is Jamaica and not the United States. +1 212 returns both US and CA.
	 *
	 * @param string $phone E.164 phone number.
	 *
	 * @since 2.1.0
	 * @return string[] Two-letter country codes. Empty when the number fits no numbering plan.
	 */
	public static function get_countries( $phone ) {
		$phone    = (string) $phone;
		$specific = array();
		$general  = array();

		foreach ( self::get_plans() as $country => $plan ) {
			list( $code, $pattern, $leading ) = $plan;

			if ( 0 !== strpos( $phone, '+' . $code ) ) {
				continue;
			}

			$national = substr( $phone, strlen( $code ) + 1 );
			if ( ! preg_match( '/^(?:' . $pattern . ')$/', $national ) ) {
				continue;
			}

			if ( '' === $leading ) {
				$general[] = $country;
			} elseif ( preg_match( '/^(?:' . $leading . ')/', $national ) ) {
				$specific[] = $country;
			}
		}

		return empty( $specific ) ? $general : $specific;
	}

	/**
	 * Get the name of a country.
	 *
	 * @param string $country Two-letter country code.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get_country_name( $country ) {
		if ( smsm_is_woocommerce_active() && WC()->countries ) {
			$names = WC()->countries->get_countries();
			if ( isset( $names[ $country ] ) ) {
				return html_entity_decode( $names[ $country ], ENT_QUOTES, 'UTF-8' );
			}
		}

		if ( class_exists( 'Locale' ) ) {
			$name = \Locale::getDisplayRegion( '-' . $country, get_locale() );
			if ( $name && $name !== $country ) {
				return $name;
			}
		}

		return $country;
	}

	/**
	 * Get every country with a known numbering plan, sorted by name.
	 *
	 * @since 2.1.0
	 * @return array Country => { name: string, code: string }.
	 */
	public static function get_country_list() {
		$list = array();
		foreach ( self::get_plans() as $country => $plan ) {
			$list[ $country ] = array(
				'name' => self::get_country_name( $country ),
				'code' => $plan[0],
			);
		}

		uasort(
			$list,
			function ( $a, $b ) {
				return strcasecmp( remove_accents( $a['name'] ), remove_accents( $b['name'] ) );
			}
		);

		return $list;
	}

	/**
	 * Get the country used when a visitor has not chosen one: the store's country, or the region of
	 * the site language.
	 *
	 * @since 2.1.0
	 * @return string Two-letter country code.
	 */
	public static function get_default_country() {
		$country = smsm_is_woocommerce_active() && WC()->countries ? WC()->countries->get_base_country() : '';

		if ( '' === $country ) {
			$parts   = explode( '_', get_locale() );
			$country = isset( $parts[1] ) && 2 === strlen( $parts[1] ) ? strtoupper( $parts[1] ) : 'US';
		}

		/**
		 * Filter the default country of phone fields.
		 *
		 * @param string $country Two-letter country code.
		 *
		 * @since 2.1.0
		 */
		return (string) apply_filters( 'smsm_default_country', $country );
	}

	/**
	 * Get the calling code of a country.
	 *
	 * @param string $country Two-letter country code.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function get_calling_code( $country ) {
		$codes   = self::get_calling_codes();
		$country = strtoupper( (string) $country );

		return isset( $codes[ $country ] ) ? $codes[ $country ] : '';
	}

	/**
	 * Get every country calling code, keyed by two-letter country code.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public static function get_calling_codes() {
		return array(
			'AC' => '247',
			'AD' => '376',
			'AE' => '971',
			'AF' => '93',
			'AG' => '1268',
			'AI' => '1264',
			'AL' => '355',
			'AM' => '374',
			'AO' => '244',
			'AQ' => '672',
			'AR' => '54',
			'AS' => '1684',
			'AT' => '43',
			'AU' => '61',
			'AW' => '297',
			'AX' => '358',
			'AZ' => '994',
			'BA' => '387',
			'BB' => '1246',
			'BD' => '880',
			'BE' => '32',
			'BF' => '226',
			'BG' => '359',
			'BH' => '973',
			'BI' => '257',
			'BJ' => '229',
			'BL' => '590',
			'BM' => '1441',
			'BN' => '673',
			'BO' => '591',
			'BQ' => '599',
			'BR' => '55',
			'BS' => '1242',
			'BT' => '975',
			'BW' => '267',
			'BY' => '375',
			'BZ' => '501',
			'CA' => '1',
			'CC' => '61',
			'CD' => '243',
			'CF' => '236',
			'CG' => '242',
			'CH' => '41',
			'CI' => '225',
			'CK' => '682',
			'CL' => '56',
			'CM' => '237',
			'CN' => '86',
			'CO' => '57',
			'CR' => '506',
			'CU' => '53',
			'CV' => '238',
			'CW' => '599',
			'CX' => '61',
			'CY' => '357',
			'CZ' => '420',
			'DE' => '49',
			'DJ' => '253',
			'DK' => '45',
			'DM' => '1767',
			'DO' => '1809',
			'DZ' => '213',
			'EC' => '593',
			'EE' => '372',
			'EG' => '20',
			'EH' => '212',
			'ER' => '291',
			'ES' => '34',
			'ET' => '251',
			'EU' => '388',
			'FI' => '358',
			'FJ' => '679',
			'FK' => '500',
			'FM' => '691',
			'FO' => '298',
			'FR' => '33',
			'GA' => '241',
			'GB' => '44',
			'GD' => '1473',
			'GE' => '995',
			'GF' => '594',
			'GG' => '44',
			'GH' => '233',
			'GI' => '350',
			'GL' => '299',
			'GM' => '220',
			'GN' => '224',
			'GP' => '590',
			'GQ' => '240',
			'GR' => '30',
			'GT' => '502',
			'GU' => '1671',
			'GW' => '245',
			'GY' => '592',
			'HK' => '852',
			'HN' => '504',
			'HR' => '385',
			'HT' => '509',
			'HU' => '36',
			'ID' => '62',
			'IE' => '353',
			'IL' => '972',
			'IM' => '44',
			'IN' => '91',
			'IO' => '246',
			'IQ' => '964',
			'IR' => '98',
			'IS' => '354',
			'IT' => '39',
			'JE' => '44',
			'JM' => '1',
			'JO' => '962',
			'JP' => '81',
			'KE' => '254',
			'KG' => '996',
			'KH' => '855',
			'KI' => '686',
			'KM' => '269',
			'KN' => '1869',
			'KP' => '850',
			'KR' => '82',
			'KW' => '965',
			'KY' => '1345',
			'KZ' => '7',
			'LA' => '856',
			'LB' => '961',
			'LC' => '1758',
			'LI' => '423',
			'LK' => '94',
			'LR' => '231',
			'LS' => '266',
			'LT' => '370',
			'LU' => '352',
			'LV' => '371',
			'LY' => '218',
			'MA' => '212',
			'MC' => '377',
			'MD' => '373',
			'ME' => '382',
			'MF' => '590',
			'MG' => '261',
			'MH' => '692',
			'MK' => '389',
			'ML' => '223',
			'MM' => '95',
			'MN' => '976',
			'MO' => '853',
			'MP' => '1670',
			'MQ' => '596',
			'MR' => '222',
			'MS' => '1664',
			'MT' => '356',
			'MU' => '230',
			'MV' => '960',
			'MW' => '265',
			'MX' => '52',
			'MY' => '60',
			'MZ' => '258',
			'NA' => '264',
			'NC' => '687',
			'NE' => '227',
			'NF' => '672',
			'NG' => '234',
			'NI' => '505',
			'NL' => '31',
			'NO' => '47',
			'NP' => '977',
			'NR' => '674',
			'NU' => '683',
			'NZ' => '64',
			'OM' => '968',
			'PA' => '507',
			'PE' => '51',
			'PF' => '689',
			'PG' => '675',
			'PH' => '63',
			'PK' => '92',
			'PL' => '48',
			'PM' => '508',
			'PR' => '1787',
			'PS' => '970',
			'PT' => '351',
			'PW' => '680',
			'PY' => '595',
			'QA' => '974',
			'QN' => '374',
			'QS' => '252',
			'QY' => '90',
			'RE' => '262',
			'RO' => '40',
			'RS' => '381',
			'RU' => '7',
			'RW' => '250',
			'SA' => '966',
			'SB' => '677',
			'SC' => '248',
			'SD' => '249',
			'SE' => '46',
			'SG' => '65',
			'SH' => '290',
			'SI' => '386',
			'SJ' => '47',
			'SK' => '421',
			'SL' => '232',
			'SM' => '378',
			'SN' => '221',
			'SO' => '252',
			'SR' => '597',
			'SS' => '211',
			'ST' => '239',
			'SV' => '503',
			'SX' => '1721',
			'SY' => '963',
			'SZ' => '268',
			'TA' => '290',
			'TC' => '1649',
			'TD' => '235',
			'TG' => '228',
			'TH' => '66',
			'TJ' => '992',
			'TK' => '690',
			'TL' => '670',
			'TM' => '993',
			'TN' => '216',
			'TO' => '676',
			'TR' => '90',
			'TT' => '1868',
			'TV' => '688',
			'TW' => '886',
			'TZ' => '255',
			'UA' => '380',
			'UG' => '256',
			'UK' => '44',
			'US' => '1',
			'UY' => '598',
			'UZ' => '998',
			'VA' => '39',
			'VC' => '1784',
			'VE' => '58',
			'VG' => '1284',
			'VI' => '1340',
			'VN' => '84',
			'VU' => '678',
			'WF' => '681',
			'WS' => '685',
			'XC' => '991',
			'XD' => '888',
			'XG' => '881',
			'XL' => '883',
			'XN' => '857',
			'XP' => '878',
			'XR' => '979',
			'XS' => '808',
			'XT' => '800',
			'XV' => '882',
			'YE' => '967',
			'YT' => '262',
			'ZA' => '27',
			'ZM' => '260',
			'ZW' => '263',
		);
	}
}
