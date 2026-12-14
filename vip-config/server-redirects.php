<?php
/**
 * Server redirects owned by @prc/schema-sitemap.
 *
 * Pure PHP only — loaded from vip-config before WordPress boots.
 * No WordPress APIs, Composer autoload, or plugin bootstrap.
 *
 * Handles:
 * - /sitemap-posts.xml day requests whose date can never be listed (malformed, not on the calendar, or in the future) → 404
 *
 * Day requests with a well-formed date go on to WordPress, where
 * PRC_Sitemap::reject_unlisted_date_request() answers 404 for unlisted days
 * before the theme and init run.
 *
 * @package PRC\Sitemap
 */

if ( ! function_exists( 'prc_schema_sitemap_server_redirects' ) ) {
	/**
	 * Run sitemap-owned pre-WordPress exits.
	 *
	 * @param string $http_host    Request host.
	 * @param string $request_uri  Full request URI (path + query).
	 * @param string $full_url     Absolute URL built from host + URI.
	 * @param string $request_path Request path without query string.
	 * @return void
	 */
	function prc_schema_sitemap_server_redirects( $http_host, $request_uri, $full_url, $request_path ) {
		unset( $http_host, $request_uri, $full_url );

		require_once dirname( __DIR__ ) . '/includes/sitemap-date-request.php';
		if ( ! prc_sitemap_is_posts_sitemap_path( $request_path ) ) {
			return;
		}
		if ( false !== prc_sitemap_requested_date( $_GET, time() ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		http_response_code( 404 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'X-Robots-Tag: noindex' );
		header( 'X-PRC-Sitemap-Reject: invalid-date' );
		echo 'Not Found';
		exit;
	}
}
