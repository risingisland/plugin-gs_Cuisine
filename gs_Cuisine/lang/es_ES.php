<?php
if (!defined('IN_GS')) { die('You cannot access this file directly.'); }
/**
 * gs_Cuisine - Archivo de idioma: Español (es_ES)
 */

$i18n = [
// Plugin meta
	'CUISINE_PLUGIN_NAME'			=> 'Gestor de Carta',
	'CUISINE_PLUGIN_DESC'			=> 'Gestor de carta de restaurante con categorías, platos, alérgenos y variantes de precio.',

// Navegación / títulos
	'CUISINE_ADMIN_TITLE'			=> 'Gestor de Carta',
	'CUISINE_CATEGORIES'			=> 'Categorías',
	'CUISINE_ITEMS'					=> 'Platos',
	'CUISINE_SETTINGS'				=> 'Ajustes',

// Campos de categoría
	'CUISINE_CAT_NAME'				=> 'Nombre de categoría',
	'CUISINE_CAT_SLUG'				=> 'Slug',
	'CUISINE_CAT_SORT'				=> 'Orden',
	'CUISINE_CAT_ACTIVE'			=> 'Activa',
	'CUISINE_CAT_ADD'				=> 'Añadir categoría',
	'CUISINE_CAT_EDIT'				=> 'Editar categoría',
	'CUISINE_CAT_DELETE'			=> 'Eliminar categoría',
	'CUISINE_CAT_NONE'				=> 'Aún no hay categorías. Añade una arriba.',
	'CUISINE_CAT_DELETE_CONFIRM'	=> '¿Eliminar esta categoría y todos sus platos?',

// Campos de plato
	'CUISINE_ITEM_NAME'				=> 'Nombre del plato',
	'CUISINE_ITEM_DESC'				=> 'Descripción',
	'CUISINE_ITEM_PRICE'			=> 'Precio',
	'CUISINE_ITEM_PRICE_VARIANTS'	=> 'Variantes de precio',
	'CUISINE_ITEM_VARIANT_LABEL'	=> 'Etiqueta',
	'CUISINE_ITEM_VARIANT_PRICE'	=> 'Precio',
	'CUISINE_ITEM_VARIANT_ADD'		=> 'Añadir variante',
	'CUISINE_ITEM_IMAGE'			=> 'Imagen',
	'CUISINE_ITEM_IMAGE_SELECT'		=> 'Seleccionar imagen',
	'CUISINE_ITEM_IMAGE_CLEAR'		=> 'Eliminar',
	'CUISINE_ITEM_BADGE'			=> 'Etiqueta',
	'CUISINE_ITEM_BADGE_NONE'		=> 'Ninguna',
	'CUISINE_ITEM_ALLERGENS'		=> 'Alérgenos',
	'CUISINE_ITEM_ACTIVE'			=> 'Activo',
	'CUISINE_ITEM_ADD'				=> 'Añadir plato',
	'CUISINE_ITEM_EDIT'				=> 'Editar plato',
	'CUISINE_ITEM_DELETE'			=> 'Eliminar plato',
	'CUISINE_ITEM_NONE'				=> 'Aún no hay platos en esta categoría.',
	'CUISINE_ITEM_DELETE_CONFIRM'	=> '¿Eliminar este plato?',
	'CUISINE_ITEM_CATEGORY'			=> 'Categoría',

// Alérgenos (14 UE)
	'CUISINE_ALLERGEN_GLUTEN'		=> 'Gluten',
	'CUISINE_ALLERGEN_CRUSTACEANS'	=> 'Crustáceos',
	'CUISINE_ALLERGEN_EGGS'			=> 'Huevos',
	'CUISINE_ALLERGEN_FISH'			=> 'Pescado',
	'CUISINE_ALLERGEN_PEANUTS'		=> 'Cacahuetes',
	'CUISINE_ALLERGEN_SOYA'			=> 'Soja',
	'CUISINE_ALLERGEN_MILK'			=> 'Lácteos',
	'CUISINE_ALLERGEN_NUTS'			=> 'Frutos de cáscara',
	'CUISINE_ALLERGEN_CELERY'		=> 'Apio',
	'CUISINE_ALLERGEN_MUSTARD'		=> 'Mostaza',
	'CUISINE_ALLERGEN_SESAME'		=> 'Sésamo',
	'CUISINE_ALLERGEN_SULPHITES'	=> 'Sulfitos',
	'CUISINE_ALLERGEN_LUPIN'		=> 'Altramuces',
	'CUISINE_ALLERGEN_MOLLUSCS'		=> 'Moluscos',

// Etiquetas / badges
	'CUISINE_BADGE_NEW'				=> 'Nuevo',
	'CUISINE_BADGE_VEGAN'			=> 'Vegano',
	'CUISINE_BADGE_VEGETARIAN'		=> 'Vegetariano',
	'CUISINE_BADGE_SPICY'			=> 'Picante',
	'CUISINE_BADGE_GLUTENFREE'		=> 'Sin Gluten',
	'CUISINE_BADGE_RECOMMENDED'		=> 'Recomendado',
	'CUISINE_BADGE_SEASONAL'		=> 'Temporada',

// Ajustes
	'CUISINE_SETTING_CURRENCY'		=> 'Símbolo de moneda',
	'CUISINE_SETTING_CURRENCY_POS'	=> 'Posición de moneda',
	'CUISINE_SETTING_CURR_BEFORE'	=> 'Antes (€10,00)',
	'CUISINE_SETTING_CURR_AFTER'	=> 'Después (10,00€)',
	'CUISINE_SETTING_DECIMALS'		=> 'Decimales',
	'CUISINE_SETTING_DEC_SEP'		=> 'Separador decimal',
	'CUISINE_SETTING_THOU_SEP'		=> 'Separador de miles',
	'CUISINE_SETTING_SHOW_DESC'		=> 'Mostrar descripciones',
	'CUISINE_SETTING_SHOW_IMAGES'		=> 'Mostrar imágenes',
	'CUISINE_SETTING_SHOW_ALLERGENS'	=> 'Mostrar alérgenos en el frontend',
	'CUISINE_SETTING_DEFAULT_LAYOUT'	=> 'Diseño predeterminado',
	'CUISINE_LAYOUT_LIST'			=> 'Lista',
	'CUISINE_LAYOUT_GRID'			=> 'Cuadrícula',
	'CUISINE_LAYOUT_TABS'			=> 'Pestañas',

// Acciones / botones
	'CUISINE_SAVE'					=> 'Guardar',
	'CUISINE_CANCEL'				=> 'Cancelar',
	'CUISINE_DELETE'				=> 'Eliminar',
	'CUISINE_EDIT'					=> 'Editar',
	'CUISINE_ADD'					=> 'Añadir',
	'CUISINE_SAVED'					=> 'Guardado correctamente.',
	'CUISINE_DELETED'				=> 'Eliminado correctamente.',
	'CUISINE_ERROR'					=> 'Se produjo un error. Por favor, inténtalo de nuevo.',
	'CUISINE_REQUIRED'				=> 'Este campo es obligatorio.',
	'CUISINE_DRAG_REORDER'			=> 'Arrastra para reordenar',

// Indicación de shortcode
	'CUISINE_SHORTCODE_HINT'		=> 'Shortcode: {cuisine} o {cuisine layout="list|grid|tabs"}',

// Claves adicionales
	'CUISINE_INACTIVE'				=> 'Inactiva',
	'CUISINE_SLUG_AUTO'				=> 'generado automáticamente',
	'CUISINE_IMAGES_LOADING'		=> 'Cargando imágenes...',
	'CUISINE_IMAGES_NONE'			=> 'No se encontraron imágenes en la carpeta de subidas.',

// Referencia de shortcodes
	'CUISINE_SHORTCODE_REF'			=> 'Referencia de Shortcodes',
	'CUISINE_SC_DEFAULT'			=> 'Diseño predeterminado (usa el ajuste inferior)',
	'CUISINE_SC_LIST'				=> 'Forzar diseño de lista',
	'CUISINE_SC_GRID'				=> 'Forzar diseño de cuadrícula',
	'CUISINE_SC_TABS'				=> 'Forzar diseño con pestañas',

// Idioma frontend y leyenda de alérgenos
	'CUISINE_SETTING_FRONT_LANG'	=> 'Idioma del Frontend',
	'CUISINE_ALLERGEN_KEY'			=> 'Leyenda de Alérgenos',

// Subida
	'CUISINE_UPLOAD_IMAGE'			=> 'Subir Imagen',

// Columnas de referencia de shortcodes
	'CUISINE_SC_COL_DESC'			=> 'Descripción',
	'CUISINE_SC_COL_SHORTCODE'	=> 'Shortcode',
	'CUISINE_SC_COL_PHP'			=> 'Etiqueta PHP de Plantilla',

// Referencia de filtro por etiqueta
	'CUISINE_SC_TAG_DESC'			=> 'Filtro por etiqueta — mostrar solo platos con esta etiqueta',

// Ejemplos combinados de shortcode
	'CUISINE_SC_EXAMPLES'			=> 'Ejemplos combinados de diseño + etiqueta',
	'CUISINE_SC_EX1_DESC'			=> 'Cuadrícula de platos "Nuevos"',
	'CUISINE_SC_EX2_DESC'			=> 'Lista de platos veganos',
	'CUISINE_SC_EX3_DESC'			=> 'Recomendados con pestañas',
	'CUISINE_SC_EX4_DESC'			=> 'Diseño predeterminado, solo temporada',

// Imagen de categoría
	'CUISINE_CAT_IMAGE' => 'Imagen de Categoría',

// Referencia de filtros only/exclude
	'CUISINE_SC_FILTER_CATS'		=> 'Filtros de categoría — only / exclude (usar slugs de categoría)',
	'CUISINE_SC_EXCLUDE_DESC'		=> 'Excluir una categoría',
	'CUISINE_SC_EXCLUDE_MULTI_DESC' => 'Excluir varias categorías',
	'CUISINE_SC_ONLY_DESC'			=> 'Mostrar solo una categoría',
	'CUISINE_SC_ONLY_MULTI_DESC'	=> 'Mostrar solo categorías específicas',
	'CUISINE_SC_ONLY_EXTRAS_DESC'	=> 'Mostrar "Extras" por separado (p.ej. bajo el menú principal)',

// Referencia de control de leyenda de alérgenos
	'CUISINE_SC_ALLERGEN_KEY_TITLE'	=> 'Control de leyenda de alérgenos',
	'CUISINE_SC_AK_DEFAULT_DESC'	=> 'Por defecto — leyenda muestra alérgenos de los platos visibles',
	'CUISINE_SC_AK_NO_DESC'			=> 'Ocultar la leyenda de alérgenos completamente',
	'CUISINE_SC_AK_ALL_DESC'		=> 'Mostrar leyenda completa (todos los platos) aunque se filtre',

// Referencia de shortcodes — etiquetas de grupo y notas
	'CUISINE_SC_GROUP_LAYOUTS'		=> 'Diseños',
	'CUISINE_SC_GROUP_TAGS'			=> 'Filtro por etiqueta — mostrar solo platos con esta etiqueta',
	'CUISINE_SC_GROUP_CAT_FILTER'	=> 'Filtros de categoría — usar slugs de categoría',
	'CUISINE_SC_GROUP_EXAMPLES'		=> 'Ejemplos combinados',
	'CUISINE_SC_TAG_NOTE'			=> 'Etiqueta y diseño se pueden combinar: {cuisine layout="grid" tag="vegan"}',
	'CUISINE_SC_CAT_SLUG_NOTE'		=> 'Usa el slug que aparece en la lista de categorías. Varios slugs: separados por coma, sin espacios.',
	'CUISINE_SC_EX_MAIN_DESC'		=> 'Menú principal (pestañas), ocultar Extras',
	'CUISINE_SC_EX_EXTRAS_DESC'		=> 'Mostrar Extras por separado, sin leyenda de alérgenos',
	'CUISINE_SC_EX_AK_ALL_DESC'		=> 'Menú principal con leyenda de alérgenos completa (todos los platos)',

// Diseño en columnas
	'CUISINE_LAYOUT_COLUMNS'		=> 'Columnas (2 col.)',
	'CUISINE_SC_COLUMNS'			=> 'Diseño en 2 columnas — categorías equilibradas automáticamente',

// Búsqueda en el menú
	'CUISINE_SEARCH_PLACEHOLDER'	=> 'Buscar en el menú...',
	'CUISINE_SEARCH_LABEL'			=> 'Buscar en el menú',
	'CUISINE_SEARCH_NONE'			=> 'Ningún plato coincide con tu búsqueda.',
	'CUISINE_SC_GROUP_SEARCH'		=> 'Cuadro de búsqueda — filtra el menú por nombre o descripción del plato',
	'CUISINE_SC_SEARCH_DESC'		=> 'Campo de búsqueda (funciona con cualquier diseño)',
	'CUISINE_SC_SEARCH_PH_DESC'		=> 'Campo de búsqueda con texto de ayuda personalizado',
	'CUISINE_SC_SEARCH_NOTE'		=> 'Colócalo en cualquier lugar de la misma página que el menú. Filtra todos los menús de esa página mientras el visitante escribe.',

];