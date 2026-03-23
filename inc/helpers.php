<?php
if (!defined('ABSPATH')) exit;



// Idioma actual (usa locale de WP; distingue pt-BR / pt-PT). Puedes forzarlo con la opción mcgeo_ui_lang.
if (!function_exists('mcgeo_current_lang')) {
  function mcgeo_current_lang(){
    $opt = get_option('mcgeo_ui_lang', ''); // opcional: 'es','en','pt-br','pt-pt','fr','de','it','ru','nl','zh'
    if ($opt) return strtolower($opt);

    $loc  = get_locale();              // ej: es_ES, pt_BR, pt_PT, en_US
    $lang = strtolower(substr($loc,0,2));
    if ($lang === 'pt') {
      if (stripos($loc,'_BR')!==false) return 'pt-br';
      if (stripos($loc,'_PT')!==false) return 'pt-pt';
      return 'pt-br'; // fallback razonable
    }
    return $lang;
  }
}

// Nombre traducido de país desde la tabla mc_geo_names; fallback a 'en' y luego al nombre base
if (!function_exists('mcgeo_country_translated_name')) {
  function mcgeo_country_translated_name($iso2, $fallback){
    global $wpdb;
    $table = $wpdb->prefix.'mc_geo_names';
    $iso2  = strtolower($iso2);
    $lang  = mcgeo_current_lang();

    // 1) idioma actual
    $name = $wpdb->get_var( $wpdb->prepare("
      SELECT name FROM {$table}
      WHERE place_type='country' AND ref_key=%s AND lang=%s
      LIMIT 1
    ", $iso2, $lang) );
    if ($name) return $name;

    // 2) fallback inglés
    $name = $wpdb->get_var( $wpdb->prepare("
      SELECT name FROM {$table}
      WHERE place_type='country' AND ref_key=%s AND lang='en'
      LIMIT 1
    ", $iso2) );
    return $name ?: $fallback;
  }
}
