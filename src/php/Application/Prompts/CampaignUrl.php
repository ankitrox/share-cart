<?php
/**
 * Links from prompts to the plugin's website.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Prompts;

defined( 'ABSPATH' ) || exit;

/**
 * Builds links to the plugin's website with UTM tags that say which prompt was
 * clicked. Nothing is tracked on the site itself.
 */
final class CampaignUrl {

	const SITE = 'https://sharecart.ankitgade.in';

	const SOURCE = 'wp-admin';

	const CAMPAIGN = 'free-plugin';

	/**
	 * Site the links go to.
	 *
	 * @var string
	 */
	private $site;

	/**
	 * Constructor.
	 *
	 * @param string $site Site the links go to, without a trailing slash.
	 */
	public function __construct( string $site = self::SITE ) {
		$this->site = rtrim( $site, '/' );
	}

	/**
	 * Link to a page of the site.
	 *
	 * @param string $path    Path, e.g. "/pricing.html" or "/features/cart-builder/". The site
	 *                        has no clean URLs, so a page path without an extension
	 *                        or a trailing slash gets ".html" ("/pricing" becomes "/pricing.html").
	 * @param string $medium  Where the link is, e.g. the prompt id or "plugins-action".
	 * @param string $content Optional: which link of the prompt, e.g. "learn-more".
	 */
	public function url( string $path, string $medium, string $content = '' ): string {
		$path     = '/' . ltrim( $path, '/' );
		$fragment = '';

		$hash = strpos( $path, '#' );
		if ( false !== $hash ) {
			$fragment = substr( $path, $hash );
			$path     = substr( $path, 0, $hash );
		}

		$path = self::page_path( $path );

		$args = array(
			'utm_source'   => self::SOURCE,
			'utm_medium'   => $medium,
			'utm_campaign' => self::CAMPAIGN,
		);

		if ( '' !== $content ) {
			$args['utm_content'] = $content;
		}

		$url = $this->site . $path . ( false === strpos( $path, '?' ) ? '?' : '&' ) . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ) . $fragment;

		/**
		 * Filters a link from an admin prompt to the plugin's website.
		 *
		 * @since 3.1.2
		 *
		 * @param string $url     Link.
		 * @param string $path    Path on the site.
		 * @param string $medium  Where the link is.
		 * @param string $content Which link of the prompt.
		 */
		return (string) apply_filters( 'wcssc_campaign_url', $url, $path, $medium, $content );
	}

	/**
	 * Adds ".html" to a page path that has no extension and no trailing slash,
	 * keeping any query string.
	 *
	 * @param string $path Path, maybe with a query string.
	 */
	private static function page_path( string $path ): string {
		$query = '';
		$mark  = strpos( $path, '?' );
		if ( false !== $mark ) {
			$query = substr( $path, $mark );
			$path  = substr( $path, 0, $mark );
		}

		if ( '/' !== substr( $path, -1 ) && '' === pathinfo( $path, PATHINFO_EXTENSION ) ) {
			$path .= '.html';
		}

		return $path . $query;
	}
}
