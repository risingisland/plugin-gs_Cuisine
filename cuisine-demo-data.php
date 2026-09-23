<?php
/**
 * gs_Cuisine - Demo data loader
 * =============================================================================
 * Fills the Cuisine menu with a ready-made demo menu (6 categories, ~30 dishes)
 * so you can show the plugin without typing a menu in by hand.
 *
 * The demo menu covers everything the front end can display: all four layouts,
 * badges, allergens, price variants (glass/bottle, single/double...), an
 * "extras" category for only/exclude filters, and "chicken" in several
 * categories so the search box has something to find.
 * It does NOT add images (add those in the admin if you want them) and does
 * NOT touch your Settings (currency, layout, language...).
 *
 * The plugin must have been active at least once, because that is what creates
 * the database (data/other/gs_cuisine.db).
 *
 * USAGE (command line - recommended)
 *   Put this file in the GetSimple root (next to index.php), then:
 *
 *     php cuisine-demo-data.php                  English demo menu
 *     php cuisine-demo-data.php --lang=es        Spanish / Canarian demo menu
 *     php cuisine-demo-data.php --replace        wipe existing menu, load demo
 *     php cuisine-demo-data.php --clear          wipe existing menu, load nothing
 *     php cuisine-demo-data.php --db=/path/to/gs_cuisine.db   custom DB location
 *
 *   It refuses to run if the menu already has categories or items, unless you
 *   pass --replace or --clear. Before wiping anything it saves a timestamped
 *   copy next to the database (gs_cuisine.db.bak-YYYYMMDD-HHMMSS).
 *
 * USAGE (browser - only if you set $WEB_TOKEN below)
 *     https://your-site/cuisine-demo-data.php?key=TOKEN
 *     https://your-site/cuisine-demo-data.php?key=TOKEN&lang=es&replace=1
 *     https://your-site/cuisine-demo-data.php?key=TOKEN&clear=1
 *
 * DELETE THIS FILE from the server when you are done with it.
 */

// -- Configuration ------------------------------------------------------------

// Browser access is disabled while this is empty (CLI still works). To allow it,
// set a long random string here, and remove it again afterwards.
$WEB_TOKEN = '';

// Must match the plugin's own lists (CUISINE_ALLERGENS / CUISINE_BADGES);
// the demo data is checked against them before anything is written.
$ALLOWED_ALLERGENS = ['gluten','crustaceans','eggs','fish','peanuts','soya','milk','nuts','celery','mustard','sesame','sulphites','lupin','molluscs'];
$ALLOWED_BADGES    = ['new','vegan','vegetarian','spicy','glutenfree','recommended','seasonal'];

// -- Helpers ------------------------------------------------------------------

function demo_end($msg, $code = 0) {
	echo $msg . "\n";
	exit($code);
}

function demo_usage() {
	return "Usage: php cuisine-demo-data.php [--lang=en|es] [--replace] [--clear] [--db=/path/to/gs_cuisine.db]";
}

function demo_find_db($explicit) {
	if ($explicit !== '') {
		return is_file($explicit) ? $explicit : null;
	}
	// Script in the GS root, in plugins/, or in plugins/gs_Cuisine/
	foreach ([__DIR__, __DIR__ . '/..', __DIR__ . '/../..'] as $dir) {
		$p = $dir . '/data/other/gs_cuisine.db';
		if (is_file($p)) return realpath($p);
	}
	return null;
}

// Item format: [name, description, price, badge, [allergens], [[variant label, variant price], ...]]
// When variants are given the plain price is set to the first variant (the plugin
// shows the variants and ignores the plain price in that case).
function demo_data($lang) {
	if ($lang === 'es') {
		return [
			['Entrantes', 'entrantes', [
				['Papas arrugadas con mojo', 'Papas canarias con sal marina, mojo rojo y mojo verde', '6.00', 'vegan', [], []],
				['Queso asado con mojo', 'Queso de cabra a la plancha con mojo y miel de palma', '8.50', 'recommended', ['milk'], []],
				['Croquetas caseras de pollo', 'Croquetas cremosas de pollo asado con bechamel', '5.00', '', ['gluten','milk','eggs'], [['Media ración','5.00'],['Ración','8.00']]],
				['Gambas al ajillo', 'Gambas salteadas con ajo, guindilla y aceite de oliva', '11.50', '', ['crustaceans','sulphites'], []],
				['Pulpo a la brasa', 'Pulpo con papas arrugadas y pimentón ahumado', '14.00', 'new', ['molluscs'], []],
			]],
			['Ensaladas', 'ensaladas', [
				['Ensalada César con pollo', 'Lechuga, parmesano, picatostes, salsa césar y pollo a la plancha', '11.50', 'recommended', ['gluten','eggs','milk','fish','mustard'], []],
				['Ensalada de tomate y cebolla', 'Tomate de la tierra, cebolla, aceitunas y aceite de oliva virgen extra', '8.00', 'vegan', [], []],
				['Ensalada de queso de cabra', 'Queso de cabra templado, nueces, rúcula y miel de palma', '10.50', 'vegetarian', ['milk','nuts'], []],
				['Ensalada de aguacate y mango', 'Aguacate, mango, brotes tiernos y vinagreta de lima', '10.00', 'seasonal', [], []],
			]],
			['Platos principales', 'principales', [
				['Ropa vieja canaria', 'Guiso de garbanzos con carne desmechada, papas y pimientos', '13.50', '', ['celery'], []],
				['Pollo al ajillo', 'Pollo troceado con ajo, vino blanco y perejil, con papas', '13.00', 'recommended', ['sulphites'], []],
				['Cherne a la plancha', 'Cherne fresco con papas arrugadas y mojo verde', '19.50', 'glutenfree', ['fish'], []],
				['Solomillo de cerdo al mojo picón', 'Solomillo con mojo picón y papas fritas', '15.50', 'spicy', ['sulphites'], []],
				['Paella de marisco', 'Arroz con calamar, gambas y mejillones (precio por persona, mínimo 2)', '18.00', '', ['crustaceans','molluscs','fish','celery','sulphites'], []],
				['Risotto de setas silvestres', 'Arroz arborio, setas, parmesano y aceite de trufa', '14.50', 'vegetarian', ['milk','celery','sulphites'], []],
				['Hamburguesa de ternera', 'Ternera casera, queso cheddar, pepinillos, pan brioche y papas fritas', '12.50', '', ['gluten','milk','eggs','sesame','mustard'], [['Sencilla','12.50'],['Doble','15.50']]],
			]],
			['Postres', 'postres', [
				['Bienmesabe', 'Crema de almendra con bizcocho y helado de canela', '5.50', 'recommended', ['nuts','eggs','gluten','milk'], []],
				['Tarta de queso', 'Tarta de queso horneada con compota de frutos rojos', '6.00', '', ['gluten','eggs','milk'], []],
				['Frangollo', 'Postre tradicional de millo con leche, almendra y limón', '5.00', 'vegetarian', ['milk','nuts'], []],
				['Helado de gofio', 'Helado artesano de gofio con miel de palma', '5.00', 'new', ['milk','eggs','gluten'], []],
				['Sorbete de limón', 'Sorbete artesano de limón', '4.50', 'vegan', [], []],
			]],
			['Bebidas', 'bebidas', [
				['Vino tinto de la casa', '', '3.50', '', ['sulphites'], [['Copa','3.50'],['Botella','16.00']]],
				['Vino blanco de la casa', '', '3.50', '', ['sulphites'], [['Copa','3.50'],['Botella','16.00']]],
				['Cerveza de barril', 'Cerveza rubia de barril', '2.20', '', ['gluten'], [['Caña','2.20'],['Jarra','4.00']]],
				['Zumo de naranja natural', 'Recién exprimido', '3.50', 'vegan', [], []],
				['Barraquito', 'Café con leche condensada, licor, canela y limón', '3.50', 'recommended', ['milk'], []],
				['Café', '', '1.60', '', ['milk'], [['Solo','1.60'],['Cortado','1.80'],['Con leche','2.00']]],
				['Agua mineral', '', '1.80', '', [], [['Pequeña','1.80'],['Grande','3.00']]],
			]],
			['Extras', 'extras', [
				['Pollo a la plancha extra', 'Añade pollo a la plancha a cualquier ensalada o plato', '3.50', '', [], []],
				['Papas fritas', 'Papas fritas caseras', '3.50', 'vegan', [], []],
				['Pan con alioli', 'Pan tostado con alioli casero', '3.00', 'vegetarian', ['gluten','eggs'], []],
				['Ensalada mixta', 'Lechuga, tomate, cebolla y zanahoria', '3.00', 'vegan', [], []],
			]],
		];
	}

	return [
		['Starters', 'starters', [
			['Tomato & Basil Soup', 'Slow-roasted tomatoes, fresh basil and olive oil', '6.50', 'vegan', ['celery'], []],
			['Crispy Chicken Wings', 'Sticky BBQ glaze with a smoky chilli dip', '8.50', 'spicy', ['mustard','sulphites'], []],
			['Garlic Prawns', 'King prawns sizzled in garlic, chilli and olive oil', '11.00', 'recommended', ['crustaceans'], []],
			['Burrata & Roasted Peppers', 'Creamy burrata, roasted peppers and toasted sourdough', '9.50', 'vegetarian', ['milk','gluten'], []],
			['Calamari', 'Lightly floured squid rings with lemon aioli', '6.50', '', ['molluscs','gluten','eggs'], [['Half','6.50'],['Full','10.00']]],
		]],
		['Salads', 'salads', [
			['Chicken Caesar Salad', 'Cos lettuce, parmesan, croutons, anchovy dressing and grilled chicken', '12.00', 'recommended', ['gluten','eggs','milk','fish'], []],
			['Greek Salad', 'Tomato, cucumber, olives, red onion and feta', '9.50', 'vegetarian', ['milk'], []],
			['Quinoa & Roasted Veg Bowl', 'Quinoa, roasted seasonal vegetables and tahini dressing', '10.50', 'vegan', ['sesame'], []],
			['Warm Goat Cheese Salad', 'Honey-glazed goat cheese, walnuts, rocket and beetroot', '11.00', 'seasonal', ['milk','nuts'], []],
		]],
		['Mains', 'mains', [
			['Grilled Chicken Breast', 'Free-range chicken, lemon-thyme butter and seasonal vegetables', '15.50', 'glutenfree', ['milk'], []],
			['Beef Burger', 'Home-made beef patty, cheddar, pickles, brioche bun and fries', '13.50', '', ['gluten','milk','eggs','sesame','mustard'], [['Single','13.50'],['Double','16.50']]],
			['Grilled Salmon', 'Salmon fillet with lemon butter and crushed potatoes', '18.00', '', ['fish','milk'], []],
			['Spicy Chicken Curry', 'Chicken thigh in a rich tomato and coconut curry with basmati rice', '14.00', 'spicy', ['celery','mustard'], []],
			['Wild Mushroom Risotto', 'Arborio rice, porcini, parmesan and truffle oil', '14.50', 'vegetarian', ['milk','celery','sulphites'], []],
			['Margherita Pizza', 'Tomato, mozzarella and fresh basil', '11.00', 'vegetarian', ['gluten','milk'], [['Regular','11.00'],['Large','14.50']]],
			['Catch of the Day', 'Freshly landed fish, ask your server for today\'s choice', '21.00', 'seasonal', ['fish'], []],
		]],
		['Desserts', 'desserts', [
			['Chocolate Brownie', 'Warm brownie with vanilla ice cream and chocolate sauce', '6.50', 'recommended', ['gluten','eggs','milk','nuts'], []],
			['Baked Cheesecake', 'Vanilla cheesecake with berry compote', '6.00', '', ['gluten','eggs','milk'], []],
			['Sorbet Trio', 'Lemon, raspberry and mango', '5.50', 'vegan', [], []],
			['Sticky Toffee Pudding', 'Warm date sponge with toffee sauce and cream', '6.50', 'new', ['gluten','eggs','milk'], []],
		]],
		['Drinks', 'drinks', [
			['House Red Wine', '', '4.50', '', ['sulphites'], [['Glass','4.50'],['Bottle','18.00']]],
			['House White Wine', '', '4.50', '', ['sulphites'], [['Glass','4.50'],['Bottle','18.00']]],
			['Draught Beer', 'Crisp lager on tap', '2.50', '', ['gluten'], [['Half pint','2.50'],['Pint','4.50']]],
			['Fresh Orange Juice', 'Squeezed to order', '3.50', 'vegan', [], []],
			['Coffee', '', '1.80', '', ['milk'], [['Espresso','1.80'],['Cortado','2.00'],['Latte','2.80']]],
			['Sparkling Water', '', '2.00', '', [], [['Small','2.00'],['Large','3.50']]],
		]],
		['Extras', 'extras', [
			['Extra Grilled Chicken', 'Add grilled chicken to any salad or main', '3.50', '', [], []],
			['Fries', 'Skin-on fries with sea salt', '3.50', 'vegan', [], []],
			['Garlic Bread', 'Toasted ciabatta with garlic butter', '3.00', 'vegetarian', ['gluten','milk'], []],
			['Side Salad', 'Mixed leaves, tomato and cucumber', '3.00', 'vegan', [], []],
		]],
	];
}

// -- Read options -------------------------------------------------------------

$is_cli  = (PHP_SAPI === 'cli');
$lang    = 'en';
$replace = false;
$clear   = false;
$db_arg  = '';

if ($is_cli) {
	$argv_list = isset($_SERVER['argv']) ? array_slice($_SERVER['argv'], 1) : [];
	foreach ($argv_list as $a) {
		if (preg_match('/^--lang=(\w+)$/', $a, $m))  { $lang = $m[1]; }
		elseif ($a === '--replace')                  { $replace = true; }
		elseif ($a === '--clear')                    { $clear = true; }
		elseif (preg_match('/^--db=(.+)$/', $a, $m)) { $db_arg = $m[1]; }
		elseif ($a === '--help' || $a === '-h')      { demo_end(demo_usage()); }
		else { demo_end('Unknown option: ' . $a . "\n" . demo_usage(), 1); }
	}
} else {
	header('Content-Type: text/plain; charset=utf-8');
	header('Cache-Control: no-store');
	if ($WEB_TOKEN === '') {
		http_response_code(403);
		demo_end('Browser access is disabled. Run this from the command line, or set $WEB_TOKEN in the file.', 1);
	}
	$key = (isset($_GET['key']) && is_string($_GET['key'])) ? $_GET['key'] : '';
	if (!hash_equals($WEB_TOKEN, $key)) {
		http_response_code(403);
		demo_end('Forbidden.', 1);
	}
	$lang    = (isset($_GET['lang']) && is_string($_GET['lang'])) ? $_GET['lang'] : 'en';
	$replace = !empty($_GET['replace']);
	$clear   = !empty($_GET['clear']);
}

$lang = strtolower(substr($lang, 0, 2));   // accepts en, es, en_US, es_ES
if (!in_array($lang, ['en', 'es'], true)) {
	demo_end('Unsupported language. Use en or es.', 1);
}

// -- Check the demo data against the plugin's allergen / badge lists ----------

$data = demo_data($lang);
foreach ($data as $cat) {
	foreach ($cat[2] as $it) {
		if ($it[3] !== '' && !in_array($it[3], $ALLOWED_BADGES, true)) {
			demo_end('Demo data error: unknown badge "' . $it[3] . '" on ' . $it[0], 1);
		}
		foreach ($it[4] as $al) {
			if (!in_array($al, $ALLOWED_ALLERGENS, true)) {
				demo_end('Demo data error: unknown allergen "' . $al . '" on ' . $it[0], 1);
			}
		}
	}
}

// -- Open the plugin database -------------------------------------------------

$db_path = demo_find_db($db_arg);
if ($db_path === null) {
	demo_end("Could not find data/other/gs_cuisine.db.\nActivate the gs_Cuisine plugin and load any page once (that creates the database), or pass --db=/path/to/gs_cuisine.db.", 1);
}
if (!class_exists('SQLite3')) {
	demo_end('The PHP SQLite3 extension is not available.', 1);
}

try {
	$db = new SQLite3($db_path, SQLITE3_OPEN_READWRITE);   // never creates a new file
	$db->enableExceptions(true);
	$db->busyTimeout(5000);
	$db->exec('PRAGMA foreign_keys=ON;');

	$have = (int)$db->querySingle("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name IN ('cuisine_categories','cuisine_items')");
	if ($have !== 2) {
		demo_end('This database has no Cuisine tables. Load a page with the gs_Cuisine plugin active first.', 1);
	}

	$cat_count  = (int)$db->querySingle('SELECT COUNT(*) FROM cuisine_categories');
	$item_count = (int)$db->querySingle('SELECT COUNT(*) FROM cuisine_items');
	$has_data   = ($cat_count + $item_count) > 0;

	if ($has_data && !$replace && !$clear) {
		demo_end("The menu already has $cat_count categories and $item_count items, so nothing was changed.\nUse --replace (wipe and load the demo menu) or --clear (wipe only). A backup is saved first.", 2);
	}

	$backup = '';
	if ($has_data) {
		// Fold the WAL into the main file so the copy is complete
		$db->exec('PRAGMA wal_checkpoint(TRUNCATE);');
		$backup_base = $db_path . '.bak-' . date('Ymd-His');
		$backup = $backup_base;
		for ($n = 2; file_exists($backup); $n++) {   // never overwrite an earlier backup
			$backup = $backup_base . '-' . $n;
		}
		if (!copy($db_path, $backup)) {
			demo_end('Could not write a backup copy, so nothing was changed.', 1);
		}
	}

	$db->exec('BEGIN IMMEDIATE');
	try {
		if ($has_data) {
			$db->exec('DELETE FROM cuisine_items');
			$db->exec('DELETE FROM cuisine_categories');
			// Restart ids at 1 (sqlite_sequence only exists once AUTOINCREMENT has been used)
			if ((int)$db->querySingle("SELECT COUNT(*) FROM sqlite_master WHERE name='sqlite_sequence'") > 0) {
				$db->exec("DELETE FROM sqlite_sequence WHERE name IN ('cuisine_categories','cuisine_items')");
			}
		}

		$new_cats = 0;
		$new_items = 0;
		if (!$clear) {
			$st_cat  = $db->prepare('INSERT INTO cuisine_categories (name, slug, sort_order, active) VALUES (:n, :s, :so, 1)');
			$st_item = $db->prepare('INSERT INTO cuisine_items (category_id, name, description, price, price_variants, badge, allergens, sort_order, active) VALUES (:cid, :n, :d, :p, :pv, :b, :al, :so, 1)');

			foreach ($data as $ci => $cat) {
				$st_cat->bindValue(':n',  $cat[0], SQLITE3_TEXT);
				$st_cat->bindValue(':s',  $cat[1], SQLITE3_TEXT);
				$st_cat->bindValue(':so', $ci + 1, SQLITE3_INTEGER);
				$st_cat->execute();
				$st_cat->reset();
				$cat_id = $db->lastInsertRowID();
				$new_cats++;

				foreach ($cat[2] as $ii => $it) {
					$variants = [];
					foreach ($it[5] as $v) { $variants[] = ['label' => $v[0], 'price' => $v[1]]; }
					$st_item->bindValue(':cid', $cat_id, SQLITE3_INTEGER);
					$st_item->bindValue(':n',   $it[0],  SQLITE3_TEXT);
					$st_item->bindValue(':d',   $it[1],  SQLITE3_TEXT);
					$st_item->bindValue(':p',   $it[2],  SQLITE3_TEXT);
					$st_item->bindValue(':pv',  json_encode($variants), SQLITE3_TEXT);
					$st_item->bindValue(':b',   $it[3],  SQLITE3_TEXT);
					$st_item->bindValue(':al',  json_encode(array_values($it[4])), SQLITE3_TEXT);
					$st_item->bindValue(':so',  $ii + 1, SQLITE3_INTEGER);
					$st_item->execute();
					$st_item->reset();
					$new_items++;
				}
			}
		}
		$db->exec('COMMIT');
	} catch (Exception $e) {
		$db->exec('ROLLBACK');
		throw $e;
	}
} catch (Exception $e) {
	demo_end('Database error, nothing was changed: ' . $e->getMessage(), 1);
}

// -- Report -------------------------------------------------------------------

$lines = [];
if ($backup !== '') { $lines[] = 'Backup saved: ' . $backup; }
if ($clear) {
	$lines[] = 'Menu cleared (' . $cat_count . ' categories, ' . $item_count . ' items removed).';
} else {
	$lines[] = 'Demo menu loaded (' . ($lang === 'es' ? 'Spanish' : 'English') . '): ' . $new_cats . ' categories, ' . $new_items . ' items.';
	$lines[] = '';
	$lines[] = 'Try on a page:';
	$lines[] = '  {cuisine}                                 default layout';
	$lines[] = '  {cuisine layout="tabs"}                   tabs';
	$lines[] = '  {cuisine_search}{cuisine layout="grid"}   search box + grid (search "' . ($lang === 'es' ? 'pollo' : 'chicken') . '")';
	$lines[] = '  {cuisine layout="tabs" exclude="extras"}  main menu without Extras';
	$lines[] = '  {cuisine only="extras" allergen_key="no"} Extras only';
	$lines[] = '  {cuisine tag="vegan"}                     vegan dishes only';
	$lines[] = '';
	$lines[] = 'Remember to delete cuisine-demo-data.php from the server when you are finished.';
}
demo_end(implode("\n", $lines));
