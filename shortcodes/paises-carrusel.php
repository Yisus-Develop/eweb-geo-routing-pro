<?php
  if (!defined('ABSPATH')) exit;

  /**
   * [mcgeo_paises_carrusel status="local|initialized|seeding|staging" slides="5" space="16"
  orderby="rank|name" link="auto|0|1"]
   * - link="auto" respects global option; "1" forces link; "0" forces no link
   */
  add_shortcode('mcgeo_paises_carrusel', function($atts){
    // Include the view file
    require_once __DIR__ . '/views/paises-carrusel-display.php';

    $a = shortcode_atts([
      'status'  => 'initialized',
      'slides'  => '5',
      'space'   => '16',
      'orderby' => 'rank',
      'link'    => 'auto',
    ], $atts, 'mcgeo_paises_carrusel');

    // 1) Enqueue assets only when shortcode is used
    static $mcgeo_assets_enqueued = false;
    if (!$mcgeo_assets_enqueued) {
      $css = MCGEO_URL . 'assets/css/mcgeo-carrusel.css';
      $js  = MCGEO_URL . 'assets/js/mcgeo-carrusel.js';
      $css_ver = @filemtime( MCGEO_PATH . 'assets/css/mcgeo-carrusel.css' ) ?: '1.0';
      $js_ver  = @filemtime( MCGEO_PATH . 'assets/js/mcgeo-carrusel.js' ) ?: '1.0';
      wp_enqueue_style('mcgeo-carrusel', $css, [], $css_ver);
      wp_enqueue_script('mcgeo-carrusel', $js, [], $js_ver, true);
      $mcgeo_assets_enqueued = true;
    }

    // 2) Global options (from admin)
    $default_status = get_option('mcgeo_default_status', 'staging');
    $links_enabled  = get_option('mcgeo_links_enabled', '0') === '1';

    // 3) Get enabled countries
    $terms = get_terms([
      'taxonomy'   => 'country',
      'hide_empty' => false,
      'meta_query' => [['key'=>'enabled','value'=>'1']],
      'number'     => 0
    ]);
    if (is_wp_error($terms) || empty($terms)) {
      return '<div class="mcgeo-empty">' . __('No countries available.', 'mcgeo') . '</div>';
    }

    $wanted = strtolower($a['status']);
    $valid  = ['staging','local','initialized','seeding'];

    $items = [];
    foreach ($terms as $t) {
      $st = get_term_meta($t->term_id, 'status', true);
      if (!$st && function_exists('get_field')) {
        $acfVal = get_field('status', $t);
        if (is_array($acfVal)) {
          $st = $acfVal['value'] ?? ($acfVal['status'] ?? reset($acfVal));
        } else {
          $st = $acfVal;
        }
      }
      $st = strtolower(trim((string)$st));
      if (!$st || !in_array($st,$valid,true)) {
        // if it has no valid status, use the default from settings (without saving it)
        $st = $default_status;
      }
      if ($st !== $wanted) continue;

      $iso2 = $t->slug;
      $display_name = function_exists('mcgeo_country_translated_name')
        ? mcgeo_country_translated_name($iso2, $t->name)   // uses translation
        : $t->name;
        $term_id = $t->term_id;

        // 1) Leer posibles fuentes
        $acf_link   = function_exists('get_field') ? get_field('mc_country_link', 'country_' . $term_id) : '';
        $meta_link1 = get_term_meta($term_id, 'mc_country_link', true);
        $meta_link2 = get_term_meta($term_id, '_mcgeo_custom_link', true);
        
        // 2) Elegir el primero con valor
        $raw_link = $acf_link ?: ($meta_link1 ?: $meta_link2);
        
        // 3) Normalizar (https, relativas, mailto/tel)
        if (is_string($raw_link)) {
          $raw_link = trim($raw_link);
          if ($raw_link !== '') {
            $scheme = parse_url($raw_link, PHP_URL_SCHEME);
            if (!$scheme) {
              if (strpos($raw_link, '//') === 0) {
                // ok
              } elseif (preg_match('~^www\.~i', $raw_link)) {
                $raw_link = 'https://' . $raw_link;
              } elseif (substr($raw_link, 0, 1) === '/') {
                $raw_link = home_url($raw_link);
              } elseif (!preg_match('~^(mailto:|tel:)~i', $raw_link)) {
                $raw_link = preg_match('~^[a-z0-9\-\._]+(\.[a-z0-9\-\._]+)+(/.*)?$~i', $raw_link)
                  ? 'https://' . $raw_link
                  : home_url('/' . ltrim($raw_link, '/'));
              }
            }
          }
        }
        
       
// 4) Final: si no hay personalizado, usa el link fijo
$link = $raw_link && $raw_link !== ''
? esc_url($raw_link)
: 'https://marschallenge.space/participar/como-participar/';

$items[] = [
'term' => $t,
'iso2' => $iso2,
'name' => $display_name,
'flag' => function_exists('mcgeo_flag_url') ? mcgeo_flag_url($iso2) : '',
'link' => $link,
'rank' => intval(get_term_meta($t->term_id, 'order_rank', true) ?: 999999),
];

        
    }

    if (!$items) return '<div class="mcgeo-empty">' . __('No countries for this status.', 'mcgeo') .
  '</div>';

    // Order
    if ($a['orderby'] === 'name') {
      usort($items, fn($x,$y)=> strcasecmp($x['name'],$y['name']));
    } else {
      usort($items, function($x,$y){
        if ($x['rank'] === $y['rank']) return strcasecmp($x['name'],$y['name']);
        return ($x['rank'] < $y['rank']) ? -1 : 1;
      });
    }

    $slides = max(1, intval($a['slides']));
    $space  = max(0, intval($a['space']));

    // resolve if link is enabled
    $withLink = $links_enabled;
    if ($a['link'] === '1') $withLink = true;
    if ($a['link'] === '0') $withLink = false;

    $total = count($items);
    $cols = 0; // Initialize $cols for the view function

    // Call the rendering function from the view file
    return mcgeo_render_carrusel_html($items, $withLink, $total, $slides, $space, $cols);
  });