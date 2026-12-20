=== Yaab: Tracking Plan, Analytics, Heatmap & Funnels ===
Contributors: paniz
Tags: tracking plan, tag manager, analytics, heatmap, funnels
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

No-code tracking plan for WordPress: Yaab scans your page, you pick what to track. Analytics, heatmap and funnels included.

== Description ==

[Yaab](https://yaab.net) is a simple analytics service you can talk to: ask in plain words where your visitors come from or what they click, and Yaab answers. It is built around a **no-code tracking plan**: it scans your pages, you pick the buttons, forms and links worth following, and Yaab does the tagging. This plugin connects your WordPress site to it in one click, without editing your theme or pasting code.

**What you get with Yaab**

* **Chat**: ask a question about your site (where visitors come from, which pages they read, what they click) and get the answer, with a figure or a chart. Available in English and French.
* **Tracking plan, without code**: Yaab scans your page, you pick the buttons, forms and links to follow, and it sets up the tagging for you. No tag manager, no developer. [See how](https://yaab.net/plan-de-taggage).
* **Visitors and pages**: how many people visit, which pages they read, where they come from (search, social networks, direct, other sites).
* **Click tracking**: see which buttons and links get clicked, and what each one brings.
* **Heatmap**: see where visitors click and how far they scroll on each page.
* **Funnels**: follow a path (for example product page, cart, order) and find the step where visitors leave.
* **Privacy**: see the [privacy policy](https://yaab.net/confidentialite) for what is collected and for how long.
* **Free plan available**: [see the plans](https://yaab.net/tarifs).

**What the plugin adds to WordPress**

* A **Yaab** menu in the WordPress administration, and a **Yaab** shortcut in the top admin bar, that open your Yaab dashboard in one click (tracking plan, statistics, clicks, heatmap, funnels).
* A connection page with a **Connect to Yaab** button: you confirm on Yaab and come back to WordPress, connected. Nothing to copy or paste. It also shows whether tracking is active.
* The tracking script, added to every page of your site once your site is connected. You can still enter the tracking code and the collector URL by hand, and if you download the plugin from your Yaab dashboard, both are already filled in.
* Suggested text for your site's privacy policy (Settings > Privacy).
* English and French interface.

A Yaab account is required (free up to 500 views a month, no credit card). Nothing is added to your site until you connect it.

== Installation ==

1. Install and activate the plugin (or upload the ZIP downloaded from your Yaab dashboard, which is already configured for your site).
2. Open the **Yaab** menu in the WordPress administration.
3. Create your free Yaab account if you do not have one, then click **Connect to Yaab**. Confirm on Yaab: you come back to WordPress, connected. (If you prefer, open "Enter the 2 identifiers by hand" and paste the tracking code and the collector URL shown in your Yaab dashboard.)
4. Use the **Open my Yaab dashboard** button to see your statistics and ask the chat your first question.

== Frequently Asked Questions ==

= Do I need a Yaab account? =

Yes. Your site is linked to your account when you click **Connect to Yaab**. There is a free plan (up to 500 views a month).

= Where do I see my statistics? =

In your Yaab dashboard (yaab.net, or yaab.fr in French), where you can also ask the chat questions. The Yaab menu in WordPress and the admin bar shortcut open it in a new tab.

= Does the plugin contain API keys? =

No. It only stores your public tracking code and your collector URL.

= How do I turn tracking off? =

Empty the tracking code field and save, or deactivate the plugin.

= Is the plugin available in French? =

Yes. The French translation is bundled and is used automatically when your WordPress language is French.

== External services ==

To count your visitors, this plugin uses Yaab, a service we run (yaab.fr, and yaab.net for the English site). In practice: when someone visits your site, their browser sends a few details about the visit to Yaab.

**What is sent, for each visit:** the page viewed, where the visitor came from, clicks on the buttons you track, device and browser type, language, and approximate country, region and city. The visitor also gets an anonymous number, kept in their browser, so they can be recognised from one page to the next. No name, no email.

**When:** on every page of your site, as soon as the plugin is set up (once your site is connected). Until then, nothing is sent.

**If you use the Yaab cookie banner:** your site checks from time to time (at most every 10 minutes) whether the banner is on. This check only sends your tracking code and your site address, no visitor data.

**From the WordPress admin:** its menus and buttons are links to yaab.fr (yaab.net if your WordPress is in English). When you click “Connect to Yaab”, you confirm on Yaab, then the plugin sends a one-time code to yaab.fr to receive your tracking code. Nothing else is sent.

* Service: [yaab.fr](https://yaab.fr) (French) and [yaab.net](https://yaab.net) (English)
* Terms of service: [yaab.fr/cgv](https://yaab.fr/cgv), [yaab.net/cgv](https://yaab.net/cgv)
* Privacy policy: [yaab.fr/confidentialite](https://yaab.fr/confidentialite), [yaab.net/confidentialite](https://yaab.net/confidentialite)

== Screenshots ==

1. The Yaab menu in WordPress: the connection page. Create your account (free up to 500 views a month), connect your site in one click, then check. The picture shows the Yaab chat answering a question.
2. The Yaab chat on yaab.net (not inside WordPress): ask a question about your site in plain words and get the answer, here where your visitors come from.
3. The Yaab dashboard on yaab.net: visitors, pages and traffic sources.
4. The Yaab dashboard on yaab.net: which buttons and links your visitors click.
5. The Yaab dashboard on yaab.net: funnels, to find the step where visitors leave.

== Changelog ==

= 1.3.1 =
* English WordPress sites now load the tracking script from yaab.net instead of yaab.fr.
* New connection-page picture: the Yaab chat answering a question (separate English and French images), and Yaab-style link arrows.
* Tested with WordPress 7.2 and PHP 7.4 to 8.5.

= 1.3.0 =
* One-click connection: a "Connect to Yaab" button replaces copying the tracking code. Yaab asks you to confirm, then brings you back to WordPress. Entering the two identifiers by hand is still possible.
* English WordPress sites are sent to yaab.net (account, billing and e-mails in English); other languages to yaab.fr.

= 1.2.1 =
* New 3-step connection page: create your Yaab account (free up to 500 views a month), copy the 2 identifiers, check. The plugin verifies the tracking code with Yaab.

= 1.2.0 =
* Cookie banner: when it is switched on in Yaab, third-party service scripts (Google Tag Manager, Analytics, Clarity, Hotjar, advertising pixels, social network widgets) only run after the visitor accepts.
* The protection script loads first in the `<head>` and the `<script src>` tags of known services are rewritten automatically. Nothing to configure.

= 1.1.4 =
* Visits from logged-in administrators are no longer counted.

= 1.1.2 =
* The tracking plan comes first in the name, description, menu and screenshots.
* New first screenshot showing the plugin inside WordPress.
* The "Tracking studio" link is now called "Tracking plan".

= 1.1.1 =
* Clearer plugin name and description (analytics, heatmap, funnels, tracking plan).
* Screenshots added; links in the readme are now clickable.

= 1.1.0 =
* New: "Yaab" menu in the WordPress administration, with direct links to your Yaab dashboard (tracking plan, statistics, clicks, heatmap, funnels).
* New: "Yaab" shortcut in the admin bar and "Open Yaab" link in the plugins list.
* New: connection status on the settings page.
* New: suggested privacy policy text.
* New: French translation bundled; all texts are now translatable.
* The settings page moved from Settings > Yaab Analytics to the new Yaab menu.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.2 =
Tracking plan highlighted in the menu and on the plugin page. No change to your settings.

= 1.1.1 =
New name and description, screenshots. No change to your settings.

= 1.1.0 =
Adds a Yaab menu with direct access to your dashboard. Your settings are kept.
