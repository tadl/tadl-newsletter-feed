<?php
/**
 * Plugin Name:       TADL Newsletter Feed
 * Description:       Display the latest newsletter and an archive from a JSON feed.
 * Version:           0.1.7
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  tadl-site-versions
 * Author:            Traverse Area District Library
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-newsletter-feed
 * Update URI:        https://wordpress.tools.tadl.org/plugins/tadl-newsletter-feed
 */

namespace TADL\NewsletterFeed;

defined( 'ABSPATH' ) || exit;

( require __DIR__ . '/includes/tadl-plugin-updates.php' )( __FILE__ );

const VERSION = '0.1.7';
const SETTINGS_PAGE = 'tadl-newsletter-feed';
const SETTINGS_GROUP = 'wp-newsletter-feed';
const FEED_URL_OPTION = 'wp_newsletter_feed_url';
const SHORTCODE = 'wp_newsletter_feed';

require_once __DIR__ . '/includes/feed.php';
require_once __DIR__ . '/includes/cache.php';
register_deactivation_hook( __FILE__, static function (): void {
	wp_unschedule_hook( REFRESH_ACTION );
} );

add_action( 'admin_menu', __NAMESPACE__ . '\\add_settings_page' );
add_action( 'admin_menu', __NAMESPACE__ . '\\redirect_legacy_settings' );
add_action( 'admin_init', __NAMESPACE__ . '\\register_settings' );
add_action( 'init', __NAMESPACE__ . '\\register_shortcode' );

function add_settings_page(): void {
	add_options_page(
		__( 'Newsletter Feed', 'wp-newsletter-feed' ),
		__( 'Newsletter Feed', 'wp-newsletter-feed' ),
		'manage_options',
		SETTINGS_PAGE,
		__NAMESPACE__ . '\\render_settings_page'
	);
}

function register_settings(): void {
	register_setting(
		SETTINGS_GROUP,
		FEED_URL_OPTION,
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => __NAMESPACE__ . '\\sanitize_feed_url',
		)
	);
}

function redirect_legacy_settings(): void {
	global $pagenow;
	if ( 'options-general.php' !== $pagenow || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'wp-newsletter-feed' !== ( $_GET['page'] ?? '' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$args = array( 'page' => SETTINGS_PAGE );
	if ( 'true' === ( $_GET['settings-updated'] ?? '' ) ) {
		$args['settings-updated'] = 'true';
	}
	if ( wp_safe_redirect( add_query_arg( $args, admin_url( 'options-general.php' ) ) ) ) {
		exit;
	}
}

function sanitize_feed_url( $value ): string {
	if ( is_string( $value ) && '' === trim( $value ) ) {
		return '';
	}

	$url = web_url( $value );
	if ( $url && wp_http_validate_url( $url ) ) {
		return $url;
	}

	add_settings_error(
		FEED_URL_OPTION,
		'invalid_feed_url',
		__( 'Enter a public HTTP or HTTPS URL for the newsletter feed.', 'wp-newsletter-feed' )
	);
	return (string) get_option( FEED_URL_OPTION, '' );
}

function render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$invalid = in_array( 'invalid_feed_url', array_column( get_settings_errors( FEED_URL_OPTION ), 'code' ), true );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Newsletter Feed', 'wp-newsletter-feed' ); ?></h1>
		<form action="options.php" method="post">
			<?php settings_fields( SETTINGS_GROUP ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wp_newsletter_feed_url"><?php esc_html_e( 'Feed URL', 'wp-newsletter-feed' ); ?></label></th>
					<td>
						<input type="url" class="regular-text" id="wp_newsletter_feed_url" name="<?php echo esc_attr( FEED_URL_OPTION ); ?>" value="<?php echo esc_attr( get_option( FEED_URL_OPTION, '' ) ); ?>" aria-describedby="wp-newsletter-feed-url-help<?php echo $invalid ? ' setting-error-invalid_feed_url' : ''; ?>" <?php echo $invalid ? 'aria-invalid="true"' : ''; ?>>
						<p id="wp-newsletter-feed-url-help" class="description"><?php esc_html_e( 'Enter a public HTTP or HTTPS URL for the newsletter JSON feed.', 'wp-newsletter-feed' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wp-newsletter-feed-shortcode"><?php esc_html_e( 'Shortcode', 'wp-newsletter-feed' ); ?></label></th>
					<td>
						<input type="text" class="regular-text code" id="wp-newsletter-feed-shortcode" value="<?php echo esc_attr( '[' . SHORTCODE . ']' ); ?>" aria-describedby="wp-newsletter-feed-shortcode-help" readonly>
						<p class="description" id="wp-newsletter-feed-shortcode-help"><?php esc_html_e( 'Save the feed URL, then paste this shortcode into a Shortcode block on your newsletter page.', 'wp-newsletter-feed' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function register_shortcode(): void {
	add_shortcode( SHORTCODE, __NAMESPACE__ . '\\render_shortcode' );
}

function render_shortcode( $attributes = array() ): string {
	$feed_url = get_option( FEED_URL_OPTION, '' );
	if ( ! is_string( $feed_url ) || '' === $feed_url ) {
		return '';
	}

	$issues = cached_issues( $feed_url );
	if ( ! $issues ) {
		return '<p>' . esc_html__( 'Newsletters are currently unavailable.', 'wp-newsletter-feed' ) . '</p>';
	}

	$attributes = shortcode_atts( array( 'heading_level' => '2' ), $attributes, SHORTCODE );
	$level = filter_var( $attributes['heading_level'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 2, 'max_range' => 6 ) ) );
	$heading = 'h' . ( $level ?: 2 );
	$id = wp_unique_id( 'wp-newsletter-feed-' );
	$latest = array_shift( $issues );
	$image = $latest['image'];
	$image_alt = $latest['image_alt'] ?? '';
	$body = newsletter_body( $latest['html'], $image, $image_alt );
	wp_enqueue_style( 'wp-newsletter-feed', plugins_url( 'assets/newsletter-feed.css', __FILE__ ), array(), VERSION );

	ob_start();
	?>
	<div class="wp-newsletter-feed">
		<article class="wp-newsletter-feed__latest" aria-labelledby="<?php echo esc_attr( $id . '-latest' ); ?>">
			<<?php echo $heading; ?> id="<?php echo esc_attr( $id . '-latest' ); ?>"><?php echo esc_html( $latest['title'] ); ?></<?php echo $heading; ?>>
			<p><a id="<?php echo esc_attr( $id . '-original' ); ?>" class="wp-newsletter-feed__original" href="<?php echo esc_url( $latest['url'] ); ?>" aria-labelledby="<?php echo esc_attr( $id . '-original ' . $id . '-latest' ); ?>"><?php esc_html_e( 'Open original newsletter', 'wp-newsletter-feed' ); ?></a></p>
			<?php if ( $image && ! body_has_image( $body, $image ) ) : ?>
				<p><img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>" decoding="async"></p>
			<?php endif; ?>
			<div class="wp-newsletter-feed__body">
				<?php if ( '' !== $body ) : ?>
					<?php echo $body; // Sanitized and balanced in newsletter_body(). ?>
				<?php elseif ( '' !== $latest['summary'] ) : ?>
					<p><?php echo esc_html( $latest['summary'] ); ?></p>
				<?php endif; ?>
			</div>
		</article>
		<?php if ( $issues ) : ?>
			<section class="wp-newsletter-feed__archive" aria-labelledby="<?php echo esc_attr( $id . '-archive' ); ?>">
				<<?php echo $heading; ?> id="<?php echo esc_attr( $id . '-archive' ); ?>"><?php esc_html_e( 'Previous newsletters', 'wp-newsletter-feed' ); ?></<?php echo $heading; ?>>
				<ul role="list">
					<?php foreach ( $issues as $issue ) : ?>
						<li><a href="<?php echo esc_url( $issue['url'] ); ?>"><?php echo esc_html( $issue['title'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
