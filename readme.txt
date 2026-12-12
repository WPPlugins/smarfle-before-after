=== Smarfle Before & After ===
Contributors: rathly
Tags: before after, gallery, portfolio, photos, local business
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Before and after photos from your real jobs on your website, filtered by service and city. Customer names and addresses are never shown.

== Description ==

Smarfle Before & After puts photos from your real jobs on your WordPress site. Your crew already takes before and after photos in Smarfle; you pick the good ones and they appear on your website, grouped by job, with the service, the city and the month.

For US home service and local businesses with a Smarfle account (14-day free trial, plans from $19 a month).

= You choose every photo =

* In Smarfle, open a job, tap a photo marked Before or After and press **Show on website**. Nothing is published by itself.
* Each job shows its service ("Deep cleaning"), its city and state, and the month. Never the customer's name, the street address, the job title or your notes.
* Smarfle only accepts photos taken or added in the app, which carry no location data. Photos a customer texted in, booking photos and signatures are never offered.
* Move a photo to Other or delete it in Smarfle and it leaves your website at the next refresh.

= Built for service pages =

* **Side by side** or **drag to compare** layouts.
* Visitors filter by service and by area, and press "Show more photos" for the rest.
* On a service page, jobs of that service come first. Set a service or an area on the block to show only those.
* Jobs with more photos get a "See all photos" link.

The block is also an Elementor widget and a shortcode: `[smarfle_before_after layout="slider" count="6" service="Deep cleaning"]`.

= Light on your site =

The gallery refreshes once a week and is saved on your site, so pages never wait for Smarfle. Photos load lazily, only when a visitor scrolls to them. No jQuery and no cookies, and the plugin sends nothing about your visitors to Smarfle. Photos load from Smarfle's photo storage, so like any image host it sees the visitor's IP address and browser, but not the page address (images load with no referrer). About 3 KB of styles and a 1 KB script. Saved photos are hidden if Smarfle has not answered for 30 days.

== External services ==

This plugin connects your website to **Smarfle** (https://www.smarfle.com), the service business software where your jobs and their photos live. It is needed to show the photos.

What is sent, and when:

* **When you press Connect to Smarfle** (shared by all Smarfle plugins): you are sent to smarfle.com to sign in and approve the website. Smarfle receives your site's address and name, and gives the website a key (stored encrypted in your WordPress database, never shown to visitors). Addresses: https://www.smarfle.com/connect/wordpress and https://www.smarfle.com/api/plugin/v1/connect/token
* **Right after connecting, then once a week** (and when you press Refresh gallery, at most once a week): the website asks for the photos you chose. Sent: the key, the WordPress and PHP version and the installed Smarfle plugins. Received: for each job, its service, city, state, month and photo addresses. Address: https://www.smarfle.com/api/plugin/v1/gallery
* **Once a week**, shared by all Smarfle plugins: your business info (services, offices). Address: https://www.smarfle.com/api/plugin/v1/site
* **When you press Disconnect or delete the last Smarfle plugin**: Smarfle is told to stop the website's key. Address: https://www.smarfle.com/api/plugin/v1/disconnect

The photos stay in Smarfle's photo storage, hosted by Supabase (supabase.co). A visitor's browser loads each photo from there when it scrolls into view, without sending the page address.

Smarfle Terms of Service: https://www.smarfle.com/terms
Smarfle Privacy Policy: https://www.smarfle.com/privacy
Supabase Privacy Policy: https://supabase.com/privacy

== Installation ==

1. Install from Plugins > Add New (search "Smarfle"), or upload the zip.
2. Activate, open the **Smarfle** menu and press **Connect to Smarfle** (skip this if another Smarfle plugin already connected the site).
3. In Smarfle, press **Show on website** on a few Before and After photos, then press **Refresh gallery** on the Smarfle page in WordPress.
4. Add the **Smarfle before & after** block to any page.

== Frequently Asked Questions ==

= Do I need a Smarfle account? =

Yes: the photos come from the jobs in your Smarfle account. The 14-day free trial works fully; plans start at $19 a month. Smarfle is for businesses in the United States. Before connecting, the block shows sample photos to you only.

= Which photos appear? =

Only photos you marked Before or After on a job and then chose with Show on website, up to four of each per job and the latest 60 jobs. Nothing appears by itself.

= Can customers be identified? =

The gallery shows the service, the city and the month, never the customer's name, street or job details. Photos taken in the Smarfle app carry no location data, and Smarfle refuses any photo that still has it. Still look at each photo before you publish it: a house number or a car plate in the picture is up to you.

= How often does the gallery update? =

Once a week, by itself. You can press Refresh gallery once a week on the Smarfle page.

= What happens if my Smarfle plan ends? =

The saved photos stay for up to 30 days, then the gallery hides itself. It comes back with the next refresh after you pick a plan.

== Screenshots ==

1. Before and after photos side by side, with service and area filters (wide width).
2. Drag to compare on a service page.
3. The gallery on a phone, filtered by area.
4. The Before & After checklist on the Smarfle page in WordPress.
5. One service picked, with all photos of a job open.

== Changelog ==

= 1.0.0 =
* First release: before and after gallery (side by side or drag to compare) with service and area filters, Elementor widget and shortcode.
