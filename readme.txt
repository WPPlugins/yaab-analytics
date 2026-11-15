=== Yaab Analytics ===
Contributors: paniz
Tags: analytics, statistics, heatmap, click tracking, funnels
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your WordPress site to Yaab: visitors, clicks, heatmap and funnels, with a Yaab menu and shortcuts to your dashboard right inside WordPress.

== Description ==

[Yaab](https://yaab.fr) is a simple web analytics service for people who are not analysts. It shows how many people visit your site, where they come from, what they click, where they get stuck, and whether they become customers. This plugin connects your WordPress site to it, without editing your theme or pasting code.

**What you get with Yaab**

* **Visitors and pages**: how many people visit, which pages they read, where they come from (search, social networks, direct, other sites).
* **Click tracking**: see which buttons and links get clicked, and choose the ones to follow with the point-and-click [tracking studio](https://yaab.fr/analytics), no code needed.
* **Heatmap**: see where visitors click and how far they scroll on each page.
* **Funnels**: follow a path (for example product page, cart, order) and find the step where visitors leave.
* **Privacy**: see the [privacy policy](https://yaab.fr/confidentialite) for what is collected and for how long.
* **Free plan available**: [see the plans](https://yaab.fr/tarifs).

**What the plugin adds to WordPress**

* A **Yaab** menu in the WordPress administration, and a **Yaab** shortcut in the top admin bar, that open your Yaab dashboard in one click (statistics, clicks, heatmap, funnels, tracking studio).
* A connection page showing whether tracking is active.
* The tracking script, added to every page of your site once you enter your tracking code and collector URL. If you download the plugin from your Yaab dashboard, both are already filled in.
* Suggested text for your site's privacy policy (Settings > Privacy).
* English and French interface.

A Yaab account is required. Nothing is added to your site until you enter your tracking code and collector URL in the plugin settings.

== Installation ==

1. Install and activate the plugin (or upload the ZIP downloaded from your Yaab dashboard, which is already configured for your site).
2. Open the **Yaab** menu in the WordPress administration.
3. If the fields are empty, enter the tracking code and the collector URL shown in your Yaab dashboard, then save.
4. Use the **Open my Yaab dashboard** button to see your statistics.

== Frequently Asked Questions ==

= Do I need a Yaab account? =

Yes. The tracking code and the collector URL come from your Yaab dashboard. There is a free plan.

= Where do I see my statistics? =

On yaab.fr, in your Yaab dashboard. The Yaab menu in WordPress and the admin bar shortcut open it in a new tab.

= Does the plugin contain API keys? =

No. It only stores your public tracking code and your collector URL.

= How do I turn tracking off? =

Empty the tracking code field and save, or deactivate the plugin.

= Is the plugin available in French? =

Yes. The French translation is bundled and is used automatically when your WordPress language is French.

== External services ==

This plugin connects to Yaab, a third-party web analytics service operated by the plugin's author. It is needed to measure the audience of your site.

Once the plugin is configured, each visitor's browser loads a script from https://yaab.fr and sends visit data to the collector URL you entered (a yaab.fr address, for example https://t.yaab.fr), on every page of the site's front end.

The data sent is: pages viewed, traffic source, clicks on tracked elements, device type, browser, language, approximate location (country, region, city), and pseudonymous visitor and session identifiers. These identifiers are stored in the visitor's browser (localStorage).

The menu, the admin bar shortcut and the buttons of the plugin only contain links to https://yaab.fr: the plugin sends nothing to Yaab from the administration.

* Service: https://yaab.fr
* Terms of service: https://yaab.fr/cgv
* Privacy policy: https://yaab.fr/confidentialite

== Changelog ==

= 1.1.0 =
* New: "Yaab" menu in the WordPress administration, with direct links to your Yaab dashboard (statistics, clicks, heatmap, funnels, tracking studio).
* New: "Yaab" shortcut in the admin bar and "Open Yaab" link in the plugins list.
* New: connection status on the settings page.
* New: suggested privacy policy text.
* New: French translation bundled; all texts are now translatable.
* The settings page moved from Settings > Yaab Analytics to the new Yaab menu.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Adds a Yaab menu with direct access to your dashboard. Your settings are kept.
