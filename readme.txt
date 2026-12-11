=== TADL Newsletter Feed ===
Requires at least: 6.5
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 0.1.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display the latest newsletter and an archive from a JSON feed.

== Description ==

For setup and instructions, visit https://wordpress.tools.tadl.org/plugins/tadl-newsletter-feed.

== Changelog ==

= 0.1.7 =
* Serve the latest saved newsletter during a background refresh and prevent duplicate downloads.
* Store large issues in smaller cache entries, retain links for up to 500 earlier issues, and sort timestamps with fractional seconds.
* Share catalog update checks and verify downloaded ZIPs against the published SHA-256 checksum.

= 0.1.6 =
* Use a TADL URL for newsletter settings and redirect existing settings bookmarks.

= 0.1.5 =
* Rename the plugin to TADL Newsletter Feed and adopt the `tadl-newsletter-feed` package slug.

= 0.1.4 =
* Confirm compatibility with WordPress 7.2.

= 0.1.3 =
* Require WP Site Versions and WordPress 6.5 or later.

= 0.1.2 =
* Improve issue and archive semantics, keyboard focus, link purpose, image alternatives, and feed URL guidance.

= 0.1.1 =
* Enforce the 2 MiB feed limit before parsing and continue to serve the last successful response.

= 0.1.0 =
* Add a feed URL setting and the [wp_newsletter_feed] shortcode for the latest newsletter and its archive.
