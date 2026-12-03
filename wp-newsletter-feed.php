<?php
/**
 * Plugin Name:       WP Newsletter Feed
 * Description:       Display the latest newsletter and an archive from a JSON feed.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Traverse Area District Library
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-newsletter-feed
 * Update URI:        https://wordpress.tools.tadl.org/plugins/wp-newsletter-feed
 */

namespace TADL\NewsletterFeed;

defined( 'ABSPATH' ) || exit;

( require __DIR__ . '/includes/tadl-plugin-updates.php' )( __FILE__ );

const VERSION = '0.1.0';
const SETTINGS_PAGE = 'wp-newsletter-feed';
const FEED_URL_OPTION = 'wp_newsletter_feed_url';
const SHORTCODE = 'wp_newsletter_feed';

require_once __DIR__ . '/includes/feed.php';

add_action( 'admin_menu', __NAMESPACE__ . '\\add_settings_page' );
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
		SETTINGS_PAGE,
		FEED_URL_OPTION,
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => __NAMESPACE__ . '\\sanitize_feed_url',
		)
	);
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
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Newsletter Feed', 'wp-newsletter-feed' ); ?></h1>
		<form action="options.php" method="post">
			<?php settings_fields( SETTINGS_PAGE ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wp_newsletter_feed_url"><?php esc_html_e( 'Feed URL', 'wp-newsletter-feed' ); ?></label></th>
					<td><input type="url" class="regular-text" id="wp_newsletter_feed_url" name="<?php echo esc_attr( FEED_URL_OPTION ); ?>" value="<?php echo esc_attr( get_option( FEED_URL_OPTION, '' ) ); ?>"></td>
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

function render_shortcode(): string {
	$feed_url = get_option( FEED_URL_OPTION, '' );
	if ( ! is_string( $feed_url ) || '' === $feed_url ) {
		return '';
	}

	$issues = cached_issues( $feed_url );
	if ( ! $issues ) {
		return '<p>' . esc_html__( 'Newsletters are currently unavailable.', 'wp-newsletter-feed' ) . '</p>';
	}

	$latest = array_shift( $issues );
	$body = newsletter_body( $latest['html'] );
	$image = $latest['image'];
	wp_enqueue_style( SETTINGS_PAGE, plugins_url( 'assets/newsletter-feed.css', __FILE__ ), array(), VERSION );

	ob_start();
	?>
	<div class="wp-newsletter-feed">
		<article class="wp-newsletter-feed__latest">
			<h2><?php echo esc_html( $latest['title'] ); ?></h2>
			<p><a href="<?php echo esc_url( $latest['url'] ); ?>"><?php esc_html_e( 'Open original newsletter', 'wp-newsletter-feed' ); ?></a></p>
			<?php if ( $image && ! body_has_image( $body, $image ) ) : ?>
				<p><img src="<?php echo esc_url( $image ); ?>" alt="" decoding="async"></p>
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
			<section class="wp-newsletter-feed__archive">
				<h2><?php esc_html_e( 'Previous newsletters', 'wp-newsletter-feed' ); ?></h2>
				<ul>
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
