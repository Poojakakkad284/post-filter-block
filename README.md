# Post Filter Block

Post Filter Block is a lightweight WordPress plugin that:

- Registers a custom post type "Event".
- Adds a Difficulty Level custom field (metabox) to Posts and Events.
- Provides a Gutenberg block "Post List (Difficulty filter)" that lists posts and events, shows featured images, and supports filtering by difficulty and a configurable column/grid view.
- Uses server-side rendering for front-end output and provides REST endpoints to populate the editor preview controls.

## Features

- Custom Post Type: `event` (public, REST-enabled).
- Difficulty Level meta (post meta key: `difficulty_level`) for `post` and `event`.
- Metabox for easy selection of Difficulty (Easy, Medium, Hard) on posts and events.
- Gutenberg block:
  - Live editor preview (uses custom REST endpoints).
  - Server-side rendered front-end output (SEO friendly).
  - Shows featured image, title, excerpt, and difficulty meta.
  - Column/grid view (1–4 columns).
  - Controls for difficulty filter, number of posts, and number of columns.

## Requirements

- WordPress 5.8+ (supports Gutenberg and block editor APIs).
- PHP 7.4+ recommended.
- Theme that supports featured images.

## Installation

1. Copy the plugin folder to `wp-content/plugins/post-filter-block/` keeping the structure:
   - `post-filter-block.php`
   - `block/block.js`
   - `block/editor.css`
   - `block/style.css`
2. Activate the plugin from the WordPress admin: Plugins → Installed Plugins → "Post Filter Block".
3. If you have custom permalinks, you may want to flush rewrite rules by visiting Settings → Permalinks (no changes required).

Alternatively, if you want to test quickly, create the file `post-filter-block.php` in `wp-content/mu-plugins/` with the contents (not recommended for production).

## Usage

1. Create content:
   - Add Posts or create Events (in the sidebar menu "Events" → Add New).
   - Set a Featured Image for each post/event.
   - Use the Difficulty Level metabox in the post/event edit screen to select Easy, Medium, or Hard (or leave blank).
2. Add the block:
   - Edit a page or post in the block editor.
   - Add block: "Post List (Difficulty filter)" (category: widgets).
   - In the block inspector:
     - Choose Difficulty (dropdown: distinct values found across published posts/events).
     - Set "Number of posts to show".
     - Set "Columns (grid)" between 1 and 4.
   - The editor shows a live preview; front-end rendering is handled server-side.

## Block Attributes

- difficulty (string) — filter value (empty string = show all).
- postsToShow (number) — how many posts/events to show (default: 5).
- columns (number) — grid columns (1–4, default: 3).

## REST Endpoints

The block editor uses two endpoints to populate the controls and preview:

- GET /wp-json/post-filter-block/v1/difficulties
  - Returns an array of distinct difficulty values (strings) from published events.
  - Example response: `["Easy","Medium","Hard"]`

- GET /wp-json/post-filter-block/v1/posts?per_page=5&difficulty=Easy
  - Returns an array of simplified post objects for the editor preview.
  - Supported query parameters:
    - `per_page` (integer) — number of items (default: 5)
    - `difficulty` (string) — optional filter value
  - Each item includes: id, title, excerpt, permalink, difficulty, post_type, featured_image (url or empty string).

These endpoints are public (permission_callback => __return_true) to allow editor preview usage. If your site requires stricter permissions, modify the permission_callback in the plugin.

## Custom Post Type: Event

- Slug: `event` (archive at `/events/`)
- Public, has REST support and archive.
- Supports: title, editor, excerpt, thumbnail, custom-fields.

## Difficulty Metabox

- Metabox is available on the edit screen for `post` and `event`.
- Options (default): `- Select -`, `Easy`, `Medium`, `Hard`.
- Saves to post meta key: `difficulty_level`.
- The metabox uses a nonce `pfb_difficulty_nonce` and is saved on `save_post`.
- The meta is registered with `register_post_meta()` and exposed via REST.

To change the available difficulty options, edit the array in post-filter-block.php in the `pfb_render_difficulty_metabox` function.

## Customization Notes

- Meta key: currently `difficulty_level`. To change this, update:
  - PHP: queries (`meta_query`), meta registration, metabox saving, REST queries.
  - JS: the editor fetch endpoint stays the same; values are returned by REST and used directly.
- Thumbnail size: currently `medium`. Change the size in `get_the_post_thumbnail_url()` calls inside the plugin.
- Make difficulty choices configurable via an admin settings page if you need dynamic choices — I can add that.

## Troubleshooting

- Featured images not showing:
  - Ensure the post/event has a Featured Image set.
  - Ensure your theme supports `post-thumbnails` with `add_theme_support( 'post-thumbnails' )`.
- Permalinks 404 for Event archives:
  - Flush rewrite rules by visiting Settings → Permalinks then Save.
- Difficulty values not appearing:
  - Ensure you have at least one published post/event with the `difficulty_level` meta set.
  - The editor dropdown reads distinct non-empty values from published items.

## Security and Performance

- Inputs are sanitized with `sanitize_text_field()` and nonces are used in the metabox save.
- REST endpoints are intentionally simple for editor preview; consider adding caching on high-traffic sites.
- If you expose this to untrusted users, implement stricter permission callbacks for REST routes.

## Changelog

- 1.0.0 — Initial block and REST endpoints (post filtering by difficulty). Added Event CPT and metabox for difficulty. Added featured image support and columns/grid layout.

## License

This example plugin is provided as-is. You may adapt and redistribute under your preferred license. (Include a license file if you plan to publish.)