# User guide

MiMe Simple Events and Calendar keeps event publishing close to normal
WordPress publishing. Start with the short route below, then open only the guide
for the task you are working on.

## Optional AI assistance

Under **Events > Settings**, enable draft assistance to let a separate account
turn a brief into a draft. Leave publishing off to review every event yourself.
For direct publication, enable publishing and assign **MiMe AI event publisher**
to the connected account. Enable editing separately to change its own events.
Confirmed edits to live events take effect immediately. See the
[local MCP setup and test guide](AI-MCP-TESTING.md) for limits and examples.

## The shortest route to a working events page

1. [Install the plugin and publish one event](GETTING-STARTED.md).
2. Create a page and insert the **Event List / Grid** or **Event Calendar** block.
3. Use [Displaying events](DISPLAYING-EVENTS.md) to choose filters, colors and
   layout without writing custom CSS.
4. If an event repeats, save its dates first and then follow
   [Recurring events](RECURRING-EVENTS.md).

## Choose a guide

- [Getting started](GETTING-STARTED.md) — install, configure WordPress, create
  the first event and verify the public result.
- [Displaying events](DISPLAYING-EVENTS.md) — archive, list/grid, calendar,
  filters, colors, shortcodes and Add to Calendar.
- [Recurring events](RECURRING-EVENTS.md) — create a schedule and safely edit
  one occurrence, this-and-following or the complete series.
- [Builders and templates](BUILDERS-AND-TEMPLATES.md) — Gutenberg, Elementor
  Free/Pro, Divi 5 and native theme templates.
- [Troubleshooting](TROUBLESHOOTING.md) — common publishing, display, timezone,
  recurrence and builder problems.
- [Privacy, data and updates](PRIVACY-DATA-AND-UPDATES.md) — what is stored or
  public, uninstall behavior, backups and supported upgrade paths.

## Where settings live

- **Events > Add New** creates a normal event.
- **Events > All Events** lists events and summarizes their schedule.
- **Events > Event Categories** manages categories and optional calendar colors.
- **Events > Event Tags** manages event-only tags.
- **Events > Settings** controls the archive, timezone presentation, native Add
  to Calendar, structured data, maintenance and optional data deletion.
- **Settings > General** remains the source for the website timezone, date format
  and time format. The plugin deliberately does not create competing settings.

## Supported environment

- WordPress 6.9 or newer;
- PHP 8.2 or newer;
- Elementor 3.35 or newer when using the optional Elementor integration;
- Divi 5.11.1 or newer when using the optional Divi integration.

Elementor, Divi and WooCommerce are optional. The event editor, native pages,
shortcodes and Gutenberg blocks work without them.

## Getting help

For a reproducible defect or feature request, use
[GitHub Issues](https://github.com/MilanMiMeOnline/WP-Simple-Events/issues).
Do not publish credentials, nonces, personal data or exploit details. Report a
security issue privately by following [SECURITY.md](../SECURITY.md).
