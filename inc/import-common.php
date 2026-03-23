<?php
if (!defined('ABSPATH')) exit;

function mcgeo_csv_base_dir(){
  $default = MCGEO_PATH . 'data/filtered/';
  $uploads = wp_upload_dir();
  $alt = trailingslashit($uploads['basedir']) . 'mc-geo/data/filtered/';
  $base = is_dir($alt) ? $alt : $default;
  return apply_filters('mcgeo_csv_base_dir', $base);
}

function mcgeo_csv_read($file, $required_cols = []){
  if (!file_exists($file)) return new WP_Error('csv_not_found', sprintf(__('CSV not found: %s', 'mcgeo'), $file));
  $fh = fopen($file, 'r');
  if (!$fh) return new WP_Error('csv_open', sprintf(__('Could not open: %s', 'mcgeo'), $file));

  $header = fgetcsv($fh);
  if (!$header) return new WP_Error('csv_header', sprintf(__('Missing header: %s', 'mcgeo'), $file));
  $map = array_flip($header);
  foreach ($required_cols as $col){
    if (!isset($map[$col])) return new WP_Error('csv_cols', sprintf(__('Missing column \'%s\' in %s', 'mcgeo'), $col, $file));
  }
  $rows = [];
  while (($r = fgetcsv($fh)) !== false){
    $row = [];
    foreach ($header as $i=>$col) $row[$col] = $r[$i] ?? '';
    $rows[] = $row;
  }
  fclose($fh);
  return $rows;
}

/** Import countries -> taxonomy country */
function mcgeo_import_countries($file){
  $rows = mcgeo_csv_read($file, ['iso2','name','lang_group','continent','enabled']);
  if (is_wp_error($rows)) return $rows;
  $count = 0;
  foreach ($rows as $r){
    $iso2 = strtolower(trim($r['iso2']??''));
    $name = trim($r['name']??'');
    if (!$iso2 || !$name) continue;

    $slug = sanitize_title($iso2);
    $term = get_term_by('slug', $slug, 'country');
    if (!$term){
      $res = wp_insert_term($name, 'country', ['slug' => $slug]);
      if (is_wp_error($res)) continue;
      $term_id = $res['term_id'];
    } else {
      $term_id = $term->term_id;
      wp_update_term($term_id, 'country', ['name' => $name]);
    }
    update_term_meta($term_id, 'iso2', $iso2);
    update_term_meta($term_id, 'lang_group', $r['lang_group']==='es'?'es':'global');
    update_term_meta($term_id, 'continent', $r['continent']);
    update_term_meta($term_id, 'enabled', (int)!!$r['enabled']);
    $count++;
  }
  return $count;
}

/** Import states + cities -> custom table */
function mcgeo_import_states_cities($states_file, $cities_file){
  global $wpdb;
  $states = mcgeo_csv_read($states_file, ['country_iso2','state_code','state_name']);
  if (is_wp_error($states)) return $states;
  $cities = mcgeo_csv_read($cities_file, ['country_iso2','city_name']);
  if (is_wp_error($cities)) return $cities;

  $state_ids = [];

  foreach ($states as $s){
    $country = strtolower(trim($s['country_iso2']??''));
    $scode   = trim($s['state_code']??'') ?: null;
    $sname   = trim($s['state_name']??'');
    if (!$country || !$sname) continue;

    $sid = mcgeo_upsert_place([
      'type' => 'state',
      'country_iso2' => $country,
      'state_code'   => $scode,
      'name' => $sname,
      'slug' => sanitize_title($sname),
      'normalized' => mcgeo_normalize($sname),
      'status' => 'official',
    ]);
    $key = $country . '||' . ($scode ?: md5($sname));
    $state_ids[$key] = $sid;
  }

  $inserted = 0;
  foreach ($cities as $c){
    $country = strtolower(trim($c['country_iso2']??''));
    $scode   = isset($c['state_code']) ? trim($c['state_code']) : null;
    $cname   = trim($c['city_name']??'');
    if (!$country || !$cname) continue;

    $is_cc = isset($c['is_country_capital']) && preg_match('/^(1|true)$/i', $c['is_country_capital']);
    $is_sc = isset($c['is_state_capital'])   && preg_match('/^(1|true)$/i', $c['is_state_capital']);

    $sid = null;
    if ($scode){
      $k1 = $country . '||' . $scode;
      if (isset($state_ids[$k1])) $sid = $state_ids[$k1];
    }
    if (!$sid && isset($c['state_name']) && $c['state_name']!=='') {
      $k2 = $country . '||' . md5(trim($c['state_name']));
      if (isset($state_ids[$k2])) $sid = $state_ids[$k2];
    }

    mcgeo_upsert_place([
      'type' => 'city',
      'country_iso2' => $country,
      'state_code'   => $scode ?: null,
      'parent_id'    => $sid,
      'name'         => $cname,
      'slug'         => sanitize_title($cname),
      'normalized'   => mcgeo_normalize($cname),
      'is_country_capital' => $is_cc ? 1 : 0,
      'is_state_capital'   => $is_sc ? 1 : 0,
      'lat' => isset($c['lat']) ? (float)$c['lat'] : null,
      'lng' => isset($c['lng']) ? (float)$c['lng'] : null,
      'status' => 'official',
    ]);
    $inserted++;
  }
  return ['states'=>count($states), 'cities'=>$inserted];
}


/** Import country translations -> table mc_geo_names (place_type=country) */
function mcgeo_import_country_translations($file){
  global $wpdb;
  $rows = mcgeo_csv_read($file, ['iso2']); // solo exige iso2; el resto son name_*
  if (is_wp_error($rows)) return $rows;

  $table = $wpdb->prefix.'mc_geo_names';
  $updated = 0;

  // mapea encabezados a idiomas
  $langs_map = [
    'name_en'    => 'en',
    'name_es'    => 'es',
    'name_pt_br' => 'pt-br',
    'name_pt_pt' => 'pt-pt',
    'name_fr'    => 'fr',
    'name_de'    => 'de',
    'name_it'    => 'it',
    'name_ru'    => 'ru',
    'name_nl'    => 'nl',
    'name_zh'    => 'zh',
  ];

  foreach ($rows as $r){
    $iso2 = strtolower(trim($r['iso2'] ?? ''));
    if (!$iso2) continue;

    foreach ($langs_map as $col => $lang){
      if (!array_key_exists($col, $r)) continue;
      $name = trim((string)$r[$col]);
      if ($name === '') continue;

      // UPSERT
      $wpdb->query( $wpdb->prepare("
        INSERT INTO {$table} (place_type, ref_key, lang, name)
        VALUES ('country', %s, %s, %s)
        ON DUPLICATE KEY UPDATE name=VALUES(name)
      ", $iso2, $lang, $name) );

      $updated++;
    }
  }

  return $updated;
}
