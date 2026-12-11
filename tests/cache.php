<?php
/** Run against a disposable WordPress installation with Newsletter Feed active. */

namespace TADL\NewsletterFeed;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) || ! is_file( $argv[1] ) ) {
	exit( 1 );
}
require $argv[1];

function verify( bool $valid, string $message ): void {
	if ( ! $valid ) {
		throw new \RuntimeException( $message );
	}
}

$url = 'https://example.org/' . wp_generate_uuid4();
$key = cache_key( $url );
$previous = get_option( FEED_URL_OPTION );
$rows = array();
for ( $i = 0; $i < 30; ++$i ) {
	$rows[] = array(
		'title'        => 'Issue ' . $i,
		'url'          => $url . '/' . $i,
		'published_at' => '2026-01-01T00:00:00Z',
		'html'         => str_repeat( 'a', 10000 ),
	);
}
$rows[29]['published_at'] = '2026-01-01T00:00:00.123Z';
$calls = 0;
$offline = false;
$mock = static function ( $pre, $args, $requested ) use ( &$rows, &$calls, &$offline, $url ) {
	verify( $requested === $url, 'Use only the current synthetic URL.' );
	++$calls;
	if ( 1 === $calls ) {
		verify( array() === cached_issues( $url ) && 1 === $calls, 'An overlapping cold request must not start a second fetch.' );
	}
	if ( $offline ) {
		return new \WP_Error( 'offline' );
	}
	return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( $rows ) );
};
add_filter( 'pre_http_request', $mock, PHP_INT_MAX, 3 );

try {
	update_option( FEED_URL_OPTION, $url );
	$issues = cached_issues( $url );
	verify( 30 === count( $issues ) && 'Issue 29' === $issues[0]['title'], 'Sort fractional seconds precisely.' );
	verify( array( 'title', 'url' ) === array_keys( $issues[1] ), 'Archive rows should have only title and link.' );
	$record = get_transient( $key );
	verify( strlen( serialize( $record ) ) < 16000, 'Keep ordinary newsletters compact.' );
	wp_cache_flush_runtime();
	verify( $issues === cached_issues( $url ) && 1 === $calls, 'A second load reads persistent data.' );

	$record['fetched_at'] = time() - 901;
	set_transient( $key, $record, WEEK_IN_SECONDS );
	$offline = true;
	verify( $issues === cached_issues( $url ) && 1 === $calls, 'Do not block on stale data.' );
	verify( (bool) wp_next_scheduled( REFRESH_ACTION, array( $key ) ), 'Queue a refresh.' );
	wp_clear_scheduled_hook( REFRESH_ACTION, array( $key ) );
	do_action( REFRESH_ACTION, $key );
	verify( $issues === cached_issues( $url ) && 2 === $calls && ! wp_next_scheduled( REFRESH_ACTION, array( $key ) ), 'Back off after failure with the same data.' );
	delete_transient( $key . '_retry' );
	$offline = false;
	$rows[29]['html'] = str_repeat( 'É', 75000 );
	$rows = array_merge( $rows, array_fill( 0, 600, array( 'title' => 'Older', 'url' => $url ) ) );
	do_action( REFRESH_ACTION, $key );
	wp_cache_flush_runtime();
	$large = cached_issues( $url );
	verify( 501 === count( $large ) && $rows[29]['html'] === $large[0]['html'] && 3 === $calls, 'Persist an oversized latest issue and bound the archive.' );
	$parts = get_transient( $key )['parts'];
	verify( count( $parts ) > 1, 'Store a large feed in pieces.' );
	foreach ( $parts as $part ) {
		verify( strlen( serialize( get_transient( $part ) ) ) < 262144, 'Each piece fits the object cache.' );
	}
	delete_transient( $parts[0] );
	verify( $large === cached_issues( $url ) && 4 === $calls, 'Recover if a piece was evicted.' );
	verify( false === get_transient( $parts[1] ), 'Remove superseded pieces.' );
	$parts = get_transient( $key )['parts'];
	update_option( FEED_URL_OPTION, '' );
	do_action( REFRESH_ACTION, $key );
	verify( false === get_transient( $key ) && false === get_transient( $parts[0] ) && 4 === $calls, 'Discard old data and reject queued work after removal.' );
} finally {
	remove_filter( 'pre_http_request', $mock, PHP_INT_MAX );
	forget_feed( $url );
	if ( false === $previous ) {
		delete_option( FEED_URL_OPTION );
	} else {
		update_option( FEED_URL_OPTION, $previous );
	}
}
echo "Newsletter cache checks passed.\n";
