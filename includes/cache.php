<?php

namespace TADL\NewsletterFeed;

defined( 'ABSPATH' ) || exit;

const REFRESH_ACTION = 'wp_newsletter_feed_refresh';
const CACHE_PART_BYTES = 192 * 1024;

add_action( REFRESH_ACTION, __NAMESPACE__ . '\\refresh_feed' );
add_action( 'update_option_' . FEED_URL_OPTION, __NAMESPACE__ . '\\forget_feed' );
add_action( 'delete_option', static function ( $option ): void {
	if ( FEED_URL_OPTION === $option ) {
		forget_feed( get_option( FEED_URL_OPTION, '' ) );
	}
} );

function cache_key( string $url ): string {
	return 'wp_newsletter_feed_' . hash( 'sha256', $url );
}

function forget_feed( $url ): void {
	if ( ! is_string( $url ) || '' === $url ) {
		return;
	}
	$key = cache_key( $url );
	wp_clear_scheduled_hook( REFRESH_ACTION, array( $key ) );
	$record = get_transient( $key );
	delete_transient( $key );
	delete_transient( $key . '_retry' );
	delete_transient( $key . '_last_good' );
	delete_parts( $record );
}

function delete_parts( $record ): void {
	foreach ( $record['parts'] ?? array() as $part ) {
		delete_transient( $part );
	}
}

/** Keep ordinary feeds in a single value. Write large feeds in parts before publishing their index. */
function store_issues( string $key, array $issues ): void {
	$record = array( 'fetched_at' => time(), 'issues' => $issues );
	if ( strlen( serialize( $record ) ) > CACHE_PART_BYTES ) {
		$json = wp_json_encode( $issues );
		if ( false === $json ) {
			return;
		}
		unset( $record['issues'] );
		$prefix = $key . '_' . wp_generate_uuid4() . '_';
		foreach ( str_split( $json, CACHE_PART_BYTES ) as $i => $bytes ) {
			$part = $prefix . $i;
			// Prefix each ASCII JSON fragment so it cannot look like a serialized option.
			if ( ! set_transient( $part, '.' . $bytes, WEEK_IN_SECONDS ) ) {
				delete_parts( $record );
				return;
			}
			$record['parts'][] = $part;
		}
	}
	$previous = get_transient( $key );
	if ( set_transient( $key, $record, WEEK_IN_SECONDS ) ) {
		delete_parts( $previous );
	} else {
		delete_parts( $record );
	}
}

function read_issues( $record ): ?array {
	if ( ! isset( $record['fetched_at'] ) || $record['fetched_at'] + WEEK_IN_SECONDS <= time() ) {
		return null;
	}
	if ( isset( $record['issues'] ) ) {
		return $record['issues'];
	}
	$json = '';
	foreach ( $record['parts'] as $part ) {
		$value = get_transient( $part );
		if ( ! is_string( $value ) ) {
			return null;
		}
		$json .= substr( $value, 1 );
	}
	return json_decode( $json, true );
}

function cached_issues( string $url ): array {
	$key = cache_key( $url );
	$record = get_transient( $key );
	$issues = read_issues( $record );
	if ( null !== $issues && $record['fetched_at'] + 15 * MINUTE_IN_SECONDS > time() ) {
		return $issues;
	}
	if ( get_transient( $key . '_retry' ) ) {
		return $issues ?? array();
	}
	if ( null === $issues ) {
		return refresh_feed( $key );
	}
	if ( ! wp_next_scheduled( REFRESH_ACTION, array( $key ) ) ) {
		wp_schedule_single_event( time(), REFRESH_ACTION, array( $key ) );
	}
	return $issues;
}

function refresh_feed( string $key ): array {
	$url = get_option( FEED_URL_OPTION, '' );
	if ( ! is_string( $url ) || '' === $url || cache_key( $url ) !== $key ) {
		return array();
	}
	$release = acquire_refresh_lock( $key . '_lock' );
	if ( ! $release ) {
		return read_issues( get_transient( $key ) ) ?? array();
	}
	try {
		$record = get_transient( $key );
		$previous = read_issues( $record );
		if ( get_transient( $key . '_retry' ) || ( null !== $previous && $record['fetched_at'] + 15 * MINUTE_IN_SECONDS > time() ) ) {
			return $previous ?? array();
		}
		$issues = fetch_issues( $url );
		if ( $url !== get_option( FEED_URL_OPTION, '' ) ) {
			return array();
		}
		if ( null === $issues ) {
			set_transient( $key . '_retry', 1, 5 * MINUTE_IN_SECONDS );
			return $previous ?? array();
		}
		store_issues( $key, $issues );
		return $issues;
	} finally {
		$release();
	}
}

/** Claim an expiring lease using the unique option name, independently of the object cache. */
function acquire_refresh_lock( string $name ): ?\Closure {
	global $wpdb;
	$table = $wpdb->options;
	$token = ( time() + MINUTE_IN_SECONDS ) . ':' . wp_generate_uuid4();
	$inserted = $wpdb->query(
		$wpdb->prepare( 'INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s)', $table, $name, $token, 'no' )
	);
	if ( 1 !== $inserted ) {
		$old = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $table, $name ) );
		if ( ! is_string( $old ) || (int) $old >= time() ||
			1 !== $wpdb->update( $table, array( 'option_value' => $token ), array( 'option_name' => $name, 'option_value' => $old ) ) ) {
			return null;
		}
	}
	return static function () use ( $wpdb, $table, $name, $token ): void {
		$wpdb->delete( $table, array( 'option_name' => $name, 'option_value' => $token ) );
	};
}
