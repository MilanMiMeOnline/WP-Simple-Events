# MiMe Simple Events and Calendar

![MiMe Simple Events and Calendar](.wordpress-org/banner-1544x500.png)

**Publish an event once. Update it everywhere on your site.**

Move a concert from 8 to 9 pm in WordPress and the new time appears on the
event page, in the calendar and in every MiMe listing. Schedule a weekly class,
move a single session or give visitors a filtered list of upcoming workshops.

Build your pages with **Gutenberg, Elementor or Divi 5**. The calendar runs
on your own site without a subscription or visitor tracking. You can also
connect an AI assistant to draft, edit and publish one-off events.

[Get started](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/GETTING-STARTED.md) ·
[Read the user guide](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/USER-GUIDE.md) ·
[Report an issue](https://github.com/MilanMiMeOnline/WP-Simple-Events/issues)

## New in 2.0 — From invitation to event

> Draft an event for Friday Night Jazz at The Blue Room. It’s on the first
> Friday of next month at 8 pm. Leave the end time blank and send me the WordPress edit link.

With a compatible AI client connected through the Model Context Protocol
(MCP), that request creates a draft in **Events**. Open it in WordPress to
check the details and publish it with your usual template.

AI assistance is off by default. Choose what the connected account can do
under **Events > Settings**.

- **Drafts** — The MiMe AI draft assistant can find public events and create drafts for one-off events. It can read its own drafts.
- **Editing** — Allow changes to the account’s own drafts. If another editor has changed the event, MiMe requires a fresh read before saving.
- **Publishing** — With the MiMe AI event publisher role, the account can publish its own one-off drafts. With both permissions, it can also update its published events. A confirmation from the client makes a change public immediately.

For manual review, keep the draft assistant role and leave publishing off.
WordPress shows no additional approval screen for confirmed MCP requests.
Use WordPress to edit recurring events and page layouts.

The optional integration requires a single WordPress site, a compatible
client and the separate [WordPress MCP Adapter 0.7.4](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.4) (0.7.3 also works).
See the [setup and test guide in Dutch](docs/AI-MCP-TESTING.md)
and [permission matrix](docs/SECURITY-PERMISSION-MATRIX.md).

## What visitors can do

- Browse a month calendar, a list or a grid of upcoming events.
- Filter by category or tag and share the filtered link. Filters also work without JavaScript.
- Check the venue, follow directions or use your registration link.
- Download an ICS file or open an optional Google Calendar or Outlook link.
  Saved copies do not sync with later changes on your site.

## Requirements

- WordPress 6.9 or newer
- PHP 8.2 or newer
- Elementor 3.35 or newer only for the optional Elementor integration
- Divi 5.11.1 or newer only for the optional Divi integration

Elementor, Divi and WooCommerce are optional and never core dependencies.

## Publish your first event

1. Install and activate the plugin.
2. Check the timezone and date and time formats under **Settings > General**.
3. Choose **Events > Add New**. Enter a title and start date. Set the time or select **All-day event**. Leave an unknown end time blank.
4. Preview the event and publish it when the details are correct.
5. Add **Event Calendar** or **Event List / Grid** to a page. Check the result on a phone as a logged-out visitor.

The event archive is available at `/events/` by default. Each event keeps the
timezone it was saved with, even if you later change your site timezone.

See [Getting started](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/GETTING-STARTED.md)
for a walkthrough.

## Change one date or the whole series

Save your first date and choose a daily, weekly, monthly or yearly schedule.
You can also pick individual dates. Preview the schedule before saving it.

- Choose **Edit one occurrence** to move this Friday’s class to a different room.
- Choose **This and following** if the new room applies from Friday onward.
- Choose **Complete series** to change the venue for every date.

To undo a single exception, choose **Use series value**.
See [Recurring events](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/RECURRING-EVENTS.md)
for more examples.

## Display and editor options

Gutenberg, Elementor and Divi 5 each offer **Event List / Grid**, **Event Calendar**, **Event Details** and **Add to Calendar**. You can also arrange
individual fields such as the title, image, venue and start time in your own
layout. Use Elementor Free for regular pages or Elementor Pro for its Theme Builder.

The same four components are available as shortcodes.

```text
[wpse_events]
[wpse_calendar]
[wpse_event_details]
[wpse_add_to_calendar]
```

See
[Displaying events](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/DISPLAYING-EVENTS.md)
for practical filters, colors and shortcode examples, and
[Builders and templates](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/BUILDERS-AND-TEMPLATES.md)
for current-event contexts and theme ownership.

## Privacy, security and data ownership

MiMe stores events on your WordPress site. It does not set visitor cookies,
collect analytics, load remote scripts or send data to MiMe. Public event
details can appear in page markup, calendar feeds, downloads and WordPress
REST responses. Public MiMe lists and calendars exclude drafts, private
events and password-protected events.

If you connect an AI client, it may send selected events and draft text to
its provider. Use a separate account. An Application Password also works
outside MCP under that account’s normal WordPress permissions. To disconnect,
turn off draft assistance, revoke the password and review the account’s role.

Deactivation keeps your events. Uninstall preserves events and display
settings by default, and always removes the AI settings, roles and request
records. Read
[Privacy, data and updates](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/PRIVACY-DATA-AND-UPDATES.md)
before uninstalling or upgrading an early private build.

## Documentation

- [User guide](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/USER-GUIDE.md)
- [Getting started](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/GETTING-STARTED.md)
- [Displaying events](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/DISPLAYING-EVENTS.md)
- [Recurring events](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/RECURRING-EVENTS.md)
- [Builders and templates](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/BUILDERS-AND-TEMPLATES.md)
- [Troubleshooting](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/TROUBLESHOOTING.md)
- [Privacy, data and updates](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/PRIVACY-DATA-AND-UPDATES.md)
- [Developer and release documentation](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/README.md)

## Contributing and releases

Read [AGENTS.md](AGENTS.md) before changing the project and use
[CONTRIBUTING.md](CONTRIBUTING.md) for setup, testing and review commands. The
functional source of truth is the
[product specification](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/PRODUCT-SPECIFICATION.md).

Release archives use an explicit production allowlist, a minimal optimized
autoloader and reproducible checksum verification. See the
[release process](https://github.com/MilanMiMeOnline/WP-Simple-Events/blob/main/docs/RELEASE-PROCESS.md).

## Support and security reports

Use [GitHub Issues](https://github.com/MilanMiMeOnline/WP-Simple-Events/issues)
for ordinary defects and reproducible feature requests. Never publish exploit
details, credentials, nonces or personal data; use [SECURITY.md](SECURITY.md) for
private vulnerability reporting.

## Licence

[GPL-2.0-or-later](LICENSE). Bundled third-party notices are in
[THIRD-PARTY-NOTICES.txt](THIRD-PARTY-NOTICES.txt).
