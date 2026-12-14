# TLDers Affiliate Link Manager

Cloaked affiliate links (/go/slug), redirect types, rel attributes and click tracking. Shortcode: [tlders_link slug="..."]text[/tlders_link]

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress) **0.4.0 or newer**, which must be installed and active first.

**Requirements:** WordPress 6.5+, PHP 8.0+.

## Free and Pro
Everything above is free and complete. [TLDers Pro](https://tlders.com/) adds three features, through hooks in this plugin:
- **Geo-targeted redirects:** send visitors from chosen countries to a different URL.
- **A/B split testing:** rotate weighted destinations on one link and compare their clicks.
- **Click reports:** clicks per day, top links and referring sites, with CSV export.

Without Pro, links redirect exactly as before.

**Hooks** (version 0.2.0):
- `tlders_link_destination` now also receives `$counted`, which tells you whether the click was counted.
- `tlders_link_meta_box_rows` and `tlders_link_saved` let you add fields to the link editor.
- Destinations changed by a filter must still use http or https.

## Your data
Deleting the plugin keeps links and clicks, unless **Delete a TLDers plugin's data when the plugin is deleted** is ticked on the TLDers dashboard. See `uninstall.php`.

## Install
Copy this folder to `wp-content/plugins/tlders-affiliate-links/` (the folder must be named `tlders-affiliate-links`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.

Settings: **wp-admin → TLDers**.
