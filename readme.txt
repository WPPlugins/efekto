=== Efekto ===
Contributors: lemonagency
Tags: meta pixel, conversion tracking, lead tracking, woocommerce, ads
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds your Efekto brand's Meta Pixel tracking code and automatic conversion events to WordPress - no code to copy.

== Description ==

Efekto (https://efekto.ai) creates and runs Facebook and Instagram ads for small businesses. When your ads send people to your own WordPress site, Facebook needs a tracking code on the site to see who sent an enquiry and to show your ads to similar people.

This plugin does it for you:

* adds the Facebook tracking code (Meta Pixel) of the brand you connected in Efekto, with PageView,
* counts sent forms automatically (any form, plus Contact Form 7, Elementor, WPForms, Gravity Forms and Ninja Forms) as Lead,
* counts taps on phone numbers, email addresses and WhatsApp links as Contact, and Calendly / Booksy / Google Calendar booking links as Schedule,
* in a WooCommerce store also sends ViewContent, AddToCart, InitiateCheckout and Purchase (with order value and currency),
* never adds a second copy of the same tracking code when another plugin already prints it.

You need an Efekto account. The plugin talks to efekto.ai only from the WordPress dashboard and WP-Cron (to fetch your pixel id once a day and to confirm the plugin is installed); your visitors' browsers only load Facebook's own script (and, in stores with Google Ads set up in Efekto, Google's tag).

= External services =

This plugin connects to:

* **Efekto** (https://efekto.ai) - to fetch your brand's pixel id and settings and to confirm the plugin is working. Sent: your site address, plugin/WordPress/PHP versions, whether WooCommerce is active. Terms: https://efekto.ai/terms, privacy: https://efekto.ai/privacy.
* **Meta (Facebook)** - visitors' browsers load https://connect.facebook.net/en_US/fbevents.js and send page and conversion events to Meta. Meta's terms: https://www.facebook.com/legal/terms, privacy: https://www.facebook.com/privacy/policy.
* **Google Ads** (WooCommerce stores only, and only when the brand has a Google Ads account set up in Efekto) - visitors' browsers load Google's tag https://www.googletagmanager.com/gtag/js and send add to cart, checkout and purchase conversions (order value, currency and order number) to Google Ads. The code is part of this plugin; Efekto only provides the conversion ids. It starts only after the Facebook tracking code is on, so it follows the same cookie consent. Google's terms: https://policies.google.com/terms, privacy: https://policies.google.com/privacy.

If your site uses a cookie consent tool, set it to block the Facebook tracking code until the visitor agrees; the Google code waits for it.

== Installation ==

1. In WordPress go to Plugins → Add New, search for "Efekto", click Install Now, then Activate (or upload the zip from Efekto).
2. In the WordPress menu click "Efekto", then "Connect to Efekto".
3. Log in to Efekto, choose your brand and click "Connect". You are back in WordPress and the tracking code is on your site.

If the button doesn't work (for example the dashboard is behind extra protection), open Efekto, click "Show the connection code" next to the tracking code and paste it in the "Connection code" field.

= Connecting from Efekto in two clicks =

Efekto can also install and connect the plugin for you: in Efekto click "Connect WordPress", log in to your own WordPress and approve the connection on the standard WordPress screen ("Authorize Application"). This creates a WordPress Application Password that Efekto uses once - only to check that your account is an administrator, install and activate this plugin and connect it. Efekto deletes that Application Password right after it finishes and does not store it. Nothing else on your site is changed. You can always install the plugin yourself instead.

== Frequently Asked Questions ==

= I already have a Facebook pixel plugin =

If it prints the same pixel id, Efekto doesn't add a second copy - it only adds the automatic events. If it prints a different pixel, both will work; remove the old one if you no longer need it.

= What does the plugin add to the REST API? =

Two endpoints, available only to administrators (manage_options): `POST /wp-json/efekto/v1/connect` saves the connection code and `GET /wp-json/efekto/v1/status` shows whether the site is connected. Efekto uses them only during the two-click connection described above.

= What happens when I disconnect or delete the plugin? =

The tracking code disappears from your site and Efekto stops counting the site as connected. Deleting the plugin removes all of its settings.

== Changelog ==

= 1.2.1 =
* The duplicate pixel guard now uses the WordPress 6.9 template enhancement output buffer; the plugin no longer opens its own output buffer.

= 1.2.0 =
* Online stores: purchases (with value, currency and order number), add to cart and checkout are also sent to the store's Google Ads account set up by Efekto. The Google code ships with the plugin (Efekto only sends the conversion ids) and waits for cookie consent the same way as the Facebook code.
* Google Shopping: the plugin adds the Google domain verification tag to the page head when the store sends its products to Google through Efekto.

= 1.1.0 =
* Two-click connection from Efekto (WordPress Application Passwords): administrator-only REST endpoints to connect the plugin.
* Plugin name shortened to "Efekto"; updates now come from WordPress.org.

= 1.0.1 =
* Product view, checkout and purchase events are no longer lost when a cookie banner turns the tracking code on after the page has loaded.

= 1.0.0 =
* First version: connect with one click, Facebook tracking code, automatic Lead/Contact/Schedule events, WooCommerce events.
