=== Paid Memberships Pro: Restrict Content Pro Migration Toolkit Add On ===
Contributors: strangerstudios
Tags: pmpro, paid memberships pro, restrict content pro, kadence memberships, migration
Requires at least: 5.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Migrate your Restrict Content Pro (Kadence Memberships) levels, members, subscriptions, content restrictions, and custom user fields to Paid Memberships Pro with a guided step-by-step wizard.

== Description ==

Adds a toolkit page under Memberships to help migrate Restrict Content Pro (now Kadence Memberships) membership data to Paid Memberships Pro.

The toolkit reads the Restrict Content Pro 3.0+ database tables directly, so it works whether Restrict Content Pro is still active or already deactivated. It never changes or deletes Restrict Content Pro data. Each step lists what will and will not be migrated, and the member and content steps report every item they could not migrate.

This Add On is in beta. Always take a full database backup before running a migration, and test on a staging copy of your site first.

* Membership levels: price, signup fee, recurring billing, free trials (PMPro 3.9 or later), payment plans, expiration, status, and display order.
* Members and subscriptions: active, cancelled, lifetime, and expired memberships, plus RCP payments as PMPro orders. Active Stripe and PayPal subscriptions are linked by their existing gateway subscription IDs so PMPro can keep tracking renewals without members re-entering payment details. Subscriptions at other gateways (such as Braintree or Authorize.net) are not linked: those members keep access until their RCP expiration date and are listed so you can follow up.
* Content restrictions: post and page restrictions by level, "any level", "any paid level", and access level, plus category, tag (PMPro 3.8.1 or later), and post type restrictions.
* Custom user fields: user meta added by custom RCP registration code becomes PMPro User Fields with the same meta key.
* Other settings: membership pages, currency, and business address.

Member migrations run in the background with Action Scheduler and do not send member emails.

== Installation ==

1. Upload the `pmpro-restrict-content-pro-migration-toolkit` folder to the `/wp-content/plugins/` directory.
1. Activate the plugin through the 'Plugins' menu in WordPress.
1. Navigate to Memberships > RCP Migration Toolkit and follow the steps in order.

== Changelog ==
= 0.1 - 2026-11-30 =
* First version. Built on the MemberPress Migration Toolkit, including its fixes: lifetime memberships migrate as non-expiring, already-expired memberships are migrated with an 'expired' status (no "Membership Expired" email blast), content restriction inserts use INSERT IGNORE, existing PMPro user field groups are preserved, core PMPro pages are never restricted, user migrations are queued in batches, and dependency guards stop the background tasks if Paid Memberships Pro is deactivated.
* Category and tag restrictions migrate to PMPro term restrictions. A post's own restriction combined with its categories and tags behaves the same in PMPro as in RCP. Posts and pages under an RCP post type restriction use that restriction, as RCP does, including drafts and scheduled posts.
