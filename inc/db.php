<?php
if (!defined('ABSPATH')) exit;

function mcgeo_install_db(){
  global $wpdb;
  $table = $wpdb->prefix . 'mc_geo_places';
  $charset = $wpdb->get_charset_collate();

  $sql = "CREATE TABLE $table (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    type ENUM('country','state','city') NOT NULL,
    country_iso2 CHAR(2) NULL,
    state_code VARCHAR(32) NULL,
    parent_id BIGINT UNSIGNED NULL,
    name VARCHAR(190) NOT NULL,
    slug VARCHAR(190) NOT NULL,
    normalized VARCHAR(190) NOT NULL,
    is_country_capital TINYINT(1) DEFAULT 0,
    is_state_capital   TINYINT(1) DEFAULT 0,
    lat DECIMAL(10,6) NULL,
    lng DECIMAL(10,6) NULL,
    status ENUM('official','pending') DEFAULT 'official',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    UNIQUE KEY uq_unique (type, country_iso2, state_code, slug),
    KEY idx_parent (parent_id),
    KEY idx_country (country_iso2),
    KEY idx_state (state_code),
    KEY idx_norm (normalized)
  ) $charset;";

  require_once ABSPATH . 'wp-admin/includes/upgrade.php';
  dbDelta($sql);
}

function mcgeo_normalize($s){
  $s = remove_accents(wp_strip_all_tags($s));
  $s = strtolower(trim($s));
  return preg_replace('/\s+/', ' ', $s);
}

function mcgeo_upsert_place($data){
  global $wpdb;
  $table = $wpdb->prefix . 'mc_geo_places';
  $defaults = [
    'type' => 'city', 'country_iso2'=>null, 'state_code'=>null, 'parent_id'=>null,
    'name'=>'', 'slug'=>'', 'normalized'=>'', 'is_country_capital'=>0, 'is_state_capital'=>0,
    'lat'=>null, 'lng'=>null, 'status'=>'official'
  ];
  $row = array_merge($defaults, $data);

  if (!$row['normalized']) $row['normalized'] = mcgeo_normalize($row['name']);
  if (!$row['slug'])       $row['slug']       = sanitize_title($row['name']);

  $exists = $wpdb->get_var($wpdb->prepare(
    "SELECT id FROM $table WHERE type=%s AND (country_iso2<=>%s) AND (state_code<=>%s) AND slug=%s",
    $row['type'], $row['country_iso2'], $row['state_code'], $row['slug']
  ));
  if ($exists) {
    $wpdb->update($table, [
      'parent_id' => $row['parent_id'],
      'name'      => $row['name'],
      'normalized'=> $row['normalized'],
      'is_country_capital' => (int)$row['is_country_capital'],
      'is_state_capital'   => (int)$row['is_state_capital'],
      'lat'       => $row['lat'],
      'lng'       => $row['lng'],
      'status'    => $row['status'],
    ], ['id' => $exists]);
    return (int)$exists;
  } else {
    $wpdb->insert($table, [
      'type'      => $row['type'],
      'country_iso2'=> $row['country_iso2'],
      'state_code'=> $row['state_code'],
      'parent_id' => $row['parent_id'],
      'name'      => $row['name'],
      'slug'      => $row['slug'],
      'normalized'=> $row['normalized'],
      'is_country_capital' => (int)$row['is_country_capital'],
      'is_state_capital'   => (int)$row['is_state_capital'],
      'lat'       => $row['lat'],
      'lng'       => $row['lng'],
      'status'    => $row['status'],
    ]);
    return (int)$wpdb->insert_id;
  }
}
