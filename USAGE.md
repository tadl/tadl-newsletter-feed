# TADL Newsletter Feed user guide

Display the latest issue and links to previous issues from a newsletter JSON feed.

## Install

Install and activate [TADL Site Versions](https://wordpress.tools.tadl.org/plugins/tadl-site-versions) before activating TADL Newsletter Feed. This release requires WordPress 6.5 or later.

Download the ZIP from the [TADL Newsletter Feed catalog page](https://wordpress.tools.tadl.org/plugins/tadl-newsletter-feed). In WordPress, choose **Plugins → Add New Plugin → Upload Plugin**, select the ZIP, and choose **Install Now**. Select **Activate Plugin**.

## Add the newsletter to a page

1. In the WordPress dashboard, open **Settings → Newsletter Feed**.
2. Paste the public JSON feed URL for your newsletter and select **Save Changes**.
3. Copy `[wp_newsletter_feed]` from the settings screen. Paste it into a **Shortcode** block where the newsletter should appear and save the page.

The page shows the latest issue’s title, newsletter content, image when supplied, and a link to the original issue. **Previous newsletters** lists up to 500 older issues supplied by the feed, newest first. After 15 minutes, the next page render schedules a WordPress cron refresh while readers keep seeing the saved issue. Keep WordPress cron running. The first visit after removing the cache fetches the feed directly. During an outage the plugin retries after five minutes and can display a saved issue for up to one week.

The issue and archive headings default to level 2. If the shortcode is inside a section that already has a level 2 heading, use `[wp_newsletter_feed heading_level="3"]` so the headings fit the page outline.

When preparing a newsletter, supply alternative text for informative images and put event details and other essential text in the issue body. Describe any image-only links by their destination. Use headings in order and descriptive link text so readers can navigate the issue by headings and links.

## Updates

Open **Dashboard → Updates** and choose **Check again**. Select TADL Newsletter Feed when a newer release appears and choose **Update Plugins**. To receive automatic updates, use **Enable auto-updates** beside TADL Newsletter Feed under **Plugins → Installed Plugins**.
