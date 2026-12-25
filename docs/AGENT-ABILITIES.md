# Agent abilities

LandTech Extras can expose existing widgets to a connected agent through the WordPress Abilities API. The plugin does not call an AI provider. The connected agent supplies the instructions.

This surface is off until an administrator turns on **Elementor Extras → Advanced → Agent abilities**.

## Requirements

- WordPress 6.9 or newer, so `wp_register_ability()` exists
- Elementor active
- Official [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) plugin, if the client connects over MCP
- HTTPS, so WordPress can issue Application Passwords
- The Agent abilities setting set to Yes

The free plugin still runs on WordPress 6.2. Older sites simply do not register these abilities.

The Advanced tab status list is the in-plugin copy of these notes. It reports whether the Abilities API is available, whether an MCP adapter is detected, whether Agent abilities are on, the draft-page write limits, the document lock, sensitive-setting handling, the write budget, the document size cap, and the audit log.

## Setup

1. Install and activate LandTech Extras for Elementor.
2. Install and activate the official MCP Adapter plugin from WordPress.org.
3. Turn on **Elementor Extras → Advanced → Agent abilities** and save.
4. Create an Application Password for the WordPress user the agent will use. That user needs `edit_pages` to create a draft. An Editor Application Password can still publish pages through WordPress core REST (`/wp/v2/pages`). If the agent must be unable to publish, use a user who cannot publish pages. The ability checks only stop these LandTech abilities from publishing.
5. Point the MCP client at:

```
https://example.com/wp-json/mcp/mcp-adapter-default-server
```

Use the site address from **Settings → General**. Authenticate with the WordPress username and the Application Password.

Desktop clients such as Claude Desktop and Cursor usually connect through `@automattic/mcp-wordpress-remote`. Direct HTTP clients send `Authorization: Basic` with that username and Application Password. After `initialize`, later MCP calls need the `Mcp-Session-Id` header and `MCP-Protocol-Version: 2025-11-25`.

The adapter exposes generic tools: discover abilities, read one ability, and execute one ability. LandTech abilities are executed by name. Execute arguments are `ability_name` plus `parameters`.

Logged-out requests to the MCP endpoint return 401. Ability discovery and execution still run that ability's permission check.

## Abilities

| Ability | Kind | Permission | What it does |
|---|---|---|---|
| `landtech-extras/list-widgets` | read | `edit_posts` | Lists LandTech widgets: name, title, categories, source, available. No class paths. |
| `landtech-extras/get-widget-schema` | read | `edit_posts` | Returns the writable controls for one LandTech widget. |
| `landtech-extras/get-document-widgets` | read | `edit_post` on the document | Lists LandTech widgets in one document. Other Elementor widgets are omitted. Sensitive settings are cleared. |
| `landtech-extras/create-draft-page` | write | `edit_pages` | Creates a draft page. Optional title only. Never publishes. |
| `landtech-extras/insert-widget` | write | `edit_post` on the document | Inserts one LandTech widget into a **draft page**. |
| `landtech-extras/update-widget-settings` | write | `edit_post` on the document | Updates settings on one LandTech widget in a **draft page**. |

There is no publish ability, no raw `_elementor_data` write, and no custom widget generator.

Readonly abilities are listed and run over the authenticated Abilities REST API as well as MCP. REST exposure is not authorization. A logged-out REST run returns 401.

`list-widgets` accepts optional `source` (`free` or `premium`) and `category`.

## Writable controls

The first release can write these Elementor control types: text, textarea, wysiwyg, number, slider, switcher, select, select2, choose, color, url, media, icons, repeater, and date_time.

Hidden and code controls are not writable. Other controls, including many style group controls, are omitted from the writable schema. Unknown keys fail and the document is left unchanged.

Sensitive controls are omitted from the writable schema and cleared in document reads. That includes API keys, tokens, passwords, license keys, webhook URLs, endpoint URLs, and URLs whose query string carries a credential. Forms Pro `webhook_url` and `zapier_webhook_url`, and Experience Builder `crm_webhook_url`, are treated as sensitive.

CHOOSE options are accepted when Elementor stores each label as an array with a `title`. A choice control with no representable options is omitted. Single-select controls reject arrays. Multiple SELECT2 controls require an array of allowed values.

Call `get-widget-schema` before writing. Use the control names from that schema. The LandTech heading widget name is `heading-extended`, not `heading`. The filterable gallery widget name is `ltxe-gallery-filterable`.

## Placement

`insert-widget` accepts an optional `container_id`.

- If `container_id` is a container or column in that document, the widget is appended there.
- If `container_id` is a section with exactly one column, the widget is appended to that column.
- If `container_id` is an empty section, or a section with more than one column, placement fails.
- If it is omitted, the widget is appended to the first suitable container or column.
- If the document is empty, one root container or section/column is created and the widget is placed inside it.
- Any other placement returns an error.

## Safety

- Writes go through Elementor's document `save()` path.
- Writes are limited to draft pages. Pending, published, and non-page documents are rejected.
- A per-document lock is acquired before the element tree is read and held through save. The lock uses a unique option name so two requests cannot both create it. The document status, modified time, and any Elementor post lock held by another user are checked again immediately before save.
- An editor can create their own draft and can edit only documents they can already edit.
- Sensitive setting keys are cleared in document reads and omitted from the writable schema. Reads use the widget control definitions, including labels such as “Webhook URL”. URLs with user-info credentials or nested secret query keys are cleared.
- Successful writes fire `landtech_extras/agent_abilities/write` with user ID, ability name, document ID, and element ID.
- A bounded audit log of the last 100 writes, including failures, is stored in `landtech_extras_agent_audit`. Administrators can read the latest entries on Elementor Extras → Advanced. Failed calls write at most 30 audit entries per user in the same 600-second window. History starts with 3.0.14. Sites upgrading from an earlier release have no prior entries.
- Successful writes are limited to 30 per user in a fixed 600-second window. The counter is incremented atomically. Failed or invalid calls do not consume that budget.
- Document reads and writes refuse documents larger than 500000 bytes. The size is checked again after each mutation and before a document read is returned.

## Sample prompt

Create a draft page using the LandTech filterable gallery.

A connected agent that follows that prompt should:

1. Call `landtech-extras/list-widgets` and find `ltxe-gallery-filterable`.
2. Call `landtech-extras/get-widget-schema` for that widget.
3. Call `landtech-extras/create-draft-page`.
4. Call `landtech-extras/insert-widget` with the new `document_id`.
5. Optionally call `landtech-extras/update-widget-settings` for writable controls such as `all_label`.
6. Leave the page as a draft for a person to review in Elementor.

The same sequence works for a Premium widget when Premium is active. One validated example is `ee-marketing-button` with `button_text`.

## Validation notes

These notes come from 25 Dec 2026 staging runs on extrasforelementor.com with WordPress 7.2, Elementor, the free plugin, Premium 4.1.8, and the official MCP Adapter 0.7.4. Cursor acted as the external MCP client over the default HTTP server.

The 3.0.14 lock, redaction, and audit changes were rechecked the same day after that build was installed on staging. MCP initialize returned HTTP 200. Discover listed all six LandTech agent abilities. `list-widgets` with `source=free` included `ltxe-gallery-filterable` and did not include core `heading`. The gallery schema included `all_label`. A draft page was created, the gallery was inserted, and `all_label` was updated to `Everything`. The page stayed a draft. A logged-out request for that draft returned 404. The audit option recorded the three successful writes. The retest draft and the temporary Application Password were removed afterward.

Successful free-plugin result:

- Discover listed all six LandTech agent abilities.
- `list-widgets` with `source=free` included `ltxe-gallery-filterable`.
- The gallery schema included `all_label`.
- A draft page was created, the gallery was inserted, and `all_label` was updated to `Everything`.
- The page stayed a draft. A logged-out request for that draft returned 404. An administrator preview showed the Filterable Gallery with the **Everything** filter.

Successful Premium result, with Premium active:

- `list-widgets` with `source=premium` included `ee-marketing-button`.
- A second draft received that widget with `button_text` set to `Book a consult`.

Free-only check:

- Premium was deactivated for one request, then reactivated.
- With Premium off, the Premium marketing button disappeared from `list-widgets`, and the free filterable gallery remained listed.

## Common failures

| What the agent tried | What happens |
|---|---|
| Widget name `heading` | `landtech_extras_ability_unknown_widget`. Use `heading-extended`. |
| A control that is not in the writable schema | `landtech_extras_ability_unknown_control`. The document is unchanged. |
| A `javascript:` URL on a url control | `landtech_extras_ability_invalid_value`. |
| A write to a published page, including the homepage | `landtech_extras_ability_draft_only`. |
| REST GET run without an `input` object | `ability_invalid_input`. Readonly REST runs need `input` as an object, for example `input[source]=free`. |
| MCP `tools/list` without `Mcp-Session-Id` | The adapter rejects the call. Initialize first, then send the session header. |
| MCP calls after initialize without `MCP-Protocol-Version: 2025-11-25` | The adapter rejects the call. |
| Agent abilities left off | Execute returns a permission error. The abilities are not usable until an administrator opts in. |

## Permission errors

| Caller | Result |
|---|---|
| Logged-out MCP `initialize` | HTTP 401. |
| Logged-out REST run of `list-widgets` with a valid `input` object | HTTP 401, `rest_ability_cannot_execute`. |
| Subscriber | Cannot list widgets or create a draft. MCP execute returns permission denied. |
| Contributor | Can list widgets (`edit_posts`). Cannot create a draft page (`edit_pages`). |
| Author | Can list widgets. Cannot create a draft page. Cannot read another user's draft. |
| Editor | Can connect over MCP, create a draft, and insert the filterable gallery. |
| Administrator with Agent abilities off | Execute is denied until the setting is turned back on. |

Connect the agent as a user with the lowest role that can do the work. Revoke that user's Application Password to cut the client off.

## Privacy

The plugin does not send widget data to an external AI service. The connected agent receives the ability inputs and outputs through the site's authenticated Abilities REST API or MCP connection. Listing or running an ability still requires a logged-in user who passes that ability's permission check.

## After validation

Phase 2 is a usage check of this agent layer. Widget discovery and draft write access should be judged from real Pro and agency use before any later custom-widget work is considered. Questions for those users:

1. Is listing LandTech widgets and reading a writable schema useful in the agent you already use?
2. Is creating a draft page and inserting or updating a widget enough, or do you need other draft-only actions?
3. Which failures or permission errors got in the way?
4. What would you expect next, still without automatic publishing?
