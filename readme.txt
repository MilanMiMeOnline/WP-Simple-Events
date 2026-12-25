=== MiMe Simple Events and Calendar ===
Contributors: mimeonline
Tags: events, calendar, event management, schedule, blocks
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 2.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create an event calendar with Gutenberg, Elementor or Divi 5. Schedule recurring events or ask your AI assistant to draft a one-off event.

== Description ==

**Publish an event once. Update it everywhere on your site.**

If Friday’s concert moves from 8 to 9 pm, change the time once in WordPress. Your event page, calendar and listings all show the new time. Visitors can filter by category, check the venue and save the date to their own calendar.

Build your events page with **Gutenberg blocks, Elementor widgets or native Divi 5 modules**. MiMe follows your theme’s fonts and colors. The calendar is open source and runs on your WordPress site without a subscription, external calendar service or visitor tracking.

= New in 2.0 — Turn an invitation into an event =

Connect a compatible AI assistant through the Model Context Protocol (MCP). Give it the details in your own words.

> “Draft an event for Friday Night Jazz at The Blue Room. It’s on the first Friday of next month at 8 pm. Leave the end time blank and send me the WordPress edit link.”

Open the draft in WordPress, check the details and publish it yourself. Your existing event template handles the layout.

You can also let the assistant edit and publish its own one-off events. Try asking, “Move Friday Night Jazz to 9 pm. Keep everything else as it is.” If another editor has changed the event in the meantime, MiMe stops the update so the assistant can check the latest details.

**AI assistance is off by default.** Editing and publishing have separate settings. To connect an assistant, you need a single-site WordPress installation, the separate [WordPress MCP Adapter 0.7.4](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.4) (0.7.3 also works) and a compatible AI client. The calendar works without an AI account or adapter.

= Change one date or the whole series =

Set up a weekly class, a monthly market or a festival with a custom set of dates. Repeat daily, weekly, monthly or yearly. Choose an end date, a number of occurrences or an open-ended schedule.

Move one class to a different room, cancel a single date or change the start time for all future classes. Preview the affected dates before applying a change across the series. You can restore the original series details for an individual date.

= Give visitors the details they need =

* Show a month calendar, a list of upcoming events or a grid of event cards.
* Let visitors filter by category or tag and share a link to their selection.
* Highlight a category or a single event with its own color.
* Add a venue, address, directions link or a link to your registration page.
* Publish timed, all-day and multi-day events. Leave an unknown end time blank.
* Mark a date as postponed or cancelled so visitors can still find the announcement.
* Offer an ICS download and optional Google Calendar and Outlook links.
* Give search engines Event structured data on eligible event pages. You can turn it off under Events > Settings.

= Use the editor you already know =

Start with **Event Calendar**, **Event List / Grid**, **Event Details** or **Add to Calendar**. To design your own event page, place individual fields such as the date, venue and featured image exactly where you want them.

* **Gutenberg** includes the four main blocks, twelve individual event fields and a single-event pattern.
* **Elementor 3.35+** includes matching widgets. Use Elementor Free on regular pages or Elementor Pro for Theme Builder templates.
* **Divi 5.11.1+** includes sixteen native modules. Select a published event on a page or use the current event in a Theme Builder template.
* **Shortcodes** work in any editor that supports them. Use `[wpse_calendar]`, `[wpse_events]`, `[wpse_event_details]` or `[wpse_add_to_calendar]`.

= Privacy and your data =

MiMe stores your events in your WordPress database. The plugin does not create visitor cookies, collect analytics or telemetry, load remote scripts or send requests to an AI provider. Your site serves the calendar and its event data. Visitors without JavaScript can still browse upcoming events.

Published details can appear on event pages, in search engine markup, in calendar downloads and through public WordPress APIs. MiMe excludes drafts, private events and password-protected events from its public calendars and lists.

If you connect an AI client, it may send selected public events and the connected account’s own drafts to its provider. Review that provider’s privacy terms before connecting. Visitors who follow directions, registration or external calendar links are subject to the destination’s privacy policy.

The complete source, build instructions and security policy are available at https://github.com/MilanMiMeOnline/WP-Simple-Events.

== Installation ==

1. Go to **Plugins > Add New**, search for **MiMe Simple Events and Calendar**, then install and activate it. If you have a ZIP file, choose **Upload Plugin** instead.
2. Check your timezone and date and time formats under **Settings > General**.
3. Go to **Events > Add New**. Give your event a title. Under **Event details**, enter the start date. Add a start time or choose **All-day event**.
4. Preview the event, then publish it.
5. Add an **Event Calendar** or **Event List / Grid** block to a page. Publish the page and open it as a visitor.

WordPress also lists your events at `/events/` by default. See the [first event walkthrough](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/GETTING-STARTED.md) or the [user guide](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/USER-GUIDE.md).

== Frequently Asked Questions ==

= Do I need a subscription, an AI account or a page builder? =

No. You can create events, manage recurring dates and display your calendar with WordPress alone. Optional third-party products and AI providers may have their own fees.

= What changes when I update to 2.0? =

Your existing events, recurring schedules, settings and templates stay in place. You can keep publishing as usual. AI assistance stays off when you upgrade from 1.x.

= How do I connect an AI assistant? =

On a single WordPress site, install and activate WordPress MCP Adapter 0.7.4 or 0.7.3. If you already use 0.7.3, update MiMe first. Go to **Events > Settings > AI assistance via MCP**, select **Enable AI draft assistance** and save. Copy the connection address shown there.

Under **Users**, create a separate account with the **MiMe AI draft assistant** role. Generate an Application Password for that account. Use the connection address and those credentials in a compatible MCP client over HTTPS. Never use an administrator account or paste a password into a chat.

= Can I review every draft before it goes live? =

Yes. Use the **MiMe AI draft assistant** role and leave **Allow publishing** off. You can turn on **Allow editing** to let the assistant revise its own one-off drafts while you keep the final publishing step in WordPress.

= What happens if I allow publishing? =

The connected account needs the **MiMe AI event publisher** role and **Allow publishing**. When your AI client confirms publication, the event goes live immediately. WordPress shows no second approval screen. To change an already published event, the account also needs **Allow editing**.

The publisher role also grants publishing rights outside MCP. To disconnect, turn off draft assistance, revoke the Application Password under **Users** and review the account’s role.

= Can the assistant change any event on my site? =

No. It can only edit or publish its own one-off events. Manage recurring schedules, other authors’ events and page layouts in WordPress. The assistant cannot delete events or upload files.

= Can I move one date in a recurring series? =

Yes. Choose **Edit one occurrence**. To undo an exception, choose **Use series value**. For a wider change, choose **This and following** or **Complete series** and review the dates before saving.

= What if I don’t know when an event ends? =

Leave the end date and time blank. A timed event stays in upcoming listings through the end of its local day. MiMe leaves the end time out of the event details and search engine markup.

= Will changing my site timezone move existing events? =

No. Each event keeps the timezone saved with it. New events use the timezone under **Settings > General**. You can show the event timezone and UTC offset under **Events > Settings**.

= Do visitors get updates after saving an event to their calendar? =

No. Downloads and Google Calendar or Outlook links give visitors a copy of the event at that moment. Later changes appear on your website. Visitors need to update their own calendar separately.

= Can I sell tickets or show a map? =

You can link to a ticketing service, registration form or map. MiMe does not process payments, manage attendees or load interactive maps.

= Can I choose which color an event uses? =

Yes. Set a color on the event or choose one of its categories. If several categories have different colors and you haven’t chosen one, the calendar uses its default color.

= How can visitors reset filters? =

Remove one category or tag at a time, choose **Clear all** or use **Restore defaults** to return to the initial selection. Filters also work without JavaScript.

= Why is the header or footer missing on an event page? =

Check whether a theme template or an Elementor or Divi Theme Builder rule replaces the event page. See [Builders and templates](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/BUILDERS-AND-TEMPLATES.md).

= What happens if I remove the plugin? =

Deactivation keeps your events. Deleting the plugin keeps events, categories, tags and display settings unless you first enable **Delete plugin data** under **Events > Settings**. Uploaded media stays in your library.

Uninstall always removes the AI settings, roles and request records. Revoke the connected account’s Application Password separately.

= Where can I get help or report an issue? =

See the [troubleshooting guide](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/TROUBLESHOOTING.md) or [report a bug](https://github.com/MilanMiMeOnline/WP-Simple-Events/issues). For security issues, follow the [private reporting instructions](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/SECURITY.md). Keep passwords and personal details out of public reports.

== Screenshots ==

1. Check dates, locations and categories at a glance in the WordPress Events list.
2. Set the date, time and venue in the Event details panel.
3. Browse the month calendar and upcoming events list.
4. Check the date, get directions and follow the event link on a single event page.
5. Choose how events appear and what to keep when you remove the plugin.
6. Build a calendar or event list in Elementor.

== Changelog ==

= 2.0.1 =
* Connect with WordPress MCP Adapter 0.7.4 or keep using 0.7.3. Events > Settings now explains when an active adapter version is unsupported.

= 2.0.0 =
* Turn an invitation into a WordPress draft with a compatible AI assistant using MCP.
* Allow the assistant to edit or publish its own one-off events. Choose each permission separately under Events > Settings.
* Keep the final review in WordPress with the draft assistant role. Publishing requires a separate role and confirmation from your AI client.
* See the selected calendar view more clearly in high-contrast mode.

= 1.1.3 =
* Improve calendar accessibility, rendering and timezone handling with updated bundled calendar libraries. Existing events and settings are preserved.

= 1.1.2 =
* Restore default calendar colors for events without an explicit event or category color.
* Output existing full addresses as PostalAddress in Event structured data, without changing stored event data.

= 1.1.1 =
* Keep an unknown event end blank after saving, including recurring events.
* Keep events without an end time upcoming until the end of their local event day, without displaying an invented end time.
* Omit unknown or equal-start/end timed end dates from event structured data.
* Preserve existing event dates and settings. To remove an old automatically filled end, clear both end date and end time and save.

= 1.1.0 =
* Update the calendar to FullCalendar 7 with locally bundled styles and preserved month/list views.
* Preserve existing calendar settings and optional Elementor/Divi integration.


= 1.0.0 =
* Establish the stable 1.x compatibility contract for existing events, pages, blocks, shortcodes and optional builder integrations.
* Make newly installed calendars ready immediately when no existing events need background indexing.
* Load recurrence controls after saving dates and keep pending recurrence choices when saving other event details.
* Make list and calendar checks lighter on larger event collections.
* Explain where to find event dates and how they differ from the WordPress publication date.
* Show readable dates and times in recurrence change previews without shifting the event time.
* Simplify event and calendar help, including the current-month default.

= 0.9.0 =
* Freeze the documented public shortcodes, blocks, REST routes, metadata, occurrence identities and builder component contracts for the future 1.x line.
* Make recurring-event collections substantially more efficient by priming event, metadata and taxonomy data once per bounded result set.
* Strengthen clean-install, historical-upgrade, derived-data repair, deactivation and both uninstall-retention paths.
* Improve keyboard, focus, text-spacing, forced-colors and 320-pixel reflow behaviour across visitor filters, calendars, pagination and recurrence controls.
* Keep repeated event collections accessible with unique heading references and prevent mobile calendar-list tables from causing horizontal page overflow.
* Add a complete task-based guide for first events, recurrence scopes, filters and colors, Gutenberg, Elementor, Divi 5, privacy, ownership and troubleshooting.
* Re-audit permissions, REST and calendar exports, dependencies, privacy boundaries and release packaging without adding telemetry, cookies or remote runtime services.

= 0.7.0 =
* Add an optional local ICS download for one public one-off event or one exact recurring occurrence.
* Add opt-in Google Calendar and Outlook compose actions with isolated external links and clear snapshot semantics.
* Add an atomic Add to Calendar shortcode, Gutenberg block, Elementor widget and native Divi 5 module over one shared renderer.
* Add an off-by-default native single-event action that never overrides Elementor or Divi Theme Builder ownership.
* Preserve captured timezones, exclusive all-day ends, stable occurrence identities and RFC 5545 text escaping and folding.
* Keep exports public-only and fail closed for drafts, private, password-protected, cancelled, stale or ambiguous event contexts.
* Return local calendar files through a same-origin no-store endpoint without visitor cookies, remote assets or background provider requests.

= 0.6.0 =
* Replace modifier-key multiple selects with semantic category/tag checkboxes, removable choices and clear or restore-default actions.
* Add component-responsive filter disclosures, bounded option search, shareable isolated state and complete no-JavaScript operation.
* Add optional category and deterministic event colors with accessible text contrast, filter swatches and an Auto/Show/Hide calendar legend.
* Show resolved colors as compact dots beside ordinary timed month events while keeping all-day and spanning events as readable solid blocks.
* Add shared filter content and design controls across Gutenberg, Elementor and Divi while preserving existing saved defaults and shortcode output.
* Fix event taxonomy archive headings that could expose WordPress' decorative span markup as visible text.
* Keep queries bounded, color metadata cache-primed and existing events visually unchanged until a new color or presentation setting is chosen.

= 0.5.1 =
* Make open-ended recurrence previews explain their rolling public projection and hide rule-only end controls for one-off and selected-date schedules.
* Add a concise recurrence summary to the native Events overview and clearer source, taxonomy and typography labels in Elementor.
* Label timed multi-day calendar-list segments as starting, continuing or ending while preserving all-day wording.
* Add bounded previous-date, next-date and canonical-series navigation to native exact-occurrence pages.
* Keep calendar feed requests on the active site origin so equivalent host aliases and reverse proxies cannot cause false cross-origin failures.

= 0.5.0 =
* Add fifteen native Divi 5 modules with ordinary-page, Theme Builder, responsive-device and global-preset support.
* Resolve the current one-off event or exact recurring occurrence in Divi Theme Builder while keeping explicit selections public and password-free.
* Add a bounded authenticated Divi composite-preview endpoint with exact document capabilities and generic fail-closed empty states.
* Keep mounted calendars synchronized with Divi device-preview breakpoint changes and namespace dynamic preview IDs per module instance.
* Harden permanent recurring-event deletion against projection races and repair bounded orphan occurrence rows.
* Preserve plugin operation when Divi is absent, inactive or unsupported, and exclude all licensed Divi code and credentials from the release.

= 0.4.0 =
* Add bounded recurring events for daily, weekly, monthly, yearly and selected-date schedules.
* Add explicit Complete series, Only this occurrence and This and following edit scopes with review-before-apply confirmations.
* Add reversible cancellations and sparse per-occurrence date, status, title, image, venue and action overrides.
* Make lists, calendars, feeds, archives, Gutenberg blocks, Elementor widgets, REST, canonical URLs and Event JSON-LD occurrence-aware.
* Add fail-closed occurrence indexing, health checks, bounded repair and renewal, Core sitemap discovery and conservative no-store leaf caching.
* Preserve one-off event behaviour, established public component identifiers and theme/Elementor template ownership.

= 0.3.0 =
* Add native Event List / Grid, Event Calendar and complete Event Details blocks for Gutenberg.
* Add practical, opt-in presentation controls across Elementor, Gutenberg and shared public components.
* Make event category and tag archives use event chronology while preserving the active theme shell.
* Improve Elementor calendar previews, visitor filter reset behaviour, responsive grids and accessible component semantics.
* Preserve existing event data, shortcodes, block names, Elementor widget identifiers and visual defaults.

= 0.2.5 =
* Support PHP 8.2 while continuing to support PHP 8.3, 8.4 and 8.5.
* Test the complete PHP quality suite and packaged WordPress compatibility journeys against the new minimum.
* Refresh development dependencies to patched releases; these tools are not shipped with the plugin.

= 0.2.4 =
* Preserve the active theme or Elementor header and footer on event archives and individual events in classic themes that also contain theme.json.
* Keep full block-theme templates and explicit PHP or block-template overrides working through a tested template hierarchy.
* Add a real WordPress compatibility matrix covering classic, hybrid and full block themes plus both override mechanisms.

= 0.2.3 =
* Rename the pre-approval public identity to MiMe Simple Events and Calendar with the `mime-simple-events-calendar` slug.
* Preserve existing event data, shortcodes, Gutenberg blocks and Elementor widget identifiers across the rename.
* Update the WordPress.org banners, translations, release package and development dependencies.

= 0.2.2 =
* Protect password-locked event metadata in the public WordPress REST API while preserving authorized editor access.
* Add professional WordPress.org documentation, privacy guidance, icons, banners and product screenshots.
* Pin continuous-integration actions to reviewed immutable revisions.

= 0.2.1 =
* Establish the initial pre-approval distribution identity while preserving all event storage and content identifiers.
* Open location and external event actions safely in a new tab.
* Expose Edit with Elementor for individual Events on compatible Elementor installations.

== Upgrade Notice ==

= 2.0.1 =
Update MiMe before switching to WordPress MCP Adapter 0.7.4. Version 0.7.3 remains supported. Your events and AI permissions stay as they are. If you only use the calendar, no setup is needed.

= 2.0.0 =
You can now draft, edit and publish one-off events with a connected AI assistant. AI is off by default. Your events, recurring schedules and templates stay in place. No setup is needed to keep using your calendar.
