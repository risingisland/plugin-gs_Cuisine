<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/*
Plugin Name: GS Cuisine
Description: Restaurant menu manager with categories, items, allergens and price variants. (SQLite3 required)
Version: 1.1
Author: risingisland
Author URI: https://ko-fi.com/ericmontgomery
*/

// ─── Language ─────────────────────────────────────────────────────────────────

i18n_merge('gs_Cuisine') || i18n_merge('gs_Cuisine', 'en_US');

// ─── Constants ────────────────────────────────────────────────────────────────

define('CUISINE_VERSION',	'1.1');
define('CUISINE_SLUG',	   basename(__FILE__, '.php'));
define('CUISINE_DIR',		GSPLUGINPATH . CUISINE_SLUG . '/');
define('CUISINE_URL',		$SITEURL . 'plugins/' . CUISINE_SLUG . '/');
define('CUISINE_DB_PATH',	GSDATAOTHERPATH . 'gs_cuisine.db');

// ─── Allergen / badge definitions ────────────────────────────────────────────

define('CUISINE_ALLERGENS', 'gluten,crustaceans,eggs,fish,peanuts,soya,milk,nuts,celery,mustard,sesame,sulphites,lupin,molluscs');
define('CUISINE_BADGES',	'new,vegan,vegetarian,spicy,glutenfree,recommended,seasonal');

// ─── Register plugin ──────────────────────────────────────────────────────────

register_plugin(
	CUISINE_SLUG,
	i18n_r('gs_Cuisine/CUISINE_ADMIN_TITLE'),
	CUISINE_VERSION,
	'risingisland',
	'https://ko-fi.com/ericmontgomery',
	i18n_r('gs_Cuisine/CUISINE_PLUGIN_DESC'),
	'pages',
	'cuisine_admin_page'
);

add_action('pages-sidebar', 'createSideMenu', array(
	CUISINE_SLUG,
	i18n_r('gs_Cuisine/CUISINE_PLUGIN_NAME') . ' <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="22" height="22" viewBox="0 0 20 20"><path d="M0 0h20v20H0z" fill="none" /><path fill="#603" d="M4.505 2h-.013a.5.5 0 0 0-.176.036a.5.5 0 0 0-.31.388C3.99 2.518 3.5 5.595 3.5 7c0 .95.442 1.797 1.13 2.345c.25.201.37.419.37.601v.5q0 .027-.003.054c-.027.26-.151 1.429-.268 2.631C4.614 14.316 4.5 15.581 4.5 16a2 2 0 1 0 4 0c0-.42-.114-1.684-.229-2.869a302 302 0 0 0-.268-2.63L8 10.446v-.5c0-.183.12-.4.37-.601A3 3 0 0 0 9.5 7c0-1.408-.493-4.499-.506-4.577a.5.5 0 0 0-.355-.403A.5.5 0 0 0 8.51 2h-.02h.001a.505.505 0 0 0-.501.505v4a.495.495 0 0 1-.99.021V2.5a.5.5 0 0 0-1 0v4l.001.032a.495.495 0 0 1-.99-.027V2.506A.506.506 0 0 0 4.506 2M11 6.5A4.5 4.5 0 0 1 15.5 2a.5.5 0 0 1 .5.5v6.978l.02.224a626 626 0 0 1 .228 2.696c.124 1.507.252 3.161.252 3.602a2 2 0 1 1-4 0c0-.44.128-2.095.252-3.602c.062-.761.125-1.497.172-2.042l.03-.356H12.5A1.5 1.5 0 0 1 11 8.5zM8.495 2h-.004z" /></svg>'
));

// ─── Init DB ──────────────────────────────────────────────────────────────────

cuisine_db_init();

// ─── Admin AJAX Hook ──────────────────────────────────────────────────────────

add_action('load-ajax', 'cuisine_admin_ajax_router');
add_action('load-admin', 'cuisine_admin_ajax_router');

if (
	defined('IN_GS') &&
	isset($_GET['id']) && $_GET['id'] === CUISINE_SLUG &&
	!empty($_REQUEST['cuisine_action']) &&
	strpos($_SERVER['SCRIPT_NAME'] ?? '', 'admin/load.php') !== false
) {
	cuisine_admin_ajax_router();
}

function cuisine_admin_ajax_router() {
	if (
		isset($_GET['id']) && $_GET['id'] === CUISINE_SLUG &&
		!empty($_REQUEST['cuisine_action'])
	) {
		while (ob_get_level() > 0) {
			ob_end_clean();
		}
		cuisine_handle_ajax($_REQUEST['cuisine_action']);
		exit;
	}
}

// ─── Frontend hooks ───────────────────────────────────────────────────────────

add_filter('content', 'cuisine_shortcode_handler');
add_action('theme-header', 'cuisine_enqueue_frontend_css');
add_action('theme-footer', 'cuisine_enqueue_frontend_js');

function cuisine_enqueue_frontend_css() {
	echo '
	<link rel="stylesheet" href="' . CUISINE_URL . 'css/glightbox.min.css">' . "\n";
	echo '	<link rel="stylesheet" href="' . CUISINE_URL . 'css/gs_cuisine_front.css">' . "\n";
}

function cuisine_enqueue_frontend_js() {
	echo '
	<script src="' . CUISINE_URL . 'js/glightbox.min.js"></script>' . "\n";
	echo '	<script src="' . CUISINE_URL . 'js/gs_cuisine_front.js"></script>' . "\n";
}

// ─────────────────────────────────────────────────────────────────────────────
// DATABASE
// ─────────────────────────────────────────────────────────────────────────────

function cuisine_db(): SQLite3 {
	static $db = null;
	if ($db === null) {
		$db = new SQLite3(CUISINE_DB_PATH);
		$db->busyTimeout(5000);
		$db->exec('PRAGMA journal_mode=WAL;');
		$db->exec('PRAGMA foreign_keys=ON;');
	}
	return $db;
}

function cuisine_db_init() {
	$db = cuisine_db();
	$db->exec("
		CREATE TABLE IF NOT EXISTS cuisine_categories (
			id		 INTEGER PRIMARY KEY AUTOINCREMENT,
			name	   TEXT	NOT NULL,
			slug	   TEXT	NOT NULL UNIQUE,
			image	  TEXT	NOT NULL DEFAULT '',
			sort_order INTEGER NOT NULL DEFAULT 0,
			active	 INTEGER NOT NULL DEFAULT 1
		);
		CREATE TABLE IF NOT EXISTS cuisine_items (
			id			 INTEGER PRIMARY KEY AUTOINCREMENT,
			category_id	INTEGER NOT NULL REFERENCES cuisine_categories(id) ON DELETE CASCADE,
			name		   TEXT	NOT NULL,
			description	TEXT	NOT NULL DEFAULT '',
			price		  TEXT	NOT NULL DEFAULT '',
			price_variants TEXT	NOT NULL DEFAULT '[]',
			image		  TEXT	NOT NULL DEFAULT '',
			badge		  TEXT	NOT NULL DEFAULT '',
			allergens	  TEXT	NOT NULL DEFAULT '[]',
			sort_order	 INTEGER NOT NULL DEFAULT 0,
			active		 INTEGER NOT NULL DEFAULT 1
		);
		CREATE TABLE IF NOT EXISTS cuisine_settings (
			key   TEXT PRIMARY KEY,
			value TEXT NOT NULL DEFAULT ''
		);
	");
	// Add image column to existing installs that pre-date this field
	$cols = [];
	$res  = $db->query("PRAGMA table_info(cuisine_categories)");
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $cols[] = $row['name']; }
	if (!in_array('image', $cols)) {
		$db->exec("ALTER TABLE cuisine_categories ADD COLUMN image TEXT NOT NULL DEFAULT ''");
	}
	$count = $db->querySingle('SELECT COUNT(*) FROM cuisine_settings');
	if ($count == 0) {
		foreach (cuisine_default_settings() as $k => $v) {
			$stmt = $db->prepare('INSERT OR IGNORE INTO cuisine_settings (key, value) VALUES (:k, :v)');
			$stmt->bindValue(':k', $k, SQLITE3_TEXT);
			$stmt->bindValue(':v', $v, SQLITE3_TEXT);
			$stmt->execute();
		}
	}
}

// ─────────────────────────────────────────────────────────────────────────────
// SETTINGS
// ─────────────────────────────────────────────────────────────────────────────

function cuisine_default_settings(): array {
	return [
		'currency'			=> '€',
		'currency_pos'		=> 'after',
		'decimals'			=> '2',
		'dec_sep'			=> ',',
		'thou_sep'			=> '.',
		'show_desc'			=> '1',
		'show_images'		=> '1',
		'show_allergens'	=> '1',
		'default_layout'	=> 'list',
		'front_lang'		=> 'en_US',
	];
}

function cuisine_get_settings(): array {
	$db	   = cuisine_db();
	$res	  = $db->query('SELECT key, value FROM cuisine_settings');
	$settings = cuisine_default_settings();
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
		$settings[$row['key']] = $row['value'];
	}
	return $settings;
}

function cuisine_save_settings(array $data): bool {
	$db	   = cuisine_db();
	$defaults = cuisine_default_settings();
	foreach ($defaults as $k => $default) {
		$v	= $data[$k] ?? $default;
		$stmt = $db->prepare('INSERT OR REPLACE INTO cuisine_settings (key, value) VALUES (:k, :v)');
		$stmt->bindValue(':k', $k, SQLITE3_TEXT);
		$stmt->bindValue(':v', $v, SQLITE3_TEXT);
		$stmt->execute();
	}
	return true;
}

// ─────────────────────────────────────────────────────────────────────────────
// HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function cuisine_slugify(string $str): string {
	$str = mb_strtolower(trim($str), 'UTF-8');
	$map = ['á'=>'a','à'=>'a','ä'=>'a','â'=>'a','ã'=>'a',
			'é'=>'e','è'=>'e','ë'=>'e','ê'=>'e',
			'í'=>'i','ì'=>'i','ï'=>'i','î'=>'i',
			'ó'=>'o','ò'=>'o','ö'=>'o','ô'=>'o','õ'=>'o',
			'ú'=>'u','ù'=>'u','ü'=>'u','û'=>'u',
			'ñ'=>'n','ç'=>'c'];
	$str = strtr($str, $map);
	$str = preg_replace('/[^a-z0-9\s-]/', '', $str);
	$str = preg_replace('/[\s-]+/', '-', trim($str));
	return trim($str, '-');
}

function cuisine_format_price(string $price, array $settings): string {
	if ($price === '') return '';
	$num = number_format(
		(float)$price,
		(int)$settings['decimals'],
		$settings['dec_sep'],
		$settings['thou_sep']
	);
	return $settings['currency_pos'] === 'before'
		? $settings['currency'] . $num
		: $num . $settings['currency'];
}

function cuisine_allergen_icon(string $key): string {
	$icons = [
		'gluten'		=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 30 30"><path d="M13.5 27.8c-3.4-.2-6-3.3-5.1-7 2.8 1.1 5.2 2.7 5.1 7m.7-19.2C11.2 7 10 3.2 12.3.2c2.2 2.1 3.7 4.5 1.9 8.4m1 10.9c3.4-.3 6-3.3 5.1-7-2.8 1.1-5.2 2.7-5.1 7m0 6.6c3.4-.3 6-3.3 5.1-7-2.8 1.1-5.2 2.7-5.1 7m0-13.3c3.4-.2 6-3.3 5.1-7-2.8 1.1-5.2 2.7-5.1 7m-1.7 8.4c-3.4-.3-6-3.3-5.1-7 2.8 1.1 5.2 2.7 5.1 7m0-6.6c-3.4-.3-6-3.3-5.1-7 2.8 1.1 5.2 2.7 5.1 7" style="fill:#c90"/></svg>',
		'crustaceans'	=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 256 256"><path d="M189.8 161.4c1-1.5 1.8-3.1 2.5-4.7l30.2-5.3 31.5 15.8-31.5-31.5-28.5 5.7c-.3-1.5-.7-3-1.2-4.4l23.8-9.2 18.5-25c7.8-10.6.3-30.9-17.3-46.1-11.4-9.8-24.2-15.1-34.4-15.1l23.4 46.9L167 68.3c2.9 8.6 9.4 17.9 18.6 25.8 7.4 6.4 15.4 10.8 23 13.2l-5.7 12.5-15.6 7.3c-7.6-9.2-20.5-16.5-36.2-20.1 1-1.2 1.6-2.8 1.6-4.5 0-3.9-3.2-7.1-7.1-7.1s-7.1 3.2-7.1 7.1.2 1.7.5 2.5q-5.25-.6-10.8-.6c-5.55 0-7.3.2-10.8.6.3-.8.5-1.6.5-2.5 0-3.9-3.2-7.1-7.1-7.1s-7.1 3.2-7.1 7.1.6 3.3 1.6 4.5c-15.7 3.6-28.6 10.9-36.2 20.1l-15.6-7.3-5.7-12.5c7.5-2.4 15.5-6.8 22.9-13.2 9.2-7.9 15.7-17.2 18.6-25.9L49.5 88.4l23.4-46.9c-10.2 0-23.1 5.3-34.4 15.1-17.6 15.2-25.2 35.5-17.3 46.1l18.5 24.9 23.8 9.2c-.5 1.4-.9 2.9-1.2 4.4l-28.5-5.7L2.3 167l31.5-15.8 30.2 5.3c.7 1.6 1.5 3.2 2.5 4.7l-32.7 5.7L18 192.5l26.6-16.9 31.5-2.7 4.2 4.8-13.1 3-17.7 17.7 19.7 15.7c.9-1.7 1.5-3.6 1.5-5.7 0-4.2-2.2-7.8-5.4-9.9l8.9-7.9h17.6l2.3 2.6c1.6 1.8 4 2.9 6.4 2.9h55.4c2.4 0 4.8-1.1 6.4-2.9l2.3-2.6h17.9l8.9 7.9c-3.2 2.2-5.4 5.8-5.4 10s.5 4 1.5 5.7l19.6-15.7-17.7-17.7-13.4-3.1 4.2-4.8 31.8 2.8 26.6 16.9-15.8-25.6-32.7-5.7Z" style="fill:#f33"/></svg>',
		
		'eggs'			=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 191.8 191.8"><path d="M131.9 56.8c-10.7-19.3-23.9-30.4-36-30.4s-25.3 11.1-36 30.4c-9.6 17.3-16.1 39.6-16.1 55.3 0 29.9 22.9 53.3 52.1 53.3S148 142 148 112.1s-6.5-38-16.1-55.3" style="fill:#fff"/><path d="M160.9 112.1c0-34.6-26.8-98.6-65-98.6s-65 64-65 98.6 6.7 34.3 18.7 46.7c12.2 12.5 28.6 19.4 46.2 19.5 17.6 0 34-6.9 46.2-19.5 12.1-12.4 18.7-29 18.7-46.7Zm-65 53.3c-29.2 0-52.1-23.4-52.1-53.3s6.5-38 16.1-55.3c10.7-19.3 23.9-30.4 36-30.4s25.3 11.1 36 30.4c9.6 17.3 16.1 39.6 16.1 55.3 0 29.9-22.9 53.3-52.1 53.3" style="fill:#999"/></svg>',
		
		'fish'			=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 800 800"><path d="m739.8 416.4 59.6-154.1c1.3-3.4.2-7.3-2.7-9.5s-7-2.3-9.9 0L632 367c-33.3-3.9-69.4-83.5-228-123l46.4-6.6c7.4-1 13.9-5.4 17.7-11.8s4.6-14.2 2-21.2l-23.3-64.1c-2.9-7.8-9.4-13.7-17.6-15.6s-16.6.3-22.7 6.1l-106.1 99.9C128.7 234.2 0 372.4 0 416.4c5.8 36.9 76.4 121.7 183.2 162.9 11.2-15.6 20.2-30.6 27.4-44.9 21-41.9 26.9-77.9 26.9-102.7s-1-18.1-2.2-23.9c-2-9.4 4-18.7 13.5-20.7 9.4-2 18.7 4 20.8 13.4 1.8 8.5 3 18.9 3 31.2 0 30.2-7.2 71.6-30.6 118.4-6.6 13.2-14.6 26.8-24 40.6 36.7 10 76.9 14.5 119.5 10.5l31.6 61.6c3.2 6.2 8.9 10.8 15.7 12.6s14 .6 19.9-3.2l24.1-15.8c6.7-4.3 10.8-11.6 11.2-19.5s-3-15.6-9.2-20.5l-32.3-26C561.9 551.4 598.4 470 632.1 466l154.8 114.2c3 2.2 7 2.1 9.9 0 2.9-2.2 4-6.1 2.7-9.5l-59.6-154.1ZM119.4 428c-14.5 0-26.2-11.8-26.2-26.2s11.7-26.2 26.2-26.2 26.2 11.7 26.2 26.2-11.7 26.2-26.2 26.2" style="fill:#0052cd"/></svg>',
		
		'peanuts'	 	=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 30 30"><defs><style>.st1{fill:#c1694f}</style></defs><path d="M14.6 22.6c-2.7 2.7-6.3 3.1-8.3 1.2-2-2-1.4-5.7 1.2-8.3 1.9-1.9 3.8-1.9 5.2-3.3s.9-2.8 3.1-5c2.6-2.6 5.9-3.1 8-.9 2.1 2.1 1.6 5.5-.9 8-2.1 2.1-3.5 1.7-5 3.1-1.4 1.4-1.4 3.3-3.3 5.2" style="fill:#d99e82"/><path class="st1" d="M9.6 16.9c-.3 0-.6-.3-.6-.6 0-.2 0-.4.3-.5.4-.3.8-.5 1.3-.7 2.2-.9 3.9-2.4 4.4-4 0-.3.4-.5.7-.4.3 0 .5.4.4.7-.6 1.9-2.5 3.7-5 4.7-.4.2-.7.4-1.1.6h-.3m-3 5.2c-.3 0-.6-.3-.6-.6 0-1.2.2-2.8 1.5-3.9.2-.2.6-.2.8 0s.2.6 0 .8c-.9.9-1.1 2.1-1.1 3.1 0 .3-.3.6-.6.6m2.3-.4c-.3 0-.6-.3-.6-.6v-.1c.3-1.2 1-3 3.3-3.8.3 0 .6 0 .7.4 0 .3 0 .6-.3.7-1.8.7-2.3 2-2.6 3 0 .2-.3.4-.5.4m10-6.2c-.3 0-.6-.3-.6-.6 0-.2.2-.4.4-.5 2.4-.8 3.9-2.5 4.4-5.1 0-.3.4-.5.7-.4.3 0 .5.4.4.7-.6 2.9-2.4 4.9-5.1 5.9z"/><path class="st1" d="M18.7 13.2c-.3 0-.6-.3-.6-.6 0-.2.1-.4.4-.5 1-.4 1.9-1.3 2.3-2.2.1-.3.5-.4.8-.3s.4.4.3.7c-.5 1.2-1.7 2.3-2.9 2.8h-.2m-5 4.2c-.3 0-.6-.3-.6-.6 0-.2.1-.4.4-.5.5-.2 1.1-.8 1.3-1 .2-.3.5-.4.8-.2s.4.5.2.8c-.3.5-1 1.2-1.8 1.5h-.2m2.1-7.1c-.3 0-.6-.3-.6-.6v-.2c.2-.6.7-1.3 1.2-1.6.3-.2.6 0 .8.2.2.3 0 .6-.2.8-.2.1-.6.5-.7 1 0 .2-.3.4-.5.4M8.6 23.9c-.3 0-.5-.2-.6-.5v-1c0-.3.4-.5.7-.4.3 0 .5.4.4.7v.5c0 .3-.2.6-.5.6"/></svg>',
		
		'soya'			=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 512 512"><path d="M374.2 224.2c20.1-34 14.1-77.9-14.7-106.7l-43.6-43.6c-9.2-9.2-24.2-9.2-33.4 0l-44.8 44.8c-22.1 22.1-30.6 54.5-22.3 84.7 1 3.6.8 8.4-1.9 10.8-17.1 15.7-26.8 37.8-27.6 61.2-35.6 11.6-59.8 45-59.8 82.7v63.4c0 13.1 10 23.6 23.1 23.6h61.6c38 0 71.6-23.3 83.7-57.9 3-8.6 4.6-17.4 4.9-26.3 35.5-11.6 60.1-45.2 60.1-82.7s-1.2-16.5-3.5-24.4c-1.1-3.7 0-7.6 3-10.4 5.9-5.6 11.1-12 15.3-19.2ZM208.7 397.8c-19.6 0-35.5-15.9-35.5-35.5s15.9-35.5 35.5-35.5 35.5 15.9 35.5 35.5-15.9 35.5-35.5 35.5m70.9-82.7c-19.6 0-35.5-15.9-35.5-35.5s15.9-35.5 35.5-35.5 35.5 15.9 35.5 35.5-15.9 35.5-35.5 35.5m23.6-106.4c-19.6 0-35.5-15.9-35.5-35.5s15.9-35.5 35.5-35.5 35.5 15.9 35.5 35.5-15.9 35.5-35.5 35.5" style="fill:#060"/></svg>',
		
		'milk'			=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 800 800"><defs><style>.st3{fill:#fff}.st2{fill:#666;stroke:#fff;stroke-miterlimit:10}</style></defs><path class="st3" d="M543.7 400.7c-3.9-94.5-55.3-198-77.2-238.2-3.1-5.7-9.4-9.2-16.3-9.2h-98.8c-7.4 0-14 3.9-17.2 10.3-21.9 43.8-73.2 154.7-77.7 237.4 0 .9-.2 1.7-.3 2.6v263.7c0 34 27.7 61.7 61.7 61.7h164.4c34 0 61.7-27.7 61.7-61.7V403.2c-.1-.7-.2-1.4-.2-2.1v-.3Zm-205.4 246c0 11.4-9.2 20.6-20.6 20.6s-20.6-9.2-20.6-20.6V420.6c0-11.4 9.2-20.6 20.6-20.6s20.6 9.2 20.6 20.6zm13-534.5h151.5V71.1H297.2v41.1z"/><path class="st3" d="M585 667.2c0 56.7-46.1 102.8-102.8 102.8H317.8C261.1 770 215 723.9 215 667.2V400.1c0-1.7.2-3.3.6-4.9 5.7-85 53.5-192.3 77.9-242.2-20.9-1.9-37.3-19.5-37.3-40.9V71c0-22.7 18.4-41.1 41.1-41.1h205.6c22.7 0 41.1 18.4 41.1 41.1v41.1c0 20.9-15.7 38.2-36 40.8 25.1 47.7 71.8 148.1 76.7 243 .3 1.3.4 2.7.4 4.1v267.1Z"/><path class="st2" d="M502.1 166.3c19.1-2.4 34-18.8 34-38.6V88.8c0-21.4-17.4-38.9-38.9-38.9H302.8c-21.4 0-38.9 17.4-38.9 38.9v38.9c0 20.2 15.5 36.9 35.3 38.7-23.1 47.2-68.3 148.7-73.7 229.1-.4 1.5-.5 3-.5 4.6v252.6c0 53.6 43.6 97.2 97.2 97.2h155.6c53.6 0 97.2-43.6 97.2-97.2V400c0-1.3-.1-2.6-.4-3.9-4.6-89.7-48.7-184.7-72.5-229.9ZM302.8 88.9h194.4v38.9H302.9V88.9Zm233.3 563.9c0 32.2-26.2 58.3-58.3 58.3H322.2c-32.2 0-58.3-26.2-58.3-58.3V403.4c.1-.8.2-1.6.3-2.5 4.2-78.2 52.8-183.1 73.5-224.5 3-6 9.2-9.7 16.3-9.7h93.4c6.6 0 12.5 3.3 15.4 8.7 20.7 38 69.4 135.9 73.1 225.3v.3c0 .7.1 1.3.2 2z"/><path class="st2" d="M322.2 400c-10.7 0-19.4 8.7-19.4 19.4v213.9c0 10.7 8.7 19.4 19.4 19.4s19.4-8.7 19.4-19.4V419.4c0-10.7-8.7-19.4-19.4-19.4Z"/></svg>',
		
		'nuts'			=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 800 800"><path d="m529.3 249.5-93-23.3c-3.5-.9-7-2.2-10.2-3.8-24.7-12.3-34.7-42.4-22.4-67.1l2.7-5.4h-23v24.9c0 22.2-14.9 42-36.3 48.1l-92.5 26.4c-56.7 16.2-90 73.7-75.6 131l.7 3h439.9c8.6-60.8-30-118.7-90.3-133.8" style="fill:#930"/><path d="M400 682.4c123.4-42.4 183.3-109.5 183.3-205v-60.8H216.7v60.8c0 95.5 60 162.5 183.3 205" style="fill:#f96"/><path d="m537.4 217.2-93-23.3c-1.2-.3-2.3-.7-3.4-1.3-8.2-4.1-11.6-14.1-7.5-22.4l26.8-53.6H350v58.2c0 7.4-5 14-12.1 16l-92.5 26.4c-35.6 10.2-65.5 33.5-84 65.6s-23.8 69.6-14.8 105.5l5.1 20.5 1.9 7.8h29.7v60.8c0 111.4 71.1 191.6 211.4 238.4l5.3 1.8 5.3-1.8c140.3-46.8 211.4-127 211.4-238.4v-60.8h30l1.7-7.8 2.7-11.9v-.4c16.1-80.6-33.9-159.4-113.7-179.4Zm45.9 260.3c0 95.5-60 162.5-183.3 205-123.4-42.4-183.3-109.5-183.3-205v-60.8h366.7v60.8ZM254.6 249.4l92.5-26.4c21.4-6.1 36.3-25.9 36.3-48.1V150h23l-2.7 5.4c-12.3 24.7-2.3 54.8 22.4 67.1 3.3 1.6 6.7 2.9 10.2 3.8l93 23.3c60.3 15.1 98.9 73 90.3 133.8H179.7l-.7-3c-14.3-57.2 18.9-114.8 75.6-131"/></svg>',
		
		'celery'	  	=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 512 512"><defs><style>.st4{fill:#3c3}</style></defs><path d="M168.9 476h.2-.6.3Z"/><path class="st4" d="m386.2 225.5 6.2-16.7c-7.2.9-14.4.5-21.6-1.1-27.7 27.7-145.5 145.4-166.4 166.2-8.9 8.9-38.7 35.6-79.9 40.4 2.1 8.3 5.5 16.5 10.2 24.5 31.3 17.4 60.7 11.1 90.5-18.7L379.3 266l9.4 6.1c4.8 3.1 10.2 5.4 15.9 7.1l-17.5-25.1 27.6-11.4-28.6-17.2ZM135.9 302c20.9-20.9 138.5-138.4 165.6-165.5-1.1-5.6-1.2-11-.7-16l-14.3 5.3-17.2-28.6-11.4 27.6-25.1-17.5c1.7 5.7 4 11.1 7.1 15.9l6.1 9.4L91.9 286.7c-17.1 17.1-26.6 34.4-28.1 51.3-2 21.5 8.6 44.3 31.4 68.1-4.2-41.5 16.2-79.6 40.6-104Z"/><path class="st4" d="m357.2 182.3 6.3-6.3 8.3 3.2c12 4.5 22.6 2.3 31.6-2.4l-30.8-11.2 6.1-33-33 6.1-11.5-31.7c-5.8 9.3-7.9 18.7-4.3 29.4l2.7 8.1-6.1 6.1c-1.5 1.5-147.7 147.5-171.2 171.1-6.5 6.5-22.5 24.4-29.7 49.6q-2.25 7.8-3 15.6c31.8-4.2 55.3-25.3 62.3-32.4 23.5-23.5 170.7-170.6 172.2-172Z"/><path d="M427.4 194.1c4.6-3.4 9.3-7.5 13.9-12.1l15.3-15.3-52.5-19.1 9.2-49.6-49.5 9.2-19.1-52.5L329.4 70c-3.7 3.7-8.9 8.9-13.9 15.6l-17 6.3L264.9 36l-19.2 46.5-49.9-34.8 4.1 32.1c1.9 14.7 4.1 32.3 11.6 48.4L72.6 267.1c-21.8 21.8-33.9 44.8-36.1 68.3-2.8 30.8 11.3 62.1 42.1 92.8l5.3 5.3c28.1 28.1 56.6 42.3 84.8 42.5h.6q3.75 0 7.5-.3c23.5-2.2 46.5-14.3 68.3-36.1L384 300.7c16.2 7.5 33.9 9.8 48.6 11.6l31.9 4.1-34.8-49.9 46.5-19.2-55.9-33.6 7.3-19.6ZM63.8 337.9c1.5-16.9 11-34.2 28.1-51.3L246 132.5l-6.1-9.4c-3.1-4.8-5.4-10.2-7.1-15.9l25.1 17.5 11.4-27.6 17.2 28.6 14.3-5.3c-.5 5.1-.3 10.4.7 16-27.1 27.1-144.8 144.6-165.6 165.5-24.4 24.4-44.8 62.5-40.6 104-22.8-23.7-33.4-46.6-31.4-68.1Zm61.9 33.2c7.2-25.2 23.1-43.1 29.7-49.6 23.5-23.5 169.7-169.6 171.2-171.1l6.1-6.1-2.7-8.1c-3.6-10.7-1.5-20.1 4.3-29.4l11.5 31.7 33-6.1-6.1 33 30.8 11.2c-9 4.8-19.6 7-31.6 2.4l-8.3-3.2-6.3 6.3c-1.5 1.5-148.7 148.5-172.2 172-7.1 7.1-30.6 28.2-62.3 32.4q.75-7.8 3-15.6Zm279-91.9c-5.7-1.7-11.1-4-15.9-7.1l-9.4-6.1-154.1 154.1c-29.8 29.8-59.2 36.1-90.5 18.7-4.7-8-8.2-16.2-10.2-24.5 41.2-4.9 71-31.5 79.9-40.4 20.8-20.8 138.6-138.5 166.4-166.2 7.2 1.7 14.4 2 21.6 1.1l-6.2 16.7 28.6 17.2-27.6 11.4 17.5 25.1Z" style="fill:#030"/></svg>',
		
		'mustard'	 	=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 70 70"><defs><style>.st5{fill:#c90}</style></defs><path class="st5" d="M31 18h2v4h3v-4h2v4h4v-5.2l-.3-.8L37 5h-4l-4.7 11-.3.8V22h3zm15.4-2H44v6h5v-3.4c0-1.4-1.2-2.6-2.6-2.6M26 16h-2.4c-1.4 0-2.6 1.2-2.6 2.6V22h5z"/><path transform="rotate(-45 34.925 43.034)" style="fill:#fff" d="M26.9 34.9H43V51H26.9z"/><path class="st5" d="M21 24v37.9c0 1.7 1.4 3.1 3.1 3.1h21.7c1.7 0 3.1-1.4 3.1-3.1V24h-28Zm14 30.4L23.6 43 35 31.6 46.4 43z"/></svg>',
		
		'sesame'	  	=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 167.9 167.9"><defs><style>.st6{fill:#963}</style></defs><path class="st6" d="M81.9 12.9h4.2q-2.1-.75-4.2 0"/><path d="M41.5 92.5c-5.5 5.3-14.8 16.1-14.8 28.2s6.8 21.9 14.8 21.9 14.8-10 14.8-21.9-9.4-22.9-14.8-28.2M84 77.6c8 0 14.8-10 14.8-21.9S89.4 32.8 84 27.5c-5.5 5.3-14.8 16.1-14.8 28.2S76 77.6 84 77.6m42.4 14.9c-5.5 5.3-14.8 16.1-14.8 28.2s6.8 21.9 14.8 21.9 14.8-10 14.8-21.9-9.4-22.9-14.8-28.2" style="fill:#c93"/><path class="st6" d="M56.4 55.7c0 19.1 12.4 34.7 27.6 34.7s27.6-15.5 27.6-34.7-22.7-41.1-23.7-41.8c-.6-.4-1.2-.7-1.8-1h-4.2c-.6.2-1.2.5-1.8 1-1 .7-23.7 18.4-23.7 41.8m27.5-28.3c5.5 5.3 14.8 16.2 14.8 28.2s-6.8 21.9-14.8 21.9-14.8-10-14.8-21.9 9.3-22.9 14.8-28.2m46.3 51.5c-2.3-1.8-5.5-1.8-7.8 0-1 .7-23.7 18.4-23.7 41.8s12.4 34.7 27.6 34.7 27.6-15.5 27.6-34.7-22.7-41.1-23.7-41.8m-3.8 63.7c-8 0-14.8-10-14.8-21.9s9.3-22.9 14.8-28.2c5.5 5.3 14.8 16.2 14.8 28.2s-6.8 21.9-14.8 21.9m-81-63.7c-2.3-1.8-5.5-1.8-7.8 0-1 .7-23.7 18.4-23.7 41.8s12.4 34.7 27.6 34.7 27.6-15.5 27.6-34.7c0-23.4-22.7-41.1-23.7-41.8m-3.9 63.7c-8 0-14.8-10-14.8-21.9S36 97.8 41.5 92.5c5.5 5.3 14.8 16.2 14.8 28.2s-6.8 21.9-14.8 21.9"/></svg>',
		
		'sulphites'   	=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 800 800"><path d="M563.6 516.7H270.8l-57.5 89.7c-5.2 8.1-7.9 17.4-7.9 27 0 27.6 22.4 50 50 50h323.2c9.5 0 18.8-2.7 26.8-7.8 23.3-14.8 30.1-45.8 15.3-69l-57.2-89.8Z" style="fill:#663"/><path style="fill:#fff" d="M450 116.7h-66.7v224l-91.4 142.6h250.5L450 338.2z"/><path d="m649.3 588.7-54.4-85.9-4.4-7-8-12.6h-.6l-98.5-154.9V116.7h16.7c9.2 0 16.7-7.5 16.7-16.7s-7.5-16.7-16.7-16.7H333.4c-9.2 0-16.7 7.5-16.7 16.7s7.5 16.7 16.7 16.7h16.7v214.2l-105.7 165-4.5 7-54.8 85.5c-8.6 13.4-13.2 29-13.2 45 0 46 37.4 83.3 83.3 83.3h323.7c15.8 0 31.2-4.5 44.6-12.9 18.8-11.9 31.8-30.4 36.7-52.1s1-44-10.9-62.8Zm-266-248v-224H450v221.5l92.4 145.1H292l91.4-142.7Zm222.1 334.8c-8 5.1-17.3 7.8-26.8 7.8H255.3c-27.6 0-50-22.4-50-50s2.7-18.9 7.9-27l57.5-89.7h292.8l57.2 89.8c14.8 23.3 7.9 54.2-15.3 69Z"/></svg>',
		
		'lupin'			=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 512 512"><path d="M162.7 309.3c-36.8 0-66.7 29.9-66.7 66.7s6 13.3 13.3 13.3 13.3-6 13.3-13.3c0-22.1 17.9-40 40-40s13.3-6 13.3-13.3-6-13.3-13.3-13.3Zm186.6-120c-36.8 0-66.7 29.9-66.7 66.7s6 13.3 13.3 13.3 13.3-6 13.3-13.3c0-22.1 17.9-40 40-40s13.3-6 13.3-13.3-6-13.3-13.3-13.3Zm-240-40c7.4 0 13.3-6 13.3-13.3 0-22.1 17.9-40 40-40s13.3-6 13.3-13.3-6-13.3-13.3-13.3c-36.8 0-66.7 29.9-66.7 66.7s6 13.3 13.3 13.3Z" style="fill:#fff"/><path d="M421.4 191c-10.5-17.5-29.9-28.3-50.6-28.3h-43c-20.7 0-40.1 10.9-50.6 28.3l-30.8 51.3c-5.1 8.4-5.1 19 0 27.4l30.8 51.3c10.5 17.5 29.9 28.3 50.6 28.3h43c20.7 0 40.1-10.9 50.6-28.3l30.8-51.3c5.1-8.4 5.1-19 0-27.4zm-72.1 25c-22.1 0-40 17.9-40 40s-6 13.3-13.3 13.3-13.3-6-13.3-13.3c0-36.8 29.9-66.7 66.7-66.7s13.3 6 13.3 13.3-6 13.3-13.3 13.3ZM90.6 201c10.5 17.5 29.9 28.3 50.6 28.3h43c20.7 0 40.1-10.9 50.6-28.3l30.8-51.3c5.1-8.4 5.1-19 0-27.4L234.8 71c-10.5-17.5-29.9-28.3-50.6-28.3h-43c-20.7 0-40.1 10.9-50.6 28.3l-30.8 51.3c-5.1 8.4-5.1 19 0 27.4zm72.1-131.7c7.4 0 13.3 6 13.3 13.3s-6 13.3-13.3 13.3c-22.1 0-40 17.9-40 40s-6 13.3-13.3 13.3-13.3-6-13.3-13.3c0-36.8 29.9-66.7 66.7-66.7ZM234.8 311c-10.5-17.5-29.9-28.3-50.6-28.3h-43c-20.7 0-40.1 10.9-50.6 28.3l-30.8 51.3c-5.1 8.4-5.1 19 0 27.4L90.6 441c10.5 17.5 29.9 28.3 50.6 28.3h43c20.7 0 40.1-10.9 50.6-28.3l30.8-51.3c5.1-8.4 5.1-19 0-27.4zm-72.1 25c-22.1 0-40 17.9-40 40s-6 13.3-13.3 13.3-13.3-6-13.3-13.3c0-36.8 29.9-66.7 66.7-66.7s13.3 6 13.3 13.3-6 13.3-13.3 13.3Z" style="fill:#f60"/></svg>',
		
		'molluscs'		=> '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 512 512"><path d="M256 121.6c-7.4 0-13.4 6-13.4 13.4v161.2c0 7.4 6 13.4 13.4 13.4s13.4-6 13.4-13.4V135c0-7.4-6-13.4-13.4-13.4m143.1 83.9c-5.6-4.8-14.1-4.2-18.9 1.5l-80.6 94.1c-4.8 5.6-4.2 14.1 1.5 18.9 2.5 2.2 5.6 3.2 8.7 3.2s7.6-1.6 10.2-4.7l80.6-94.1c4.8-5.6 4.2-14.1-1.5-18.9m-267.3 1.4c-4.8-5.6-13.3-6.3-18.9-1.5s-6.3 13.3-1.5 18.9l80.6 94.1c2.7 3.1 6.4 4.7 10.2 4.7s6.2-1.1 8.7-3.2c5.6-4.8 6.3-13.3 1.5-18.9z" style="fill:#fff"/><path d="M256 81.3c-89.5 0-169.2 48.4-208.1 126.2-4.5 9.1-6.9 19.6-6.9 30.4 0 21.1 9.4 40.9 25.9 54.1L171 375.8l-7.2 17.9c-3.3 8.3-2.3 17.7 2.7 25 5 7.4 13.3 11.8 22.3 11.8h134.4c8.9 0 17.3-4.4 22.3-11.8s6-16.8 2.7-25l-7.2-17.9 104.2-83.9C461.6 278.7 471 259 471 238s-2.4-21.2-6.9-30.3C425.2 129.7 345.5 81.2 256 81.2ZM211 320c-2.5 2.2-5.6 3.2-8.7 3.2s-7.6-1.6-10.2-4.7l-80.6-94.1c-4.8-5.6-4.2-14.1 1.5-18.9 5.6-4.8 14.1-4.2 18.9 1.5l80.6 94.1c4.8 5.6 4.2 14.1-1.5 18.9m58.4-23.7c0 7.4-6 13.4-13.4 13.4s-13.4-6-13.4-13.4V135.1c0-7.4 6-13.4 13.4-13.4s13.4 6 13.4 13.4zm131.2-71.9L320 318.5c-2.7 3.1-6.4 4.7-10.2 4.7s-6.2-1.1-8.7-3.2c-5.6-4.8-6.3-13.3-1.5-18.9l80.6-94.1c4.8-5.6 13.3-6.3 18.9-1.5s6.3 13.3 1.5 18.9" style="fill:#369"/></svg>',
	];
	return $icons[$key] ?? '⚠️';
}

function cuisine_allergen_list(): array { return explode(',', CUISINE_ALLERGENS); }
function cuisine_badge_list(): array	{ return explode(',', CUISINE_BADGES); }

// ─── Frontend i18n ────────────────────────────────────────────────────────────
// Loads translations for the chosen frontend language, independently of the
// admin session language. Returns an array of translation strings.

function cuisine_front_i18n(string $lang): array {
	$file = CUISINE_DIR . 'lang/' . $lang . '.php';
	if (!file_exists($file)) {
		$file = CUISINE_DIR . 'lang/en_US.php';
	}
	$i18n = [];
	(function() use ($file, &$i18n) {
		if (!defined('IN_GS')) return;
		include $file;
	})();
	return $i18n;
}

// ─────────────────────────────────────────────────────────────────────────────
// AJAX HANDLER
// ─────────────────────────────────────────────────────────────────────────────

function cuisine_handle_ajax(string $action) {
	header('Content-Type: application/json; charset=utf-8');

	switch ($action) {

		case 'cat_save': {
			$id	 = (int)($_POST['id']   ?? 0);
			$name   = trim($_POST['name']  ?? '');
			$slug   = trim($_POST['slug']  ?? '');
			$image  = trim($_POST['image'] ?? '');
			$active = empty($_POST['active']) ? 0 : 1;
			if (!$name) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_Cuisine/CUISINE_REQUIRED')]); return; }
			$slug = $slug !== '' ? cuisine_slugify($slug) : cuisine_slugify($name);
			$db   = cuisine_db();
			if ($id) {
				$stmt = $db->prepare('UPDATE cuisine_categories SET name=:n, slug=:s, image=:img, active=:a WHERE id=:id');
				$stmt->bindValue(':n',   $name,   SQLITE3_TEXT);
				$stmt->bindValue(':s',   $slug,   SQLITE3_TEXT);
				$stmt->bindValue(':img', $image,  SQLITE3_TEXT);
				$stmt->bindValue(':a',   $active, SQLITE3_INTEGER);
				$stmt->bindValue(':id',  $id,	 SQLITE3_INTEGER);
				$stmt->execute();
			} else {
				$max  = (int)$db->querySingle('SELECT COALESCE(MAX(sort_order),0) FROM cuisine_categories') + 1;
				$stmt = $db->prepare('INSERT INTO cuisine_categories (name, slug, image, sort_order, active) VALUES (:n,:s,:img,:so,:a)');
				$stmt->bindValue(':n',   $name,   SQLITE3_TEXT);
				$stmt->bindValue(':s',   $slug,   SQLITE3_TEXT);
				$stmt->bindValue(':img', $image,  SQLITE3_TEXT);
				$stmt->bindValue(':so',  $max,	SQLITE3_INTEGER);
				$stmt->bindValue(':a',   $active, SQLITE3_INTEGER);
				$stmt->execute();
				$id = $db->lastInsertRowID();
			}
			echo json_encode(['ok'=>true,'id'=>$id,'slug'=>$slug]);
			return;
		}

		case 'cat_delete': {
			$id   = (int)($_POST['id'] ?? 0);
			$stmt = cuisine_db()->prepare('DELETE FROM cuisine_categories WHERE id=:id');
			$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
			$stmt->execute();
			echo json_encode(['ok'=>true]);
			return;
		}

		case 'cat_reorder': {
			$ids = $_POST['ids'] ?? [];
			if (!is_array($ids)) { echo json_encode(['ok'=>false]); return; }
			$db   = cuisine_db();
			foreach ($ids as $i => $cid) {
				$stmt = $db->prepare('UPDATE cuisine_categories SET sort_order=:so WHERE id=:id');
				$stmt->bindValue(':so', (int)$i,   SQLITE3_INTEGER);
				$stmt->bindValue(':id', (int)$cid, SQLITE3_INTEGER);
				$stmt->execute();
			}
			echo json_encode(['ok'=>true]);
			return;
		}

		case 'item_save': {
			$id		  = (int)($_POST['id']		  ?? 0);
			$category_id = (int)($_POST['category_id'] ?? 0);
			$name		= trim($_POST['name']		 ?? '');
			$description = trim($_POST['description']  ?? '');
			$price	   = trim($_POST['price']		?? '');
			$image	   = trim($_POST['image']		?? '');
			$badge	   = trim($_POST['badge']		?? '');
			$active	  = empty($_POST['active']) ? 0 : 1;

			if (!$name)		{ echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_Cuisine/CUISINE_REQUIRED')]); return; }
			if (!$category_id) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_Cuisine/CUISINE_REQUIRED')]); return; }

			$raw_al	= $_POST['allergens'] ?? [];
			$allergens = json_encode(array_values(array_filter((array)$raw_al)));

			$variants_raw = trim($_POST['price_variants'] ?? '[]');
			$variants_dec = json_decode($variants_raw, true);
			$variants	 = json_encode(is_array($variants_dec) ? $variants_dec : []);

			$db = cuisine_db();
			if ($id) {
				$stmt = $db->prepare('UPDATE cuisine_items SET category_id=:cid, name=:n, description=:d, price=:p, price_variants=:pv, image=:img, badge=:b, allergens=:al, active=:a WHERE id=:id');
				$stmt->bindValue(':cid', $category_id, SQLITE3_INTEGER);
				$stmt->bindValue(':n',   $name,		SQLITE3_TEXT);
				$stmt->bindValue(':d',   $description, SQLITE3_TEXT);
				$stmt->bindValue(':p',   $price,	   SQLITE3_TEXT);
				$stmt->bindValue(':pv',  $variants,	SQLITE3_TEXT);
				$stmt->bindValue(':img', $image,	   SQLITE3_TEXT);
				$stmt->bindValue(':b',   $badge,	   SQLITE3_TEXT);
				$stmt->bindValue(':al',  $allergens,   SQLITE3_TEXT);
				$stmt->bindValue(':a',   $active,	  SQLITE3_INTEGER);
				$stmt->bindValue(':id',  $id,		  SQLITE3_INTEGER);
				$stmt->execute();
			} else {
				$max  = (int)$db->querySingle('SELECT COALESCE(MAX(sort_order),0) FROM cuisine_items WHERE category_id=' . $category_id) + 1;
				$stmt = $db->prepare('INSERT INTO cuisine_items (category_id,name,description,price,price_variants,image,badge,allergens,sort_order,active) VALUES (:cid,:n,:d,:p,:pv,:img,:b,:al,:so,:a)');
				$stmt->bindValue(':cid', $category_id, SQLITE3_INTEGER);
				$stmt->bindValue(':n',   $name,		SQLITE3_TEXT);
				$stmt->bindValue(':d',   $description, SQLITE3_TEXT);
				$stmt->bindValue(':p',   $price,	   SQLITE3_TEXT);
				$stmt->bindValue(':pv',  $variants,	SQLITE3_TEXT);
				$stmt->bindValue(':img', $image,	   SQLITE3_TEXT);
				$stmt->bindValue(':b',   $badge,	   SQLITE3_TEXT);
				$stmt->bindValue(':al',  $allergens,   SQLITE3_TEXT);
				$stmt->bindValue(':so',  $max,		 SQLITE3_INTEGER);
				$stmt->bindValue(':a',   $active,	  SQLITE3_INTEGER);
				$stmt->execute();
				$id = $db->lastInsertRowID();
			}
			echo json_encode(['ok'=>true,'id'=>$id]);
			return;
		}

		case 'item_delete': {
			$id   = (int)($_POST['id'] ?? 0);
			$stmt = cuisine_db()->prepare('DELETE FROM cuisine_items WHERE id=:id');
			$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
			$stmt->execute();
			echo json_encode(['ok'=>true]);
			return;
		}

		case 'item_reorder': {
			$ids = $_POST['ids'] ?? [];
			if (!is_array($ids)) { echo json_encode(['ok'=>false]); return; }
			$db   = cuisine_db();
			foreach ($ids as $i => $iid) {
				$stmt = $db->prepare('UPDATE cuisine_items SET sort_order=:so WHERE id=:id');
				$stmt->bindValue(':so', (int)$i,   SQLITE3_INTEGER);
				$stmt->bindValue(':id', (int)$iid, SQLITE3_INTEGER);
				$stmt->execute();
			}
			echo json_encode(['ok'=>true]);
			return;
		}

		case 'settings_save': {
			$data = $_POST;
			foreach (['show_desc','show_images','show_allergens'] as $cb) {
				$data[$cb] = empty($_POST[$cb]) ? '0' : '1';
			}
			
			$lang_files = glob(CUISINE_DIR . 'lang/*.php') ?: [];
			$valid_langs = array_map(fn($f) => basename($f, '.php'), $lang_files);
			if (!in_array($data['front_lang'] ?? '', $valid_langs)) {
				$data['front_lang'] = 'en_US';
			}
			cuisine_save_settings($data);
			echo json_encode(['ok'=>true]);
			return;
		}

		case 'upload_image': {
			global $SITEURL;
			if (empty($_FILES['image'])) {
				echo json_encode(['ok'=>false,'msg'=>'No file received']); return;
			}
			$file		 = $_FILES['image'];
			$allowed_mime = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
			$mime		 = mime_content_type($file['tmp_name']);
			if (!in_array($mime, $allowed_mime)) {
				echo json_encode(['ok'=>false,'msg'=>'Invalid file type. Allowed: JPG, PNG, GIF, WEBP']); return;
			}
			if ($file['size'] > 5 * 1024 * 1024) {
				echo json_encode(['ok'=>false,'msg'=>'File too large. Maximum 5MB']); return;
			}

			// Sanitise filename
			$ext	  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
			$safe_ext = in_array($ext, ['jpg','jpeg','png','gif','webp','svg']) ? $ext : 'jpg';
			$base	 = strtolower(pathinfo($file['name'], PATHINFO_FILENAME));
			$base	 = preg_replace('/[^a-z0-9._-]/', '-', $base);
			$base	 = preg_replace('/-+/', '-', trim($base, '-')) ?: 'image';
			$filename = $base . '.' . $safe_ext;

			// Upload subfolder
			$subfolder = trim($_POST['subfolder'] ?? '', '/');
			$subfolder = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $subfolder); // whitelist
			$upload_dir = GSDATAUPLOADPATH . ($subfolder ? $subfolder . '/' : '');
			$thumb_dir  = GSTHUMBNAILPATH  . ($subfolder ? $subfolder . '/' : '');

			// Create dirs if needed
			if (!is_dir($upload_dir)) @mkdir($upload_dir, 0755, true);
			if (!is_dir($thumb_dir))  @mkdir($thumb_dir,  0755, true);

			if (file_exists($upload_dir . $filename)) {
				$i = 1;
				while (file_exists($upload_dir . $base . '-' . $i . '.' . $safe_ext)) { $i++; }
				$filename = $base . '-' . $i . '.' . $safe_ext;
			}

			if (!move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
				echo json_encode(['ok'=>false,'msg'=>'Failed to save file']); return;
			}

			// Generate thumbnail
			if ($safe_ext !== 'svg') {
				$imgmanip = GSADMININCPATH . 'imagemanipulation.php';
				if (file_exists($imgmanip)) {
					require_once($imgmanip);
					genStdThumb($subfolder ? $subfolder . '/' : '', $filename);
				}
			}

			$rel_path  = ($subfolder ? $subfolder . '/' : '') . $filename;
			$encoded   = implode('/', array_map('rawurlencode', explode('/', $rel_path)));
			$store_url = $SITEURL . 'data/uploads/' . $encoded;
			$thumb_url = '../data/thumbs/' . $encoded;

			// Check thumb was actually created
			$thumb_file = $thumb_dir . 'thumbnail.' . $filename;
			if (file_exists($thumb_file)) {
				$thumb_enc = implode('/', array_map('rawurlencode', explode('/',
					($subfolder ? $subfolder . '/' : '') . 'thumbnail.' . $filename
				)));
				$thumb_url = '../data/thumbs/' . $thumb_enc;
			}

			echo json_encode([
				'ok'		=> true,
				'url'	   => $store_url,
				'thumb'	 => $thumb_url,
				'name'	  => $rel_path,
				'subfolder' => $subfolder,
			]);
			return;
		}

		case 'get_images': {
			global $SITEURL;
			$upload_dir = GSDATAUPLOADPATH;
			$allowed	= ['jpg','jpeg','png','gif','webp','svg'];
			$images	 = [];

			$scan = function($dir, $rel) use (&$scan, &$images, $allowed, $SITEURL) {
				if (!is_dir($dir)) return;
				foreach (scandir($dir) as $file) {
					if ($file[0] === '.') continue;
					$full = $dir . $file;
					$path = $rel ? $rel . '/' . $file : $file;
					if (is_dir($full)) {
						$scan($full . '/', $path);
					} else {
						$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
						if (!in_array($ext, $allowed)) continue;
						$encoded  = implode('/', array_map('rawurlencode', explode('/', $path)));
						$store_url = $SITEURL . 'data/uploads/' . $encoded;
						$parts	= explode('/', $path);
						$basename = array_pop($parts);
						$subdir   = count($parts) ? implode('/', $parts) . '/' : '';
						$thumb	= GSTHUMBNAILPATH . $subdir . 'thumbnail.' . $basename;
						$thumb_url = file_exists($thumb)
							? '../data/thumbs/' . implode('/', array_map('rawurlencode', explode('/', $subdir . 'thumbnail.' . $basename)))
							: '../data/uploads/' . $encoded;
						$images[] = [
							'url'   => $store_url,
							'thumb' => $thumb_url,
							'name'  => $path,
						];
					}
				}
			};

			$scan($upload_dir, '');
			echo json_encode(['ok'=>true,'images'=>$images]);
			return;
		}

		default:
			echo json_encode(['ok'=>false,'msg'=>'Unknown action']);
	}
}

// ─────────────────────────────────────────────────────────────────────────────
// SHORTCODE
// ─────────────────────────────────────────────────────────────────────────────

function cuisine_shortcode_handler($content) {
	if (strpos($content, '{cuisine') === false) return $content;
	// Search box — {cuisine_search} / {cuisine_search placeholder="..."}
	if (strpos($content, '{cuisine_search') !== false) {
		$content = preg_replace_callback(
			'/\{cuisine_search(?:\s+([^}]*))?\}/',
			'cuisine_search_shortcode_render',
			$content
		);
	}
	return preg_replace_callback(
		'/\{cuisine(?:\s+([^}]*))?\}/',
		'cuisine_shortcode_render',
		$content
	);
}

function cuisine_shortcode_render(array $matches): string {
	$atts_str = $matches[1] ?? '';
	$atts	 = [];
	preg_match_all('/(\w+)\s*=\s*"([^"]*)"/', $atts_str, $pairs, PREG_SET_ORDER);
	foreach ($pairs as $p) { $atts[$p[1]] = $p[2]; }

	$settings = cuisine_get_settings();
	$layout   = $atts['layout'] ?? $settings['default_layout'] ?? 'list';
	if (!in_array($layout, ['list','grid','tabs','columns'])) $layout = 'list';

	// Tag/badge filter
	$tag = trim($atts['tag'] ?? '');

	// Category slug filters — comma-separated
	$only_raw	= trim($atts['only']	?? '');
	$exclude_raw = trim($atts['exclude'] ?? '');
	$only_slugs	= $only_raw	!== '' ? array_map('trim', explode(',', $only_raw))	: [];
	$exclude_slugs = $exclude_raw !== '' ? array_map('trim', explode(',', $exclude_raw)) : [];

	$front_lang = $settings['front_lang'] ?? 'en_US';
	$fi18n	  = cuisine_front_i18n($front_lang);

	$db	= cuisine_db();
	$res   = $db->query('SELECT * FROM cuisine_categories WHERE active=1 ORDER BY sort_order ASC, id ASC');
	$cats  = [];
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $cats[] = $row; }
	if (empty($cats)) return '';

	if (!empty($only_slugs)) {
		$cats = array_values(array_filter($cats, fn($c) => in_array($c['slug'], $only_slugs)));
	} elseif (!empty($exclude_slugs)) {
		$cats = array_values(array_filter($cats, fn($c) => !in_array($c['slug'], $exclude_slugs)));
	}
	if (empty($cats)) return '';

	$res2   = $db->query('SELECT * FROM cuisine_items WHERE active=1 ORDER BY sort_order ASC, id ASC');
	$by_cat = [];
	while ($row = $res2->fetchArray(SQLITE3_ASSOC)) { $by_cat[$row['category_id']][] = $row; }

	// Apply tag filter
	if ($tag !== '') {
		$valid_badges = cuisine_badge_list();
		if (in_array($tag, $valid_badges)) {
			foreach ($by_cat as $cat_id => $items) {
				$by_cat[$cat_id] = array_values(array_filter($items, fn($it) => $it['badge'] === $tag));
			}
		}
	}

	$allergen_key = trim($atts['allergen_key'] ?? '');
	if ($allergen_key === 'all') {
		$res3	= $db->query('SELECT * FROM cuisine_items WHERE active=1');
		$by_cat_all = [];
		while ($row = $res3->fetchArray(SQLITE3_ASSOC)) { $by_cat_all[$row['category_id']][] = $row; }
		$key_items = $by_cat_all;
	} elseif ($allergen_key === 'no') {
		$key_items = null;
	} else {
		$key_items = $by_cat;
	}

	ob_start();
	switch ($layout) {
		case 'grid':	cuisine_render_grid($cats, $by_cat, $settings, $fi18n, $key_items);	break;
		case 'tabs':	cuisine_render_tabs($cats, $by_cat, $settings, $fi18n, $key_items);	break;
		case 'columns': cuisine_render_columns($cats, $by_cat, $settings, $fi18n, $key_items); break;
		default:		cuisine_render_list($cats, $by_cat, $settings, $fi18n, $key_items);	break;
	}
	return ob_get_clean();
}

// ─────────────────────────────────────────────────────────────────────────────
// PUBLIC TEMPLATE TAGS
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Output the full menu using the default layout set in Settings.
 * Usage: <?php gs_cuisine(); ?>
 * With tag filter:	  <?php gs_cuisine('', 'vegan'); ?>
 * Exclude categories:   <?php gs_cuisine('', '', '', 'extras,drinks'); ?>
 * Only categories:	  <?php gs_cuisine('', '', 'pizza,pasta'); ?>
 */
/**
 * Output the menu. Pass an options array for any combination of parameters.
 *
 * Available options:
 *   layout	   => 'list' | 'grid' | 'tabs'   (default: setting)
 *   tag		  => badge slug e.g. 'vegan', 'new'
 *   only		 => comma-separated category slugs to show
 *   exclude	  => comma-separated category slugs to hide
 *   allergen_key => 'no' | 'all'			   (default: show key for visible items)
 *
 * Usage examples:
 *   <?php gs_cuisine(); ?>
 *   <?php gs_cuisine(['layout' => 'grid']); ?>
 *   <?php gs_cuisine(['layout' => 'tabs', 'exclude' => 'extras']); ?>
 *   <?php gs_cuisine(['only' => 'extras', 'allergen_key' => 'no']); ?>
 *   <?php gs_cuisine(['exclude' => 'extras', 'allergen_key' => 'all']); ?>
 *   <?php gs_cuisine(['tag' => 'vegan', 'layout' => 'grid']); ?>
 */
function gs_cuisine(array $opts = []) {
	$parts = [];
	if (!empty($opts['layout']))	   $parts[] = 'layout="'	   . $opts['layout']	   . '"';
	if (!empty($opts['tag']))		  $parts[] = 'tag="'		   . $opts['tag']		  . '"';
	if (!empty($opts['only']))		 $parts[] = 'only="'		  . $opts['only']		 . '"';
	if (!empty($opts['exclude']))	  $parts[] = 'exclude="'	   . $opts['exclude']	  . '"';
	if (!empty($opts['allergen_key'])) $parts[] = 'allergen_key="'  . $opts['allergen_key'] . '"';
	echo cuisine_shortcode_render(['', implode(' ', $parts)]);
}

/**
 * Output the menu as a list.
 * Usage: <?php gs_cuisine_list(); ?>
 *		<?php gs_cuisine_list(['exclude' => 'extras']); ?>
 */
function gs_cuisine_list(array $opts = []) {
	$opts['layout'] = 'list';
	gs_cuisine($opts);
}

/**
 * Output the menu as a grid.
 * Usage: <?php gs_cuisine_grid(); ?>
 *		<?php gs_cuisine_grid(['tag' => 'new']); ?>
 */
function gs_cuisine_grid(array $opts = []) {
	$opts['layout'] = 'grid';
	gs_cuisine($opts);
}

/**
 * Output the menu with category tabs.
 * Usage: <?php gs_cuisine_tabs(); ?>
 *		<?php gs_cuisine_tabs(['exclude' => 'extras']); ?>
 */
function gs_cuisine_tabs(array $opts = []) {
	$opts['layout'] = 'tabs';
	gs_cuisine($opts);
}

/**
 * Output the menu as a 2-column layout.
 * Categories stay intact — CSS columns balances height automatically.
 * Usage: <?php gs_cuisine_columns(); ?>
 *		<?php gs_cuisine_columns(['exclude' => 'extras']); ?>
 */
function gs_cuisine_columns(array $opts = []) {
	$opts['layout'] = 'columns';
	gs_cuisine($opts);
}

/* ─── Search box ──────────────────────────────────────────────────────────── */

function cuisine_search_shortcode_render(array $matches): string {
	$atts_str = $matches[1] ?? '';
	$atts	 = [];
	preg_match_all('/(\w+)\s*=\s*"([^"]*)"/', $atts_str, $pairs, PREG_SET_ORDER);
	foreach ($pairs as $p) { $atts[$p[1]] = $p[2]; }
	return cuisine_search_render($atts);
}

function cuisine_search_render(array $opts = []): string {
	$settings = cuisine_get_settings();
	$fi18n	= cuisine_front_i18n($settings['front_lang'] ?? 'en_US');

	$placeholder = trim($opts['placeholder'] ?? '');
	if ($placeholder === '') {
		$placeholder = $fi18n['CUISINE_SEARCH_PLACEHOLDER'] ?? 'Search the menu...';
	}
	$label = $fi18n['CUISINE_SEARCH_LABEL'] ?? 'Search the menu';
	$none  = $fi18n['CUISINE_SEARCH_NONE']  ?? 'No dishes match your search.';

	return '<div class="cuisine-search" role="search">'
		 . '<div class="cuisine-search-field">'
		 . '<svg class="cuisine-search-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>'
		 . '<input type="search" class="cuisine-search-input" autocomplete="off"'
		 . ' placeholder="' . htmlspecialchars($placeholder, ENT_QUOTES) . '"'
		 . ' aria-label="' . htmlspecialchars($label, ENT_QUOTES) . '">'
		 . '</div>'
		 . '<p class="cuisine-search-empty" role="status" aria-live="polite" hidden>'
		 . htmlspecialchars($none, ENT_QUOTES) . '</p>'
		 . '</div>';
}

/**
 * Output a search field that live-filters the menu on the same page.
 * Usage: <?php gs_cuisine_search(); ?>
 *        <?php gs_cuisine_search(['placeholder' => 'Find a dish...']); ?>
 */
function gs_cuisine_search(array $opts = []) {
	echo cuisine_search_render($opts);
}

// ─────────────────────────────────────────────────────────────────────────────
// FRONTEND RENDERERS
// ─────────────────────────────────────────────────────────────────────────────

function cuisine_render_item_html(array $item, array $settings, array $fi18n): string {
	$allergens = json_decode($item['allergens']	  ?? '[]', true) ?: [];
	$variants  = json_decode($item['price_variants'] ?? '[]', true) ?: [];
	$has_img   = $settings['show_images'] === '1' && $item['image'] !== '';
	$has_desc  = $settings['show_desc']   === '1' && $item['description'] !== '';
	$show_al   = $settings['show_allergens'] === '1' && !empty($allergens);

	$html = '<div class="cuisine-item' . ($has_img ? ' has-image' : '') . '">';

	if ($has_img) {
		$full_url  = htmlspecialchars($item['image'], ENT_QUOTES);
		$rel_path  = preg_replace('#^.+data/uploads/#', '', $item['image']);
		$parts	 = explode('/', $rel_path);
		$basename  = array_pop($parts);
		$subdir	= count($parts) ? implode('/', $parts) . '/' : '';
		$thumb_disk = GSTHUMBNAILPATH . $subdir . 'thumbnail.' . $basename;
		if (file_exists($thumb_disk)) {
			global $SITEURL;
			$thumb_rel = implode('/', array_map('rawurlencode', explode('/', $subdir . 'thumbnail.' . $basename)));
			$thumb_url = htmlspecialchars($SITEURL . 'data/thumbs/' . $thumb_rel, ENT_QUOTES);
		} else {
			$thumb_url = $full_url;
		}
		$html .= '<div class="cuisine-item-image">'
			   . '<a href="' . $full_url . '" class="glightbox" data-gallery="cuisine-menu" data-title="' . htmlspecialchars($item['name'], ENT_QUOTES) . '">'
			   . '<img src="' . $thumb_url . '" alt="' . htmlspecialchars($item['name'], ENT_QUOTES) . '" loading="lazy">'
			   . '</a></div>';
	}

	$html .= '<div class="cuisine-item-body">';
	$html .= '<div class="cuisine-item-header">';
	$html .= '<span class="cuisine-item-name">' . htmlspecialchars($item['name'], ENT_QUOTES) . '</span>';

	if (!empty($item['badge'])) {
		$badge_key = 'CUISINE_BADGE_' . strtoupper($item['badge']);
		$badge_label = $fi18n[$badge_key] ?? $item['badge'];
		$html .= '<span class="cuisine-badge cuisine-badge--' . htmlspecialchars($item['badge'], ENT_QUOTES) . '">'
			   . htmlspecialchars($badge_label, ENT_QUOTES) . '</span>';
	}

	if (!empty($variants)) {
		$html .= '<span class="cuisine-item-price cuisine-item-price--variants">';
		foreach ($variants as $v) {
			$html .= '<span class="cuisine-variant">'
				   . '<span class="cuisine-variant-label">' . htmlspecialchars($v['label'] ?? '', ENT_QUOTES) . '</span>'
				   . '<span class="cuisine-variant-price">' . cuisine_format_price($v['price'] ?? '', $settings) . '</span>'
				   . '</span>';
		}
		$html .= '</span>';
	} elseif ($item['price'] !== '') {
		$html .= '<span class="cuisine-item-price">' . cuisine_format_price($item['price'], $settings) . '</span>';
	}

	$html .= '</div>';

	if ($has_desc) {
		$html .= '<p class="cuisine-item-desc">' . nl2br(htmlspecialchars($item['description'], ENT_QUOTES)) . '</p>';
	}

	// Allergens
	if ($show_al) {
		$html .= '<div class="cuisine-allergens">';
		foreach ($allergens as $al) {
			$key   = 'CUISINE_ALLERGEN_' . strtoupper($al);
			$label = $fi18n[$key] ?? $al;
			$html .= '<span class="cuisine-allergen cuisine-allergen--' . htmlspecialchars($al, ENT_QUOTES) . '" title="' . htmlspecialchars($label, ENT_QUOTES) . '">'
				   . cuisine_allergen_icon($al)
				   . '</span>';
		}
		$html .= '</div>';
	}

	$html .= '</div></div>';
	return $html;
}

function cuisine_render_allergen_key(?array $key_items, array $settings, array $fi18n): string {
	if ($key_items === null) return '';
	if ($settings['show_allergens'] !== '1') return '';
	$used = [];
	foreach ($key_items as $items) {
		foreach ($items as $item) {
			$als = json_decode($item['allergens'] ?? '[]', true) ?: [];
			foreach ($als as $al) { $used[$al] = true; }
		}
	}
	if (empty($used)) return '';
	$ordered   = array_filter(cuisine_allergen_list(), fn($a) => isset($used[$a]));
	$key_label = $fi18n['CUISINE_ALLERGEN_KEY'] ?? 'Allergen Key';
	$html  = '<div class="cuisine-allergen-key">';
	$html .= '<h4 class="cuisine-allergen-key-title">' . htmlspecialchars($key_label, ENT_QUOTES) . '</h4>';
	$html .= '<div class="cuisine-allergen-key-items">';
	foreach ($ordered as $al) {
		$label = $fi18n['CUISINE_ALLERGEN_' . strtoupper($al)] ?? $al;
		$html .= '<span class="cuisine-allergen-key-item">'
			   . cuisine_allergen_icon($al) . ' '
			   . htmlspecialchars($label, ENT_QUOTES)
			   . '</span>';
	}
	$html .= '</div></div>';
	return $html;
}

function cuisine_render_cat_header(array $cat): string {
	global $SITEURL;
	$name = htmlspecialchars($cat['name'], ENT_QUOTES);
	if (empty($cat['image'])) {
		return '<h3 class="cuisine-category-title">' . $name . '</h3>';
	}
	
	$rel_path  = preg_replace('#^.+data/uploads/#', '', $cat['image']);
	$parts	 = explode('/', $rel_path);
	$basename  = array_pop($parts);
	$subdir	= count($parts) ? implode('/', $parts) . '/' : '';
	$thumb_disk = GSTHUMBNAILPATH . $subdir . 'thumbnail.' . $basename;
	if (file_exists($thumb_disk)) {
		$thumb_enc = implode('/', array_map('rawurlencode', explode('/',
			$subdir . 'thumbnail.' . $basename
		)));
		$img_url = htmlspecialchars($SITEURL . 'data/thumbs/' . $thumb_enc, ENT_QUOTES);
	} else {
		$img_url = htmlspecialchars($cat['image'], ENT_QUOTES);
	}
	return '<div class="cuisine-category-header">'
		 . '<img src="' . $img_url . '" alt="' . $name . '" class="cuisine-category-img" loading="lazy">'
		 . '<h3 class="cuisine-category-title">' . $name . '</h3>'
		 . '</div>';
}

function cuisine_render_list(array $cats, array $by_cat, array $settings, array $fi18n, ?array $key_items = null) {
	echo '<div class="cuisine-menu cuisine-menu--list">';
	foreach ($cats as $cat) {
		$items = $by_cat[$cat['id']] ?? [];
		if (empty($items)) continue;
		echo '<section class="cuisine-category" id="cat-' . htmlspecialchars($cat['slug'], ENT_QUOTES) . '">';
		echo cuisine_render_cat_header($cat);
		echo '<div class="cuisine-items">';
		foreach ($items as $item) { echo cuisine_render_item_html($item, $settings, $fi18n); }
		echo '</div></section>';
	}
	echo cuisine_render_allergen_key($key_items ?? $by_cat, $settings, $fi18n);
	echo '</div>';
}

function cuisine_render_columns(array $cats, array $by_cat, array $settings, array $fi18n, ?array $key_items = null) {
	echo '<div class="cuisine-menu cuisine-menu--columns">';
	echo '<div class="cuisine-columns-inner">';
	foreach ($cats as $cat) {
		$items = $by_cat[$cat['id']] ?? [];
		if (empty($items)) continue;
		echo '<section class="cuisine-category" id="cat-' . htmlspecialchars($cat['slug'], ENT_QUOTES) . '">';
		echo cuisine_render_cat_header($cat);
		echo '<div class="cuisine-items">';
		foreach ($items as $item) { echo cuisine_render_item_html($item, $settings, $fi18n); }
		echo '</div></section>';
	}
	echo '</div>';
	echo cuisine_render_allergen_key($key_items ?? $by_cat, $settings, $fi18n);
	echo '</div>';
}

function cuisine_render_grid(array $cats, array $by_cat, array $settings, array $fi18n, ?array $key_items = null) {
	echo '<div class="cuisine-menu cuisine-menu--grid">';
	foreach ($cats as $cat) {
		$items = $by_cat[$cat['id']] ?? [];
		if (empty($items)) continue;
		echo '<section class="cuisine-category" id="cat-' . htmlspecialchars($cat['slug'], ENT_QUOTES) . '">';
		echo cuisine_render_cat_header($cat);
		echo '<div class="cuisine-items cuisine-grid">';
		foreach ($items as $item) { echo cuisine_render_item_html($item, $settings, $fi18n); }
		echo '</div></section>';
	}
	echo cuisine_render_allergen_key($key_items ?? $by_cat, $settings, $fi18n);
	echo '</div>';
}

function cuisine_render_tabs(array $cats, array $by_cat, array $settings, array $fi18n, ?array $key_items = null) {
	global $SITEURL;
	$active_cats = array_values(array_filter($cats, fn($c) => !empty($by_cat[$c['id']])));
	if (empty($active_cats)) return;

	echo '<div class="cuisine-menu cuisine-menu--tabs">';
	echo '<nav class="cuisine-tabs-nav" role="tablist">';
	foreach ($active_cats as $i => $cat) {
		$label = '';
		if (!empty($cat['image'])) {
			$rel_path  = preg_replace('#^.+data/uploads/#', '', $cat['image']);
			$parts	 = explode('/', $rel_path);
			$basename  = array_pop($parts);
			$subdir	= count($parts) ? implode('/', $parts) . '/' : '';
			$thumb_disk = GSTHUMBNAILPATH . $subdir . 'thumbnail.' . $basename;
			$img_url = file_exists($thumb_disk)
				? htmlspecialchars($SITEURL . 'data/thumbs/' . implode('/', array_map('rawurlencode', explode('/', $subdir . 'thumbnail.' . $basename))), ENT_QUOTES)
				: htmlspecialchars($cat['image'], ENT_QUOTES);
			$label .= '<img src="' . $img_url . '" alt="" class="cuisine-tab-img" aria-hidden="true">';
		}
		$label .= htmlspecialchars($cat['name'], ENT_QUOTES);
		echo '<button class="cuisine-tab' . ($i === 0 ? ' active' : '') . '" role="tab"'
		   . ' aria-selected="' . ($i === 0 ? 'true' : 'false') . '"'
		   . ' data-target="cuisine-panel-' . (int)$cat['id'] . '">'
		   . $label . '</button>';
	}
	echo '</nav>';
	foreach ($active_cats as $i => $cat) {
		$hidden = $i === 0 ? '' : ' cuisine-panel-hidden';
		echo '<div class="cuisine-tab-panel' . $hidden . '" id="cuisine-panel-' . (int)$cat['id'] . '" role="tabpanel">';
		echo '<div class="cuisine-items">';
		foreach ($by_cat[$cat['id']] as $item) { echo cuisine_render_item_html($item, $settings, $fi18n); }
		echo '</div></div>';
	}
	echo cuisine_render_allergen_key($key_items ?? $by_cat, $settings, $fi18n);
	echo '</div>';
}

// ─────────────────────────────────────────────────────────────────────────────
// ADMIN PAGE
// ─────────────────────────────────────────────────────────────────────────────

function cuisine_admin_page() {
	global $SITEURL;

	$db			 = cuisine_db();
	$settings	   = cuisine_get_settings();
	$allergens_list = cuisine_allergen_list();
	$badges_list	= cuisine_badge_list();

	$res  = $db->query('SELECT * FROM cuisine_categories ORDER BY sort_order ASC, id ASC');
	$cats = [];
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $cats[] = $row; }

	$res2  = $db->query('SELECT * FROM cuisine_items ORDER BY sort_order ASC, id ASC');
	$items = [];
	while ($row = $res2->fetchArray(SQLITE3_ASSOC)) { $items[] = $row; }

	$items_by_cat = [];
	foreach ($items as $it) { $items_by_cat[$it['category_id']][] = $it; }

	$ajax_url = 'load.php?id=' . CUISINE_SLUG;
	$filebrowser = $SITEURL . 'admin/filebrowser.php?type=images&CKEditorFuncNum=';

	echo '<link rel="stylesheet" href="' . CUISINE_URL . 'css/gs_cuisine_admin.css">';
	echo '<script src="' . CUISINE_URL . 'js/Sortable.min.js"></script>';
	echo '<script src="' . CUISINE_URL . 'js/gs_cuisine_admin.js" defer></script>';
	?>
	<div id="cuisine-admin">

		<!-- VIEW: CATEGORY LIST -->
		<div id="cq-view-list" class="cq-view">

			<!-- Header -->
			<div class="cq-header">
				<div class="cq-header-title">
			<div>
							<h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.3em" height="1.3em" viewBox="0 0 20 20"><path d="M0 0h20v20H0z" fill="none" /><path fill="#603" d="M4.505 2h-.013a.5.5 0 0 0-.176.036a.5.5 0 0 0-.31.388C3.99 2.518 3.5 5.595 3.5 7c0 .95.442 1.797 1.13 2.345c.25.201.37.419.37.601v.5q0 .027-.003.054c-.027.26-.151 1.429-.268 2.631C4.614 14.316 4.5 15.581 4.5 16a2 2 0 1 0 4 0c0-.42-.114-1.684-.229-2.869a302 302 0 0 0-.268-2.63L8 10.446v-.5c0-.183.12-.4.37-.601A3 3 0 0 0 9.5 7c0-1.408-.493-4.499-.506-4.577a.5.5 0 0 0-.355-.403A.5.5 0 0 0 8.51 2h-.02h.001a.505.505 0 0 0-.501.505v4a.495.495 0 0 1-.99.021V2.5a.5.5 0 0 0-1 0v4l.001.032a.495.495 0 0 1-.99-.027V2.506A.506.506 0 0 0 4.506 2M11 6.5A4.5 4.5 0 0 1 15.5 2a.5.5 0 0 1 .5.5v6.978l.02.224a626 626 0 0 1 .228 2.696c.124 1.507.252 3.161.252 3.602a2 2 0 1 1-4 0c0-.44.128-2.095.252-3.602c.062-.761.125-1.497.172-2.042l.03-.356H12.5A1.5 1.5 0 0 1 11 8.5zM8.495 2h-.004z" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_ADMIN_TITLE'); ?></h3>
							<p><?php echo i18n_r('gs_Cuisine/CUISINE_PLUGIN_DESC'); ?></p>
			</div>
				</div>
				<div class="cq-header-actions">
					<button class="cq-btn cq-btn--primary" id="cq-btn-new-cat">
						+ <?php echo i18n_r('gs_Cuisine/CUISINE_CAT_ADD'); ?>
					</button>
				</div>
			</div>
			<hr class="cq-divider">

			<!-- Tab nav -->
			<div class="cq-tabs">
				<button class="cq-tab active" data-tab="tab-categories"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M6 22q-.825 0-1.412-.587T4 20V4q0-.825.588-1.412T6 2h12q.825 0 1.413.588T20 4v16q0 .825-.587 1.413T18 22zm5-11l2.5-1.5L16 11V4h-5z" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_CATEGORIES'); ?></button>
				<button class="cq-tab" data-tab="tab-settings"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="m21.16 7.86l-1-1.73a1.997 1.997 0 0 0-2.73-.73l-.53.31c-.58-.46-1.22-.83-1.9-1.11V4c0-1.1-.9-2-2-2h-2c-1.1 0-2 .9-2 2v.6c-.67.28-1.31.66-1.9 1.11l-.53-.31c-.96-.55-2.18-.22-2.73.73l-1 1.73c-.55.96-.22 2.18.73 2.73l.5.29c-.05.37-.08.74-.08 1.11s.03.74.08 1.11l-.5.29c-.96.55-1.28 1.78-.73 2.73l1 1.73c.55.95 1.78 1.28 2.73.73l.53-.31c.58.46 1.22.83 1.9 1.11v.6c0 1.1.9 2 2 2h2c1.1 0 2-.9 2-2v-.6a8.7 8.7 0 0 0 1.9-1.11l.53.31c.96.55 2.18.22 2.73-.73l1-1.73c.55-.96.22-2.18-.73-2.73l-.5-.29c.05-.37.08-.74.08-1.11s-.03-.74-.08-1.11l.5-.29c.96-.55 1.28-1.78.73-2.73M12 16c-2.21 0-4-1.79-4-4s1.79-4 4-4s4 1.79 4 4s-1.79 4-4 4" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_SETTINGS'); ?></button>
			</div>

			<!-- Tab: Categories -->
			<div id="tab-categories" class="cq-tab-panel active">

				<?php if (empty($cats)): ?>
				<p class="cq-empty"><?php echo i18n_r('gs_Cuisine/CUISINE_CAT_NONE'); ?></p>
				<?php else: ?>
				<p class="cq-hint"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 6a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8-16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"></path></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_DRAG_REORDER'); ?></p>
				<ul id="cq-cat-list" class="cq-list">
					<?php foreach ($cats as $cat):
						$item_count = count($items_by_cat[$cat['id']] ?? []);
					?>
					<li class="cq-list-row" data-id="<?php echo (int)$cat['id']; ?>">
						<span class="cq-drag-handle" title="<?php echo i18n_r('gs_Cuisine/CUISINE_DRAG_REORDER'); ?>"> <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M8 6a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8-16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"></path></svg></span>
						<div class="cq-row-info">
							<strong><?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?></strong>
							<span class="cq-row-meta">
								<?php echo htmlspecialchars($cat['slug'], ENT_QUOTES); ?>
								&middot;
								<?php echo $item_count; ?> <?php echo i18n_r('gs_Cuisine/CUISINE_ITEMS'); ?>
								<?php if (!$cat['active']): ?>
								<span class="cq-badge-inactive"><?php echo i18n_r('gs_Cuisine/CUISINE_INACTIVE'); ?></span>
								<?php endif; ?>
							</span>
						</div>
						<div class="cq-row-actions">
							<button class="cq-btn cq-btn--edit cq-cat-open"
								data-id="<?php echo (int)$cat['id']; ?>"
								data-name="<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>"
								data-slug="<?php echo htmlspecialchars($cat['slug'], ENT_QUOTES); ?>"
								data-active="<?php echo (int)$cat['active']; ?>"
								data-image="<?php echo htmlspecialchars($cat['image'] ?? '', ENT_QUOTES); ?>">
								<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M20.71 7.04c.39-.39.39-1.04 0-1.41l-2.34-2.34c-.37-.39-1.02-.39-1.41 0l-1.84 1.83l3.75 3.75M3 17.25V21h3.75L17.81 9.93l-3.75-3.75z" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_EDIT'); ?>
							</button>
							<button class="cq-btn cq-btn--delete cq-cat-delete"
								data-id="<?php echo (int)$cat['id']; ?>"
								data-name="<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>">
								<svg width="16" height="16" viewBox="0 0 24 24"><path fill="currentColor" d="M19 4h-3.5l-1-1h-5l-1 1H5v2h14M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6z"></path></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_DELETE'); ?>
							</button>
						</div>
					</li>
					<?php endforeach; ?>
				</ul>
				<?php endif; ?>

			</div><!-- #tab-categories -->

			<!-- Tab: Settings -->
			<div id="tab-settings" class="cq-tab-panel">

				<div class="cq-section">
					<div class="cq-section-header">
						<span><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="m21.16 7.86l-1-1.73a1.997 1.997 0 0 0-2.73-.73l-.53.31c-.58-.46-1.22-.83-1.9-1.11V4c0-1.1-.9-2-2-2h-2c-1.1 0-2 .9-2 2v.6c-.67.28-1.31.66-1.9 1.11l-.53-.31c-.96-.55-2.18-.22-2.73.73l-1 1.73c-.55.96-.22 2.18.73 2.73l.5.29c-.05.37-.08.74-.08 1.11s.03.74.08 1.11l-.5.29c-.96.55-1.28 1.78-.73 2.73l1 1.73c.55.95 1.78 1.28 2.73.73l.53-.31c.58.46 1.22.83 1.9 1.11v.6c0 1.1.9 2 2 2h2c1.1 0 2-.9 2-2v-.6a8.7 8.7 0 0 0 1.9-1.11l.53.31c.96.55 2.18.22 2.73-.73l1-1.73c.55-.96.22-2.18-.73-2.73l-.5-.29c.05-.37.08-.74.08-1.11s-.03-.74-.08-1.11l.5-.29c.96-.55 1.28-1.78.73-2.73M12 16c-2.21 0-4-1.79-4-4s1.79-4 4-4s4 1.79 4 4s-1.79 4-4 4" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_SETTINGS'); ?></span>
					</div>
					<div class="cq-form-grid">
						<div class="cq-field">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_CURRENCY'); ?></label>
							<input type="text" id="cfg-currency" value="<?php echo htmlspecialchars($settings['currency'], ENT_QUOTES); ?>" maxlength="5">
						</div>
						<div class="cq-field">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_CURRENCY_POS'); ?></label>
							<select id="cfg-currency_pos">
								<option value="before" <?php echo $settings['currency_pos']==='before'?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_CURR_BEFORE'); ?></option>
								<option value="after"  <?php echo $settings['currency_pos']==='after' ?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_CURR_AFTER'); ?></option>
							</select>
						</div>
						<div class="cq-field">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_DECIMALS'); ?></label>
							<input type="number" id="cfg-decimals" value="<?php echo (int)$settings['decimals']; ?>" min="0" max="4">
						</div>
						<div class="cq-field">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_DEC_SEP'); ?></label>
							<input type="text" id="cfg-dec_sep" value="<?php echo htmlspecialchars($settings['dec_sep'], ENT_QUOTES); ?>" maxlength="1">
						</div>
						<div class="cq-field">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_THOU_SEP'); ?></label>
							<input type="text" id="cfg-thou_sep" value="<?php echo htmlspecialchars($settings['thou_sep'], ENT_QUOTES); ?>" maxlength="1">
						</div>
						<div class="cq-field">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_DEFAULT_LAYOUT'); ?></label>
							<select id="cfg-default_layout">
								<option value="list"	<?php echo $settings['default_layout']==='list'	?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_LAYOUT_LIST'); ?></option>
								<option value="grid"	<?php echo $settings['default_layout']==='grid'	?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_LAYOUT_GRID'); ?></option>
								<option value="tabs"	<?php echo $settings['default_layout']==='tabs'	?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_LAYOUT_TABS'); ?></option>
								<option value="columns" <?php echo $settings['default_layout']==='columns' ?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_LAYOUT_COLUMNS'); ?></option>
							</select>
						</div>
						<div class="cq-field">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_FRONT_LANG'); ?></label>
							<select id="cfg-front_lang">
								<?php
								$lang_files = glob(CUISINE_DIR . 'lang/*.php') ?: [];
								foreach ($lang_files as $lf) {
									$code = basename($lf, '.php');
									$sel  = $settings['front_lang'] === $code ? 'selected' : '';
									echo '<option value="' . htmlspecialchars($code, ENT_QUOTES) . '" ' . $sel . '>' . htmlspecialchars($code, ENT_QUOTES) . '</option>';
								}
								?>
							</select>
						</div>
						<div class="cq-field cq-field--check">
							<label><input type="checkbox" id="cfg-show_desc"	  <?php echo $settings['show_desc']==='1'	  ?'checked':''; ?>> <?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_SHOW_DESC'); ?></label>
						</div>
						<div class="cq-field cq-field--check">
							<label><input type="checkbox" id="cfg-show_images"	<?php echo $settings['show_images']==='1'	?'checked':''; ?>> <?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_SHOW_IMAGES'); ?></label>
						</div>
						<div class="cq-field cq-field--check">
							<label><input type="checkbox" id="cfg-show_allergens" <?php echo $settings['show_allergens']==='1' ?'checked':''; ?>> <?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_SHOW_ALLERGENS'); ?></label>
						</div>
					</div>
					<div class="cq-form-actions">
						<button class="cq-btn cq-btn--save" id="cq-settings-save">
							<?php echo i18n_r('gs_Cuisine/CUISINE_SAVE'); ?>
						</button>
					</div>
				</div>
				
				<!-- Shortcode reference -->
				<div class="cq-section">
					<div class="cq-section-header">
						<span><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_SHORTCODE_REF'); ?></span>
					</div>

					<!-- Column header -->
					<div class="cq-sc-header">
						<span><?php echo i18n_r('gs_Cuisine/CUISINE_SC_COL_DESC'); ?></span>
						<span><?php echo i18n_r('gs_Cuisine/CUISINE_SC_COL_SHORTCODE'); ?></span>
						<span><?php echo i18n_r('gs_Cuisine/CUISINE_SC_COL_PHP'); ?></span>
					</div>

					<!-- Layouts -->
					<div class="cq-sc-group-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_GROUP_LAYOUTS'); ?></div>
					<div class="cq-shortcode-block">
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_DEFAULT'); ?></span>
							<code class="cq-sc-code">{cuisine}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_LIST'); ?></span>
							<code class="cq-sc-code">{cuisine layout="list"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_list(); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_GRID'); ?></span>
							<code class="cq-sc-code">{cuisine layout="grid"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_grid(); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_TABS'); ?></span>
							<code class="cq-sc-code">{cuisine layout="tabs"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_tabs(); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_COLUMNS'); ?></span>
							<code class="cq-sc-code">{cuisine layout="columns"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_columns(); ?&gt;</code>
						</div>
					</div>

					<!-- Tag filter -->
					<div class="cq-sc-group-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_GROUP_TAGS'); ?></div>
					<div class="cq-shortcode-block">
						<?php foreach (cuisine_badge_list() as $badge): ?>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_BADGE_' . strtoupper($badge)); ?></span>
							<code class="cq-sc-code">{cuisine tag="<?php echo $badge; ?>"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['tag' =&gt; '<?php echo $badge; ?>']); ?&gt;</code>
						</div>
						<?php endforeach; ?>
						<div class="cq-sc-note"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_TAG_NOTE'); ?></div>
					</div>

					<!-- Category filters -->
					<div class="cq-sc-group-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_GROUP_CAT_FILTER'); ?></div>
					<div class="cq-shortcode-block">
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_EXCLUDE_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine exclude="extras"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['exclude' =&gt; 'extras']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_EXCLUDE_MULTI_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine exclude="extras,drinks"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['exclude' =&gt; 'extras,drinks']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_ONLY_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine only="extras"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['only' =&gt; 'extras']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_ONLY_MULTI_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine only="pizza,pasta"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['only' =&gt; 'pizza,pasta']); ?&gt;</code>
						</div>
						<div class="cq-sc-note"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_CAT_SLUG_NOTE'); ?></div>
					</div>

					<!-- Allergen key -->
					<div class="cq-sc-group-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_ALLERGEN_KEY_TITLE'); ?></div>
					<div class="cq-shortcode-block">
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_AK_DEFAULT_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_AK_NO_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine allergen_key="no"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['allergen_key' =&gt; 'no']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_AK_ALL_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine allergen_key="all"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['allergen_key' =&gt; 'all']); ?&gt;</code>
						</div>
					</div>

					<!-- Search box -->
					<div class="cq-sc-group-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_GROUP_SEARCH'); ?></div>
					<div class="cq-shortcode-block">
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_SEARCH_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine_search}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_search(); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_SEARCH_PH_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine_search placeholder="Find a dish..."}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_search(['placeholder' =&gt; 'Find a dish...']); ?&gt;</code>
						</div>
						<div class="cq-sc-note"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_SEARCH_NOTE'); ?></div>
					</div>

					<!-- Combined examples -->
					<div class="cq-sc-group-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_GROUP_EXAMPLES'); ?></div>
					<div class="cq-shortcode-block">
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_EX1_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine layout="grid" tag="new"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_grid(['tag' =&gt; 'new']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_EX2_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine layout="list" tag="vegan"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_list(['tag' =&gt; 'vegan']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_EX3_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine layout="tabs" tag="recommended"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_tabs(['tag' =&gt; 'recommended']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_EX_MAIN_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine layout="tabs" exclude="extras"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine_tabs(['exclude' =&gt; 'extras']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_EX_EXTRAS_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine only="extras" allergen_key="no"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['only' =&gt; 'extras', 'allergen_key' =&gt; 'no']); ?&gt;</code>
						</div>
						<div class="cq-shortcode-row">
							<span class="cq-sc-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SC_EX_AK_ALL_DESC'); ?></span>
							<code class="cq-sc-code">{cuisine exclude="extras" allergen_key="all"}</code>
							<code class="cq-sc-code">&lt;?php gs_cuisine(['exclude' =&gt; 'extras', 'allergen_key' =&gt; 'all']); ?&gt;</code>
						</div>
					</div>

				</div>
				
			</div><!-- #tab-settings -->

		</div><!-- #cq-view-list -->

		<!-- VIEW: CATEGORY DETAIL -->
		<div id="cq-view-detail" class="cq-view" style="display:none">

			<!-- Header -->
			<div class="cq-header">
				<div class="cq-header-title">
					<button class="cq-back-btn" id="cq-btn-back"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 5l-7 7 7 7"></path></svg></button>
					<div>
						<h3>
							<?php echo i18n_r('gs_Cuisine/CUISINE_ADMIN_TITLE'); ?>:
							<span id="cq-detail-title" class="cq-detail-subtitle"></span>
						</h3>
						<p><?php echo i18n_r('gs_Cuisine/CUISINE_CAT_EDIT'); ?></p>
					</div>
				</div>
				<div class="cq-header-actions">
					<button class="cq-btn cq-btn--primary" id="cq-btn-new-item">
						+ <?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_ADD'); ?>
					</button>
				</div>
			</div>
			<hr class="cq-divider">

			<!-- Category fields -->
			<div class="cq-section cq-accordion" id="cq-cat-edit-section">
				<div class="cq-section-header cq-accordion-trigger">
					<span><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M19.39 10.74L11 19.13V22H6c-1.11 0-2-.89-2-2V4a2 2 0 0 1 2-2h1v7l2.5-1.5L12 9V2h6a2 2 0 0 1 2 2v6.3c-.22.12-.43.26-.61.44M13 19.96V22h2.04l6.13-6.12l-2.04-2.05zm9.85-6.49l-1.32-1.32c-.2-.2-.53-.2-.72 0l-.98.98l2.04 2.04l.98-.98c.2-.19.2-.52 0-.72" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_CAT_EDIT'); ?></span>
					<svg class="cq-accordion-chevron" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
				</div>
				<div class="cq-accordion-body">
				<input type="hidden" id="cq-cat-id" value="0">
				<div class="cq-form-grid">
					<div class="cq-field cq-field--half">
						<label><?php echo i18n_r('gs_Cuisine/CUISINE_CAT_NAME'); ?> <span class="cq-required">*</span></label>
						<input type="text" id="cq-cat-name">
					</div>
					<div class="cq-field cq-field--half" style="opacity:50%">
						<label><?php echo i18n_r('gs_Cuisine/CUISINE_CAT_SLUG'); ?> <span class="cq-hint-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SLUG_AUTO'); ?></span></label>
						<input type="text" id="cq-cat-slug">
					</div>
					<div class="cq-field cq-field--check">
						<label><input type="checkbox" id="cq-cat-active"> <?php echo i18n_r('gs_Cuisine/CUISINE_CAT_ACTIVE'); ?></label>
					</div>
				</div>
				<div class="cq-form-section">
					<label class="cq-section-label"><?php echo i18n_r('gs_Cuisine/CUISINE_CAT_IMAGE'); ?></label>
					<div class="cq-image-row">
						<input type="text" id="cq-cat-image" placeholder="/data/uploads/..." readonly>
						<button class="cq-btn cq-btn--sm" id="cq-cat-image-btn"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="16" height="16" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M5 21q-.825 0-1.412-.587T3 19V5q0-.825.588-1.412T5 3h5.6q-.5.8-.75 1.675T9.6 6.5q0 2.725 1.888 4.613T16.05 13q.525 0 1.013-.075t.962-.225L21 15.675V19q0 .825-.587 1.413T19 21zm16.55-7.6l-3.1-3.1q-.525.35-1.125.525T16.05 11q-1.85 0-3.15-1.312T11.6 6.5t1.313-3.187T16.1 2t3.188 1.313T20.6 6.5q0 .675-.2 1.3t-.5 1.15L22.95 12zM16.1 9q1.05 0 1.775-.725T18.6 6.5t-.725-1.775T16.1 4t-1.775.725T13.6 6.5t.725 1.775T16.1 9M6 17h12l-3.075-4.1q-.275-.05-.562-.125T13.8 12.6L11.25 16L9 13z" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_IMAGE_SELECT'); ?></button>
						<button class="cq-btn cq-btn--delete cq-btn--sm" id="cq-cat-image-clear"><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_IMAGE_CLEAR'); ?></button>
					</div>
					<img id="cq-cat-image-preview" src="" alt="" style="display:none;max-height:60px;margin-top:0.5rem;border-radius:4px;">
				</div>
				<div class="cq-form-actions">
					<button class="cq-btn cq-btn--save" id="cq-cat-save">
						<?php echo i18n_r('gs_Cuisine/CUISINE_SAVE'); ?>
					</button>
					<button class="cq-btn cq-btn--cancel" id="cq-btn-back2"><?php echo i18n_r('gs_Cuisine/CUISINE_CANCEL'); ?></button>
				</div>
				</div><!-- /.cq-accordion-body -->
			</div>

			<!-- Items list -->
			<div class="cq-section" id="cq-items-section">
				<div class="cq-section-header">
					<span id="cq-items-section-title"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.4em" height="1.4em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M5 21q-.825 0-1.412-.587T3 19V5q0-.825.588-1.412T5 3h1V2q0-.425.288-.712T7 1t.713.288T8 2v1h8V2q0-.425.288-.712T17 1t.713.288T18 2v1h1q.825 0 1.413.588T21 5v14q0 .825-.587 1.413T19 21zm3.5-10.225V7.5q0-.2-.15-.35T8 7t-.35.15t-.15.35v3.575q0 .675.425 1.213T9 13v3.25q0 .325.213.538T9.75 17t.538-.213t.212-.537V13q.65-.175 1.075-.712T12 11.075V7.5q0-.2-.15-.35T11.5 7t-.35.15t-.15.35v3.275h-.75V7.5q0-.2-.15-.35T9.75 7t-.35.15t-.15.35v3.275zM15 13v3.25q0 .325.213.538t.537.212t.538-.213t.212-.537V7.575q0-.275-.187-.425T15.825 7q-.325 0-.712.175t-.738.525q-.425.425-.65.963T13.5 9.825V12q0 .425.288.713T14.5 13z" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_ITEMS'); ?></span>
					<button class="cq-btn cq-btn--primary cq-btn--sm" id="cq-btn-new-item2">
						+ <?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_ADD'); ?>
					</button>
				</div>
				<p class="cq-hint"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 6a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8-16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"></path></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_DRAG_REORDER'); ?></p>
				<ul id="cq-item-list" class="cq-list"></ul>
				<p id="cq-items-empty" class="cq-empty" style="display:none"><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_NONE'); ?></p>
			</div>

		</div><!-- #cq-view-detail -->

		<!-- MODAL: CATEGORY -->
		<div id="cq-modal-cat" class="cq-modal-overlay" style="display:none">
			<div class="cq-modal">
				<div class="cq-modal-header">
					<h4 id="cq-modal-cat-title"><?php echo i18n_r('gs_Cuisine/CUISINE_CAT_ADD'); ?></h4>
					<button class="cq-modal-close" data-modal="cq-modal-cat">✕</button>
				</div>
				<div class="cq-modal-body">
					<input type="hidden" id="cq-modal-cat-id" value="0">
					<div class="cq-form-grid">
						<div class="cq-field cq-field--half">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_CAT_NAME'); ?> <span class="cq-required">*</span></label>
							<input type="text" id="cq-modal-cat-name" placeholder="e.g. Entrantes">
						</div>
						<div class="cq-field cq-field--half">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_CAT_SLUG'); ?> <span class="cq-hint-label"><?php echo i18n_r('gs_Cuisine/CUISINE_SLUG_AUTO'); ?></span></label>
							<input type="text" id="cq-modal-cat-slug" placeholder="auto">
						</div>
						<div class="cq-field cq-field--check">
							<label><input type="checkbox" id="cq-modal-cat-active" checked> <?php echo i18n_r('gs_Cuisine/CUISINE_CAT_ACTIVE'); ?></label>
						</div>
					</div>
				</div>
				<div class="cq-modal-footer">
					<button class="cq-btn cq-btn--save" id="cq-modal-cat-save"> <?php echo i18n_r('gs_Cuisine/CUISINE_SAVE'); ?></button>
					<button class="cq-btn cq-btn--cancel cq-modal-close" data-modal="cq-modal-cat"><?php echo i18n_r('gs_Cuisine/CUISINE_CANCEL'); ?></button>
				</div>
			</div>
		</div>

		<!-- MODAL: ITEM -->
		<div id="cq-modal-item" class="cq-modal-overlay" style="display:none">
			<div class="cq-modal cq-modal--wide">
				<div class="cq-modal-header">
					<h4 id="cq-modal-item-title"><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_ADD'); ?></h4>
					<button class="cq-modal-close" data-modal="cq-modal-item">✕</button>
				</div>
				<div class="cq-modal-body">
					<input type="hidden" id="cq-item-id" value="0">
					<input type="hidden" id="cq-item-category-id" value="0">

					<div class="cq-form-grid">
						<div class="cq-field cq-field--half">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_NAME'); ?> <span class="cq-required">*</span></label>
							<input type="text" id="cq-item-name">
						</div>
						<div class="cq-field cq-field--half">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_PRICE'); ?></label>
							<input type="text" id="cq-item-price" placeholder="0.00">
						</div>
						<div class="cq-field cq-field--full">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_DESC'); ?></label>
							<textarea id="cq-item-desc" rows="3"></textarea>
						</div>
						<div class="cq-field cq-field--half">
							<label><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_BADGE'); ?></label>
							<select id="cq-item-badge">
								<option value=""><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_BADGE_NONE'); ?></option>
								<?php foreach ($badges_list as $b): ?>
								<option value="<?php echo $b; ?>"><?php echo i18n_r('gs_Cuisine/CUISINE_BADGE_' . strtoupper($b)); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="cq-field cq-field--check cq-field--vcenter">
							<label><input type="checkbox" id="cq-item-active" checked> <?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_ACTIVE'); ?></label>
						</div>
					</div>

					<!-- Image -->
					<div class="cq-form-section">
						<label class="cq-section-label"><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_IMAGE'); ?></label>
						<div class="cq-image-row">
							<input type="text" id="cq-item-image" placeholder="/data/uploads/..." readonly>
							<button class="cq-btn cq-btn--sm" id="cq-item-image-btn"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="16" height="16" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M5 21q-.825 0-1.412-.587T3 19V5q0-.825.588-1.412T5 3h5.6q-.5.8-.75 1.675T9.6 6.5q0 2.725 1.888 4.613T16.05 13q.525 0 1.013-.075t.962-.225L21 15.675V19q0 .825-.587 1.413T19 21zm16.55-7.6l-3.1-3.1q-.525.35-1.125.525T16.05 11q-1.85 0-3.15-1.312T11.6 6.5t1.313-3.187T16.1 2t3.188 1.313T20.6 6.5q0 .675-.2 1.3t-.5 1.15L22.95 12zM16.1 9q1.05 0 1.775-.725T18.6 6.5t-.725-1.775T16.1 4t-1.775.725T13.6 6.5t.725 1.775T16.1 9M6 17h12l-3.075-4.1q-.275-.05-.562-.125T13.8 12.6L11.25 16L9 13z" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_IMAGE_SELECT'); ?></button>
							<button class="cq-btn cq-btn--delete cq-btn--sm" id="cq-item-image-clear"><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_IMAGE_CLEAR'); ?></button>
						</div>
						<img id="cq-item-image-preview" src="" alt="" style="display:none;max-height:80px;margin-top:0.5rem;border-radius:4px;">
					</div>

					<!-- Price variants -->
					<div class="cq-form-section">
						<label class="cq-section-label"><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_PRICE_VARIANTS'); ?></label>
						<div id="cq-variants-list"></div>
						<button class="cq-btn cq-btn--sm" id="cq-variant-add" style="margin-top:0.4rem">+ <?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_VARIANT_ADD'); ?></button>
					</div>

					<!-- Allergens -->
					<div class="cq-form-section">
						<label class="cq-section-label"><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_ALLERGENS'); ?></label>
						<div class="cq-allergen-checks">
							<?php foreach ($allergens_list as $al): ?>
							<label class="cq-allergen-check">
								<input type="checkbox" class="cq-allergen-cb" value="<?php echo $al; ?>">
								<?php echo cuisine_allergen_icon($al); ?>
								<?php echo i18n_r('gs_Cuisine/CUISINE_ALLERGEN_' . strtoupper($al)); ?>
							</label>
							<?php endforeach; ?>
						</div>
					</div>

				</div><!-- .cq-modal-body -->
				<div class="cq-modal-footer">
					<button class="cq-btn cq-btn--save" id="cq-item-save"><?php echo i18n_r('gs_Cuisine/CUISINE_SAVE'); ?></button>
					<button class="cq-btn cq-btn--cancel cq-modal-close" data-modal="cq-modal-item"><?php echo i18n_r('gs_Cuisine/CUISINE_CANCEL'); ?></button>
				</div>
			</div>
		</div>

		<!-- MODAL: IMAGES -->
		<div id="cq-modal-images" class="cq-modal-overlay" style="display:none">
			<div class="cq-modal cq-modal--wide">
				<div class="cq-modal-header">
					<h4><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_IMAGE_SELECT'); ?></h4>
					<button class="cq-modal-close" data-modal="cq-modal-images">✕</button>
				</div>
				<div class="cq-modal-body">
					<div id="cq-image-breadcrumb" class="cq-image-breadcrumb"></div>
					<div id="cq-upload-bar" class="cq-upload-bar">
						<label class="cq-upload-label">
							<span><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="22" height="22" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M24 19h-3v4h-2v-4h-3l4-4zM21.008 3c.547 0 .992.445.992.993l.001 9.349A6 6 0 0 0 20 13V5H4l.001 14l9.292-9.293a1 1 0 0 1 1.32-.084l.093.085l3.546 3.55a6 6 0 0 0-3.91 7.743L2.992 21A.993.993 0 0 1 2 20.007V3.993A1 1 0 0 1 2.992 3zM8 7a2 2 0 1 1 0 4a2 2 0 0 1 0-4" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_UPLOAD_IMAGE'); ?></span>
							<input type="file" id="cq-upload-input" accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml" style="display:none">
						</label>
						<span id="cq-upload-status" class="cq-upload-status"></span>
					</div>
					<div id="cq-image-grid" class="cq-image-grid">
						<p class="cq-empty"><?php echo i18n_r('gs_Cuisine/CUISINE_IMAGES_LOADING'); ?></p>
					</div>
				</div>
				<div class="cq-modal-footer">
					<button class="cq-btn cq-btn--cancel cq-modal-close" data-modal="cq-modal-images"><?php echo i18n_r('gs_Cuisine/CUISINE_CANCEL'); ?></button>
				</div>
			</div>
		</div>

		<!-- Notification bar -->
		<div id="cq-notify" style="display:none"></div>
		
		<footer>
			<span class="donate">Support my plugin development: <a href="https://ko-fi.com/ericmontgomery" target="_blank" class="donate"><svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 36 36"><path d="M0 0h36v36H0z" fill="none"/><ellipse cx="18" cy="30.54" fill="#3b88c3" rx="18" ry="5.36"/><path fill="#88c9f9" d="M33.812 28.538c0 1.616-2.5 2.587-14.482 2.587c-10.925 0-13.612-.971-13.612-2.587s5.683-2.926 13.612-2.926s14.482 1.31 14.482 2.926"/><path fill="#f4900c" d="M7 28.25c0-1 1-5 11-5c12 0 15 4 15 5s0 2-14 2c-12 0-12-1-12-2"/><circle cx="7" cy="6.25" r="5" fill="#ffcc4d"/><circle cx="7" cy="6.25" r="4" fill="#ffac33"/><path fill="#c1694f" d="M26.949 14.467a21 21 0 0 0-.524-3.459a22 22 0 0 0-1.001-3.158c-.377-.929-.674-1.46-.674-1.46l-2.583.333s.298.622.621 1.841c.131.495.265 1.09.386 1.784a26 26 0 0 1 .343 2.948q.036.555.053 1.158c.004.146.011.287.013.437c.007.469-.026.946-.084 1.422q-.081.644-.223 1.279a19 19 0 0 1-.479 1.77c-.149.46-.308.901-.468 1.316a35 35 0 0 1-.707 1.687c-.358.798-.622 1.33-.622 1.441c0 .351.25 1.007 2 1.444c2.736.684 3-.444 3-.444s.174-.528.376-1.567c.1-.513.206-1.147.303-1.915q.088-.689.158-1.513a44 44 0 0 0 .157-3.478c.002-.176.006-.346.006-.527c0-.459-.021-.903-.051-1.339"/><path fill="#d99e82" d="M24.324 21.362c-1.003-.175-1.643-.467-1.994-.686a35 35 0 0 1-.707 1.687c.655.356 1.487.64 2.389.796a9 9 0 0 0 1.523.136c.296 0 .574-.023.841-.057c.1-.513.206-1.147.303-1.915c-.318.113-1.107.257-2.355.039m.758-3.342c-.782-.077-1.383-.249-1.805-.43a19 19 0 0 1-.479 1.77a8.4 8.4 0 0 0 2.106.476q.462.045.908.045c.359 0 .7-.028 1.026-.071q.074-.857.118-1.863c-.45.098-1.08.152-1.874.073m.221-1.524c.588 0 1.165-.059 1.692-.163c.001-.176.005-.346.005-.527c0-.458-.021-.902-.051-1.339c-.378.099-.919.194-1.682.205c-.775-.003-1.32-.111-1.698-.219c.004.146.011.287.013.437c.007.469-.026.946-.084 1.422a9 9 0 0 0 1.76.184zm-.178-3.273a8.7 8.7 0 0 0 1.648-.418a22 22 0 0 0-.347-1.797a6.4 6.4 0 0 1-1.56.409a6.5 6.5 0 0 1-1.522.055q.109.838.173 1.823c.109.004.207.021.319.021c.42 0 .857-.031 1.289-.093m.909-3.658a22 22 0 0 0-.61-1.715a6.7 6.7 0 0 1-1.242.471a6.6 6.6 0 0 1-1.395.243c.131.495.265 1.09.386 1.784a9 9 0 0 0 1.497-.269a9 9 0 0 0 1.364-.514"/><path fill="#3e721d" d="M34.549 2.943c-.032-.042-3.202-4.283-7.313-2.423c-1.847.835-3.038 2.2-3.469 3.963c-.804-1.125-2.026-1.839-3.644-2.127c-4.421-.788-7.092 4.123-7.118 4.172a.174.174 0 0 0 .256.224c.02-.015 2.037-1.427 5.396-.828a97 97 0 0 1 5.864 1.217a.18.18 0 0 0 .172-.051c.022-.024 2.303-2.475 4.4-3.423c3.104-1.404 5.221-.472 5.24-.462a.176.176 0 0 0 .216-.262"/><path fill="#5c913b" d="M31.129 5.401c-3.134-1.655-5.57-.831-7.083.174c-1.813-.351-5.201-.357-8.072 3.324c-3.525 4.518-.433 10.152-.402 10.209c.031.056.09.089.153.089l.021-.001a.18.18 0 0 0 .147-.128c.011-.039 1.097-3.967 3.843-7.27c1.501-1.805 3.293-3.474 4.554-4.573c1.27.211 3.136.678 4.969 1.702c3.573 1.998 5.212 5.379 5.228 5.413c.032.066.101.112.177.099a.17.17 0 0 0 .151-.134c.014-.063 1.392-6.222-3.686-8.904"/></svg> RisingIsland</a></span>
		</footer>

	</div><!-- #cuisine-admin -->

	<script>
	var CUISINE = {
		ajaxUrl		: '<?php echo $ajax_url; ?>',
		filebrowserUrl : '<?php echo $filebrowser; ?>',
		i18n : {
			catDeleteConfirm  : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_CAT_DELETE_CONFIRM")); ?>',
			itemDeleteConfirm : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_DELETE_CONFIRM")); ?>',
			saved			 : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_SAVED")); ?>',
			deleted		   : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_DELETED")); ?>',
			error			 : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ERROR")); ?>',
			required		  : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_REQUIRED")); ?>',
			catAdd			: '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_CAT_ADD")); ?>',
			catEdit		   : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_CAT_EDIT")); ?>',
			itemAdd		   : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_ADD")); ?>',
			itemEdit		  : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_EDIT")); ?>',
			variantLabel	  : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_VARIANT_LABEL")); ?>',
			variantPrice	  : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_VARIANT_PRICE")); ?>',
			itemsCount		: '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEMS")); ?>',
			editItem		  : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_EDIT")); ?>',
			deleteItem		: '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_DELETE")); ?>',
			imagesLoading	 : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_IMAGES_LOADING")); ?>',
			imagesNone		: '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_IMAGES_NONE")); ?>',
		},
		items : <?php echo json_encode($items_by_cat); ?>
	};
	</script>
	<?php
}