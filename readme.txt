=== Doupple AI Visibility Tracker ===
Contributors: doupple
Tags: ai, chatgpt, perplexity, referrals, bots
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See how visitors and bots arrive from AI assistants like ChatGPT, Perplexity, Gemini, and Claude.

== Description ==

Doupple AI Visibility Tracker shows you how AI assistants send traffic to your WordPress site. It is a companion to your SEO plugin, so it works alongside Yoast SEO, Rank Math, and AIOSEO without changing your SEO settings.

Free features:

* **AI referral tracking:** counts real visits from ChatGPT, Perplexity, Gemini, and Claude, and shows your top 5 landing pages. Retention can be set to 7, 14, 30, or 90 days.
* **AI bot logging:** records visits from AI crawlers such as GPTBot, ClaudeBot, OAI-SearchBot, and PerplexityBot. Retention can be set to 7, 14, 30, or 90 days.
* **Data retention controls:** choose 7, 14, 30, or 90 days for AI referral data and bot logs.
* **Training bot blocking:** one checkbox blocks AI training crawlers. It adds rules to robots.txt and returns a 403 to bots that ignore robots.txt. AI search bots stay allowed.

Your data stays on your own site. The plugin does not send anything to outside servers.

= Important limits =

* Some AI apps hide the referrer, so referral counts are a minimum.
* Bots served from a page cache (WP Rocket, LiteSpeed Cache) or a CDN (Cloudflare) may never reach WordPress, so they are not logged.
* User agents can be faked. Logged bot names are what the visitor claimed to be.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate the plugin.
3. View your stats under Tools > AI Visibility.
4. To block training bots, go to Settings > Doupple AI Visibility Tracker and tick the box.

== Frequently Asked Questions ==

= Does it slow down my site? =

The tracker sends one small request for each visit that comes from an AI assistant, and a daily cleanup job. Nothing runs on pages that visitors without an AI referrer see.

= Will it conflict with my SEO plugin? =

No. It does not create sitemaps, meta tags, or canonical URLs.

= Where is the data stored? =

In two custom tables in your WordPress database. Uninstalling the plugin from the Plugins screen deletes both tables and its settings.

= Does it track visitors personally? =

No. It stores the AI engine name, the page path, the referrer's domain, and a timestamp. It does not store IP addresses or user accounts.

== Changelog ==

= 1.0.0 =
* First release. AI referral tracking, AI bot logging, training bot blocking, and a stats page under Tools.

== Upgrade Notice ==

= 1.0.0 =
First release.

