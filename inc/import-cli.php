<?php
if (!defined('ABSPATH')) exit;

if (defined('WP_CLI') && WP_CLI) {
  WP_CLI::add_command('mcgeo import-countries', function($args, $assoc){
    $base = mcgeo_csv_base_dir();
    $file = $assoc['file'] ?? ($base . 'countries_selected_expanded.csv');
    $res = mcgeo_import_countries($file);
    if (is_wp_error($res)) WP_CLI::error($res->get_error_message());
    WP_CLI::success("Importados/actualizados países: $res");
  });

  WP_CLI::add_command('mcgeo import-places', function($args, $assoc){
    $base = mcgeo_csv_base_dir();
    $states = $assoc['states'] ?? ($base . 'states_selected_expanded.csv');
    $cities = $assoc['cities'] ?? ($base . 'cities_selected_expanded.csv');
    $res = mcgeo_import_states_cities($states, $cities);
    if (is_wp_error($res)) WP_CLI::error($res->get_error_message());
    WP_CLI::success("Estados: {$res['states']} | Ciudades: {$res['cities']}");
  });
}
