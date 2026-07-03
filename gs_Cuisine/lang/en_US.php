<?php
/**
 * gs_Cuisine - Language File: English (en_US)
 */

if (!defined('IN_GS')) { die('You cannot access this file directly.'); }

// Plugin meta
$i18n['CUISINE_PLUGIN_NAME']        = 'Cuisine Menu';
$i18n['CUISINE_PLUGIN_DESC']        = 'Restaurant menu manager with categories, items, allergens and price variants.';

// Navigation / page titles
$i18n['CUISINE_ADMIN_TITLE']        = 'Cuisine Menu Manager';
$i18n['CUISINE_CATEGORIES']         = 'Categories';
$i18n['CUISINE_ITEMS']              = 'Items';
$i18n['CUISINE_SETTINGS']           = 'Settings';

// Category fields
$i18n['CUISINE_CAT_NAME']           = 'Category Name';
$i18n['CUISINE_CAT_SLUG']           = 'Slug';
$i18n['CUISINE_CAT_SORT']           = 'Sort Order';
$i18n['CUISINE_CAT_ACTIVE']         = 'Active';
$i18n['CUISINE_CAT_ADD']            = 'Add Category';
$i18n['CUISINE_CAT_EDIT']           = 'Edit Category';
$i18n['CUISINE_CAT_DELETE']         = 'Delete Category';
$i18n['CUISINE_CAT_NONE']           = 'No categories yet. Add one above.';
$i18n['CUISINE_CAT_DELETE_CONFIRM'] = 'Delete this category and all its items?';

// Item fields
$i18n['CUISINE_ITEM_NAME']          = 'Item Name';
$i18n['CUISINE_ITEM_DESC']          = 'Description';
$i18n['CUISINE_ITEM_PRICE']         = 'Price';
$i18n['CUISINE_ITEM_PRICE_VARIANTS']= 'Price Variants';
$i18n['CUISINE_ITEM_VARIANT_LABEL'] = 'Label';
$i18n['CUISINE_ITEM_VARIANT_PRICE'] = 'Price';
$i18n['CUISINE_ITEM_VARIANT_ADD']   = 'Add Variant';
$i18n['CUISINE_ITEM_IMAGE']         = 'Image';
$i18n['CUISINE_ITEM_IMAGE_SELECT']  = 'Select Image';
$i18n['CUISINE_ITEM_IMAGE_CLEAR']   = 'Clear';
$i18n['CUISINE_ITEM_BADGE']         = 'Badge';
$i18n['CUISINE_ITEM_BADGE_NONE']    = 'None';
$i18n['CUISINE_ITEM_ALLERGENS']     = 'Allergens';
$i18n['CUISINE_ITEM_ACTIVE']        = 'Active';
$i18n['CUISINE_ITEM_ADD']           = 'Add Item';
$i18n['CUISINE_ITEM_EDIT']          = 'Edit Item';
$i18n['CUISINE_ITEM_DELETE']        = 'Delete Item';
$i18n['CUISINE_ITEM_NONE']          = 'No items in this category yet.';
$i18n['CUISINE_ITEM_DELETE_CONFIRM']= 'Delete this item?';
$i18n['CUISINE_ITEM_CATEGORY']      = 'Category';

// Allergens (EU 14)
$i18n['CUISINE_ALLERGEN_GLUTEN']      = 'Gluten';
$i18n['CUISINE_ALLERGEN_CRUSTACEANS'] = 'Crustaceans';
$i18n['CUISINE_ALLERGEN_EGGS']        = 'Eggs';
$i18n['CUISINE_ALLERGEN_FISH']        = 'Fish';
$i18n['CUISINE_ALLERGEN_PEANUTS']     = 'Peanuts';
$i18n['CUISINE_ALLERGEN_SOYA']        = 'Soya';
$i18n['CUISINE_ALLERGEN_MILK']        = 'Milk';
$i18n['CUISINE_ALLERGEN_NUTS']        = 'Tree Nuts';
$i18n['CUISINE_ALLERGEN_CELERY']      = 'Celery';
$i18n['CUISINE_ALLERGEN_MUSTARD']     = 'Mustard';
$i18n['CUISINE_ALLERGEN_SESAME']      = 'Sesame';
$i18n['CUISINE_ALLERGEN_SULPHITES']   = 'Sulphites';
$i18n['CUISINE_ALLERGEN_LUPIN']       = 'Lupin';
$i18n['CUISINE_ALLERGEN_MOLLUSCS']    = 'Molluscs';

// Badges
$i18n['CUISINE_BADGE_NEW']            = 'New';
$i18n['CUISINE_BADGE_VEGAN']          = 'Vegan';
$i18n['CUISINE_BADGE_VEGETARIAN']     = 'Vegetarian';
$i18n['CUISINE_BADGE_SPICY']          = 'Spicy';
$i18n['CUISINE_BADGE_GLUTENFREE']     = 'Gluten Free';
$i18n['CUISINE_BADGE_RECOMMENDED']    = 'Recommended';
$i18n['CUISINE_BADGE_SEASONAL']       = 'Seasonal';

// Settings
$i18n['CUISINE_SETTING_CURRENCY']     = 'Currency Symbol';
$i18n['CUISINE_SETTING_CURRENCY_POS'] = 'Currency Position';
$i18n['CUISINE_SETTING_CURR_BEFORE']  = 'Before (€10.00)';
$i18n['CUISINE_SETTING_CURR_AFTER']   = 'After (10.00€)';
$i18n['CUISINE_SETTING_DECIMALS']     = 'Decimal Places';
$i18n['CUISINE_SETTING_DEC_SEP']      = 'Decimal Separator';
$i18n['CUISINE_SETTING_THOU_SEP']     = 'Thousands Separator';
$i18n['CUISINE_SETTING_SHOW_DESC']    = 'Show Descriptions';
$i18n['CUISINE_SETTING_SHOW_IMAGES']  = 'Show Images';
$i18n['CUISINE_SETTING_SHOW_ALLERGENS'] = 'Show Allergens on Frontend';
$i18n['CUISINE_SETTING_DEFAULT_LAYOUT'] = 'Default Layout';
$i18n['CUISINE_LAYOUT_LIST']          = 'List';
$i18n['CUISINE_LAYOUT_GRID']          = 'Grid';
$i18n['CUISINE_LAYOUT_TABS']          = 'Tabs';

// Actions / buttons
$i18n['CUISINE_SAVE']                 = 'Save';
$i18n['CUISINE_CANCEL']               = 'Cancel';
$i18n['CUISINE_DELETE']               = 'Delete';
$i18n['CUISINE_EDIT']                 = 'Edit';
$i18n['CUISINE_ADD']                  = 'Add';
$i18n['CUISINE_SAVED']                = 'Saved successfully.';
$i18n['CUISINE_DELETED']              = 'Deleted successfully.';
$i18n['CUISINE_ERROR']                = 'An error occurred. Please try again.';
$i18n['CUISINE_REQUIRED']             = 'This field is required.';
$i18n['CUISINE_DRAG_REORDER']         = 'Drag to reorder';

// Shortcode hint
$i18n['CUISINE_SHORTCODE_HINT']       = 'Shortcode: {cuisine} or {cuisine layout="list|grid|tabs"}';

// Additional keys
$i18n['CUISINE_INACTIVE']        = 'Inactive';
$i18n['CUISINE_SLUG_AUTO']       = 'auto-generated';
$i18n['CUISINE_IMAGES_LOADING']  = 'Loading images...';
$i18n['CUISINE_IMAGES_NONE']     = 'No images found in uploads folder.';

// Shortcode reference
$i18n['CUISINE_SHORTCODE_REF'] = 'Shortcode Reference';
$i18n['CUISINE_SC_DEFAULT']    = 'Default layout (uses setting below)';
$i18n['CUISINE_SC_LIST']       = 'Force list layout';
$i18n['CUISINE_SC_GRID']       = 'Force grid layout';
$i18n['CUISINE_SC_TABS']       = 'Force tabbed layout';

// Frontend language & allergen key
$i18n['CUISINE_SETTING_FRONT_LANG'] = 'Frontend Language';
$i18n['CUISINE_ALLERGEN_KEY']       = 'Allergen Key';

// Upload
$i18n['CUISINE_UPLOAD_IMAGE'] = 'Upload Image';

// Shortcode reference columns
$i18n['CUISINE_SC_COL_DESC']      = 'Description';
$i18n['CUISINE_SC_COL_SHORTCODE'] = 'Shortcode';
$i18n['CUISINE_SC_COL_PHP']       = 'PHP Template Tag';

// Tag filter reference
$i18n['CUISINE_SC_TAG_DESC'] = 'Tag filter — show only items with this badge';

// Combined shortcode examples
$i18n['CUISINE_SC_EXAMPLES']  = 'Combined layout + tag examples';
$i18n['CUISINE_SC_EX1_DESC']  = 'Grid of "New" items';
$i18n['CUISINE_SC_EX2_DESC']  = 'List of vegan items';
$i18n['CUISINE_SC_EX3_DESC']  = 'Tabbed recommended items';
$i18n['CUISINE_SC_EX4_DESC']  = 'Default layout, seasonal only';

// Category image
$i18n['CUISINE_CAT_IMAGE'] = 'Category Image';

// only/exclude filter reference
$i18n['CUISINE_SC_FILTER_CATS']       = 'Category filters — only / exclude (use category slugs)';
$i18n['CUISINE_SC_EXCLUDE_DESC']      = 'Exclude one category';
$i18n['CUISINE_SC_EXCLUDE_MULTI_DESC']= 'Exclude multiple categories';
$i18n['CUISINE_SC_ONLY_DESC']         = 'Show only one category';
$i18n['CUISINE_SC_ONLY_MULTI_DESC']   = 'Show only specific categories';
$i18n['CUISINE_SC_ONLY_EXTRAS_DESC']  = 'Show "Extras" separately (e.g. below main menu)';

// Allergen key control reference
$i18n['CUISINE_SC_ALLERGEN_KEY_TITLE'] = 'Allergen key control';
$i18n['CUISINE_SC_AK_DEFAULT_DESC']    = 'Default — key shows allergens in visible items';
$i18n['CUISINE_SC_AK_NO_DESC']         = 'Suppress the allergen key entirely';
$i18n['CUISINE_SC_AK_ALL_DESC']        = 'Show full allergen key (all items) even when filtering';

// Shortcode reference — group labels and notes
$i18n['CUISINE_SC_GROUP_LAYOUTS']    = 'Layouts';
$i18n['CUISINE_SC_GROUP_TAGS']       = 'Tag filter — show only items with this badge';
$i18n['CUISINE_SC_GROUP_CAT_FILTER'] = 'Category filters — use category slugs';
$i18n['CUISINE_SC_GROUP_EXAMPLES']   = 'Combined examples';
$i18n['CUISINE_SC_TAG_NOTE']         = 'Tag and layout can be combined: {cuisine layout="grid" tag="vegan"}';
$i18n['CUISINE_SC_CAT_SLUG_NOTE']    = 'Use the slug shown in the category list. Multiple slugs: comma-separated, no spaces.';
$i18n['CUISINE_SC_EX_MAIN_DESC']     = 'Main menu (tabs), hide Extras';
$i18n['CUISINE_SC_EX_EXTRAS_DESC']   = 'Show Extras separately, no allergen key';
$i18n['CUISINE_SC_EX_AK_ALL_DESC']   = 'Main menu with full allergen key (all items)';

// Columns layout
$i18n['CUISINE_LAYOUT_COLUMNS'] = 'Columns (2-col)';
$i18n['CUISINE_SC_COLUMNS']     = '2-column layout — categories balanced automatically';