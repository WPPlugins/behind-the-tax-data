=== Behind the Tax Data ===
Tags: tax, deadlines, calendar, gutenberg, shortcode
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed current U.S. federal tax deadlines, key figures, and subscribable calendars.

== Description ==

Add Tax deadlines, Key tax figures, or Subscribe to calendar from the block inserter. Each block offers Light, Dark, and Auto (visitor color scheme). The deadlines block has a visitor-facing filer-type filter and lets editors choose its initial value.

The figures link to their evidence pages. The calendar widget offers Google Calendar, Apple Calendar, and copyable subscription URLs. The optional public Data: Behind the Tax Data link is off until enabled in the block settings or shortcode.

Reference data, not tax advice.

== Installation ==

Install and activate Behind the Tax Data. Use the block inserter or a Shortcode block:

* `[behindtaxdata_deadlines filer="individuals" theme="light"]`
* `[behindtaxdata_figures theme="dark"]`
* `[behindtaxdata_calendar theme="auto"]`

Shortcode filer values are all, individuals, partnerships, s_corporations, c_corporations, estates_trusts, exempt_organizations, and employers. Add `attribution="1"` to opt in to showing the public credit link.

== External services ==

When WordPress renders a widget or previews it in the editor, the server requests the matching public JSON from Behind the Tax Data (operated by HutFlex LLC): https://behindthetaxdata.com/data/deadlines.json, https://behindthetaxdata.com/data/facts-index.json, or https://behindthetaxdata.com/data/calendars.json. These requests supply the published deadlines, key figures, and calendar feed URLs. Responses are cached locally. Requests contain standard WordPress HTTP headers, including the WordPress site URL in the default user agent, plus normal connection metadata such as the server IP. The plugin sends no visitor identifiers, form values, or analytics events.

* [Terms of use](https://behindthetaxdata.com/terms/)
* [Privacy notice](https://behindthetaxdata.com/privacy/)
* [Published data license](https://creativecommons.org/licenses/by/4.0/)

Clicking the Google Calendar link opens Google Calendar and passes the public feed URL to Google. Clicking the Apple Calendar link hands that URL to the visitor's configured calendar app. Calendar subscriptions make their own requests to Behind the Tax Data for the public iCalendar feed. See the [Google Terms of Service](https://policies.google.com/terms), [Google Privacy Policy](https://policies.google.com/privacy), and [Apple Privacy Policy](https://www.apple.com/legal/privacy/).

== Changelog ==

= 1.0.0 =
* Initial release.
