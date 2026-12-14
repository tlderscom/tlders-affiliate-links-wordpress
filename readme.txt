=== TLDers Affiliate Link Manager ===
Contributors: tlders
Tags: affiliate links, link cloaking, redirect, click tracking, pretty links
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Requires Plugins: tlders-core
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Short, tracked affiliate links like /go/bluehost, with redirect types, nofollow and sponsored attributes, and privacy-friendly click counts.

== Description ==

* **Cloaked links:** `/go/your-link` redirects to the affiliate URL with a 301, 302 or 307 redirect. The prefix can be changed.
* **Link attributes:** nofollow, sponsored and new-tab, with defaults for new links. The `[tlders_link]` shortcode applies them for you.
* **Click tracking:** clicks per link, with bots and your own logged-in visits left out. No IP addresses are stored: only a salted daily hash, to count unique visitors.
* **Works with every TLDers plugin:** hosting providers, deals and banners get tracked `/go/` links automatically.

= TLDers Pro =

Everything above is free and complete. The optional TLDers Pro add-on adds:
* geo-targeted redirects
* A/B split testing of destinations
* click reports with CSV export

Pro prompts appear only on TLDers screens and can be dismissed.

= Your data =

Deleting the plugin keeps your links and click log unless you tick **Delete a TLDers plugin's data when the plugin is deleted** on the TLDers dashboard first.

= External services =

This plugin does not contact any external service. Visitors are redirected to the destination URLs you enter.

== Changelog ==

= 0.2.2 =
* Filter and escape output (WordPress.org plugin review).
* Requires TLDers Core 0.4.0.

= 0.2.1 =
* Tested with WordPress 7.1. Code fixes found by Plugin Check.

= 0.2.0 =
* Free vs Pro: Pro feature declarations, plus hooks for the link editor and destination.
* Redirect destinations must use http or https, even when changed by a filter.
* Requires TLDers Core 0.3.0.

= 0.1.0 =
* First release.
