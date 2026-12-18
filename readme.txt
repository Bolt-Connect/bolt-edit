=== Bolt Edit ===
Contributors: boltconnect
Tags: frontend editing, ai, custom theme, content editing, client editing
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.4.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Frontend content editing for AI-built WordPress themes. The theme owns the design, your client edits the words and images.

== Description ==

Bolt Edit gives your clients a simple way to edit their website. They click **Edit** on the page, change a text or an image, and save. No dashboard, no pagebuilder, no way to break the design.

It is made for custom WordPress themes built by an AI coding agent such as Codex, Claude, Gemini or Cursor. Bolt Edit gives that agent the rules to build the theme properly, and gives your client the editing layer on top.

**For your clients**

* Edit text, rich text, buttons and images right on the page, with the **Edit** button
* Images sit in fixed frames, so a new image never breaks the layout
* Content from other plugins (WordPress, ACF, JetEngine, WooCommerce) opens its own edit screen in a popup, with the clicked field highlighted
* Private comments on any part of the page, with pins and an inbox
* **Access per person**: choose who may edit content, who may only comment, and who gets Focus mode or Dev mode
* **Focus mode**: people start on the website instead of the dashboard, with a cleaner top bar
* **Notifications**: email the people you choose about edits and comments, bundled if you like

**For you as the developer**

* **AI instructions:** default rules for front-end editing, templates, content, design system, mobile, speed, safety, SEO and checks. Add your own rules per topic. A connected agent reads everything itself with the `bolt-edit/get-instructions` ability.
* **Clean-up prompt:** one prompt that makes your agent check the whole site against the instructions and fix what slipped, ending with a short summary in plain words
* **Dev mode:** inspect the classes on any element, spot hard-coded values and adjust spacing with your own design system
* **Regular pages:** edit texts, buttons and images in block editor pages of an existing website. Off by default.
* **Templates:** see every template of the theme and where it is used
* **Change log:** who changed what, where and when, with before and after
* Works with your SEO plugin: Rank Math, Yoast SEO, SEOPress and All in One SEO get the text of your real pages for their content checks, also when you install them later

**Good to know**

* **Your website stays fast.** Bolt Edit only loads for logged-in people who may edit or comment. Visitors never load it.
* **Turning Bolt Edit off is safe.** Your agent builds a normal WordPress theme, so every page keeps showing its content without Bolt Edit.
* **A theme you can hand over.** One design system, real WordPress pages and images in the Media Library, so another developer can keep building.

Bolt Edit works with themes built to use its helpers, and with pages made in the WordPress block editor when Regular pages is on. Pages of a pagebuilder such as Elementor are not editable.

== Installation ==

1. Download the `bolt-edit-*.zip` from the latest GitHub release and upload it under **Plugins → Add Plugin → Upload Plugin**.
2. Activate Bolt Edit.
3. Connect your AI tool to the website through an MCP plugin or solution of your choice.
4. Open **Bolt Edit → How to use**, copy the starter prompt for your starting point (an idea or an existing HTML design) and give it to your agent.
5. Before you launch, run the clean-up prompt.
6. Open the website while logged in and click **Edit**.

== Frequently Asked Questions ==

= Does Bolt Edit work with my existing theme or pagebuilder? =

With an existing theme, yes: turn on Regular pages to edit the texts and images of pages made in the WordPress block editor. Pages of a pagebuilder such as Elementor are not supported.

= Who can edit content? =

Administrators always. Add anyone else under **Bolt Edit → Features → Access** and choose per person: Edit content, Comment, Focus mode and Dev mode. Developers can use the `bolt_edit_can_edit` filter for custom rules.

= Does Bolt Edit make my website slower? =

No. Visitors never load Bolt Edit. The editing tools only load for logged-in people who may edit or comment.

= What happens when I turn Bolt Edit off? =

Your website keeps working and every page keeps showing its content. You lose the editing and the AI instructions, so we recommend keeping it on.

= How does my AI agent know the rules? =

The starter prompts tell the agent to read the instructions with the `bolt-edit/get-instructions` ability. It returns the default instructions together with your own additions.

= Is my content safe when the theme changes? =

Yes. Each field has a stable ID, and a saved value always wins over the theme's default.

= How do I get updates? =

Bolt Edit updates through GitHub releases and shows up in the normal WordPress plugin updates. Use **Bolt Edit → Features → Plugin updates → Check for updates** to check right away. Updates keep your content, comments and settings.

== Changelog ==

= 1.4.5 =
* New: All in One SEO now also gets the text of the rendered page in its content analysis, like Rank Math, Yoast SEO and SEOPress. Nothing is saved in the All in One SEO settings.
* Improved: SEO plugins now get the rendered page text on every published page, also when the editor holds a long text. The editor text is left out of that page text, so nothing is counted twice. The 300-word limit is gone.
* Improved: the checks at the end of the AI instructions also cover contrast, form labels and icon button names.
* Improved: flexible sections no longer need ACF Pro or Secure Custom Fields. By default the agent builds them with its own fields, and only uses Flexible Content when ACF Pro or Secure Custom Fields is already active.
* Improved: the starter prompts say that the theme is built on the website through the MCP connection, never in a folder on your computer. Your HTML files are only read.

= 1.4.0 =
* New: access is now set per person instead of per role. Each person gets four switches: Edit content, Comment, Focus mode and Dev mode. Administrators are always on the list and can always edit and comment.
* New: comment-only access. People with Comment but not Edit content see a Comment button and can pin feedback without changing anything.
* New: Notifications. Choose who gets an email when someone edits content or leaves a comment, bundled into one email every 6 hours if you like. Bolt Edit checks whether your website has an SMTP plugin to send email, and has a test button.
* Changed: Focus mode and Dev mode are set per person under Access, so their own panels are gone. Dev mode is no longer limited to administrators.
* Fixed: Rank Math, Yoast SEO and SEOPress now also get the text of the rendered page when the editor holds only a short description (300 words or less).
* Improved: the AI instructions cover admin columns and Quick Edit for post types, and more accessibility checks.
* Updating is safe: everyone who had access through their role, and everyone with Focus mode or Dev mode, is added to the new list automatically.

= 1.3.9 =
* New: Regular pages. Edit the texts, buttons and images of normal pages and posts on an existing website, such as Astra with Spectra. Turn it on in Bolt Edit, Features, Regular pages. It is off by default. Headers, footers, menus, widgets, forms and pagebuilder pages are left alone.

= 1.3.8 =
* New: bulk actions for comments, administrators can delete resolved comments, counts on the Open and Resolved filters, and Undo after a bulk resolve or reopen.
* New: drag the Edit and Dev bubble anywhere on the page. It remembers where you left it in that browser.
* New: Rank Math, Yoast SEO and SEOPress get the text of the rendered page, so their content checks work on Bolt Edit pages.
* New: when a theme has no editor styles, the block editor gets a clean system-font style. The filter bolt_edit_editor_fallback_styles turns it off.
* New: AI instructions for flexible sections (ACF Pro or Secure Custom Fields), components, translation plugins, custom field edit screens, and a Migration tab for converting an existing website from a pagebuilder.
* Changed: Bolt Edit no longer has its own SEO box. An SEO plugin does the SEO when you want one, such as Rank Math. Titles and descriptions saved earlier stay in the database but are no longer printed.
* Changed: the AI instructions no longer ask which SEO plugin or navigation approach to use. Navigation is always built with WordPress menus.
* Fixed: when an image a page still uses is deleted from the Media Library, editors see a clickable placeholder to choose a new one. Visitors still see nothing.
* Fixed: the Media Library popup stays readable on themes with light text.
* Improved: choosing an image with Use image saves it straight away.
* Improved: the Templates tab reads at most 500 pages per template, so it stays fast on large websites.
* Fixed: the Access tile in the Features overview opens Access, comment pins no longer cover the Dev mode panel, and Plugin Check notices.

= 1.2.0 =
* New: translation plugins that read wpml-config.xml (such as Polylang and WPML) list the Bolt Edit texts for translation.
* Changed: on a translated page (not the default language) Bolt Edit stays off, so saving can no longer overwrite the original text. Translate in the translation plugin. The filter bolt_edit_is_default_language changes this.
* New: the bolt_edit_saved action fires after every saved field (field ID and value), so a site can clear its page cache.
* New: the list-changes ability for AI agents can page back through the whole activity log and filter by field, user, page and date.
* New: the list-comments ability can return open, resolved or all comments.
* Changed: the list-templates ability lists 20 pages per template by default and tells agents when the list is cut off.
* Changed: the agent instructions now tell themes to show saved Bolt Edit texts straight from the database when Bolt Edit is off, and to load Media Library images by their ID.

= 1.1.0 =
* New: AI instructions tab with default rules per topic and your own additions. Agents read them with the bolt-edit/get-instructions ability.
* New: a clean-up prompt that checks the whole site against the instructions and ends with a short summary.
* New: Dev mode for administrators: inspect classes, spot hard-coded values and adjust spacing.
* New: Templates tab, Access settings per role, and an SEO box for sites without an SEO plugin.
* New: How to use page with four phases and starter prompts that fill in the website address.
* Changed: content from other plugins opens the full edit screen in a popup, with the clicked field highlighted.
* Changed: the Clients role is replaced by Focus mode. Users with the Clients role become Editors with Focus mode automatically.
* Changed: the Edit button replaces the Open Bolt Edit button.
* Changed: Plugin updates moved to Bolt Edit → Features.
* Improved: visitors never load Bolt Edit and never cause database writes.

= 1.0.0 =
* First release of Bolt Edit.
* Text, rich text, button and image fields, editable on the live page.
* Empty image fields show a clickable placeholder for editors, so a theme can ship without images.
* Managed regions, a Changes log, private comments and an optional Clients role.
* Dutch translation. Bolt Edit follows the WordPress language: Dutch for every Dutch locale, English for all other languages.
* Instructions for AI agents and updates through GitHub releases.
