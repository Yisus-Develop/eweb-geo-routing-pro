<?php
/**
 * Plugin Name: EWEB Geo Routing Pro
 * Description: Advanced Country (ISO-2) Routing System with Flags engine, Custom DB for States/Cities, CSV Importers, and REST API integration for dynamic forms. Part of the EWEB Plugin Suite.
 * Version: 1.5.0
 * Author: Yisus Develop
 * Author URI: https://github.com/Yisus-Develop
 * Plugin URI: https://enlaweb.co/
 * Text Domain: eweb-geo-routing-pro
 * Domain Path: /languages
 * License: GPL v2 or later
 * 
 * EWEB Geo Routing Pro - Developed by Yisus Develop
 */

if (!defined('ABSPATH')) exit;

/**
 * Requirements Check
 */
function eweb_geo_routing_check_requirements() {
    if (version_compare(PHP_VERSION, '8.1', '<')) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>EWEB Geo Routing Pro requires PHP 8.1 or higher.</p></div>';
        });
        return false;
    }
    return true;
}

if (!eweb_geo_routing_check_requirements()) {
    return;
}

define('MCGEO_VERSION', '1.5.0');
define('MCGEO_PATH', plugin_dir_path(__FILE__));
define('MCGEO_URL',  plugin_dir_url(__FILE__));

// Initialize GitHub Updater
if (is_admin()) {
    $updater_file = MCGEO_PATH . 'inc/class-eweb-github-updater.php';
    if (file_exists($updater_file)) {
        require_once $updater_file;
        new EWEB_GitHub_Updater(__FILE__, 'Yisus-Develop', 'eweb-geo-routing-pro');
    }
}

// i18n
add_action('plugins_loaded', function(){
  load_plugin_textdomain('mcgeo', false, dirname(plugin_basename(__FILE__)) . '/languages/');
});

// Ensure uploads folders exist on activation
function mcgeo_ensure_uploads_dirs(){
  $uploads = wp_upload_dir();
  if (!empty($uploads['basedir'])) {
    $base = trailingslashit($uploads['basedir']) . 'mc-geo/';
    $flags = $base . 'flags/';
    $data  = $base . 'data/filtered/';
    if (!file_exists($base))  wp_mkdir_p($base);
    if (!file_exists($flags)) wp_mkdir_p($flags);
    if (!file_exists($data))  wp_mkdir_p($data);
    // drop index.php files
    if (file_exists($base))  @file_put_contents($base.'index.php', "<?php if (!defined('ABSPATH')) exit;");
    if (file_exists($flags)) @file_put_contents($flags.'index.php', "<?php if (!defined('ABSPATH')) exit;");
    $datadir = dirname($data);
    if (file_exists($datadir)) @file_put_contents($datadir.'/index.php', "<?php if (!defined('ABSPATH')) exit;");
    if (file_exists($data))  @file_put_contents($data.'index.php', "<?php if (!defined('ABSPATH')) exit;");
  }
}

require_once MCGEO_PATH . 'inc/tax-country.php';
require_once MCGEO_PATH . 'inc/flags.php';
require_once MCGEO_PATH . 'inc/db.php';
require_once MCGEO_PATH . 'inc/import-common.php';
require_once MCGEO_PATH . 'inc/rest.php';
require_once MCGEO_PATH . 'inc/admin.php';
require_once MCGEO_PATH . 'inc/cpt-country-page.php';
require_once MCGEO_PATH . 'inc/cpt-country-meta.php';
require_once MCGEO_PATH . 'inc/router-country.php';
require_once MCGEO_PATH . 'inc/acf-host-city.php';
require_once MCGEO_PATH . 'inc/helpers.php';
require_once MCGEO_PATH . 'inc/settings.php';



if (defined('WP_CLI') && WP_CLI) {
  require_once MCGEO_PATH . 'inc/import-cli.php';
}

// Autocargar todos los shortcodes desde /shortcodes/
foreach (glob(MCGEO_PATH . 'shortcodes/*.php') as $file) {
  require_once $file;
}


register_activation_hook(__FILE__, function(){
  mcgeo_install_db();
  mcgeo_ensure_uploads_dirs();
});
