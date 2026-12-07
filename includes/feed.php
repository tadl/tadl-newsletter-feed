<?php

namespace TADL\NewsletterFeed;

defined( 'ABSPATH' ) || exit;

function web_url( $value ): string {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$value = trim( $value );
	$parts = wp_parse_url( $value );
	if ( empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	return esc_url_raw( $value, array( 'http', 'https' ) );
}

function cached_issues( string $url ): array {
	$key = 'wp_newsletter_feed_' . hash( 'sha256', $url );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$issues = fetch_issues( $url );
	if ( null === $issues ) {
		$last_good = get_transient( $key . '_last_good' );
		$issues = is_array( $last_good ) ? $last_good : array();
		set_transient( $key, $issues, 5 * MINUTE_IN_SECONDS );
		return $issues;
	}

	set_transient( $key . '_last_good', $issues, WEEK_IN_SECONDS );
	set_transient( $key, $issues, 15 * MINUTE_IN_SECONDS );
	return $issues;
}

function fetch_issues( string $url ): ?array {
	$max_bytes = 2 * MB_IN_BYTES;
	$response  = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 5,
			'redirection'         => 3,
			'limit_response_size' => $max_bytes + 1,
			'headers'             => array( 'Accept' => 'application/json' ),
		)
	);
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}

	$body = wp_remote_retrieve_body( $response );
	if ( strlen( $body ) > $max_bytes ) {
		return null;
	}
	$entries = json_decode( $body );
	if ( ! is_array( $entries ) ) {
		return null;
	}

	$issues = array();
	foreach ( $entries as $position => $entry ) {
		if ( ! is_object( $entry ) ) {
			continue;
		}
		$title = is_string( $entry->title ?? null ) ? trim( wp_strip_all_tags( $entry->title ) ) : '';
		$issue_url = web_url( $entry->url ?? null );
		if ( '' === $title || '' === $issue_url ) {
			continue;
		}

		$published = $entry->published_at ?? null;
		$date = is_string( $published ) && false === strpos( $published, "\0" ) ? \DateTimeImmutable::createFromFormat( DATE_ATOM, $published ) : false;
		$issues[] = array(
			'title'     => $title,
			'url'       => $issue_url,
			'published' => $date ? $date->getTimestamp() : PHP_INT_MIN,
			'position'  => $position,
			'html'      => is_string( $entry->html ?? null ) ? $entry->html : '',
			'summary'   => is_string( $entry->summary ?? null ) ? $entry->summary : '',
			'image'     => web_url( $entry->image ?? null ),
			'image_alt' => is_string( $entry->image_alt ?? null ) ? sanitize_text_field( $entry->image_alt ) : '',
		);
	}

	if ( $entries && ! $issues ) {
		return null;
	}

	usort(
		$issues,
		static function ( array $first, array $second ): int {
			return ( $second['published'] <=> $first['published'] ) ?: ( $first['position'] <=> $second['position'] );
		}
	);
	return $issues;
}

function newsletter_body( string $html, string $image, string $image_alt ): string {
	$language = array( 'lang' => true, 'dir' => true );
	$tags = array_fill_keys( array( 'p', 'br', 'strong', 'em', 'b', 'i', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'blockquote', 'span' ), $language );
	$tags['a'] = array( 'href' => true, 'title' => true ) + $language;
	$tags['img'] = array( 'src' => true, 'alt' => true, 'title' => true ) + $language;
	$body = trim( force_balance_tags( wp_kses( $html, $tags, array( 'http', 'https', 'mailto', 'tel' ) ) ) );
	// Mail templates sometimes leave empty anchors that become unnamed tab stops.
	$body = trim( preg_replace( '~<a\b(?:[^>"\x27]++|"[^"]*"|\x27[^\x27]*\x27)*>\s*</a>~i', '', $body ) ?? $body );
	if ( '' === $image || '' === $image_alt ) {
		return $body;
	}

	$images = new \WP_HTML_Tag_Processor( $body );
	while ( $images->next_tag( 'IMG' ) ) {
		if ( web_url( $images->get_attribute( 'src' ) ) === $image && '' === trim( (string) $images->get_attribute( 'alt' ) ) ) {
			$images->set_attribute( 'alt', $image_alt );
		}
	}
	return $images->get_updated_html();
}

function body_has_image( string $body, string $image ): bool {
	$tags = new \WP_HTML_Tag_Processor( $body );
	while ( $tags->next_tag( 'IMG' ) ) {
		if ( web_url( $tags->get_attribute( 'src' ) ) === $image ) {
			return true;
		}
	}
	return false;
}
