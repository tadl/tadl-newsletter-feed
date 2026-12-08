<?php
/** Run against a disposable WordPress installation with TADL Newsletter Feed active. */

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) || ! is_file( $argv[1] ) ) {
	fwrite( STDERR, "Usage: php tests/accessibility.php /path/to/wordpress/wp-load.php\n" );
	exit( 1 );
}

require $argv[1];

if ( ! shortcode_exists( 'wp_newsletter_feed' ) ) {
	throw new RuntimeException( 'Activate TADL Newsletter Feed before running this check.' );
}

function check( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$url   = 'https://example.org/newsletters.json';
$image = 'https://example.org/cover.png';
$items = array(
	array(
		'title'     => 'Latest issue',
		'url'       => 'https://example.org/latest',
		'image'     => $image,
		'image_alt' => 'Map of the book sale',
		'html'      => '<p>Also in <span lang="es">español</span><a href="https://example.org/empty"></a></p><img src="' . $image . '" alt="">',
	),
	array( 'title' => 'Previous issue', 'url' => 'https://example.org/previous' ),
);

wp_using_ext_object_cache( true );
add_filter( 'pre_option_wp_newsletter_feed_url', static function () use ( $url ) { return $url; } );
add_filter(
	'pre_http_request',
	static function () use ( &$items ) {
		return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( $items ) );
	}
);
$body = do_shortcode( '[wp_newsletter_feed heading_level="3"]' );
$tags = new WP_HTML_Tag_Processor( $body );
check( $tags->next_tag( 'H3' ), 'Use the requested heading level.' );
$heading_id = $tags->get_attribute( 'id' );
check( $tags->next_tag( 'A' ), 'Render a link to the original issue.' );
check( $tags->get_attribute( 'id' ) . ' ' . $heading_id === $tags->get_attribute( 'aria-labelledby' ), 'Include the issue title in the original link name.' );
check( $tags->next_tag( 'SPAN' ) && 'es' === $tags->get_attribute( 'lang' ), 'Preserve the language of a passage.' );
check( $tags->next_tag( 'IMG' ) && 'Map of the book sale' === $tags->get_attribute( 'alt' ), 'Apply feed-provided alt text to the matching inline image.' );
check( $tags->next_tag( 'H3' ), 'Use the same level for the archive heading.' );
check( 1 === substr_count( $body, '<img' ), 'Render the shared image once.' );
check( false === strpos( $body, 'https://example.org/empty' ), 'Remove empty links from the feed body.' );

$key = 'wp_newsletter_feed_' . hash( 'sha256', $url );
delete_transient( $key );
$items[0]['html'] = '';
$standalone = new WP_HTML_Tag_Processor( do_shortcode( '[wp_newsletter_feed]' ) );
check( $standalone->next_tag( 'H2' ), 'Keep the default heading level for existing shortcodes.' );
check( $standalone->next_tag( 'IMG' ) && 'Map of the book sale' === $standalone->get_attribute( 'alt' ), 'Use the alt text on a standalone cover.' );

delete_transient( $key );
$items[0]['html'] = '<img src="' . $image . '" alt="Publisher description">';
$authored = new WP_HTML_Tag_Processor( do_shortcode( '[wp_newsletter_feed]' ) );
check( $authored->next_tag( 'IMG' ) && 'Publisher description' === $authored->get_attribute( 'alt' ), 'Preserve authored alternative text.' );

echo "Newsletter accessibility markup checks passed.\n";
