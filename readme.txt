=== RB Site Kit ===
Contributors: bignall
Tags: share buttons, social sharing, support, privacy policy, footer links
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.2.9
License: GPLv2 or later

Share links, automatic social posts, a "Support my work" box, and draft legal pages with footer links.

== Description ==

* **Share links** after posts (or any post type): Facebook, X, Bluesky, Threads, LinkedIn, Pinterest, WhatsApp, Reddit and email, plus Copy link and the phone's own share sheet. Plain links: no scripts from the networks and no tracking. Use [rbsk_share] or the "Share links" block in templates.
* **Share tags** (Open Graph and X cards) so shared links show the title, excerpt and featured image. Skipped when an SEO plugin writes its own.
* **Automatic social posts**: share new posts and items when they're published, and one post or reviewed Recommendation Shelf item each day from a rotation that doesn't repeat for a set number of days. Posts straight to Bluesky (app password, with a link card) and Mastodon (access token), and to a signed webhook for Zapier, Make or n8n (Facebook, Instagram, LinkedIn, Pinterest, X). Item posts use their reviewed social posts, link to the item's page and carry your disclosure. A preview of the next daily post, Check buttons that post nothing, and a log. Off until you turn it on.
* **Support my work**: a box with up to eight support options (name, amount, link, icon), a link to your support page and a small note. Options without a link show "Link coming soon". Add it after posts, or with [rbsk_support], [rbsk_support compact="1"], [rbsk_support_link] or the "Support box" block.
* **Legal pages**: makes starting drafts of a Privacy Policy, Terms of Use, Affiliate Disclosure and Accessibility Statement from a few details (who runs the site, mailing list service, analytics, payment services, affiliate programs). Existing pages are used, never changed. They are plain-language starting points, not legal advice.
* **Footer links** to the published legal pages and your support page: [rbsk_legal_links] or [rbsk_legal_links items="1" link_class="your-link-class"] inside your own footer list, or the "Legal links" block, or a setting that prints them at the bottom of every page.
* **Store button text** for FluentCart: change "Buy Now" for each product (for example "Support Now" on a support subscription) or for every product, on product pages, product cards and the Buy Now block. The screen-reader label changes too.
* Styles follow Automatic.css variables when present. Built on WP Foundation.

Settings → Site Kit.

== External services ==

Automatic social posts are off until you turn them on. Then, for each post shared, RB Site Kit sends the post's title, excerpt or social text, hashtags, link and featured image to the networks you set up: Bluesky (https://bsky.social or your own server; terms https://bsky.social/about/support/tos, privacy https://bsky.social/about/support/privacy-policy), your Mastodon server, and your webhook address. Nothing else is sent anywhere.

== Changelog ==

= 0.2.9 =
* Colours: --rbsk-accent, --rbsk-bg, --rbsk-border and --rbsk-radius set on :root now restyle the support box, share links and legal box, as the stylesheet says. Before, the plugin's own defaults on each box won, so only a rule on the box itself worked. Rules on the box still work.
* Recommendation Shelf: uses its current names (items are bignall_rs_item, social posts come from BignallRS\Social) instead of the PickShelf ones. Tested up to WordPress 7.2.

= 0.2.8 =
* Support box: quieter but still noticeable. A paler background, smaller description and "More ways to support" text, and tighter spacing. On wide screens the box is only as wide as its text and sits in the middle.

= 0.2.7 =
* Works with Recommendation Shelf (formerly Where to Buy): its items can be shared and posted to social networks as before. Sites that chose to share Where to Buy items keep sharing them once Recommendation Shelf is installed.

= 0.2.6 =
* Support box: the coffee cup icon is replaced by a gift. Buttons that used the coffee cup show the gift automatically.

= 0.2.5 =
* Support box: links to your own site (such as a product page) now open in the same tab. Links to other sites still open in a new tab.

= 0.2.4 =
* New Store tab: change FluentCart's "Buy Now" button text for each product, or for every product. The screen-reader label changes with it. Developers can use the rbsk_buy_button_label filter.

= 0.2.3 =
* Fixed: the Social posting settings page showed a PHP error in 0.2.2.
* The release build now checks every PHP file for syntax errors first.

= 0.2.2 =
* Webhook data adds linkedin_text: the longer post in LinkedIn's "little text" format, with ( ) # @ and the other reserved characters escaped so LinkedIn accepts it.

= 0.2.1 =
* Webhook data ready for Instagram, Threads and Pinterest: instagram_image_url (a JPEG in a shape Instagram accepts, made once from the featured image), instagram_text ("link in bio"), threads_text, pinterest_title and pinterest_description, plus the image's size and alt text.
* Mastodon's server defaults to mastodon.social. A Bluesky handle without a dot means name.bsky.social.

= 0.2.0 =
* Automatic social posts (Settings → Site Kit → Social posting): on publish and daily, to Bluesky, Mastodon and a signed webhook, with a preview, connection checks and a log. Where to Buy items are posted only when their social posts are reviewed (Where to Buy 0.12.0+).
* Built on WP Foundation 0.1.7 (DailyJob, Webhook, Rotation).

= 0.1.3 =
* Privacy Policy draft only mentions comments when visitors can leave them.
* Legal links mark the page you're on with aria-current="page".

= 0.1.2 =
* Terms of Use and Affiliate Disclosure drafts: recommendations include things you would be willing to use, not only things you use or made.
* Uses the released WP Foundation 0.1.6.

= 0.1.1 =
* [rbsk_legal_links items="1" link_class="…"] prints only the list items, for a footer list you built yourself.
* Privacy Policy draft: mailing list wording fits any service, including FluentCRM on another site.
* Styles hold up against themes and page builders that colour every link in the post body.

= 0.1.0 =
* First version: share links and share tags, support box, legal page drafts and footer links.
