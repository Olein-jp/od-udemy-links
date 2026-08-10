=== OD Udemy Links ===
Contributors: olein
Tags: udemy, coupons, redirects, course links
Requires at least: 5.9
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage stable Udemy coupon links and redirect visitors to the URL active for each configured path.

== Description ==

OD Udemy Links separates links published in posts, patterns, email, and social media from changing Udemy coupon URLs.

Redirect rules are managed from **Settings → Udemy Links**. Each rule has:

* A management name
* A relative path
* A coupon destination URL
* An optional fallback URL
* An optional start and end time
* An enabled state

The shared base path defaults to `go/udemy` and can be changed to a path such as `coupon/udemy`.

For example, two coupons can be available for the same course at the same time through independent stable URLs:

* `/coupon/udemy/wpb/custom/`
* `/coupon/udemy/wpb/limited/`

Rules sharing the same relative path act as a scheduled link lane. The rule with the latest active start time is selected. If no rule in that lane is active, its configured fallback URL is used.

Settings are stored in one WordPress option. The plugin does not register public or private custom post types. No real coupon data, credentials, or API secrets are stored in this repository.

== Installation ==

1. Upload the plugin directory to `/wp-content/plugins/`.
2. Activate OD Udemy Links.
3. Open **Settings → Udemy Links** in WordPress admin.
4. Configure the shared base path.
5. Add one or more redirect rules.
6. Replace direct Udemy links in posts, patterns, email, and social profiles with the stable URLs shown in the settings screen.

== Rule selection ==

Dates are evaluated using the WordPress site timezone. Start and end times are inclusive.

Different relative paths work independently and can be active in parallel. Rules with the same relative path can be used to schedule future replacements without changing the public URL.

If periods for the same path overlap, the rule with the latest start time is selected. Empty start or end values mean that side of the period is unrestricted.

When no destination is currently active, the fallback URL from the matching path is used. An unknown path returns a WordPress 404 response.

== Privacy and external services ==

This plugin does not call Udemy APIs and does not send administrator data to an external service. Visitors are redirected to the URLs configured by an administrator. Those destination sites may apply their own privacy policies.

== Changelog ==

= 0.1.3 =
* Automatically refreshed rewrite rules after plugin updates so existing affected sites recover without resaving permalinks.

= 0.1.2 =
* Fixed rewrite rules not being refreshed when the shared base path is saved for the first time.

= 0.1.1 =
* Replaced course and coupon custom post types with an Options API redirect rule list.
* Added a settings screen for the shared base path and redirect rules.
* Added independent and scheduled stable URL paths.
* Added automatic migration of version 0.1.0 course and coupon data.

= 0.1.0 =
* Initial course and coupon management screens.
* Stable `/go/udemy/{slug}/` redirects.
* Scheduled coupon selection with referral URL fallback.
