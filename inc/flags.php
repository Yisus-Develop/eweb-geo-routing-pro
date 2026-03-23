<?php
if (!defined('ABSPATH')) exit;

function mcgeo_iso2_emoji_flag($iso2){
  $iso2 = strtoupper(sanitize_text_field($iso2));
  if (!preg_match('/^[A-Z]{2}$/', $iso2)) return null;
  $a = 0x1F1E6 + (ord($iso2[0]) - ord('A'));
  $b = 0x1F1E6 + (ord($iso2[1]) - ord('A'));
  return mb_convert_encoding('&#'.$a.';', 'UTF-8', 'HTML-ENTITIES')
       . mb_convert_encoding('&#'.$b.';', 'UTF-8', 'HTML-ENTITIES');
}

function mcgeo_flag_url($iso2){
  $iso2 = strtolower(sanitize_text_field($iso2));
  // Look in uploads first
  $uploads = wp_upload_dir();
  if (!empty($uploads['basedir'])) {
    $up_file = trailingslashit($uploads['basedir']) . 'mc-geo/flags/'.$iso2.'.svg';
    if (file_exists($up_file)) {
      return trailingslashit($uploads['baseurl']) . 'mc-geo/flags/'.$iso2.'.svg';
    }
  }
  // Fallback to plugin assets
  $plugin_file = MCGEO_PATH . 'assets/flags/'.$iso2.'.svg';
  if (file_exists($plugin_file)) {
    return MCGEO_URL . 'assets/flags/'.$iso2.'.svg';
  }
  return null;
}
