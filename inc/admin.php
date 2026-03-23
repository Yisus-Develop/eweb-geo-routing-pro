<?php
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function(){
  add_submenu_page(
    'tools.php',
    __('Geo Importer', 'mcgeo'),
    __('Geo Importer', 'mcgeo'),
    'manage_options',
    'mcgeo-importer',
    'mcgeo_admin_importer_page'
  );
});

function mcgeo_admin_notice($msg, $type='success'){
  printf('<div class="notice notice-%s"><p>%s</p></div>', esc_attr($type), esc_html($msg));
}

function mcgeo_count_flags(){
  $total = 0; $uploads_total = 0; $plugin_total = 0;
  // uploads first
  $uploads = wp_upload_dir();
  if (!empty($uploads['basedir'])) {
    $up = trailingslashit($uploads['basedir']).'mc-geo/flags/';
    if (is_dir($up)) {
      foreach (glob($up.'*.svg') ?: [] as $_) $uploads_total++;
    }
  }
  // plugin fallback
  $plug = MCGEO_PATH.'assets/flags/';
  if (is_dir($plug)) {
    foreach (glob($plug.'*.svg') ?: [] as $_) $plugin_total++;
  }
  $total = $uploads_total + $plugin_total;
  return compact('total','uploads_total','plugin_total');
}

function mcgeo_get_counts(){
  global $wpdb;

  // Países (términos de la taxonomía)
  $tax = 'country';
  $terms_total = (int) $wpdb->get_var( $wpdb->prepare("
    SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy=%s
  ", $tax) );

  // enabled = 1 (term meta)
  $enabled_total = (int) $wpdb->get_var( "
    SELECT COUNT(1) FROM {$wpdb->termmeta} tm
    JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
    WHERE tt.taxonomy = 'country' AND tm.meta_key='enabled' AND tm.meta_value='1'
  " );

  // Por continent (term meta)
  $continents = ['america','europa','asia','africa','oceania'];
  $by_cont = [];
  foreach ($continents as $c){
    $by_cont[$c] = (int) $wpdb->get_var( $wpdb->prepare("
      SELECT COUNT(1) FROM {$wpdb->termmeta} tm
      JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
      WHERE tt.taxonomy='country' AND tm.meta_key='continent' AND tm.meta_value=%s
    ", $c) );
  }

  // Tabla custom: estados/ciudades
  $table = $wpdb->prefix.'mc_geo_places';
  $states = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE type='state'");
  $cities = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE type='city'");

  // Flags
  $flags = mcgeo_count_flags();

  return [
    'countries_total' => $terms_total,
    'countries_enabled'=> $enabled_total,
    'by_continent' => $by_cont,
    'states_total' => $states,
    'cities_total' => $cities,
    'flags_total'  => $flags['total'],
    'flags_uploads'=> $flags['uploads_total'],
    'flags_plugin' => $flags['plugin_total'],
  ];
}


function mcgeo_admin_importer_page(){
  if (!current_user_can('manage_options')) return;
  $base = mcgeo_csv_base_dir();
  $stats = mcgeo_get_counts();


  if (isset($_POST['mcgeo_do_import_countries']) && check_admin_referer('mcgeo_import_countries')){
    $file = sanitize_text_field($_POST['countries_file'] ?? '');
    $file = $file ?: ($base . 'countries_selected_expanded.csv');
    $res = mcgeo_import_countries($file);
    if (is_wp_error($res)) mcgeo_admin_notice($res->get_error_message(), 'error');
    else mcgeo_admin_notice(sprintf(__('Imported/updated countries: %d', 'mcgeo'), $res));
  }

  if (isset($_POST['mcgeo_do_import_places']) && check_admin_referer('mcgeo_import_places')){
    $sf = sanitize_text_field($_POST['states_file'] ?? '');
    $cf = sanitize_text_field($_POST['cities_file'] ?? '');
    $sf = $sf ?: ($base . 'states_selected_expanded.csv');
    $cf = $cf ?: ($base . 'cities_selected_expanded.csv');
    $res = mcgeo_import_states_cities($sf, $cf);
    if (is_wp_error($res)) mcgeo_admin_notice($res->get_error_message(), 'error');
    else mcgeo_admin_notice(sprintf(__('States: %d | Cities: %d', 'mcgeo'), $res['states'], $res['cities']));
  }

 
  if (isset($_POST['mcgeo_do_import_translations']) && check_admin_referer('mcgeo_import_translations')){
    $tf = sanitize_text_field($_POST['translations_file'] ?? '');
    $tf = $tf ?: (mcgeo_csv_base_dir().'translations_countries.csv');
    $res = mcgeo_import_country_translations($tf);
    if (is_wp_error($res)) mcgeo_admin_notice($res->get_error_message(), 'error');
    else mcgeo_admin_notice(sprintf(__('Country translations updated: %d', 'mcgeo'), $res));
  }
  

  ?>
  <div class="wrap">
    <h1><?php _e('Geo Importer', 'mcgeo'); ?></h1>
    <p><?php _e('Place your CSV files in:', 'mcgeo'); ?> <code><?php echo esc_html($base); ?></code></p>
    <div class="notice notice-info" style="padding:12px">
    <h2 style="margin-top:0;">📊 <?php _e('Current Summary', 'mcgeo'); ?></h2>
    <ul style="columns:2; -webkit-columns:2; -moz-columns:2;">
      <li><strong><?php _e('Countries:', 'mcgeo'); ?></strong> <?php echo esc_html($stats['countries_total']); ?> (<?php _e('active:', 'mcgeo'); ?> <?php echo esc_html($stats['countries_enabled']); ?>)</li>
      <li><strong><?php _e('States:', 'mcgeo'); ?></strong> <?php echo esc_html($stats['states_total']); ?></li>
      <li><strong><?php _e('Cities:', 'mcgeo'); ?></strong> <?php echo esc_html($stats['cities_total']); ?></li>
      <li><strong><?php _e('Flags (total):', 'mcgeo'); ?></strong> <?php echo esc_html($stats['flags_total']); ?> — <?php _e('uploads:', 'mcgeo'); ?> <?php echo esc_html($stats['flags_uploads']); ?>, <?php _e('plugin:', 'mcgeo'); ?> <?php echo esc_html($stats['flags_plugin']); ?></li>
      <li><strong><?php _e('Continent (america):', 'mcgeo'); ?></strong> <?php echo esc_html($stats['by_continent']['america']); ?></li>
      <li><strong><?php _e('Continent (europa):', 'mcgeo'); ?></strong> <?php echo esc_html($stats['by_continent']['europa']); ?></li>
      <li><strong><?php _e('Continent (asia):', 'mcgeo'); ?></strong> <?php echo esc_html($stats['by_continent']['asia']); ?></li>
      <li><strong><?php _e('Continent (africa):', 'mcgeo'); ?></strong> <?php echo esc_html($stats['by_continent']['africa']); ?></li>
      <li><strong><?php _e('Continent (oceania):', 'mcgeo'); ?></strong> <?php echo esc_html($stats['by_continent']['oceania']); ?></li>
    </ul>
    <p style="margin:8px 0 0 0; opacity:.8">
      💡 <em><?php _e('Remember:', 'mcgeo'); ?></em> <?php _e('first import <strong>Countries</strong> (taxonomy), then <strong>States & Cities</strong> (table). Flags are read from <code>/uploads/mc-geo/flags/</code> and if not found, the plugin fallback is used.', 'mcgeo'); ?>
    </p>
    <p style="margin:8px 0 0 0; opacity:.8">
      💡 <em><?php _e('Countries:', 'mcgeo'); ?></em> <?php _e('some names are in English, for example <strong>United States</strong>', 'mcgeo'); ?>
    </p>
  </div>

    <h2><?php _e('1) Import Countries (country taxonomy)', 'mcgeo'); ?></h2>
    <form method="post">
      <?php wp_nonce_field('mcgeo_import_countries'); ?>
      <p>
        <label><?php _e('Countries CSV file', 'mcgeo'); ?></label><br>
        <input type="text" name="countries_file" class="regular-text" placeholder="<?php echo esc_attr($base.'countries_selected_expanded.csv'); ?>">
      </p>
      <p><button class="button button-primary" name="mcgeo_do_import_countries" value="1"><?php _e('Import Countries', 'mcgeo'); ?></button></p>
    </form>

    <hr>

    <h2><?php _e('2) Import States and Cities (custom table)', 'mcgeo'); ?></h2>
    <form method="post">
      <?php wp_nonce_field('mcgeo_import_places'); ?>
      <p>
        <label><?php _e('States CSV file', 'mcgeo'); ?></label><br>
        <input type="text" name="states_file" class="regular-text" placeholder="<?php echo esc_attr($base.'states_selected_expanded.csv'); ?>">
      </p>
      <p>
        <label><?php _e('Cities CSV file', 'mcgeo'); ?></label><br>
        <input type="text" name="cities_file" class="regular-text" placeholder="<?php echo esc_attr($base.'cities_selected_expanded.csv'); ?>">
      </p>
      <p><button class="button button-primary" name="mcgeo_do_import_places" value="1"><?php _e('Import States and Cities', 'mcgeo'); ?></button></p>
    </form>

    <hr>
<h2><?php _e('3) Import Translations (Countries)', 'mcgeo'); ?></h2>
<form method="post">
  <?php wp_nonce_field('mcgeo_import_translations'); ?>
  <p>
    <label><?php _e('translations_countries.csv file', 'mcgeo'); ?></label><br>
    <input type="text" name="translations_file" class="regular-text" placeholder="<?php echo esc_attr(mcgeo_csv_base_dir().'translations_countries.csv'); ?>">
  </p>
  <p><button class="button button-primary" name="mcgeo_do_import_translations" value="1"><?php _e('Import Translations', 'mcgeo'); ?></button></p>
</form>

  </div>
  <?php
}

// Ayuda contextual en la pantalla del importador
add_action('load-tools_page_mcgeo-importer', function () {
  $screen = get_current_screen();
  if (!$screen) return;

  $screen->add_help_tab([
    'id'      => 'mcgeo_help_overview',
    'title'   => __('How does MC Geo work?', 'mcgeo'),
    'content' =>
      '<p><strong>' . __('Quick Summary', 'mcgeo') . '</strong></p>'.
      '<ol>'.
      '<li><strong>' . __('Countries', 'mcgeo') . '</strong> = <code>country</code> ' . __('taxonomy (ISO-2 slug). This is where status, enabled, host_city, etc. go.', 'mcgeo') . '</li>'.
      '<li><strong>' . __('States and cities', 'mcgeo') . '</strong> = <code>wp_mc_geo_places</code> ' . __('table (not a taxonomy).', 'mcgeo') . '</li>'.
      '<li><strong>' . __('Flags', 'mcgeo') . '</strong> = ' . __('SVG in <code>/uploads/mc-geo/flags/{iso2}.svg</code> (fallback to plugin assets).', 'mcgeo') . '</li>'.
      '<li><strong>' . __('Import', 'mcgeo') . '</strong>: ' . __('first Countries (taxonomy), then States+Cities (table).', 'mcgeo') . '</li>'.
      '<li><strong>' . __('Forms', 'mcgeo') . '</strong>: ' . __('use REST <code>/mcgeo/v1/cities?country=co&q=xxx</code> for autocomplete.', 'mcgeo') . '</li>'.
      '</ol>'.
      '<p><em>' . __('Tip:', 'mcgeo') . '</em> ' . __('If you create a <strong>Country Page</strong> linked to the country, it will be displayed at <code>/pais/{iso2}</code>; otherwise, the taxonomy archive is used.', 'mcgeo') . '</p>'
  ]);

  $screen->set_help_sidebar(
    '<p><strong>' . __('Useful Paths', 'mcgeo') . '</strong></p>'.
    '<p>CSV: <code>/uploads/mc-geo/data/filtered/</code></p>'.
    '<p>Flags: <code>/uploads/mc-geo/flags/</code></p>'.
    '<p>REST: <code>/wp-json/mcgeo/v1/...</code></p>'.
    '<p>' . __('Flag attribution: Flagpedia / FlagCDN (CC BY 4.0)', 'mcgeo') . '</p>'
  );
});
