=== OD Udemy Links ===
Contributors: olein
Tags: udemy, coupons, redirects, course links
Requires at least: 5.9
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage stable links for Udemy courses and automatically redirect visitors to an active coupon or a course-specific fallback URL.

== Description ==

OD Udemy Links separates links in posts and patterns from changing Udemy coupon URLs.

Each course receives a stable URL:

`https://example.com/go/udemy/course-slug/`

The stable URL redirects with HTTP 302 to:

1. The active coupon URL when the current site-local time is inside its configured period.
2. The course-specific fallback URL when no coupon is active.

The fallback URL is entered as a complete URL, so it can retain a Udemy referral code or other course-specific parameters.

Course and coupon data is stored in the WordPress database. No real course URLs, coupon codes, credentials, or API secrets are stored in this repository.

== Installation ==

1. Upload the plugin directory to `/wp-content/plugins/`.
2. Activate OD Udemy Links.
3. Open **Udemy講座** in WordPress admin.
4. Add a course with a stable slug, Udemy course URL, and fallback URL.
5. Add one or more scheduled coupons for the course.
6. Replace direct Udemy links in posts, patterns, email, and social profiles with the stable `/go/udemy/{slug}/` URL.

== Coupon selection ==

Dates are evaluated using the WordPress site timezone. Start and end times are inclusive.

If periods overlap, the published coupon with the latest start time is selected. If start times are identical, the most recently created coupon is selected.

An explicit coupon URL takes priority. If it is empty, the plugin appends `couponCode` to the course URL.

== Privacy and external services ==

This plugin does not call Udemy APIs and does not send administrator data to an external service. Visitors are redirected to the URLs configured by an administrator. Those destination sites may apply their own privacy policies.

== Changelog ==

= 0.1.0 =
* Initial course and coupon management screens.
* Stable `/go/udemy/{slug}/` redirects.
* Scheduled coupon selection with referral URL fallback.
