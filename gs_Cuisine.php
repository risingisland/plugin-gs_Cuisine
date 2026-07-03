<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/*
Plugin Name: GS Cuisine
Description: Restaurant menu manager with categories, items, allergens and price variants. (SQLite3 required)
Version: 1.0.0
Author: risingisland
Author URI: https://ko-fi.com/ericmontgomery
*/

// ─── Language ─────────────────────────────────────────────────────────────────

i18n_merge('gs_Cuisine') || i18n_merge('gs_Cuisine', 'en_US');

// ─── Constants ────────────────────────────────────────────────────────────────

define('CUISINE_VERSION',    '1.0.0');
define('CUISINE_SLUG',       basename(__FILE__, '.php'));
define('CUISINE_DIR',        GSPLUGINPATH . CUISINE_SLUG . '/');
define('CUISINE_URL',        $SITEURL . 'plugins/' . CUISINE_SLUG . '/');
define('CUISINE_DB_PATH',    GSDATAOTHERPATH . 'gs_cuisine.db');

// ─── Allergen / badge definitions ────────────────────────────────────────────

define('CUISINE_ALLERGENS', 'gluten,crustaceans,eggs,fish,peanuts,soya,milk,nuts,celery,mustard,sesame,sulphites,lupin,molluscs');
define('CUISINE_BADGES',    'new,vegan,vegetarian,spicy,glutenfree,recommended,seasonal');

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
    i18n_r('gs_Cuisine/CUISINE_PLUGIN_NAME') . ' <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="22" height="22" viewBox="0 0 20 20"><path d="M0 0h20v20H0z" fill="none" /><path fill="#603" d="M4.505 2h-.013a.5.5 0 0 0-.176.036a.5.5 0 0 0-.31.388C3.99 2.518 3.5 5.595 3.5 7c0 .95.442 1.797 1.13 2.345c.25.201.37.419.37.601v.5q0 .027-.003.054c-.027.26-.151 1.429-.268 2.631C4.614 14.316 4.5 15.581 4.5 16a2 2 0 1 0 4 0c0-.42-.114-1.684-.229-2.869a302 302 0 0 0-.268-2.63L8 10.446v-.5c0-.183.12-.4.37-.601A3 3 0 0 0 9.5 7c0-1.408-.493-4.499-.506-4.577a.5.5 0 0 0-.355-.403A.5.5 0 0 0 8.51 2h-.02h.001a.505.505 0 0 0-.501.505v4a.495.495 0 0 1-.99.021V2.5a.5.5 0 0 0-1 0v4l.001.032a.495.495 0 0 1-.99-.027V2.506A.506.506 0 0 0 4.506 2M11 6.5A4.5 4.5 0 0 1 15.5 2a.5.5 0 0 1 .5.5v6.978l.02.224a626 626 0 0 1 .228 2.696c.124 1.507.252 3.161.252 3.602a2 2 0 1 1-4 0c0-.44.128-2.095.252-3.602c.062-.761.125-1.497.172-2.042l.03-.356H12.5A1.5 1.5 0 0 1 11 8.5zM8.495 2h-.004z" /></svg>',
    '?id=' . CUISINE_SLUG
));

// ─── Init DB ──────────────────────────────────────────────────────────────────

cuisine_db_init();

// ─── Early AJAX intercept ─────────────────────────────────────────────────────

if (
    !empty($_REQUEST['cuisine_action']) &&
    isset($_GET['id']) && $_GET['id'] === CUISINE_SLUG
) {
    cuisine_handle_ajax($_REQUEST['cuisine_action']);
    exit;
}

// ─── Frontend hooks ───────────────────────────────────────────────────────────

add_filter('content', 'cuisine_shortcode_handler');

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
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            name       TEXT    NOT NULL,
            slug       TEXT    NOT NULL UNIQUE,
            image      TEXT    NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            active     INTEGER NOT NULL DEFAULT 1
        );
        CREATE TABLE IF NOT EXISTS cuisine_items (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id    INTEGER NOT NULL REFERENCES cuisine_categories(id) ON DELETE CASCADE,
            name           TEXT    NOT NULL,
            description    TEXT    NOT NULL DEFAULT '',
            price          TEXT    NOT NULL DEFAULT '',
            price_variants TEXT    NOT NULL DEFAULT '[]',
            image          TEXT    NOT NULL DEFAULT '',
            badge          TEXT    NOT NULL DEFAULT '',
            allergens      TEXT    NOT NULL DEFAULT '[]',
            sort_order     INTEGER NOT NULL DEFAULT 0,
            active         INTEGER NOT NULL DEFAULT 1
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
        'currency'       => '€',
        'currency_pos'   => 'after',
        'decimals'       => '2',
        'dec_sep'        => ',',
        'thou_sep'       => '.',
        'show_desc'      => '1',
        'show_images'    => '1',
        'show_allergens' => '1',
        'default_layout' => 'list',
        'front_lang'     => 'en_US',
    ];
}

function cuisine_get_settings(): array {
    $db       = cuisine_db();
    $res      = $db->query('SELECT key, value FROM cuisine_settings');
    $settings = cuisine_default_settings();
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $settings[$row['key']] = $row['value'];
    }
    return $settings;
}

function cuisine_save_settings(array $data): bool {
    $db       = cuisine_db();
    $defaults = cuisine_default_settings();
    foreach ($defaults as $k => $default) {
        $v    = $data[$k] ?? $default;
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
        'gluten'      => '🌾',
        'crustaceans' => '🦐',
        'eggs'        => '🥚',
        'fish'        => '🐟',
        'peanuts'     => '🥜',
        'soya'        => '🫘',
        'milk'        => '🥛',
        'nuts'        => '🌰',
        'celery'      => '🌿',
        'mustard'     => '🟡',
        'sesame'      => '⚪',
        'sulphites'   => '🍷',
        'lupin'       => '🌸',
        'molluscs'    => '🐚',
    ];
    return $icons[$key] ?? '⚠️';
}

function cuisine_allergen_list(): array { return explode(',', CUISINE_ALLERGENS); }
function cuisine_badge_list(): array    { return explode(',', CUISINE_BADGES); }

// ─── Frontend i18n ────────────────────────────────────────────────────────────
// Loads translations for the chosen frontend language, independently of the
// admin session language. Returns an array of translation strings.

function cuisine_front_i18n(string $lang): array {
    $file = CUISINE_DIR . 'lang/' . $lang . '.php';
    if (!file_exists($file)) {
        $file = CUISINE_DIR . 'lang/en_US.php';
    }
    // Load into isolated scope so $i18n doesn't bleed into global
    $i18n = [];
    (function() use ($file, &$i18n) {
        if (!defined('IN_GS')) return; // safety — already defined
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
            $id     = (int)($_POST['id']   ?? 0);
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
                $stmt->bindValue(':id',  $id,     SQLITE3_INTEGER);
                $stmt->execute();
            } else {
                $max  = (int)$db->querySingle('SELECT COALESCE(MAX(sort_order),0) FROM cuisine_categories') + 1;
                $stmt = $db->prepare('INSERT INTO cuisine_categories (name, slug, image, sort_order, active) VALUES (:n,:s,:img,:so,:a)');
                $stmt->bindValue(':n',   $name,   SQLITE3_TEXT);
                $stmt->bindValue(':s',   $slug,   SQLITE3_TEXT);
                $stmt->bindValue(':img', $image,  SQLITE3_TEXT);
                $stmt->bindValue(':so',  $max,    SQLITE3_INTEGER);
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
            $id          = (int)($_POST['id']          ?? 0);
            $category_id = (int)($_POST['category_id'] ?? 0);
            $name        = trim($_POST['name']         ?? '');
            $description = trim($_POST['description']  ?? '');
            $price       = trim($_POST['price']        ?? '');
            $image       = trim($_POST['image']        ?? '');
            $badge       = trim($_POST['badge']        ?? '');
            $active      = empty($_POST['active']) ? 0 : 1;

            if (!$name)        { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_Cuisine/CUISINE_REQUIRED')]); return; }
            if (!$category_id) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_Cuisine/CUISINE_REQUIRED')]); return; }

            $raw_al    = $_POST['allergens'] ?? [];
            $allergens = json_encode(array_values(array_filter((array)$raw_al)));

            $variants_raw = trim($_POST['price_variants'] ?? '[]');
            $variants_dec = json_decode($variants_raw, true);
            $variants     = json_encode(is_array($variants_dec) ? $variants_dec : []);

            $db = cuisine_db();
            if ($id) {
                $stmt = $db->prepare('UPDATE cuisine_items SET category_id=:cid, name=:n, description=:d, price=:p, price_variants=:pv, image=:img, badge=:b, allergens=:al, active=:a WHERE id=:id');
                $stmt->bindValue(':cid', $category_id, SQLITE3_INTEGER);
                $stmt->bindValue(':n',   $name,        SQLITE3_TEXT);
                $stmt->bindValue(':d',   $description, SQLITE3_TEXT);
                $stmt->bindValue(':p',   $price,       SQLITE3_TEXT);
                $stmt->bindValue(':pv',  $variants,    SQLITE3_TEXT);
                $stmt->bindValue(':img', $image,       SQLITE3_TEXT);
                $stmt->bindValue(':b',   $badge,       SQLITE3_TEXT);
                $stmt->bindValue(':al',  $allergens,   SQLITE3_TEXT);
                $stmt->bindValue(':a',   $active,      SQLITE3_INTEGER);
                $stmt->bindValue(':id',  $id,          SQLITE3_INTEGER);
                $stmt->execute();
            } else {
                $max  = (int)$db->querySingle('SELECT COALESCE(MAX(sort_order),0) FROM cuisine_items WHERE category_id=' . $category_id) + 1;
                $stmt = $db->prepare('INSERT INTO cuisine_items (category_id,name,description,price,price_variants,image,badge,allergens,sort_order,active) VALUES (:cid,:n,:d,:p,:pv,:img,:b,:al,:so,:a)');
                $stmt->bindValue(':cid', $category_id, SQLITE3_INTEGER);
                $stmt->bindValue(':n',   $name,        SQLITE3_TEXT);
                $stmt->bindValue(':d',   $description, SQLITE3_TEXT);
                $stmt->bindValue(':p',   $price,       SQLITE3_TEXT);
                $stmt->bindValue(':pv',  $variants,    SQLITE3_TEXT);
                $stmt->bindValue(':img', $image,       SQLITE3_TEXT);
                $stmt->bindValue(':b',   $badge,       SQLITE3_TEXT);
                $stmt->bindValue(':al',  $allergens,   SQLITE3_TEXT);
                $stmt->bindValue(':so',  $max,         SQLITE3_INTEGER);
                $stmt->bindValue(':a',   $active,      SQLITE3_INTEGER);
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
            // front_lang — whitelist to available lang files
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
            $file         = $_FILES['image'];
            $allowed_mime = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
            $mime         = mime_content_type($file['tmp_name']);
            if (!in_array($mime, $allowed_mime)) {
                echo json_encode(['ok'=>false,'msg'=>'Invalid file type. Allowed: JPG, PNG, GIF, WEBP']); return;
            }
            if ($file['size'] > 5 * 1024 * 1024) {
                echo json_encode(['ok'=>false,'msg'=>'File too large. Maximum 5MB']); return;
            }

            // Sanitise filename
            $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $safe_ext = in_array($ext, ['jpg','jpeg','png','gif','webp','svg']) ? $ext : 'jpg';
            $base     = strtolower(pathinfo($file['name'], PATHINFO_FILENAME));
            $base     = preg_replace('/[^a-z0-9._-]/', '-', $base);
            $base     = preg_replace('/-+/', '-', trim($base, '-')) ?: 'image';
            $filename = $base . '.' . $safe_ext;

            // Upload subfolder — posted as relative path e.g. 'myfolder' or ''
            $subfolder = trim($_POST['subfolder'] ?? '', '/');
            $subfolder = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $subfolder); // whitelist
            $upload_dir = GSDATAUPLOADPATH . ($subfolder ? $subfolder . '/' : '');
            $thumb_dir  = GSTHUMBNAILPATH  . ($subfolder ? $subfolder . '/' : '');

            // Create dirs if needed
            if (!is_dir($upload_dir)) @mkdir($upload_dir, 0755, true);
            if (!is_dir($thumb_dir))  @mkdir($thumb_dir,  0755, true);

            // Collision handling
            if (file_exists($upload_dir . $filename)) {
                $i = 1;
                while (file_exists($upload_dir . $base . '-' . $i . '.' . $safe_ext)) { $i++; }
                $filename = $base . '-' . $i . '.' . $safe_ext;
            }

            if (!move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                echo json_encode(['ok'=>false,'msg'=>'Failed to save file']); return;
            }

            // Generate GS-standard thumbnail (raster only — SVGs don't need thumbs)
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
            $thumb_url = '../data/thumbs/' . $encoded; // relative for admin display

            // Check thumb was actually created
            $thumb_file = $thumb_dir . 'thumbnail.' . $filename;
            if (file_exists($thumb_file)) {
                $thumb_enc = implode('/', array_map('rawurlencode', explode('/',
                    ($subfolder ? $subfolder . '/' : '') . 'thumbnail.' . $filename
                )));
                $thumb_url = '../data/thumbs/' . $thumb_enc;
            }

            echo json_encode([
                'ok'        => true,
                'url'       => $store_url,
                'thumb'     => $thumb_url,
                'name'      => $rel_path,
                'subfolder' => $subfolder,
            ]);
            return;
        }

        case 'get_images': {
            global $SITEURL;
            $upload_dir = GSDATAUPLOADPATH;
            $allowed    = ['jpg','jpeg','png','gif','webp','svg'];
            $images     = [];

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
                        // Stored URL — absolute, used by frontend
                        $store_url = $SITEURL . 'data/uploads/' . $encoded;
                        // Thumb URL — relative from admin/, used only in browser UI
                        $parts    = explode('/', $path);
                        $basename = array_pop($parts);
                        $subdir   = count($parts) ? implode('/', $parts) . '/' : '';
                        $thumb    = GSTHUMBNAILPATH . $subdir . 'thumbnail.' . $basename;
                        $thumb_url = file_exists($thumb)
                            ? '../data/thumbs/' . implode('/', array_map('rawurlencode', explode('/', $subdir . 'thumbnail.' . $basename)))
                            : '../data/uploads/' . $encoded;
                        $images[] = [
                            'url'   => $store_url,   // absolute — saved to DB, used on frontend
                            'thumb' => $thumb_url,   // relative — only for admin thumbnail display
                            'name'  => $path,        // full relative path, shows subfolders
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
    return preg_replace_callback(
        '/\{cuisine(?:\s+([^}]*))?\}/',
        'cuisine_shortcode_render',
        $content
    );
}

function cuisine_shortcode_render(array $matches): string {
    $atts_str = $matches[1] ?? '';
    $atts     = [];
    preg_match_all('/(\w+)\s*=\s*"([^"]*)"/', $atts_str, $pairs, PREG_SET_ORDER);
    foreach ($pairs as $p) { $atts[$p[1]] = $p[2]; }

    $settings = cuisine_get_settings();
    $layout   = $atts['layout'] ?? $settings['default_layout'] ?? 'list';
    if (!in_array($layout, ['list','grid','tabs','columns'])) $layout = 'list';

    // Tag/badge filter
    $tag = trim($atts['tag'] ?? '');

    // Category slug filters — comma-separated
    $only_raw    = trim($atts['only']    ?? '');
    $exclude_raw = trim($atts['exclude'] ?? '');
    $only_slugs    = $only_raw    !== '' ? array_map('trim', explode(',', $only_raw))    : [];
    $exclude_slugs = $exclude_raw !== '' ? array_map('trim', explode(',', $exclude_raw)) : [];

    // Load frontend language independently of admin session
    $front_lang = $settings['front_lang'] ?? 'en_US';
    $fi18n      = cuisine_front_i18n($front_lang);

    $db    = cuisine_db();
    $res   = $db->query('SELECT * FROM cuisine_categories WHERE active=1 ORDER BY sort_order ASC, id ASC');
    $cats  = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $cats[] = $row; }
    if (empty($cats)) return '';

    // Apply only/exclude category filters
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

    // Allergen key control — 'no' suppresses it, 'all' shows all menu allergens
    // regardless of current filters, default shows allergens in visible items only
    $allergen_key = trim($atts['allergen_key'] ?? '');
    if ($allergen_key === 'all') {
        // Use unfiltered by_cat for the key (fetch all items again)
        $res3    = $db->query('SELECT * FROM cuisine_items WHERE active=1');
        $by_cat_all = [];
        while ($row = $res3->fetchArray(SQLITE3_ASSOC)) { $by_cat_all[$row['category_id']][] = $row; }
        $key_items = $by_cat_all;
    } elseif ($allergen_key === 'no') {
        $key_items = null; // null = suppress key
    } else {
        $key_items = $by_cat; // default — key reflects visible items
    }

    static $assets_loaded = false;
    ob_start();
    if (!$assets_loaded) {
        $assets_loaded = true;
        echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css">' . "\n";
        echo '<link rel="stylesheet" href="' . CUISINE_URL . 'css/gs_cuisine_front.css">' . "\n";
        echo '<script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>' . "\n";
        echo '<script src="' . CUISINE_URL . 'js/gs_cuisine_front.js"></script>' . "\n";
    }
    switch ($layout) {
        case 'grid':    cuisine_render_grid($cats, $by_cat, $settings, $fi18n, $key_items);    break;
        case 'tabs':    cuisine_render_tabs($cats, $by_cat, $settings, $fi18n, $key_items);    break;
        case 'columns': cuisine_render_columns($cats, $by_cat, $settings, $fi18n, $key_items); break;
        default:        cuisine_render_list($cats, $by_cat, $settings, $fi18n, $key_items);    break;
    }
    return ob_get_clean();
}

// ─────────────────────────────────────────────────────────────────────────────
// PUBLIC TEMPLATE TAGS
// Use these in your theme's template files.
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Output the full menu using the default layout set in Settings.
 * Usage: <?php gs_cuisine(); ?>
 * With tag filter:      <?php gs_cuisine('', 'vegan'); ?>
 * Exclude categories:   <?php gs_cuisine('', '', '', 'extras,drinks'); ?>
 * Only categories:      <?php gs_cuisine('', '', 'pizza,pasta'); ?>
 */
/**
 * Output the menu. Pass an options array for any combination of parameters.
 *
 * Available options:
 *   layout       => 'list' | 'grid' | 'tabs'   (default: setting)
 *   tag          => badge slug e.g. 'vegan', 'new'
 *   only         => comma-separated category slugs to show
 *   exclude      => comma-separated category slugs to hide
 *   allergen_key => 'no' | 'all'               (default: show key for visible items)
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
    if (!empty($opts['layout']))       $parts[] = 'layout="'       . $opts['layout']       . '"';
    if (!empty($opts['tag']))          $parts[] = 'tag="'           . $opts['tag']          . '"';
    if (!empty($opts['only']))         $parts[] = 'only="'          . $opts['only']         . '"';
    if (!empty($opts['exclude']))      $parts[] = 'exclude="'       . $opts['exclude']      . '"';
    if (!empty($opts['allergen_key'])) $parts[] = 'allergen_key="'  . $opts['allergen_key'] . '"';
    echo cuisine_shortcode_render(['', implode(' ', $parts)]);
}

/**
 * Output the menu as a list.
 * Usage: <?php gs_cuisine_list(); ?>
 *        <?php gs_cuisine_list(['exclude' => 'extras']); ?>
 */
function gs_cuisine_list(array $opts = []) {
    $opts['layout'] = 'list';
    gs_cuisine($opts);
}

/**
 * Output the menu as a grid.
 * Usage: <?php gs_cuisine_grid(); ?>
 *        <?php gs_cuisine_grid(['tag' => 'new']); ?>
 */
function gs_cuisine_grid(array $opts = []) {
    $opts['layout'] = 'grid';
    gs_cuisine($opts);
}

/**
 * Output the menu with category tabs.
 * Usage: <?php gs_cuisine_tabs(); ?>
 *        <?php gs_cuisine_tabs(['exclude' => 'extras']); ?>
 */
function gs_cuisine_tabs(array $opts = []) {
    $opts['layout'] = 'tabs';
    gs_cuisine($opts);
}

/**
 * Output the menu as a 2-column layout.
 * Categories stay intact — CSS columns balances height automatically.
 * Usage: <?php gs_cuisine_columns(); ?>
 *        <?php gs_cuisine_columns(['exclude' => 'extras']); ?>
 */
function gs_cuisine_columns(array $opts = []) {
    $opts['layout'] = 'columns';
    gs_cuisine($opts);
}

// ─────────────────────────────────────────────────────────────────────────────
// FRONTEND RENDERERS
// ─────────────────────────────────────────────────────────────────────────────

function cuisine_render_item_html(array $item, array $settings, array $fi18n): string {
    $allergens = json_decode($item['allergens']      ?? '[]', true) ?: [];
    $variants  = json_decode($item['price_variants'] ?? '[]', true) ?: [];
    $has_img   = $settings['show_images'] === '1' && $item['image'] !== '';
    $has_desc  = $settings['show_desc']   === '1' && $item['description'] !== '';
    $show_al   = $settings['show_allergens'] === '1' && !empty($allergens);

    $html = '<div class="cuisine-item' . ($has_img ? ' has-image' : '') . '">';

    if ($has_img) {
        $full_url  = htmlspecialchars($item['image'], ENT_QUOTES);
        // Derive thumbnail path — stored URL is $SITEURL . 'data/uploads/sub/file.jpg'
        // Thumb lives at                        $SITEURL . 'data/thumbs/sub/thumbnail.file.jpg'
        $rel_path  = preg_replace('#^.+data/uploads/#', '', $item['image']); // e.g. sub/file.jpg
        $parts     = explode('/', $rel_path);
        $basename  = array_pop($parts);
        $subdir    = count($parts) ? implode('/', $parts) . '/' : '';
        $thumb_disk = GSTHUMBNAILPATH . $subdir . 'thumbnail.' . $basename;
        if (file_exists($thumb_disk)) {
            global $SITEURL;
            $thumb_rel = implode('/', array_map('rawurlencode', explode('/', $subdir . 'thumbnail.' . $basename)));
            $thumb_url = htmlspecialchars($SITEURL . 'data/thumbs/' . $thumb_rel, ENT_QUOTES);
        } else {
            $thumb_url = $full_url; // fall back to full image if no thumb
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

    // Allergens — icons only, label in title attribute for tooltip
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
    if ($key_items === null) return ''; // suppressed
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
    // Derive thumbnail
    $rel_path  = preg_replace('#^.+data/uploads/#', '', $cat['image']);
    $parts     = explode('/', $rel_path);
    $basename  = array_pop($parts);
    $subdir    = count($parts) ? implode('/', $parts) . '/' : '';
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
            $parts     = explode('/', $rel_path);
            $basename  = array_pop($parts);
            $subdir    = count($parts) ? implode('/', $parts) . '/' : '';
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

    $db             = cuisine_db();
    $settings       = cuisine_get_settings();
    $allergens_list = cuisine_allergen_list();
    $badges_list    = cuisine_badge_list();

    $res  = $db->query('SELECT * FROM cuisine_categories ORDER BY sort_order ASC, id ASC');
    $cats = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $cats[] = $row; }

    $res2  = $db->query('SELECT * FROM cuisine_items ORDER BY sort_order ASC, id ASC');
    $items = [];
    while ($row = $res2->fetchArray(SQLITE3_ASSOC)) { $items[] = $row; }

    $items_by_cat = [];
    foreach ($items as $it) { $items_by_cat[$it['category_id']][] = $it; }

    $ajax_url    = $SITEURL . 'admin/load.php?id=' . CUISINE_SLUG;
    $filebrowser = $SITEURL . 'admin/filebrowser.php?type=images&CKEditorFuncNum=';

    echo '<link rel="stylesheet" href="' . CUISINE_URL . 'css/gs_cuisine_admin.css">';
    echo '<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>';
    echo '<script src="' . CUISINE_URL . 'js/gs_cuisine_admin.js" defer></script>';
    ?>
    <div id="cuisine-admin">

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- VIEW: CATEGORY LIST                                                 -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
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
                                <option value="list"    <?php echo $settings['default_layout']==='list'    ?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_LAYOUT_LIST'); ?></option>
                                <option value="grid"    <?php echo $settings['default_layout']==='grid'    ?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_LAYOUT_GRID'); ?></option>
                                <option value="tabs"    <?php echo $settings['default_layout']==='tabs'    ?'selected':''; ?>><?php echo i18n_r('gs_Cuisine/CUISINE_LAYOUT_TABS'); ?></option>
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
                            <label><input type="checkbox" id="cfg-show_desc"      <?php echo $settings['show_desc']==='1'      ?'checked':''; ?>> <?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_SHOW_DESC'); ?></label>
                        </div>
                        <div class="cq-field cq-field--check">
                            <label><input type="checkbox" id="cfg-show_images"    <?php echo $settings['show_images']==='1'    ?'checked':''; ?>> <?php echo i18n_r('gs_Cuisine/CUISINE_SETTING_SHOW_IMAGES'); ?></label>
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

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- VIEW: CATEGORY DETAIL                                               -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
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
            <div class="cq-section">
                <div class="cq-section-header">
                    <span><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M19.39 10.74L11 19.13V22H6c-1.11 0-2-.89-2-2V4a2 2 0 0 1 2-2h1v7l2.5-1.5L12 9V2h6a2 2 0 0 1 2 2v6.3c-.22.12-.43.26-.61.44M13 19.96V22h2.04l6.13-6.12l-2.04-2.05zm9.85-6.49l-1.32-1.32c-.2-.2-.53-.2-.72 0l-.98.98l2.04 2.04l.98-.98c.2-.19.2-.52 0-.72" /></svg> <?php echo i18n_r('gs_Cuisine/CUISINE_CAT_EDIT'); ?></span>
                </div>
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
                <ul id="cq-item-list" class="cq-list">
                    <!-- populated by JS -->
                </ul>
                <p id="cq-items-empty" class="cq-empty" style="display:none"><?php echo i18n_r('gs_Cuisine/CUISINE_ITEM_NONE'); ?></p>
            </div>

        </div><!-- #cq-view-detail -->

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MODAL: ADD / EDIT CATEGORY                                          -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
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

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MODAL: ADD / EDIT ITEM                                              -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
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

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- MODAL: IMAGE BROWSER                                                -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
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

    </div><!-- #cuisine-admin -->

    <script>
    var CUISINE = {
        ajaxUrl        : '<?php echo $ajax_url; ?>',
        filebrowserUrl : '<?php echo $filebrowser; ?>',
        i18n : {
            catDeleteConfirm  : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_CAT_DELETE_CONFIRM")); ?>',
            itemDeleteConfirm : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_DELETE_CONFIRM")); ?>',
            saved             : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_SAVED")); ?>',
            deleted           : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_DELETED")); ?>',
            error             : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ERROR")); ?>',
            required          : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_REQUIRED")); ?>',
            catAdd            : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_CAT_ADD")); ?>',
            catEdit           : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_CAT_EDIT")); ?>',
            itemAdd           : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_ADD")); ?>',
            itemEdit          : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_EDIT")); ?>',
            variantLabel      : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_VARIANT_LABEL")); ?>',
            variantPrice      : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEM_VARIANT_PRICE")); ?>',
            itemsCount        : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_ITEMS")); ?>',
            editItem          : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_EDIT")); ?>',
            deleteItem        : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_DELETE")); ?>',
            imagesLoading     : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_IMAGES_LOADING")); ?>',
            imagesNone        : '<?php echo addslashes(i18n_r("gs_Cuisine/CUISINE_IMAGES_NONE")); ?>',
        },
        items : <?php echo json_encode($items_by_cat); ?>
    };
    </script>
    <?php
}