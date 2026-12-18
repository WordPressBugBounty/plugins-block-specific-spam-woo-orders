=== Block Specific Spam Woo Orders ===
Contributors: wigster
Donate link: https://buymeacoffee.com/alexwigmore
Tags: woocommerce, checkout, spam, orders
Requires at least: 5.2
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 0.81
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Stop specific WooCommerce spam orders by billing email address, domain or first name. Works with classic checkout and the Checkout block.

== Description ==

Block Specific Spam Woo Orders checks two billing fields when a shopper places an order. The built-in rules work as soon as you activate the plugin.

* The **billing email** rule blocks `abbuzz.com`, `fakemail.com` and their subdomains. For example, `shop.abbuzz.com` matches and `notabbuzz.com` passes this check.
* The **billing first name** rule looks for `aaaaa` or `bbbbb` anywhere in the name, regardless of case. Both `Aaaaa` and `JoBBBBB` match.

Either match stops checkout before WooCommerce takes payment or creates a new customer account. Shoppers see a message asking them to check their billing details or contact the store. They can correct the details and try again.

The plugin works with classic checkout, the WooCommerce Checkout block and High-Performance Order Storage (HPOS). The checks run on your site. There is no settings screen, CAPTCHA or external service to set up.

== Installation ==

1. Install and activate WooCommerce.
2. In WordPress, go to **Plugins > Add Plugin** and search for **Block Specific Spam Woo Orders**.
3. Click **Install Now**, then **Activate**.

== Frequently Asked Questions ==

= How can I check that it works? =

Use a staging shop with a test payment method and outgoing email disabled. The second attempt can place a test order.

1. Add a product to the basket and go to checkout.
2. Enter `Aaaaa` as the billing first name, use `shopper@example.test` as the email and fill in the other required fields.
3. Place the order. You should see “Please check your billing details or contact the store for help placing your order.”
4. Change only the first name to `Alex` and try again. With the built-in rules, the message should disappear.

= Can I block just one email address? =

Yes. Use the optional `BSSO_extra_emails` filter below to block individual billing addresses without affecting other shoppers at the same domain. The plugin compares the whole address, ignoring case. Dots and plus tags count, so blocking `buyer@example.org` leaves `buyer+shop@example.org` untouched.

= Why am I still getting spam orders? =

Orders that match neither rule can still go through. Check recent spam orders for a recurring billing email domain or first name before adding a custom rule.

The plugin checks classic checkout and the Store API used by the Checkout block. Separate registration forms, orders created in the admin area and integrations that bypass WooCommerce checkout are outside its scope.

= Why can I see a draft order? =

WooCommerce can save a draft while someone fills in the Checkout block. A draft does not mean the shopper completed checkout. The plugin leaves drafts and existing orders alone.

= What if a genuine customer is blocked? =

Check the billing details against the built-in rules and any custom rules. A short name rule can catch more people than you expect. For example, `ann` also matches `Joanne`. If a custom rule caused the problem, remove it or make it more specific, then ask the customer to retry.

= Does the plugin keep a log or send customer data anywhere? =

The plugin does not log blocked attempts, store a separate copy of billing details or send them to a third party. WooCommerce still manages its own sessions, drafts and order records.

= How do I add my own rules? =

Add the snippets you need to a small custom plugin or your child theme's `functions.php`. Replace the examples with your own values. Keep changes outside this plugin so they survive updates.

Use `BSSO_extra_emails` for individual billing addresses. Keep real addresses out of public code repositories and support posts.

`
add_filter( 'BSSO_extra_emails', function ( $emails ) {
    $emails[] = 'buyer@example.org';
    return $emails;
} );
`

Use `BSSO_extra_domains` for whole domains with or without a leading `@`. Leave out full email addresses, `https://`, paths and wildcards. This blocks everyone at the domain and its subdomains, so avoid shared email providers.

`
add_filter( 'BSSO_extra_domains', function ( $domains ) {
    $domains[] = 'example.com';
    $domains[] = '@example.net';
    return $domains;
} );
`

Use `BSSO_extra_names` to match text anywhere in the billing first name. The example also matches `SpamBot123`.

`
add_filter( 'BSSO_extra_names', function ( $names ) {
    $names[] = 'spambot';
    return $names;
} );
`

All three filters add to the built-in rules. Existing domain and name rules now apply to the Checkout block too.

= Where can I get help? =

Post in the [WordPress.org support forum](https://wordpress.org/support/plugin/block-specific-spam-woo-orders/). Include your plugin, WordPress and WooCommerce versions, the checkout type and steps to reproduce the issue. Use made-up examples and keep customer details and order links private.

== Changelog ==

= 0.81 =
* Added checks for the WooCommerce Checkout block and Store API. Existing custom rules now apply to both checkout types.
* Added the optional BSSO_extra_emails filter to block individual billing addresses.
* Tested with WordPress 7.2 and WooCommerce 11.4.1. Declared compatibility with Cart and Checkout blocks alongside HPOS.
* Removed plugin path checks to support network activation and custom installation paths.
* Improved validation of custom rules and case-insensitive name matching when PHP's mbstring extension is available.
* Updated the checkout message and switched to the WordPress.org plugin slug for translations.
* Aligned the minimum requirements with WooCommerce 4.3, which requires WordPress 5.2 and PHP 7.0.

= 0.80 =
* Tested compatibility with WordPress 7.0.
* Tested compatibility with WooCommerce 10.8.1.
* Fixed WooCommerce active detection for network-activated WooCommerce on multisite.
* Declared WooCommerce as a plugin dependency for WordPress versions that support plugin dependencies.
* Improved email domain matching to compare against the billing email domain instead of arbitrary substrings.
* Hardened custom filter handling for invalid domain/name values.

= 0.79 =
* Tested compatibility with WordPress 6.9
* Minor change to enforce case insensitive comparison of names.

= 0.78 =
* Tested compatibility with WooCommerce 9.8.1
* Tested compatibility with WP 6.8

= 0.77 =
* Added filters for extending blocked email domains and names.
* Tested compatibility with WooCommerce 9.2.3.

= 0.76 =
* Tested compatibility with WP 6.6.1 and WC 9+.
* Added confirmation that this plugin is compliant with the new WooCommerce HPOS (High-Performance Order Storage) / Custom Order Tables (COT) systems.

= 0.75 =
* Tested compatibility with WP 6.5.2 and WC.

= 0.7 =
* Updated logic slightly to simplify checks. Names are now also array-based if people want to manually extend.
* Added ability to translate/localize the Spam Validation message with typical language translators (WPML, etc.).
* Confirmed support with WP 6.4 and the latest WooCommerce.

= 0.6 =
* Added a new function to handle checking against multiple blocked domains, now including ["@fakemail"].
* Confirmed support with WP 6.1 and the latest WooCommerce.

= 0.55 =
* Tested support with WP 6.0 and the latest WC - works fine.

= 0.54 =
* Updated supported versions for WP and WooCommerce.

= 0.53 =
* Added support for readme.txt changelogs.

= 0.52 =
* Updated support for WooCommerce - no code changes, minor updates to comment wording.

= 0.51 =
* Initial release.

== Upgrade Notice ==

= 0.81 =
The Checkout block now uses the same spam checks as classic checkout. If you have custom rules, test them on staging before updating your live shop.
