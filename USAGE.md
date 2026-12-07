# WP Newsletter Feed user guide

Display the latest issue and links to previous issues from a newsletter JSON feed.

## Install

Install and activate [WP Site Versions](https://wordpress.tools.tadl.org/plugins/wp-site-versions) before activating WP Newsletter Feed. This release requires WordPress 6.5 or later.

Download the published ZIP from this catalog page. In WordPress, choose **Plugins → Add New Plugin → Upload Plugin**, select the ZIP, and choose **Install Now**. Select **Activate Plugin**.

## Add the newsletter to a page

1. In the WordPress dashboard, open **Settings → Newsletter Feed**.
2. Paste the public JSON feed URL and select **Save Changes**. For Suttons Bay-Bingham District Library, use `https://feeds.tools.tadl.org/newsletter.json?library=sbbdl`.
3. Copy `[wp_newsletter_feed]` from the settings screen. Paste it into a **Shortcode** block where the newsletter should appear and save the page.

The page shows the latest issue’s title, newsletter content, image when supplied, and a link to the original issue. **Previous newsletters** lists the older issues supplied by the feed, newest first. The shortcode updates as issues arrive in the feed.

The issue and archive headings default to level 2. If the shortcode is inside a section that already has a level 2 heading, use `[wp_newsletter_feed heading_level="3"]` so the headings fit the page outline.

When preparing a newsletter, supply alternative text for informative images and put event details and other essential text in the issue body. Describe any image-only links by their destination. Use headings in order and descriptive link text so readers can navigate the issue by headings and links.

## Updates

Install and activate WP Site Versions before updating an existing installation to WP Newsletter Feed 0.1.3 or later.

Open **Dashboard → Updates** and choose **Check again**. Select WP Newsletter Feed when a newer release appears and choose **Update Plugins**. To receive automatic updates, use **Enable auto-updates** beside WP Newsletter Feed under **Plugins → Installed Plugins**.
