# TADL Newsletter Feed

TADL Newsletter Feed adds one **Settings → Newsletter Feed** screen and a `[wp_newsletter_feed]` shortcode. It displays the latest issue with an archive of older issues from a public newsletter JSON feed.

## Feed format

Use a JSON array of newsletter objects. Each issue needs a `title` and an absolute `url` to the original issue. Use `published_at` in ISO 8601 format with a time zone for newest-first sorting. Issues without a valid date follow dated issues and retain their feed order.

The latest issue can supply `html` for the body and `image` for its image. Supply `image_alt` when the image adds information. If the image is in the body, it stays in its original position and any authored alternative text takes precedence. Provide `alt` for other images in the body, using an empty `alt` for decorative images. Use heading levels below the issue title and `lang` for passages in another language. `summary` provides plain text when the body is empty. The shortcode lists older issues as title links.

The plugin caches the latest issue and up to 500 earlier links. After 15 minutes an uncached page render schedules a background refresh with WP-Cron. If the feed fails, it retries after 5 minutes and can serve the last successful response for up to a week.

## Development

Run PHP lint on the source and test the catalog-generated ZIP in the local WordPress site. In **Settings → Newsletter Feed**, save a JSON feed URL and add the shortcode to a test page. Check the latest issue and the archive on a wide screen and a phone-size viewport.

Run `php tests/accessibility.php /path/to/wordpress/wp-load.php` against the disposable WordPress fixture to check headings, link names, language changes and feed-supplied alternatives.

Run `php tests/cache.php /path/to/wordpress/wp-load.php` in the disposable fixture with database-backed transients to check concurrent fetches, recovery, large issues and source removal.

Keep `tadl-wordpress.json` in sync with runtime files. For a release, update the header and `VERSION` in the main plugin file, the stable tag, the tested WordPress version, and the changelog. [TADL WordPress development guide](https://github.com/tadl/TADLWordpress/blob/main/AGENTS.md)

## License

[GNU General Public License v2.0 or later](https://www.gnu.org/licenses/gpl-2.0.html)
