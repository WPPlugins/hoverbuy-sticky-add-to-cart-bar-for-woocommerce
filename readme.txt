=== Hoverbuy – Sticky Add to Cart Bar for WooCommerce ===
Contributors: emtiazzahid
Tags: sticky add to cart, add to cart button, floating add to cart, woocommerce product page, conversion
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A sticky add to cart bar with image, price, quantity and button that appears when the real button scrolls away. Variable products work too.

== Description ==

Hoverbuy adds a sticky add to cart bar to your WooCommerce product pages. When a shopper scrolls past the product's own Add to cart button, a slim bar slides in at the bottom (or top) of the screen with the product image, name, price, star rating (once the product has reviews), stock status (when WooCommerce shows one), a quantity box and an Add to cart button. It is free and does not need a particular theme: it works from the add-to-cart form WooCommerce prints on the product page.

The bar's button does not add anything to the cart by itself. It presses your product page's own Add to cart button or submits the product's own form with that button, so WooCommerce adds exactly what the form holds: the chosen variation, the quantity and any fields other plugins put in the form.

= Features =

* **Appears when it matters.** By default the bar shows once the real Add to cart button has scrolled out of view (watched with the browser's IntersectionObserver). You can switch to "after the visitor scrolls a set distance" instead; that mode is also the fallback in browsers without IntersectionObserver.
* **Variable products in the free version.** Until a variation is chosen the button reads "Choose options" and takes the shopper back to the product form. Once a variation is chosen, the bar's price and stock status follow it and the button adds that variation.
* **Optional Buy now button.** A second button next to Add to cart that adds the product through the product's own Add to cart button, then opens the checkout. Off by default; not shown for external products.
* **Quantity in step with the form.** The bar's quantity box and the product form's quantity box mirror each other, including the minimum and maximum the form allows.
* **Top or bottom.** At the top, the bar sits below the WordPress admin bar and below a full-width fixed or sticky header. At the bottom, it sits above a full-width bar fixed to the bottom of the screen, such as a mobile navigation bar.
* **Optional hiding.** Hide the bar while the visitor scrolls up, and while a cart drawer or side cart is open.
* **Devices.** Switch the bar on or off for desktop, tablet and mobile. A compact phone layout (image, price and button, on by default) is used on screens under 768 px.
* **Conditions.** Show it on all products, or only on products that match your rules: chosen products, categories (subcategories included), tags or product types (simple, variable, grouped, external and any type another plugin registers). Exclude products, categories, tags or types. Exclusions win over inclusions.
* **Per-product override.** A "Sticky add to cart bar" box on the product edit screen: Default, Show or Hide. Show and Hide win over the rules above.
* **Design.** Background, text, button background, button text and border colours (leave a colour empty to keep your theme's; an empty background or border uses the bar's light default), a soft shadow, the button text and the button corner radius. "Use theme button styles" (on by default) gives the button your theme's own button classes. The stacking order (z-index) is under Advanced.
* **Live preview.** The settings screen shows one of your product pages with the bar (only you can see it) and applies your position, content and design changes before you save them.
* **Accessible.** The bar is a labelled region, every control is reachable by keyboard, a hidden bar cannot receive focus, the bar never moves focus on its own and does not slide away while it holds keyboard focus, and animations are switched off when the visitor's system asks for reduced motion.
* **Light.** One stylesheet and one script without dependencies, loaded only on product pages where the bar is shown. A chosen variation's price and stock status come from WooCommerce's own variation event (or, with the Add to Cart with Options block, from WooCommerce's own Product Price and Product Stock blocks), so the bar makes no AJAX requests of its own.

= How it works =

1. On a product page, Hoverbuy checks the settings, the product's own override, the product type, its categories and tags, and the visitor's device. If the bar should not appear, nothing is added to the page.
2. If it should, the bar is printed after the product (or in the page footer when the template does not fire WooCommerce's `woocommerce_after_single_product` hook) and the script watches the real Add to cart button.
3. The bar's quantity box already mirrors the form's. When the shopper clicks the bar's button, Hoverbuy presses the real Add to cart button or submits the product form with that button, and WooCommerce adds the product from that form.
4. When the add is done without a page reload and WooCommerce reports it (its `added_to_cart` event, or `wc-blocks_added_to_cart` after the Add to Cart with Options block's add), the bar shows "Added to cart." with a View cart link.

The bar needs JavaScript; without it, shoppers simply use the normal product form.

= Compatibility =

* **Block themes.** The Single Product block template fires `woocommerce_after_single_product`, and the bar is printed there or in the footer. The bar works with both of WooCommerce's add-to-cart blocks: the default Add to Cart form block and the newer Add to Cart with Options block.
* **Add to Cart with Options block.** The bar's button presses the block's own button, so the block adds the product the way it always does (through WooCommerce's Store API, or by submitting its form when an extension or the "Redirect to the cart page" option puts it in its classic form mode). The bar's quantity box and the block's stay in step. For a variable product the button reads "Choose options" until the block accepts the choice; the bar's price and stock status then follow the template's Product Price and Product Stock blocks, which WooCommerce's default templates include. Tested with WooCommerce 11.0 on simple, variable, grouped and external products.
* **Page builders.** The bar looks for WooCommerce's add-to-cart form (`form.cart`, or the Add to Cart with Options block's form) and its button (`.single_add_to_cart_button`) on the page. If your product template uses different markup, set your own form and button selectors under Advanced.
* **Product add-ons and custom fields.** Fields that other plugins add inside the product form are submitted with it, because the bar submits that same form.
* **Variation swatches.** Swatch plugins that drive WooCommerce's own variation form (the classic Add to Cart form) update the bar too, because the bar listens to WooCommerce's `found_variation` and `reset_data` events.
* **Side carts.** Hoverbuy sends no cart request of its own: the add goes through the product's form and WooCommerce. The bar hides while the page's html or body element carries a class from the "Cart drawer classes" list under Advanced, and while a drawer locks the page's scrolling with an inline style, which is how the WooCommerce Mini-Cart block opens its drawer from WooCommerce 11. The default list covers Side Cart WooCommerce (XootiX), WPC Fly Cart, FunnelKit Cart and Modern Cart, each class taken from that plugin's own code, and the class the Mini-Cart block's older drawer adds; add the class your drawer uses if it is not there.

= Developers =

* Filters: `hoverbuy_should_render` (final say on rendering), `hoverbuy_buy_now_url` (where Buy now sends the shopper after the add, with the checkout URL and the product id; only a URL on your own site is used, anything else falls back to the checkout page), `hoverbuy_bar_parts` (add, remove or reorder the bar's parts), `hoverbuy_bar_settings` (settings for one product's bar), `hoverbuy_contexts` (name => conditional callback for the pages where the bar may appear; the page's queried object must still be a product, and the default is `product` => `is_product`), `hoverbuy_bar_allowed_html` (tags allowed in parts), `hoverbuy_capability` (who can change the settings and open the preview; default `manage_woocommerce`).
* Action: `hoverbuy_after_add` fires after a product added through the bar's button reaches the cart, with the cart item key, product id, quantity and variation id. It needs the product form's own request: adds that the Add to Cart with Options block sends through the Store API (its default mode) do not fire it.
* JavaScript: the bar dispatches a bubbling `hoverbuy_bar_clicked` event with `detail.productId`, `detail.state` (`ready` or `choose`) and `detail.buyNow` (true when the Buy now button was clicked). Just before Buy now opens the checkout after an add without a page reload, it dispatches a bubbling, cancelable `hoverbuy_buy_now_go` event with `detail.productId` and `detail.url`; cancel it to stay on the page.
* Template: copy `templates/bar.php` to `yourtheme/hoverbuy/bar.php` to change the markup.

= More plugins by Emtiaz Zahid =

* [Launchmender](https://wordpress.org/plugins/launchmender/): 44 pre-launch checks with one-click fixes, a manual checklist and a client handoff report
* [Faultwright](https://wordpress.org/plugins/faultwright/): PHP errors, JavaScript errors, failed cron jobs, emails and updates on one timeline
* [Stalemender](https://wordpress.org/plugins/stalemender/): content audit that gives every post a Freshness Score (0–100) and tells you why
* [Waymender](https://wordpress.org/plugins/waymender/): finds broken links without hammering your server, logs 404s and fixes both in one click
* [Anchormender](https://wordpress.org/plugins/anchormender/): internal link suggestions while you write, an orphan post report and bulk internal linking
* [Repeatwright](https://wordpress.org/plugins/repeatwright/): RFM customer segments, repeat rate, LTV and cohort retention from your own WooCommerce orders
* [Dynafield](https://wordpress.org/plugins/dynafield-custom-field-dynamic-tags-for-elementor/): ACF, Pods, Meta Box and post meta as dynamic tags in free Elementor: text, link, image, number, colour and date
* [Shipeach](https://wordpress.org/plugins/shipeach-per-product-shipping-for-woocommerce/): shipping cost per product and per variation, by country, state or postcode, as its own method or added to other rates
* [Bloatwright](https://wordpress.org/plugins/bloatwright/): PHP time, database queries, front-end assets, autoloaded options and cron load of every plugin, measured on real pages

== Installation ==

1. Install and activate WooCommerce.
2. Install Hoverbuy from the Plugins screen (or upload the plugin folder to `/wp-content/plugins/`) and activate it.
3. Open a product page that has an Add to cart button and scroll past the button: the bar works with the default settings.
4. To change it, go to WooCommerce → Sticky Add to Cart.

== Frequently Asked Questions ==

= Does it work with variable products? =

Yes, in the free version. Until the shopper chooses a variation, the bar's button reads "Choose options", scrolls back to the product form and moves the keyboard focus to the first option the shopper can pick. After a choice, the bar shows that variation's price and stock status, and its button adds the variation with the quantity in the bar. Grouped and external products work too: the bar presses their own button the same way (there is no quantity box in the bar for them).

= Can the bar have a Buy now button? =

Yes. It is off by default: turn it on under WooCommerce → Sticky Add to Cart → Design → Buy now, where you can also change its text (empty means "Buy now"). Buy now does what the bar's Add to cart button does, pressing the product's own Add to cart button so WooCommerce adds the product with its quantity, variation and any add-on fields, and then opens the checkout instead of staying on the page. If WooCommerce refuses the add (not enough stock, a required field left empty), the shopper stays on the product page with WooCommerce's message. Products already in the cart stay there. Buy now is not shown for external products, whose button leads to another site, and until a variable product has a variation chosen. Developers can send shoppers to another page on the same site, such as a one-page checkout, with the `hoverbuy_buy_now_url` filter.

= My theme already has a sticky add to cart bar. How do I avoid two? =

Switch one of them off. Storefront has its own bar under Appearance → Customize → WooCommerce → Product Page → Sticky Add-To-Cart, and OceanWP has one under Appearance → Customize → WooCommerce → Single Product → Floating Bar. Both are on by default, and the Hoverbuy settings screen reminds you while they are. Flatsome and Woodmart have one in their theme options, and Hoverbuy shows a reminder for them as well. To switch Hoverbuy off instead, untick "Show the bar on product pages" under WooCommerce → Sticky Add to Cart → Display.

= Does it work with Elementor or other page-builder product templates? =

It works when the product template contains WooCommerce's add-to-cart form: a `form.cart` with a `.single_add_to_cart_button` button, which is the markup WooCommerce's own add-to-cart template prints, or the form of WooCommerce's Add to Cart with Options block. If your template uses other markup, enter its form and button selectors under Advanced. If neither is found on the page, the bar stays hidden rather than showing a button that would do nothing.

= The bar does not appear on my product page. What can I check? =

The bar only appears on products that have an add-to-cart form (it does not appear on an out-of-stock simple product, for example), when the Conditions and the product's own Show/Hide box allow it, and on devices that are switched on. If all of that is fine, your theme probably renders the form with other markup: set the form and button selectors under Advanced.

= Does it work with side cart plugins? =

Yes. The bar runs no add-to-cart request of its own; the product is added through the product's own form and WooCommerce. While a cart drawer is open the bar hides, as long as the drawer adds one of the classes listed under Advanced → Cart drawer classes to the page or locks the page's scrolling while it is open, as WooCommerce's Mini-Cart block does.

= Does the device setting work with page caching? =

The device is checked on the server from the browser's user agent and again in the browser from the screen width (phones under 768 px, tablets from 768 to 1024 px). If your page cache serves the same copy of a page to every device, the browser check still hides the bar on a device you switched off, but a page cached for a device you switched off has no bar for anyone. In that case keep all devices on, or, if your cache plugin offers one, turn on its separate cache for mobile visitors.

= Is the bar shown on the shop, category or cart pages? =

No. It appears on single product pages only, and its stylesheet and script are loaded only on product pages where it is shown.

= Does Hoverbuy collect data or send anything to its author? =

No. It has no tracking, sends nothing to its author or to any other outside service, and stores only its settings and the per-product Show/Hide choice in your own database. Deleting the plugin removes both, unless you tick "Keep these settings" under Advanced.

== Screenshots ==

1. The bar at the bottom of a desktop product page: image, name, price, quantity and Add to cart, one click away.
2. The compact phone layout keeps the image, price and button in a slim bar.
3. A variable product before a choice: "Choose options" takes the shopper straight back to the options.
4. Display settings: when the bar appears, where it sits and on which devices.
5. Conditions: show the bar everywhere or only where it helps, by product, category, tag or type.
6. Design settings with the live preview, updated before you save.
7. An optional Buy now button next to Add to cart adds the product and opens the checkout.

== Changelog ==

= 1.1.0 =
* New: optional Buy now button. A second button in the bar that adds the product through the product's own Add to cart button and then opens the checkout. Off by default; turn it on under Design → Buy now. Not shown for external products, and hidden until a variable product has a variation chosen.
* New: `hoverbuy_buy_now_url` filter, `detail.buyNow` on the `hoverbuy_bar_clicked` event and a cancelable `hoverbuy_buy_now_go` event for developers.
* Fix: on WooCommerce 11.0.1, with the Add to Cart with Options block, the bar on a variable product now reads "Choose options" until every option is chosen. It used to read "Add to cart" from the start.

= 1.0.1 =
* Fix: the bar now hides while the WooCommerce Mini-Cart block's drawer is open. From WooCommerce 11 that drawer adds no class to the page and locks its scrolling instead; with "Hide while a cart drawer is open" on, the bar now treats a scroll lock on the page as an open drawer.
* New: support for WooCommerce's Add to Cart with Options block. The bar now appears on product templates that use it, presses the block's own button and keeps its quantity in step with the block's. For variable products it follows the block's choice, price and stock status.
* Tweak: the "Cart drawer classes" help text explains the scroll-lock detection.

= 1.0.0 =
* Initial release: sticky add to cart bar that proxies the product's own form, button and scroll-distance triggers, variation price and stock sync, quantity sync, top or bottom position, device toggles and a compact phone layout, include and exclude conditions with a per-product override, design settings with a live preview, cart drawer hiding, and developer hooks.

== Upgrade Notice ==

= 1.1.0 =
Adds an optional Buy now button that opens the checkout after the add, and fixes "Choose options" on the Add to Cart with Options block in WooCommerce 11.0.1.

= 1.0.1 =
Hides the bar while WooCommerce 11's Mini-Cart drawer is open, and adds support for the Add to Cart with Options block.

= 1.0.0 =
Initial release.
