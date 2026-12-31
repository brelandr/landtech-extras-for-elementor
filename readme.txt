=== LandTech Extras for Elementor ===

Contributors: brelandr
Tags: elementor, pdf, accessibility, gallery, comparison-table
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 3.0.19
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Free Elementor widgets for PDF embed, comparison tables, FAQ and recipe schema, filterable galleries, and a table of contents.

== Description ==

**Embed a PDF, compare plans, add FAQ and recipe schema, filter a gallery, and build a table of contents. Every widget here is free — nothing on this list is locked.**

LandTech Extras for Elementor is a complete, actively maintained Elementor addon. If you built pages with the original Elementor Extras (by Namogo) and lost access to those widgets, this is the drop-in replacement — existing templates using slugs like `ee-calendar`, `posts-extra`, and `ee-gallery` keep working after you switch.

**Everything listed below is free.** Optional API keys (Google Maps, Snazzy Maps, Instagram) live under Elementor Extras → APIs. Full documentation: [extrasforelementor.com/docs](https://extrasforelementor.com/docs/?utm_source=wordpress.org&utm_medium=readme&utm_campaign=3.0.19).

**Content Cloner.** Enable post types under **Elementor Extras → Content Cloner**, then choose **Clone** from the content list or the standard editor. Clones are drafts, reuse media, and leave the original untouched.

**WooCommerce Product Parts.** With WooCommerce active, use free Elementor widgets for product title, price, rating, image, descriptions, add-to-cart, and configurable product tabs with display conditions — build a single-product template without another WooCommerce widget plugin.

**Agent abilities (optional).** On WordPress 6.9+, administrators can enable Elementor Extras → Advanced → Agent abilities so a connected MCP client can draft pages with LandTech widgets. Off by default; no automatic publishing and no bundled AI provider.

**[Try it instantly — no install required →](https://playground.wordpress.net/?blueprint-url=https://plugins.svn.wordpress.org/landtech-extras-for-elementor/assets/blueprints/blueprint.json)**

== Optional Premium add-on ==

This plugin is complete on its own. **LandTech Extras for Elementor Premium** is a separate paid plugin (header/footer builder, content templates, forms, WooCommerce extras, AI workspace, and more). It does not unlock anything already here.

**[Upgrade to Premium →](https://landtechwebdesigns.com/product/extras-for-elementor/?utm_source=wordpress.org&utm_medium=readme&utm_campaign=3.0.19)**

Add-on catalog: [extrasforelementor.com/docs/premium](https://extrasforelementor.com/docs/premium/?utm_source=wordpress.org&utm_medium=readme&utm_campaign=3.0.19).

== Widgets and extensions ==

Find widgets in the Elementor panel under **LandTech Extras for Elementor**. Slugs match the upstream Elementor Extras fork for easier migration (for example `ee-calendar`, `posts-extra`, `ee-gallery`).

Highlights include PDF Embed, Comparison Table, FAQ Accordion and FAQ Schema, Filterable Gallery, Table of Contents, Posts Extra layouts, Calendar (iCal, The Events Calendar, WooCommerce Bookings), Lottie, Video Playlist, Google Map (Google or OpenStreetMap), Newsletter Signup, Content Cloner, and free WooCommerce product parts.

Editor extensions add display conditions (time, URL, cookies, business hours), parallax, sticky elements, shape dividers, and tooltips. Disable unused widgets under **Elementor → LandTech Extras → Widgets** to speed up the editor.

Full widget slug list and extension notes: see `changelog.txt` in the plugin package or the documentation site.

== Screenshots ==

1. Enable or disable individual LandTech Extras widgets from Elementor → LandTech Extras.
2. Editor extensions such as display conditions, sticky elements, parallax, and tooltips.
3. Optional API keys for Google Maps, Snazzy Maps, Instagram, and BYOK LLM credentials.
4. LandTech Extras widgets appear in the Elementor panel under the LandTech Extras category.

== Installation ==

1. Install and activate **Elementor**.
2. Install and activate **LandTech Extras for Elementor** from WordPress.org.
3. Edit pages with Elementor and use **LandTech Extras** widgets and extensions.

**External services and bundled libraries.** Features you enable may contact third-party APIs (Google Maps, Instagram, Open-Meteo, Mailchimp, YouTube, Vimeo, and others) or load user-provided URLs. Bundled JavaScript libraries ship under `assets/lib/`. Full disclosure with Terms of Service and Privacy Policy links: read `external-services.txt` in this plugin folder.

Build notes for minified assets: run `npm run build:assets` from the plugin root after `npm install` when `SCRIPT_DEBUG` is false. Details are in `changelog.txt` under **Development (archive)**.

== Frequently Asked Questions ==

= Does this plugin require Elementor? =

Yes. It requires the free [Elementor](https://wordpress.org/plugins/elementor/) page builder (3.5.0 or later).

= Can I use this without Elementor Pro? =

Yes. All free widgets and extensions work without Elementor Pro.

= How do I disable widgets I don't use? =

Go to **Elementor → LandTech Extras** and uncheck widgets or extensions you do not need.

= Is this affiliated with Namogo or Elementor Ltd.? =

No. Independent GPLv3 continuation of Elementor Extras, maintained by Land Tech Web Designs.

= Is this a replacement for Elementor Extras? =

Yes. Widget type slugs are preserved so existing Elementor JSON keeps working after you switch plugins.

= Does this plugin require the Premium add-on? =

No. Premium is optional and adds separate capabilities.

= How do I duplicate a post or page? =

Enable post types under **Elementor Extras → Content Cloner**, then use **Clone** on the content list or in the editor.

= How do I get a Google Maps API key? =

Follow Google's [Maps JavaScript API key guide](https://developers.google.com/maps/documentation/javascript/get-api-key) and save it under **Elementor → LandTech Extras → APIs**.

== Upgrade Notice ==

= 3.0.19 =
Posts Extra adds a Pro-free latest/related query fallback for Content Template related blocks. Please update.

== Security research ==

Thanks to kta1kri for coordinated disclosure on Lottie, SVG, and unsafe link handling (3.0.11+) and follow-up hardening.

== Changelog ==

= 3.0.19 =
* Add: Posts Extra now offers a narrow latest/related query fallback when Elementor Pro is inactive. Related posts match the current post's chosen taxonomy terms and exclude the current post; no terms falls back to recent posts of the same type.
* Fix: Posts Extra loop grids now reserve the responsive column gap without adding it to the percentage column width, so desktop 3-up and tablet 2-up rows keep their intended columns instead of wrapping the last card. A responsive row-gap keeps wrapped tablet and mobile rows spaced.
* Fix: When Elementor Pro is not loaded (including a WP-CLI request that skips it), the plugin no longer reads an undefined ELEMENTOR_PRO_VERSION constant during its load-time version check.
* Fix: The bundled One Page Nav Playground demo now includes the three `.ltxe-opn-demo-sec` target sections its selector expects.

Older releases and the archived upgrade notices are in `changelog.txt` in the plugin package.

== Support ==

Documentation: [extrasforelementor.com/docs](https://extrasforelementor.com/docs/?utm_source=wordpress.org&utm_medium=readme&utm_campaign=3.0.19). Contact: **sales@landtechwebdesigns.com** or [landtechwebdesigns.com](https://landtechwebdesigns.com/).

== Credits ==

Developed by **Land Tech Web Designs, Corp.**
