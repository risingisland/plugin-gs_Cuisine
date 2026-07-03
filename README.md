# Cuisine Menu Manager

A restaurant menu manager plugin for GetSimpleCMS-CE. Manage categories, dishes, allergens, price variants and images from the admin, and display your menu on the frontend using shortcodes or PHP template tags.

---

## Requirements

- GetSimpleCMS-CE 3.3.x
- PHP 7.4+ with SQLite3 extension

---

## Installation

1. Copy `gs_Cuisine.php` to your `plugins/` folder
2. Copy the `gs_Cuisine/` folder to your `plugins/` folder
3. Go to **Admin → Pages → GS Cuisine** and activate the plugin
4. The database (`data/other/gs_cuisine.db`) is created automatically on first load

---

## Admin

### Categories tab

The main view lists all categories with their slug, item count, and status. From here you can:

- **Add a category** — click `+ Add Category`, fill in the modal
- **Edit a category** — click `Edit` to open the detail view, where you can update the category name, slug, image and active status, and manage its dishes below
- **Delete a category** — also deletes all dishes in it (cascade)
- **Reorder categories** — drag the ⠿ handle

Each category can have an optional **image**, displayed to the left of the category title on the frontend (list, grid and columns layouts) or as a small circular icon inside the tab button (tabs layout).

### Adding / editing a dish (plate)

Click `+ Add Dish` or `Edit` on any dish to open the dish modal. Fields:

| Field | Notes |
|---|---|
| Name | Required |
| Description | Optional, shown below the name |
| Price | Single price — leave blank if using variants |
| Price variants | Repeatable label + price rows (e.g. Media / Ración) — overrides single price |
| Badge | One of: New, Vegan, Vegetarian, Spicy, Gluten Free, Recommended, Seasonal |
| Active | Uncheck to hide from frontend without deleting |
| Image | Selected via the built-in image browser |
| Allergens | EU 14 allergens — shown as icons on the frontend with a key at the bottom |

### Image browser

Click **Select Image** to open the built-in image browser. It shows the contents of your `data/uploads/` folder with folder navigation. You can also **upload new images** directly from the browser — they are saved to the current folder and thumbnails are generated automatically.

### Settings tab

| Setting | Notes |
|---|---|
| Currency symbol | Default: € |
| Currency position | Before or after the price |
| Decimal places | 0–4 |
| Decimal separator | Default: , |
| Thousands separator | Default: . |
| Default layout | List / Grid / Tabs — used when no `layout` param given |
| Frontend language | Language used for allergen names, badges etc. on the public site — independent of the admin language |
| Show descriptions | Toggle item descriptions on frontend |
| Show images | Toggle item images on frontend |
| Show allergens | Toggle allergen icons and key on frontend |

The Settings tab also contains a **full shortcode and template tag reference**.

---

## Frontend Usage

### Shortcodes

Place any of these in a page's content area:

```
{cuisine}
{cuisine layout="list"}
{cuisine layout="grid"}
{cuisine layout="tabs"}
```

### PHP template tags

Use these in your theme's template files:

```php
<?php gs_cuisine(); ?>
<?php gs_cuisine_list(); ?>
<?php gs_cuisine_grid(); ?>
<?php gs_cuisine_tabs(); ?>
<?php gs_cuisine_columns(); ?>
```

All functions accept an **options array** — pass only the options you need, in any order:

```php
gs_cuisine([
    'layout'       => 'list|grid|tabs|columns',
    'tag'          => 'badge-slug',
    'only'         => 'cat-slug,cat-slug',
    'exclude'      => 'cat-slug,cat-slug',
    'allergen_key' => 'no|all',
]);
```

---

## Options Reference

### `layout`

Controls the display layout.

| Value | Description |
|---|---|
| `list` | Vertical list of items within each category |
| `grid` | Responsive card grid |
| `tabs` | Category tabs with items below — tab buttons show category image if set |
| `columns` | 2-column layout — categories distributed automatically by height |
| *(omitted)* | Uses the Default Layout setting |

```
{cuisine layout="grid"}
<?php gs_cuisine_grid(); ?>
```

---

### `layout="columns"` — 2-column layout

Displays the menu in two balanced columns. Categories are kept intact — no category is ever split across columns. The browser distributes categories automatically to equalise column heights, following the sort order set in the admin (left column top-to-bottom, then right column).

This is ideal for a printed menu style with many categories and short item lists.

```
{cuisine layout="columns"}
{cuisine layout="columns" exclude="extras"}
<?php gs_cuisine_columns(); ?>
<?php gs_cuisine_columns(['exclude' => 'extras']); ?>
```

**Controlling the split manually** — if the automatic balancing doesn't suit your content, use `only` with two separate shortcodes to force specific categories into each visual block:

```
{cuisine layout="columns" only="tapas,calzone,focaccia"}
{cuisine layout="columns" only="pizza,pasta,postres"}
```

On screens narrower than 640px the layout automatically collapses to a single column.

---

### `tag`

Show only items with a specific badge.

Available values: `new`, `vegan`, `vegetarian`, `spicy`, `glutenfree`, `recommended`, `seasonal`

```
{cuisine tag="vegan"}
{cuisine layout="grid" tag="new"}
<?php gs_cuisine(['tag' => 'vegan']); ?>
<?php gs_cuisine_grid(['tag' => 'new']); ?>
```

---

### `only`

Show only the specified categories (by slug). Comma-separated, no spaces.

```
{cuisine only="pizza,pasta"}
{cuisine only="extras" layout="list"}
<?php gs_cuisine(['only' => 'pizza,pasta']); ?>
<?php gs_cuisine_list(['only' => 'extras']); ?>
```

---

### `exclude`

Hide the specified categories. Comma-separated, no spaces.

```
{cuisine exclude="extras"}
{cuisine exclude="extras,drinks"}
<?php gs_cuisine(['exclude' => 'extras']); ?>
<?php gs_cuisine_tabs(['exclude' => 'extras,drinks']); ?>
```

> **Category slugs** are shown in the category list in the admin. They are auto-generated from the category name but can be edited.

---

### `allergen_key`

Controls the allergen key displayed at the bottom of the menu.

| Value | Description |
|---|---|
| *(omitted)* | Key shows allergens present in the currently visible items |
| `all` | Key shows allergens from the entire menu, regardless of filters |
| `no` | Allergen key is suppressed entirely |

```
{cuisine allergen_key="no"}
{cuisine allergen_key="all"}
<?php gs_cuisine(['allergen_key' => 'no']); ?>
<?php gs_cuisine(['allergen_key' => 'all']); ?>
```

---

## Common Patterns

### Main menu + separate Extras section

```
{cuisine layout="tabs" exclude="extras"}

<h2>Extras</h2>
{cuisine only="extras" layout="list" allergen_key="no"}
```

The main menu shows the full allergen key (covering all items). The Extras section has no key of its own.

Or with `allergen_key="all"` on the main menu to ensure the key covers extras too even though they're excluded:

```
{cuisine layout="tabs" exclude="extras" allergen_key="all"}

<h2>Extras</h2>
{cuisine only="extras" layout="list" allergen_key="no"}
```

### Today's specials

```
{cuisine tag="recommended" layout="grid"}
<?php gs_cuisine_grid(['tag' => 'recommended']); ?>
```

### Vegan options page

```
{cuisine tag="vegan" layout="list"}
<?php gs_cuisine_list(['tag' => 'vegan']); ?>
```

### PHP: full options example

```php
<?php gs_cuisine([
    'layout'       => 'tabs',
    'exclude'      => 'extras',
    'allergen_key' => 'all',
]); ?>
```

---

## Allergens

The plugin supports the 14 EU mandatory allergens (Regulation EU 1169/2011):

Gluten, Crustaceans, Eggs, Fish, Peanuts, Soya, Milk, Tree Nuts, Celery, Mustard, Sesame, Sulphites, Lupin, Molluscs

Allergens are displayed as emoji icons on each dish (with the full name in a tooltip). A **key** listing all allergens present in the visible menu appears at the bottom.

---

## Frontend Assets

The plugin loads the following on pages that use a `{cuisine}` shortcode:

- `gs_Cuisine/css/gs_cuisine_front.css`
- `gs_Cuisine/js/gs_cuisine_front.js`
- GLightbox (CSS + JS) from CDN — for image lightbox

CDN scripts can be downloaded and moved to `gs_Cuisine/js/` and `gs_Cuisine/css/` once the plugin is stable, then update the paths in `cuisine_shortcode_render()`.

---

## Data Storage

| File | Contents |
|---|---|
| `data/other/gs_cuisine.db` | SQLite database — categories, items, settings |

No XML files are used. The database is created automatically and schema migrations run on every page load (safe to run repeatedly).

---

## Languages

| File | Language |
|---|---|
| `gs_Cuisine/lang/en_US.php` | English |
| `gs_Cuisine/lang/es_ES.php` | Spanish |

To add a language, copy `en_US.php`, rename it to your locale code, and translate the strings. It will appear automatically in the **Frontend Language** dropdown in Settings.

The **Frontend Language** setting controls the language used for allergen names, badge labels and the allergen key on the public site — independently of the admin interface language. This means an admin working in Spanish will not affect the English (or any other language) shown to site visitors.

---

## Version History

| Version | Notes |
|---|---|
| 1.0.0 | Initial release |
