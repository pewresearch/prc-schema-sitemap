<?php
/**
 * Parse the date of a /sitemap-posts.xml?yyyy=&mm=&dd= request.
 *
 * Pure PHP only: vip-config/server-redirects.php loads this before WordPress
 * boots, and the plugin loads it for its own check after WordPress has a
 * database connection.
 *
 * @package PRC\Sitemap
 */

if ( ! function_exists( 'prc_sitemap_is_posts_sitemap_path' ) ) {
	/**
	 * Whether a request path is /sitemap-posts.xml, under any one-segment site prefix.
	 *
	 * @param string $request_path Request path without query string.
	 * @return bool
	 */
	function prc_sitemap_is_posts_sitemap_path( $request_path ) {
		return 1 === preg_match( '#^(?:/[^/]+)?/sitemap-posts\.xml$#', (string) $request_path );
	}
}

if ( ! function_exists( 'prc_sitemap_requested_date' ) ) {
	/**
	 * The day that a posts sitemap request asks for.
	 *
	 * The sitemap index links each day as yyyy=YYYY&mm=MM&dd=DD. A request
	 * without mm and dd is the index itself (all days, or one year) and is
	 * not a day request. A request with mm or dd is a day request, and the
	 * template answers 404 for every day request that is not a listed day.
	 * A day that is malformed, that the calendar does not have, or that is
	 * later than tomorrow in UTC can never be listed: the builder refuses
	 * dates after today in the site's time zone.
	 *
	 * @param array<string,mixed> $query_args The query args ($_GET).
	 * @param int                 $now        Unix time.
	 * @return string|false|null The day as Y-m-d. False when the request asks for a day that cannot be listed. Null when the request does not ask for a day.
	 */
	function prc_sitemap_requested_date( $query_args, $now ) {
		if ( ! array_key_exists( 'mm', $query_args ) && ! array_key_exists( 'dd', $query_args ) ) {
			return null;
		}

		$parts       = array();
		$max_lengths = array(
			'yyyy' => 4,
			'mm'   => 2,
			'dd'   => 2,
		);
		foreach ( $max_lengths as $key => $max_length ) {
			$value = $query_args[ $key ] ?? null;
			if ( ! is_string( $value ) || ! ctype_digit( $value ) ) {
				return false;
			}
			$length = strlen( $value );
			if ( $length > $max_length || ( 'yyyy' === $key && 4 !== $length ) ) {
				return false;
			}
			$parts[ $key ] = (int) $value;
		}

		if ( ! checkdate( $parts['mm'], $parts['dd'], $parts['yyyy'] ) ) {
			return false;
		}

		$date = sprintf( '%04d-%02d-%02d', $parts['yyyy'], $parts['mm'], $parts['dd'] );
		if ( $date > gmdate( 'Y-m-d', (int) $now + 86400 ) ) {
			return false;
		}

		return $date;
	}
}
