# Bolt Edit

Frontend content editing for AI-built WordPress themes. The theme owns the design, your client edits the words and images right on the website.

## What Bolt Edit does

Bolt Edit is made for custom WordPress themes built by an AI coding agent such as Codex, Claude, Gemini or Cursor. It gives the agent the rules to build the theme properly, and gives your client a simple editing layer on top.

**For your clients**

- Edit text, rich text, buttons and images on the page with the **Edit** button.
- Images sit in fixed frames, so a new image never breaks the layout.
- Content from other plugins (WordPress, ACF, JetEngine, WooCommerce) opens its own edit screen in a popup, with the clicked field highlighted.
- Private comments with pins and an inbox.
- Access per person: Edit content, Comment, Focus mode and Dev mode, with comment-only access for clients who should only give feedback.
- Focus mode: people start on the website instead of the dashboard, with a cleaner top bar.
- Notifications: email the people you choose about edits and comments.

**For you as the developer**

- AI instructions per topic, with your own additions. A connected agent reads them with the `bolt-edit/get-instructions` ability.
- A clean-up prompt that checks the whole site against the instructions.
- Dev mode: inspect classes, spot hard-coded values and adjust spacing.
- Regular pages: edit texts, buttons and images in block editor pages of an existing website. Off by default.
- Templates overview, change log and access per person.
- Works with your SEO plugin: Rank Math, Yoast SEO, SEOPress and All in One SEO get the text of your real pages for their content checks.

Visitors never load Bolt Edit, so it does not make your website slower.

## Requirements

- WordPress 6.4 or newer
- PHP 7.4 or newer
- A custom theme built to use Bolt Edit's helpers, or a website built with the WordPress block editor (turn on Regular pages)

Bolt Edit does not make pages of a pagebuilder such as Elementor editable.

## Installation

1. Download the versioned `bolt-edit-*.zip` from the latest GitHub release.
2. In WordPress, open **Plugins → Add Plugin → Upload Plugin**.
3. Upload the ZIP and activate **Bolt Edit**.
4. Open **Bolt Edit → How to use** and give the starter prompt to your coding agent.

## Theme helpers

The full instructions for coding agents are in [`docs/agent-instructions.md`](docs/agent-instructions.md) and inside WordPress under **Bolt Edit → AI instructions**.

- `bolt_edit_text()`
- `bolt_edit_richtext()`
- `bolt_edit_button()`
- `bolt_edit_image()`
- `bolt_edit_managed_region_open()` and `bolt_edit_managed_region_close()`


## Version 1.4.5

All in One SEO also gets the real page text for its content checks, and all SEO plugins now get it on every page, without counting the editor text twice. The AI instructions check contrast, form labels and icon buttons, build flexible sections without ACF Pro, and build the theme on the website instead of in a local folder.

## Version 1.4.0

Access per person instead of per role: Edit content, Comment, Focus mode and Dev mode. Comment-only access for people who should only give feedback. Optional email notifications about edits and comments. Existing access, Focus mode and Dev mode are carried over automatically.

## Version 1.3.9

Regular pages: use Bolt Edit on an existing website with a normal theme, such as Astra with Spectra. Texts, buttons and images in the content of pages and posts become editable on the website and are saved in the WordPress page itself, with a revision. Off by default, under **Bolt Edit → Features → Regular pages**.

## Version 1.3.8

Bulk actions, counts and undo for comments. The Edit bubble can be dragged out of the way. The SEO box is gone: use an SEO plugin if you want one (Rank Math, Yoast SEO and SEOPress get the real page text for their content checks). Deleted images leave a clickable placeholder for editors, and choosing an image saves it straight away. New AI instructions for flexible sections, components, translations, custom fields and site migrations.

## Version 1.2.0

Translation support (Polylang/WPML): Bolt Edit stays off on translated pages and lists its texts for translation. New `bolt_edit_saved` action for cache clearing. AI agents can page and filter the change log, list all comments and see when a template page list is cut off. Themes now keep showing client edits when Bolt Edit is off.

## Version 1.1.0

AI instructions per topic, a clean-up prompt, Dev mode, a Templates tab, Access per role, an SEO box and a How to use page. Content from other plugins opens in a popup. The Clients role is replaced by Focus mode (existing Clients become Editors with Focus mode). Visitors never load Bolt Edit.

[Report a problem or share an idea](https://github.com/Bolt-Connect/bolt-edit/issues)

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## GitHub updates

Published stable releases appear in WordPress plugin updates. No GitHub token or wp-config.php change is needed. Use **Bolt Edit → Features → Plugin updates → Check for updates** to refresh immediately. Automatic updates follow your WordPress choice. Updates preserve content, comments, and settings.

For a release, bump the plugin version (header and `BOLT_EDIT_VERSION`) and readme stable tag, commit the changes, and publish a stable GitHub release with the matching tag (`v` plus the version number). Attach an installable ZIP containing the `bolt-edit/` folder.

Developed and maintained by [Bolt Connect](https://boltconnect.nl).
