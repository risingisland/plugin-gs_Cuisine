<?php
/**
 * gs_Cuisine - Archivo de idioma: Español (es_ES)
 */

if (!defined('IN_GS')) { die('No puedes acceder a este archivo directamente.'); }

// Plugin meta
$i18n['CUISINE_PLUGIN_NAME']        = 'Gestor de Carta';
$i18n['CUISINE_PLUGIN_DESC']        = 'Gestor de carta de restaurante con categorías, platos, alérgenos y variantes de precio.';

// Navegación / títulos
$i18n['CUISINE_ADMIN_TITLE']        = 'Gestor de Carta';
$i18n['CUISINE_CATEGORIES']         = 'Categorías';
$i18n['CUISINE_ITEMS']              = 'Platos';
$i18n['CUISINE_SETTINGS']           = 'Ajustes';

// Campos de categoría
$i18n['CUISINE_CAT_NAME']           = 'Nombre de categoría';
$i18n['CUISINE_CAT_SLUG']           = 'Slug';
$i18n['CUISINE_CAT_SORT']           = 'Orden';
$i18n['CUISINE_CAT_ACTIVE']         = 'Activa';
$i18n['CUISINE_CAT_ADD']            = 'Añadir categoría';
$i18n['CUISINE_CAT_EDIT']           = 'Editar categoría';
$i18n['CUISINE_CAT_DELETE']         = 'Eliminar categoría';
$i18n['CUISINE_CAT_NONE']           = 'Aún no hay categorías. Añade una arriba.';
$i18n['CUISINE_CAT_DELETE_CONFIRM'] = '¿Eliminar esta categoría y todos sus platos?';

// Campos de plato
$i18n['CUISINE_ITEM_NAME']          = 'Nombre del plato';
$i18n['CUISINE_ITEM_DESC']          = 'Descripción';
$i18n['CUISINE_ITEM_PRICE']         = 'Precio';
$i18n['CUISINE_ITEM_PRICE_VARIANTS']= 'Variantes de precio';
$i18n['CUISINE_ITEM_VARIANT_LABEL'] = 'Etiqueta';
$i18n['CUISINE_ITEM_VARIANT_PRICE'] = 'Precio';
$i18n['CUISINE_ITEM_VARIANT_ADD']   = 'Añadir variante';
$i18n['CUISINE_ITEM_IMAGE']         = 'Imagen';
$i18n['CUISINE_ITEM_IMAGE_SELECT']  = 'Seleccionar imagen';
$i18n['CUISINE_ITEM_IMAGE_CLEAR']   = 'Eliminar';
$i18n['CUISINE_ITEM_BADGE']         = 'Etiqueta';
$i18n['CUISINE_ITEM_BADGE_NONE']    = 'Ninguna';
$i18n['CUISINE_ITEM_ALLERGENS']     = 'Alérgenos';
$i18n['CUISINE_ITEM_ACTIVE']        = 'Activo';
$i18n['CUISINE_ITEM_ADD']           = 'Añadir plato';
$i18n['CUISINE_ITEM_EDIT']          = 'Editar plato';
$i18n['CUISINE_ITEM_DELETE']        = 'Eliminar plato';
$i18n['CUISINE_ITEM_NONE']          = 'Aún no hay platos en esta categoría.';
$i18n['CUISINE_ITEM_DELETE_CONFIRM']= '¿Eliminar este plato?';
$i18n['CUISINE_ITEM_CATEGORY']      = 'Categoría';

// Alérgenos (14 UE)
$i18n['CUISINE_ALLERGEN_GLUTEN']      = 'Gluten';
$i18n['CUISINE_ALLERGEN_CRUSTACEANS'] = 'Crustáceos';
$i18n['CUISINE_ALLERGEN_EGGS']        = 'Huevos';
$i18n['CUISINE_ALLERGEN_FISH']        = 'Pescado';
$i18n['CUISINE_ALLERGEN_PEANUTS']     = 'Cacahuetes';
$i18n['CUISINE_ALLERGEN_SOYA']        = 'Soja';
$i18n['CUISINE_ALLERGEN_MILK']        = 'Lácteos';
$i18n['CUISINE_ALLERGEN_NUTS']        = 'Frutos de cáscara';
$i18n['CUISINE_ALLERGEN_CELERY']      = 'Apio';
$i18n['CUISINE_ALLERGEN_MUSTARD']     = 'Mostaza';
$i18n['CUISINE_ALLERGEN_SESAME']      = 'Sésamo';
$i18n['CUISINE_ALLERGEN_SULPHITES']   = 'Sulfitos';
$i18n['CUISINE_ALLERGEN_LUPIN']       = 'Altramuces';
$i18n['CUISINE_ALLERGEN_MOLLUSCS']    = 'Moluscos';

// Etiquetas / badges
$i18n['CUISINE_BADGE_NEW']            = 'Nuevo';
$i18n['CUISINE_BADGE_VEGAN']          = 'Vegano';
$i18n['CUISINE_BADGE_VEGETARIAN']     = 'Vegetariano';
$i18n['CUISINE_BADGE_SPICY']          = 'Picante';
$i18n['CUISINE_BADGE_GLUTENFREE']     = 'Sin Gluten';
$i18n['CUISINE_BADGE_RECOMMENDED']    = 'Recomendado';
$i18n['CUISINE_BADGE_SEASONAL']       = 'Temporada';

// Ajustes
$i18n['CUISINE_SETTING_CURRENCY']     = 'Símbolo de moneda';
$i18n['CUISINE_SETTING_CURRENCY_POS'] = 'Posición de moneda';
$i18n['CUISINE_SETTING_CURR_BEFORE']  = 'Antes (€10,00)';
$i18n['CUISINE_SETTING_CURR_AFTER']   = 'Después (10,00€)';
$i18n['CUISINE_SETTING_DECIMALS']     = 'Decimales';
$i18n['CUISINE_SETTING_DEC_SEP']      = 'Separador decimal';
$i18n['CUISINE_SETTING_THOU_SEP']     = 'Separador de miles';
$i18n['CUISINE_SETTING_SHOW_DESC']    = 'Mostrar descripciones';
$i18n['CUISINE_SETTING_SHOW_IMAGES']  = 'Mostrar imágenes';
$i18n['CUISINE_SETTING_SHOW_ALLERGENS'] = 'Mostrar alérgenos en el frontend';
$i18n['CUISINE_SETTING_DEFAULT_LAYOUT'] = 'Diseño predeterminado';
$i18n['CUISINE_LAYOUT_LIST']          = 'Lista';
$i18n['CUISINE_LAYOUT_GRID']          = 'Cuadrícula';
$i18n['CUISINE_LAYOUT_TABS']          = 'Pestañas';

// Acciones / botones
$i18n['CUISINE_SAVE']                 = 'Guardar';
$i18n['CUISINE_CANCEL']               = 'Cancelar';
$i18n['CUISINE_DELETE']               = 'Eliminar';
$i18n['CUISINE_EDIT']                 = 'Editar';
$i18n['CUISINE_ADD']                  = 'Añadir';
$i18n['CUISINE_SAVED']                = 'Guardado correctamente.';
$i18n['CUISINE_DELETED']              = 'Eliminado correctamente.';
$i18n['CUISINE_ERROR']                = 'Se produjo un error. Por favor, inténtalo de nuevo.';
$i18n['CUISINE_REQUIRED']             = 'Este campo es obligatorio.';
$i18n['CUISINE_DRAG_REORDER']         = 'Arrastra para reordenar';

// Indicación de shortcode
$i18n['CUISINE_SHORTCODE_HINT']       = 'Shortcode: {cuisine} o {cuisine layout="list|grid|tabs"}';

// Claves adicionales
$i18n['CUISINE_INACTIVE']        = 'Inactiva';
$i18n['CUISINE_SLUG_AUTO']       = 'generado automáticamente';
$i18n['CUISINE_IMAGES_LOADING']  = 'Cargando imágenes...';
$i18n['CUISINE_IMAGES_NONE']     = 'No se encontraron imágenes en la carpeta de subidas.';

// Referencia de shortcodes
$i18n['CUISINE_SHORTCODE_REF'] = 'Referencia de Shortcodes';
$i18n['CUISINE_SC_DEFAULT']    = 'Diseño predeterminado (usa el ajuste inferior)';
$i18n['CUISINE_SC_LIST']       = 'Forzar diseño de lista';
$i18n['CUISINE_SC_GRID']       = 'Forzar diseño de cuadrícula';
$i18n['CUISINE_SC_TABS']       = 'Forzar diseño con pestañas';

// Idioma frontend y leyenda de alérgenos
$i18n['CUISINE_SETTING_FRONT_LANG'] = 'Idioma del Frontend';
$i18n['CUISINE_ALLERGEN_KEY']       = 'Leyenda de Alérgenos';

// Subida
$i18n['CUISINE_UPLOAD_IMAGE'] = 'Subir Imagen';

// Columnas de referencia de shortcodes
$i18n['CUISINE_SC_COL_DESC']      = 'Descripción';
$i18n['CUISINE_SC_COL_SHORTCODE'] = 'Shortcode';
$i18n['CUISINE_SC_COL_PHP']       = 'Etiqueta PHP de Plantilla';

// Referencia de filtro por etiqueta
$i18n['CUISINE_SC_TAG_DESC'] = 'Filtro por etiqueta — mostrar solo platos con esta etiqueta';

// Ejemplos combinados de shortcode
$i18n['CUISINE_SC_EXAMPLES']  = 'Ejemplos combinados de diseño + etiqueta';
$i18n['CUISINE_SC_EX1_DESC']  = 'Cuadrícula de platos "Nuevos"';
$i18n['CUISINE_SC_EX2_DESC']  = 'Lista de platos veganos';
$i18n['CUISINE_SC_EX3_DESC']  = 'Recomendados con pestañas';
$i18n['CUISINE_SC_EX4_DESC']  = 'Diseño predeterminado, solo temporada';

// Imagen de categoría
$i18n['CUISINE_CAT_IMAGE'] = 'Imagen de Categoría';

// Referencia de filtros only/exclude
$i18n['CUISINE_SC_FILTER_CATS']       = 'Filtros de categoría — only / exclude (usar slugs de categoría)';
$i18n['CUISINE_SC_EXCLUDE_DESC']      = 'Excluir una categoría';
$i18n['CUISINE_SC_EXCLUDE_MULTI_DESC']= 'Excluir varias categorías';
$i18n['CUISINE_SC_ONLY_DESC']         = 'Mostrar solo una categoría';
$i18n['CUISINE_SC_ONLY_MULTI_DESC']   = 'Mostrar solo categorías específicas';
$i18n['CUISINE_SC_ONLY_EXTRAS_DESC']  = 'Mostrar "Extras" por separado (p.ej. bajo el menú principal)';

// Referencia de control de leyenda de alérgenos
$i18n['CUISINE_SC_ALLERGEN_KEY_TITLE'] = 'Control de leyenda de alérgenos';
$i18n['CUISINE_SC_AK_DEFAULT_DESC']    = 'Por defecto — leyenda muestra alérgenos de los platos visibles';
$i18n['CUISINE_SC_AK_NO_DESC']         = 'Ocultar la leyenda de alérgenos completamente';
$i18n['CUISINE_SC_AK_ALL_DESC']        = 'Mostrar leyenda completa (todos los platos) aunque se filtre';

// Referencia de shortcodes — etiquetas de grupo y notas
$i18n['CUISINE_SC_GROUP_LAYOUTS']    = 'Diseños';
$i18n['CUISINE_SC_GROUP_TAGS']       = 'Filtro por etiqueta — mostrar solo platos con esta etiqueta';
$i18n['CUISINE_SC_GROUP_CAT_FILTER'] = 'Filtros de categoría — usar slugs de categoría';
$i18n['CUISINE_SC_GROUP_EXAMPLES']   = 'Ejemplos combinados';
$i18n['CUISINE_SC_TAG_NOTE']         = 'Etiqueta y diseño se pueden combinar: {cuisine layout="grid" tag="vegan"}';
$i18n['CUISINE_SC_CAT_SLUG_NOTE']    = 'Usa el slug que aparece en la lista de categorías. Varios slugs: separados por coma, sin espacios.';
$i18n['CUISINE_SC_EX_MAIN_DESC']     = 'Menú principal (pestañas), ocultar Extras';
$i18n['CUISINE_SC_EX_EXTRAS_DESC']   = 'Mostrar Extras por separado, sin leyenda de alérgenos';
$i18n['CUISINE_SC_EX_AK_ALL_DESC']   = 'Menú principal con leyenda de alérgenos completa (todos los platos)';

// Diseño en columnas
$i18n['CUISINE_LAYOUT_COLUMNS'] = 'Columnas (2 col.)';
$i18n['CUISINE_SC_COLUMNS']     = 'Diseño en 2 columnas — categorías equilibradas automáticamente';