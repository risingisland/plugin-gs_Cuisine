<?php
if (!defined('IN_GS')) { die('You cannot access this file directly.'); }
/**
 * gs_Cuisine - Language File: English (en_US)
 */

$i18n = [
// Plugin meta
	'CUISINE_PLUGIN_NAME'		 	=> 'Cuisine Menu',
	'CUISINE_PLUGIN_DESC'		 	=> 'Restaurant menu manager with categories, items, allergens and price variants.',

// Navigation / page titles
	'CUISINE_ADMIN_TITLE'		 	=> 'Cuisine Menu Manager',
	'CUISINE_CATEGORIES'		 	=> 'Categories',
	'CUISINE_ITEMS'		   			=> 'Items',
	'CUISINE_SETTINGS'				=> 'Settings',

// Category fields
	'CUISINE_CAT_NAME'		 		=> 'Category Name',
	'CUISINE_CAT_SLUG'		 		=> 'Slug',
	'CUISINE_CAT_SORT'		 		=> 'Sort Order',
	'CUISINE_CAT_ACTIVE'	    	=> 'Active',
	'CUISINE_CAT_ADD'		  		=> 'Add Category',
	'CUISINE_CAT_EDIT'		 		=> 'Edit Category',
	'CUISINE_CAT_DELETE'	    	=> 'Delete Category',
	'CUISINE_CAT_NONE'		 		=> 'No categories yet. Add one above.',
	'CUISINE_CAT_DELETE_CONFIRM'	=> 'Delete this category and all its items?',

// Item fields
	'CUISINE_ITEM_NAME'		 		=> 'Item Name',
	'CUISINE_ITEM_DESC'		 		=> 'Description',
	'CUISINE_ITEM_PRICE'		 	=> 'Price',
	'CUISINE_ITEM_PRICE_VARIANTS'	=> 'Price Variants',
	'CUISINE_ITEM_VARIANT_LABEL'	=> 'Label',
	'CUISINE_ITEM_VARIANT_PRICE'	=> 'Price',
	'CUISINE_ITEM_VARIANT_ADD'		=> 'Add Variant',
	'CUISINE_ITEM_IMAGE'			=> 'Image',
	'CUISINE_ITEM_IMAGE_SELECT'		=> 'Select Image',
	'CUISINE_ITEM_IMAGE_CLEAR'		=> 'Clear',
	'CUISINE_ITEM_BADGE'			=> 'Badge',
	'CUISINE_ITEM_BADGE_NONE'		=> 'None',
	'CUISINE_ITEM_ALLERGENS'		=> 'Allergens',
	'CUISINE_ITEM_ACTIVE'			=> 'Active',
	'CUISINE_ITEM_ADD'				=> 'Add Item',
	'CUISINE_ITEM_EDIT'		 		=> 'Edit Item',
	'CUISINE_ITEM_DELETE'		 	=> 'Delete Item',
	'CUISINE_ITEM_NONE'		 		=> 'No items in this category yet.',
	'CUISINE_ITEM_DELETE_CONFIRM'	=> 'Delete this item?',
	'CUISINE_ITEM_CATEGORY'			=> 'Category',

// Allergens (EU 14)
	'CUISINE_ALLERGEN_GLUTEN'		=> 'Gluten',
	'CUISINE_ALLERGEN_CRUSTACEANS'	=> 'Crustaceans',
	'CUISINE_ALLERGEN_EGGS'			=> 'Eggs',
	'CUISINE_ALLERGEN_FISH'			=> 'Fish',
	'CUISINE_ALLERGEN_PEANUTS'		=> 'Peanuts',
	'CUISINE_ALLERGEN_SOYA'			=> 'Soya',
	'CUISINE_ALLERGEN_MILK'			=> 'Milk',
	'CUISINE_ALLERGEN_NUTS'			=> 'Tree Nuts',
	'CUISINE_ALLERGEN_CELERY'		=> 'Celery',
	'CUISINE_ALLERGEN_MUSTARD'		=> 'Mustard',
	'CUISINE_ALLERGEN_SESAME'		=> 'Sesame',
	'CUISINE_ALLERGEN_SULPHITES'	=> 'Sulphites',
	'CUISINE_ALLERGEN_LUPIN'		=> 'Lupin',
	'CUISINE_ALLERGEN_MOLLUSCS'		=> 'Molluscs',

// Badges
	'CUISINE_BADGE_NEW'				=> 'New',
	'CUISINE_BADGE_VEGAN'			=> 'Vegan',
	'CUISINE_BADGE_VEGETARIAN'		=> 'Vegetarian',
	'CUISINE_BADGE_SPICY'			=> 'Spicy',
	'CUISINE_BADGE_GLUTENFREE'		=> 'Gluten Free',
	'CUISINE_BADGE_RECOMMENDED'		=> 'Recommended',
	'CUISINE_BADGE_SEASONAL'		=> 'Seasonal',

// Settings
	'CUISINE_SETTING_CURRENCY'		=> 'Currency Symbol',
	'CUISINE_SETTING_CURRENCY_POS'	=> 'Currency Position',
	'CUISINE_SETTING_CURR_BEFORE'	=> 'Before (€10.00)',
	'CUISINE_SETTING_CURR_AFTER'	=> 'After (10.00€)',
	'CUISINE_SETTING_DECIMALS'		=> 'Decimal Places',
	'CUISINE_SETTING_DEC_SEP'		=> 'Decimal Separator',
	'CUISINE_SETTING_THOU_SEP'		=> 'Thousands Separator',
	'CUISINE_SETTING_SHOW_DESC'		=> 'Show Descriptions',
	'CUISINE_SETTING_SHOW_IMAGES'	=> 'Show Images',
	'CUISINE_SETTING_SHOW_ALLERGENS' => 'Show Allergens on Frontend',
	'CUISINE_SETTING_DEFAULT_LAYOUT' => 'Default Layout',
	'CUISINE_LAYOUT_LIST'			=> 'List',
	'CUISINE_LAYOUT_GRID'			=> 'Grid',
	'CUISINE_LAYOUT_TABS'			=> 'Tabs',

// Actions / buttons
	'CUISINE_SAVE'					=> 'Save',
	'CUISINE_CANCEL'				=> 'Cancel',
	'CUISINE_DELETE'				=> 'Delete',
	'CUISINE_EDIT'					=> 'Edit',
	'CUISINE_ADD'					=> 'Add',
	'CUISINE_SAVED'					=> 'Saved successfully.',
	'CUISINE_DELETED'				=> 'Deleted successfully.',
	'CUISINE_ERROR'					=> 'An error occurred. Please try again.',
	'CUISINE_REQUIRED'				=> 'This field is required.',
	'CUISINE_DRAG_REORDER'			=> 'Drag to reorder',

// Shortcode hint
	'CUISINE_SHORTCODE_HINT'		=> 'Shortcode: {cuisine} or {cuisine layout="list|grid|tabs"}',

// Additional keys
	'CUISINE_INACTIVE'				=> 'Inactive',
	'CUISINE_SLUG_AUTO'				=> 'auto-generated',
	'CUISINE_IMAGES_LOADING'		=> 'Loading images...',
	'CUISINE_IMAGES_NONE'			=> 'No images found in uploads folder.',

// Shortcode reference
	'CUISINE_SHORTCODE_REF'			=> 'Shortcode Reference',
	'CUISINE_SC_DEFAULT'			=> 'Default layout (uses setting below)',
	'CUISINE_SC_LIST'				=> 'Force list layout',
	'CUISINE_SC_GRID'				=> 'Force grid layout',
	'CUISINE_SC_TABS'				=> 'Force tabbed layout',

// Frontend language & allergen key
	'CUISINE_SETTING_FRONT_LANG'	=> 'Frontend Language',
	'CUISINE_ALLERGEN_KEY'			=> 'Allergen Key',

// Upload
	'CUISINE_UPLOAD_IMAGE'			=> 'Upload Image',

// Shortcode reference columns
	'CUISINE_SC_COL_DESC'			=> 'Description',
	'CUISINE_SC_COL_SHORTCODE'		=> 'Shortcode',
	'CUISINE_SC_COL_PHP'			=> 'PHP Template Tag',

// Tag filter reference
	'CUISINE_SC_TAG_DESC'			=> 'Tag filter — show only items with this badge',

// Combined shortcode examples
	'CUISINE_SC_EXAMPLES'			=> 'Combined layout + tag examples',
	'CUISINE_SC_EX1_DESC'			=> 'Grid of "New" items',
	'CUISINE_SC_EX2_DESC'			=> 'List of vegan items',
	'CUISINE_SC_EX3_DESC'			=> 'Tabbed recommended items',
	'CUISINE_SC_EX4_DESC'			=> 'Default layout, seasonal only',

// Category image
	'CUISINE_CAT_IMAGE'				=> 'Category Image',

// only/exclude filter reference
	'CUISINE_SC_FILTER_CATS'		=> 'Category filters — only / exclude (use category slugs)',
	'CUISINE_SC_EXCLUDE_DESC'		=> 'Exclude one category',
	'CUISINE_SC_EXCLUDE_MULTI_DESC' => 'Exclude multiple categories',
	'CUISINE_SC_ONLY_DESC'			=> 'Show only one category',
	'CUISINE_SC_ONLY_MULTI_DESC'	=> 'Show only specific categories',
	'CUISINE_SC_ONLY_EXTRAS_DESC'	=> 'Show "Extras" separately (e.g. below main menu)',

// Allergen key control reference
	'CUISINE_SC_ALLERGEN_KEY_TITLE' => 'Allergen key control',
	'CUISINE_SC_AK_DEFAULT_DESC'	=> 'Default — key shows allergens in visible items',
	'CUISINE_SC_AK_NO_DESC'			=> 'Suppress the allergen key entirely',
	'CUISINE_SC_AK_ALL_DESC'		=> 'Show full allergen key (all items) even when filtering',

// Shortcode reference — group labels and notes
	'CUISINE_SC_GROUP_LAYOUTS'		=> 'Layouts',
	'CUISINE_SC_GROUP_TAGS'			=> 'Tag filter — show only items with this badge',
	'CUISINE_SC_GROUP_CAT_FILTER'	=> 'Category filters — use category slugs',
	'CUISINE_SC_GROUP_EXAMPLES'		=> 'Combined examples',
	'CUISINE_SC_TAG_NOTE'			=> 'Tag and layout can be combined: {cuisine layout="grid" tag="vegan"}',
	'CUISINE_SC_CAT_SLUG_NOTE'		=> 'Use the slug shown in the category list. Multiple slugs: comma-separated, no spaces.',
	'CUISINE_SC_EX_MAIN_DESC'		=> 'Main menu (tabs), hide Extras',
	'CUISINE_SC_EX_EXTRAS_DESC'		=> 'Show Extras separately, no allergen key',
	'CUISINE_SC_EX_AK_ALL_DESC'		=> 'Main menu with full allergen key (all items)',

// Columns layout
	'CUISINE_LAYOUT_COLUMNS'		=> 'Columns (2-col)',
	'CUISINE_SC_COLUMNS'			=> '2-column layout — categories balanced automatically',

// Menu search
	'CUISINE_SEARCH_PLACEHOLDER'	=> 'Search the menu...',
	'CUISINE_SEARCH_LABEL'			=> 'Search the menu',
	'CUISINE_SEARCH_NONE'			=> 'No dishes match your search.',
	'CUISINE_SC_GROUP_SEARCH'		=> 'Search box — filters the menu by dish name or description',
	'CUISINE_SC_SEARCH_DESC'		=> 'Search field (works with any layout)',
	'CUISINE_SC_SEARCH_PH_DESC'		=> 'Search field with a custom placeholder',
	'CUISINE_SC_SEARCH_NOTE'		=> 'Place it anywhere on the same page as the menu. It filters every menu on that page as the visitor types.',

];