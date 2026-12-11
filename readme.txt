=== TernPass ===
Contributors: ternpass
Tags: click fraud, bot protection, google ads, meta ads, ad fraud
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Filters bots and fake clicks on your ad traffic and sends filtered visitors to your safe page.

== Description ==

TernPass protects your ad budget from click fraud. Every visit coming to your site is checked by TernPass; bots, automation tools, data center traffic and ad spy tools are filtered out and sent to the safe page you prepared in the TernPass panel. Real visitors see your site as usual.

Reklam bütçenizi sahte tıklamalardan korur. Sitenize gelen her ziyaret TernPass ile denetlenir; botlar, otomasyon araçları, veri merkezi trafiği ve reklam casus araçları ayıklanır ve TernPass panelinde hazırladığınız güvenli sayfaya yönlendirilir. Gerçek ziyaretçiler sitenizi her zamanki gibi görür.

A TernPass account is required: https://ternpass.com

= Two modes =

* **JS mode (default):** Only the connection key is needed. The TernPass script is added to your pages and works with any page cache.
* **Server mode (optional):** Also enter the server secret. Visitors are checked on your server before the page is generated, so bots never see your content. Checked pages are excluded from page caching.

= External service =

This plugin sends visit data to the TernPass service (https://ternpass.com) to decide whether a visit is genuine: the visitor's IP address (server mode only), user agent, accept-language header, referrer and the visited URL. A salted hash of the IP is kept for 10 minutes for repeated-click detection. Each visit's IP address and verdict are also kept for 7 days so the site owner can see them in their TernPass dashboard, then deleted automatically. Terms: https://ternpass.com/kosullar — Privacy: https://ternpass.com/gizlilik

== Installation ==

1. Upload the plugin and activate it.
2. Go to Settings › TernPass and paste your connection key from TernPass panel › Entegrasyon.
3. (Optional) Paste the server secret for server mode.

== Frequently Asked Questions ==

= What happens if TernPass is unreachable? =

The visitor is let through (fail-open). Your site never goes down because of TernPass.

= Are logged-in editors filtered? =

No. Administrators and editors browsing their own site are never checked or counted.

= My site is behind a proxy or CDN. Is the visitor IP still correct? =

Cloudflare and your server's own reverse proxy (nginx, Apache, LiteSpeed on the same machine or private network) are detected automatically. If your site sits behind another proxy or CDN with public IP addresses (for example Sucuri or a cloud load balancer), add its addresses to wp-config.php so the plugin can trust the forwarded IP:

`define('TERNPASS_TRUSTED_PROXIES', '192.0.2.0/24,198.51.100.7');`

== Changelog ==

= 1.0.4 =
* Security: the visitor IP can no longer be faked with forwarded headers. CF-Connecting-IP and X-Forwarded-For are only read when the request really comes through Cloudflare or your own server's proxy.
* New: the TERNPASS_TRUSTED_PROXIES setting for sites behind another public proxy or CDN.

= 1.0.3 =
* Updated the External services section: each visit's IP address and verdict are now kept for 7 days so site owners can see them on the Visitors screen of their TernPass dashboard, then deleted automatically.

= 1.0.2 =
* Redirects now follow the destination chosen in your TernPass panel, including an optional gateway page that forwards real visitors to your main site while reviewers see your safe page.

= 1.0.1 =
* Script is loaded with wp_enqueue_script; server data is sanitized; safe page redirect uses wp_safe_redirect.

= 1.0.0 =
* First release.
