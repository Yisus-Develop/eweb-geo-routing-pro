<?php
if (!defined('ABSPATH')) exit;

/**
 * Encola el JS/CSS del autocompletar en edición de países (taxonomía country).
 */
add_action('admin_enqueue_scripts', function($hook){
    if (!in_array($hook, ['term.php','edit-tags.php'], true)) return;
    if (!isset($_GET['taxonomy']) || $_GET['taxonomy']!=='country') return;

    $iso2 = '';
    if ($hook==='term.php' && isset($GLOBALS['tag']) && is_object($GLOBALS['tag'])) {
        $iso2 = sanitize_text_field($GLOBALS['tag']->slug); // slug = ISO-2
    }

    wp_localize_script('mcgeo-acf-host-city', 'MCGEO_HOST_CITY', [
        'rest'  => esc_url_raw( rest_url('mcgeo/v1/cities') ),
        'iso2'  => $iso2,
        'limit' => 12,
        'field_keys' => [
          'name' => 'field_68ab8de690932', // host_city_name
          'id'   => 'field_68ab91349093a', // host_city_id
        ],
      ]);
      
});

/**
 * Helper: obtener ciudad por ID de la tabla wp_mc_geo_places
 */
function mcgeo_get_city_by_id($id){
    global $wpdb;
    $table = $wpdb->prefix.'mc_geo_places';
    $id = (int)$id;
    if ($id <= 0) return null;
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d AND type='city'", $id));
}
