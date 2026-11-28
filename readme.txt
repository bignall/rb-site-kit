=== RB Site Kit ===
Contributors: bignall
Tags: share buttons, social sharing, support, privacy policy, footer links
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.1.3
License: GPLv2 or later

Share links, a "Support my work" box, and draft legal pages with footer links.

== Description ==

* **Share links** after posts (or any post type): Facebook, X, Bluesky, Threads, LinkedIn, Pinterest, WhatsApp, Reddit and email, plus Copy link and the phone's own share sheet. Plain links: no scripts from the networks and no tracking. Use [rbsk_share] or the "Share links" block in templates.
* **Share tags** (Open Graph and X cards) so shared links show the title, excerpt and featured image. Skipped when an SEO plugin writes its own.
* **Support my work**: a box with up to eight support options (name, amount, link, icon), a link to your support page and a small note. Options without a link show "Link coming soon". Add it after posts, or with [rbsk_support], [rbsk_support compact="1"], [rbsk_support_link] or the "Support box" block.
* **Legal pages**: makes starting drafts of a Privacy Policy, Terms of Use, Affiliate Disclosure and Accessibility Statement from a few details (who runs the site, mailing list service, analytics, payment services, affiliate programs). Existing pages are used, never changed. They are plain-language starting points, not legal advice.
* **Footer links** to the published legal pages and your support page: [rbsk_legal_links] or [rbsk_legal_links items="1" link_class="your-link-class"] inside your own footer list, or the "Legal links" block, or a setting that prints them at the bottom of every page.
* Styles follow Automatic.css variables when present. Built on WP Foundation.

Settings → Site Kit.

== Changelog ==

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
