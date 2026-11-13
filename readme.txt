=== Paid Memberships Pro: Restrict Content Pro Migration Toolkit Add On ===
Contributors: strangerstudios
Tags: pmpro, paid memberships pro, restrict content pro, kadence memberships, migration
Requires at least: 5.0
Tested up to: 7.0
Stable tag: 0.1

Migrate your Restrict Content Pro (Kadence Memberships) levels, members, subscriptions, content restrictions, and custom user fields to Paid Memberships Pro with a guided step-by-step wizard.

== Description ==

Adds a toolkit page under Memberships to help migrate Restrict Content Pro (now Kadence Memberships) membership data to Paid Memberships Pro.

The toolkit reads the Restrict Content Pro database tables directly, so it works whether Restrict Content Pro is still active or already deactivated. Each step lists what will and will not be migrated, and the member and content steps report every item they could not migrate.

* Membership levels: price, signup fee, recurring billing, free trials, payment plans, expiration, status, and display order.
* Members and subscriptions: active, cancelled, lifetime, and expired memberships, plus RCP payments as PMPro orders. Active Stripe and PayPal subscriptions are linked by their existing gateway subscription IDs so members keep paying without re-entering a card.
* Content restrictions: post and page restrictions by level, "any level", "any paid level", and access level, plus category and post type restrictions.
* Custom user fields: user meta added by custom RCP registration code becomes PMPro User Fields with the same meta key.
* Other settings: membership pages, currency, and business address.

== Installation ==

1. Upload the `pmpro-restrict-content-pro-migration-toolkit` folder to the `/wp-content/plugins/` directory.
1. Activate the plugin through the 'Plugins' menu in WordPress.
1. Navigate to Memberships > RCP Migration Toolkit and follow the steps in order.

== Changelog ==
= 0.1 - 2026-11-13 =
* First version. Built on the MemberPress Migration Toolkit, including its fixes: lifetime memberships migrate as non-expiring, already-expired memberships are migrated with an 'expired' status (no "Membership Expired" email blast), content restriction inserts use INSERT IGNORE, existing PMPro user field groups are preserved, core PMPro pages are never restricted, user migrations are queued in batches, and dependency guards stop the background tasks if Paid Memberships Pro is deactivated.
