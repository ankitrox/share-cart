<?php
/**
 * PHPUnit bootstrap for pure unit tests.
 *
 * The domain, container and channel classes do not need WordPress, so these tests
 * run without a database. The few WordPress functions they touch are shimmed below.
 *
 * @package Ankit\WCSSC
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'WCSSC_TESTING', true );

require dirname( __DIR__, 2 ) . '/vendor/autoload.php';

$GLOBALS['wcssc_test_filters'] = array();

foreach ( array( 'MINUTE_IN_SECONDS' => 60, 'HOUR_IN_SECONDS' => 3600, 'DAY_IN_SECONDS' => 86400 ) as $wcssc_name => $wcssc_value ) {
	if ( ! defined( $wcssc_name ) ) {
		define( $wcssc_name, $wcssc_value );
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['wcssc_test_filters'][ $hook ][] = $callback;
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		return add_filter( $hook, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value, ...$args ) {
		foreach ( $GLOBALS['wcssc_test_filters'][ $hook ] ?? array() as $callback ) {
			$value = $callback( $value, ...$args );
		}
		return $value;
	}
}

if ( ! function_exists( 'do_action' ) ) {
	function do_action( $hook, ...$args ) {
		foreach ( $GLOBALS['wcssc_test_filters'][ $hook ] ?? array() as $callback ) {
			$callback( ...$args );
		}
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = 'default' ) {
		return $text;
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( $value ) {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		return json_encode( $data, $options, $depth );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $str ) ) );
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'wp_salt' ) ) {
	function wp_salt( $scheme = 'auth' ) {
		return 'unit-test-salt-' . $scheme;
	}
}

$GLOBALS['wcssc_test_options'] = array();

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $name, $default = false ) {
		return array_key_exists( $name, $GLOBALS['wcssc_test_options'] ) ? $GLOBALS['wcssc_test_options'][ $name ] : $default;
	}
}

if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $email ) {
		return (string) filter_var( $email, FILTER_SANITIZE_EMAIL );
	}
}

$GLOBALS['wcssc_test_caps']      = array();
$GLOBALS['wcssc_test_meta_boxes'] = array();

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capability, ...$args ) {
		return in_array( $capability, $GLOBALS['wcssc_test_caps'], true );
	}
}

if ( ! function_exists( 'add_meta_box' ) ) {
	function add_meta_box( $id, $title, $callback, $screen = null, $context = 'advanced', $priority = 'default' ) {
		$GLOBALS['wcssc_test_meta_boxes'][ $id ] = compact( 'title', 'callback', 'screen', 'context', 'priority' );
	}
}

if ( ! function_exists( 'remove_meta_box' ) ) {
	function remove_meta_box( $id, $screen, $context ) {
		$GLOBALS['wcssc_test_meta_boxes'][ $id ] = 'removed:' . $context;
	}
}

$GLOBALS['wcssc_test_attachments'] = array();

if ( ! function_exists( 'wp_attachment_is_image' ) ) {
	function wp_attachment_is_image( $post = null ) {
		return isset( $GLOBALS['wcssc_test_attachments'][ (int) $post ] );
	}
}

if ( ! function_exists( 'wp_get_attachment_metadata' ) ) {
	function wp_get_attachment_metadata( $attachment_id = 0, $unfiltered = false ) {
		return $GLOBALS['wcssc_test_attachments'][ (int) $attachment_id ] ?? false;
	}
}

if ( ! class_exists( 'WC_Admin_Settings' ) ) {
	// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound
	class WC_Admin_Settings {
		/**
		 * Errors added during a test.
		 *
		 * @var string[]
		 */
		public static $errors = array();

		public static function add_error( $text ) {
			self::$errors[] = $text;
		}
	}
}

if ( ! function_exists( '_n' ) ) {
	function _n( $single, $plural, $number, $domain = 'default' ) {
		return 1 === (int) $number ? $single : $plural;
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound
	class WP_Error {
		/**
		 * Code.
		 *
		 * @var string
		 */
		private $code;

		/**
		 * Message.
		 *
		 * @var string
		 */
		private $message;

		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
		}

		public function get_error_code() {
			return $this->code;
		}

		public function get_error_message() {
			return $this->message;
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( '__return_false' ) ) {
	function __return_false() {
		return false;
	}
}

$GLOBALS['wcssc_test_user_meta'] = array();

if ( ! function_exists( 'get_user_meta' ) ) {
	function get_user_meta( $user_id, $key = '', $single = false ) {
		return $GLOBALS['wcssc_test_user_meta'][ (int) $user_id ][ $key ] ?? ( $single ? '' : array() );
	}
}

if ( ! function_exists( 'update_user_meta' ) ) {
	function update_user_meta( $user_id, $key, $value, $prev_value = '' ) {
		$GLOBALS['wcssc_test_user_meta'][ (int) $user_id ][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_user_meta' ) ) {
	function delete_user_meta( $user_id, $key, $value = '' ) {
		unset( $GLOBALS['wcssc_test_user_meta'][ (int) $user_id ][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'wp_kses' ) ) {
	function wp_kses( $content, $allowed_html, $allowed_protocols = array() ) {
		return strip_tags( (string) $content, '<' . implode( '><', array_keys( (array) $allowed_html ) ) . '>' );
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component );
	}
}

if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://shop.test' . $path;
	}
}

if ( ! defined( 'WCSSC_URL' ) ) {
	define( 'WCSSC_URL', 'https://shop.test/wp-content/plugins/share-cart/' );
}

if ( ! defined( 'WCSSC_BASE_FILE' ) ) {
	define( 'WCSSC_BASE_FILE', dirname( __DIR__, 2 ) . '/woo-save-share-cart.php' );
}

if ( ! function_exists( 'plugin_basename' ) ) {
	function plugin_basename( $file ) {
		return basename( dirname( $file ) ) . '/' . basename( $file );
	}
}

if ( ! function_exists( 'number_format_i18n' ) ) {
	function number_format_i18n( $number, $decimals = 0 ) {
		return number_format( (float) $number, $decimals );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return (string) $url;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES );
	}
}

$GLOBALS['wcssc_test_user_id'] = 0;

if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id() {
		return (int) $GLOBALS['wcssc_test_user_id'];
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( $path = '' ) {
		return 'https://shop.test/wp-admin/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $args, $url = '' ) {
		return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( (array) $args );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES );
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text, $domain = 'default' ) {
		return esc_attr( $text );
	}
}

/*
 * Options writes, transients and Action Scheduler, recorded in globals.
 */
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $name, $value, $autoload = null ) {
		$GLOBALS['wcssc_test_options'][ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	function add_option( $name, $value = '', $deprecated = '', $autoload = null ) {
		if ( array_key_exists( $name, $GLOBALS['wcssc_test_options'] ) ) {
			return false;
		}
		$GLOBALS['wcssc_test_options'][ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $name ) {
		unset( $GLOBALS['wcssc_test_options'][ $name ] );
		return true;
	}
}

$GLOBALS['wcssc_test_transients'] = array();

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $name ) {
		return $GLOBALS['wcssc_test_transients'][ $name ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $name, $value, $expiration = 0 ) {
		$GLOBALS['wcssc_test_transients'][ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $name ) {
		unset( $GLOBALS['wcssc_test_transients'][ $name ] );
		return true;
	}
}

$GLOBALS['wcssc_test_actions'] = array();

if ( ! function_exists( 'as_enqueue_async_action' ) ) {
	function as_enqueue_async_action( $hook, $args = array(), $group = '' ) {
		$GLOBALS['wcssc_test_actions'][] = array( $hook, $args, $group );
		return count( $GLOBALS['wcssc_test_actions'] );
	}
}

/*
 * WordPress date functions. The bodies follow core's, so tests run the same
 * conversions; set the zone with the timezone_string or gmt_offset option.
 */
if ( ! function_exists( 'wp_timezone_string' ) ) {
	function wp_timezone_string() {
		$timezone_string = get_option( 'timezone_string' );

		if ( $timezone_string ) {
			return $timezone_string;
		}

		$offset  = (float) get_option( 'gmt_offset' );
		$hours   = (int) $offset;
		$minutes = ( $offset - $hours );

		$sign     = ( $offset < 0 ) ? '-' : '+';
		$abs_hour = abs( $hours );
		$abs_mins = abs( $minutes * 60 );

		return sprintf( '%s%02d:%02d', $sign, $abs_hour, $abs_mins );
	}
}

if ( ! function_exists( 'wp_timezone' ) ) {
	function wp_timezone() {
		return new DateTimeZone( wp_timezone_string() );
	}
}

if ( ! function_exists( 'wp_date' ) ) {
	function wp_date( $format, $timestamp = null, $timezone = null ) {
		$timestamp = null === $timestamp ? time() : (int) $timestamp;
		$timezone  = $timezone ? $timezone : wp_timezone();

		return date_create( '@' . $timestamp )->setTimezone( $timezone )->format( $format );
	}
}

if ( ! function_exists( 'get_gmt_from_date' ) ) {
	function get_gmt_from_date( $date_string, $format = 'Y-m-d H:i:s' ) {
		$datetime = date_create( $date_string, wp_timezone() );

		if ( false === $datetime ) {
			return gmdate( $format, 0 );
		}

		return $datetime->setTimezone( new DateTimeZone( 'UTC' ) )->format( $format );
	}
}

if ( ! function_exists( 'get_date_from_gmt' ) ) {
	function get_date_from_gmt( $date_string, $format = 'Y-m-d H:i:s' ) {
		$datetime = date_create( $date_string, new DateTimeZone( 'UTC' ) );

		if ( false === $datetime ) {
			return gmdate( $format, 0 );
		}

		return $datetime->setTimezone( wp_timezone() )->format( $format );
	}
}

if ( ! function_exists( 'wp_checkdate' ) ) {
	function wp_checkdate( $month, $day, $year, $source_date ) {
		return apply_filters( 'wp_checkdate', checkdate( $month, $day, $year ), $source_date );
	}
}
