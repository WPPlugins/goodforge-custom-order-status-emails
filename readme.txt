=== GoodForge Custom Order Status and Emails for WooCommerce ===
Contributors: shamardak, goodforge
Tags: order status, custom order status, order email, hpos, woocommerce
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.1
WC requires at least: 10.0
WC tested up to: 11.3
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create custom WooCommerce order statuses with colors, customer emails and automatic transitions. HPOS-ready, no code, no nags.

== Description ==

GoodForge Custom Order Status and Emails for WooCommerce lets you add your own custom order status, such as "In production" or "Ready for pickup", next to the built-in WooCommerce statuses. Each status gets a color, an icon, its own customer and admin emails, and an optional automatic transition. No code needed.

= Custom order statuses =

* Create, edit and delete statuses on one screen under WooCommerce > Order Statuses.
* Give each status a color and an icon, so it stands out in the order list.
* Drag statuses into the order that matches your workflow.
* "Counts as paid": WooCommerce treats orders with the status as paid, for example in sales reports.
* WooCommerce Analytics: a new status is added to the actionable statuses, and unpaid statuses are left out of report totals. You can change both under WooCommerce > Settings > Analytics.
* Safe deletion: when orders still use a status, you choose a status to move them to first. The orders move in the background, without emails to customers, and each one gets an order note.

= Emails that work =

* Every status has a customer email (on by default) and an admin email (off by default).
* They are real WooCommerce emails: listed under WooCommerce > Settings > Emails, styled like your other store emails, and sent through your store's email setup.
* Change the subject, heading and recipients like any other WooCommerce email. Translation plugins such as WPML and Polylang translate them through the standard WooCommerce email strings.
* Send a test of either email to yourself from the order statuses screen.

= Automatic transitions =

* Move orders on their own after a set number of days, for example "after 3 days in Shipped, move to Delivered".
* Runs in the background through WooCommerce's Action Scheduler, and sends the usual emails of the new status.
* Orders already in the status when you add a rule start counting from that moment, so nothing moves all at once.

= Order screens =

* Colored status badges with icons in the order list and the order preview.
* Filter the order list by any custom status.
* "Change status to …" bulk actions for every custom status.
* A status timeline on the order screen: every status change, who made it and when.

All of this works with High-Performance Order Storage (HPOS) and with the legacy order storage.

= Why this plugin =

* Real WooCommerce emails, not a separate mail system, so they look and deliver like the rest of your store emails.
* No code from external servers or CDNs. Everything the plugin needs ships inside it.
* No nags: no dashboard banners and no notices outside its own settings screen.
* Built for current WooCommerce: HPOS, the block checkout, and orders read and saved only through the WooCommerce order API.

= Privacy =

The plugin makes no external requests, collects no usage data and does no tracking. Status changes are stored with each order in your own database.

= Pro add-on =

A separate Pro add-on is planned, with conditional status rules, an order progress block for customers, webhooks per status, per-role permissions and order exports. Everything described above is in this free plugin and stays free.

= For developers =

Public hooks (names are stable from 1.0.0):

* `goodforge_cose_loaded` (action): fires once the plugin has booted with all requirements met. Arguments: the plugin's public API object.
* `goodforge_cose_status_changed` (action): fires after an order's status changed and the order was saved, for every transition between core and custom statuses. Arguments: `WC_Order $order`, `string $from`, `string $to` (slugs without the `wc-` prefix).
* `goodforge_cose_auto_transition` (filter): return `false` to keep an order in its status when its automatic transition is due. Arguments: `bool $apply`, `WC_Order $order`, `string $from`, `string $to`.

Statuses are also available through the REST API at `/wp-json/goodforge/v1/cose/statuses` for users who can manage WooCommerce.

= Support =

* Plugin home: [plugins.aj-ua.com/custom-order-status-emails](https://plugins.aj-ua.com/custom-order-status-emails/)
* Questions and bug reports: the support forum on WordPress.org, or support@aj-ua.com

Made by GoodForge, the plugin brand of an independent WordPress developer.

== Installation ==

1. Make sure WooCommerce 10.0 or later is installed and active.
2. In your WordPress admin, go to Plugins > Add New Plugin, search for "GoodForge Custom Order Status and Emails", then click Install Now and Activate.
3. Go to WooCommerce > Order Statuses and click "Add status".
4. Optional: adjust the status emails under WooCommerce > Settings > Emails.

To install manually, upload the `goodforge-custom-order-status-emails` folder to `/wp-content/plugins/` and activate the plugin on the Plugins screen.

== Frequently Asked Questions ==

= Does it work with HPOS? =

Yes. The plugin reads and saves orders only through the WooCommerce order API and declares compatibility with High-Performance Order Storage. It also works with the legacy order storage.

= Does it work with the block checkout? =

Yes. The plugin declares compatibility with the Cart and Checkout blocks. It doesn't change the checkout: custom statuses are set after an order is placed.

= Why aren't my status emails arriving? =

The status emails are sent by WooCommerce like any other store email, so they use the same delivery as your order confirmations. If those don't arrive either, your host's mail server is the likely cause. Use an SMTP plugin with a transactional email service. Also check that the email is turned on under WooCommerce > Settings > Emails: admin emails are off by default.

= What happens to orders when I delete a status? =

If no order uses the status, it's deleted right away. If orders use it, you pick another status for them first. The orders move in the background, without emails to customers, each with an order note, and the status is deleted when they're done. Automatic transitions that pointed to the deleted status are removed.

= Can I change the email template? =

Yes. Copy `templates/emails/goodforge-cose-status-email.php` from the plugin folder to `woocommerce/emails/goodforge-cose-status-email.php` in your theme. The plain text version is `emails/plain/goodforge-cose-status-email.php`. WooCommerce loads your copy instead, the same way as its own email templates.

= Does it work with WooCommerce Analytics? =

Yes. When you create a status, it's added to the "Actionable statuses" setting, and unless it counts as paid, to "Excluded statuses", so unpaid orders don't inflate your revenue. You can change both under WooCommerce > Settings > Analytics, and the plugin won't overwrite your choices later.

= What happens to my orders if I deactivate the plugin? =

Orders keep their status value. While the plugin is inactive, WooCommerce doesn't know the custom statuses, so those orders may be missing from the order list and reports. Activate the plugin again and they're back. To stop using a status for good, delete it in the plugin first, so its orders move to another status.

= What is removed when I delete the plugin? =

Deleting the plugin removes its settings, its statuses, the settings of its emails and its scheduled background tasks. Orders are never changed. To keep everything, turn on "Keep data when the plugin is deleted" under WooCommerce > Order Statuses > General before you delete the plugin.

= Does it change stock or send SMS? =

No. Stock changes per status and SMS notifications are not part of this plugin.

== Screenshots ==

1. The order statuses screen: your custom statuses with their colors, icons and automatic transition rules.
2. Editing a status: label, color, icon, "Counts as paid" and an automatic transition.
3. The order list with colored status badges, status filters and "Change status to" bulk actions.
4. The status timeline on the order screen shows who changed the status and when.
5. Each status has real WooCommerce emails under WooCommerce > Settings > Emails.
6. A status email as your customer receives it, styled like your other store emails.

== Changelog ==

= 1.1.0 =
* New: extension points on the settings screen, so add-ons can add their own tabs (the `goodforge_cose_admin_enqueue` action and the `goodforge_cose_admin_tabs` JavaScript filter, API 1.1.0).

= 1.0.2 =
* First public release.
* Custom order statuses with a color, an icon and a "counts as paid" option, reordered by drag and drop.
* A customer email and an admin email per status, as real WooCommerce emails, with test sending.
* Automatic transitions after a set number of days, through Action Scheduler.
* Colored badges, status filters and bulk actions in the HPOS and legacy order lists.
* Status timeline on the order screen.
* Safe deletion that moves orders to another status first.
* WooCommerce Analytics defaults for new statuses.
* Full cleanup on uninstall, with a setting to keep data.
