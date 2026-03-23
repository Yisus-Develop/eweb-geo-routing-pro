<?php
if (!defined('ABSPATH')) exit;

/**
 * Carrusel por grupos:
 * - Desktop: slides de 8 (grid 4x2)
 * - Móvil:   slides de 4 (fila 4)
 */
function mcgeo_render_carrusel_html($items, $withLink, $total, $slides, $space, $cols) {
  ob_start();
  $gap = is_numeric($space) ? (int)$space : 16;

  // helper card
  $render_card = function($it) use ($withLink){
    $name     = (string)($it['name'] ?? '');
    $flag_url = !empty($it['flag']) ? $it['flag'] : '';
    $link_ok  = isset($it['link']) && !is_wp_error($it['link']) && !empty($it['link']);
    $has_link = $withLink && $link_ok;

    if ($has_link) {
      echo '<a class="mcgeo-card" href="'.esc_url($it['link']).'" target="_blank" rel="noopener">';
    } else {
      echo '<div class="mcgeo-card" role="group" aria-label="'.esc_attr($name).'">';
    }

    echo '<div class="mcgeo-flag">';
    if ($flag_url) {
      echo '<img class="mcgeo-flag-img" src="'.esc_url($flag_url).'" alt="'.esc_attr($name).'" loading="lazy" decoding="async" />';
    }
    echo '</div>';
    echo '<div class="mcgeo-name">'.esc_html($name).'</div>';

    echo $has_link ? '</a>' : '</div>';
  };

  // helper para agrupar en chunks
  $chunk = function(array $arr, int $size) {
    $out = []; $tmp = [];
    foreach ($arr as $i => $it) {
      $tmp[] = $it;
      if (count($tmp) === $size) { $out[] = $tmp; $tmp = []; }
    }
    if ($tmp) $out[] = $tmp;
    return $out;
  };

  // ===== Desktop: grupos de 8 (4x2)
  $groups_desktop = $chunk($items, 8);
  ?>
  <div class="mcgeo-swiper mcgeo-swiper--desk" data-space="<?php echo (int)$gap; ?>">
    <div class="swiper">
      <div class="swiper-wrapper">
        <?php foreach ($groups_desktop as $g): ?>
          <div class="swiper-slide">
            <div class="mcgeo-group mcgeo-group--desk" style="gap:<?php echo (int)$gap; ?>px">
              <?php foreach ($g as $it) $render_card($it); ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="mcgeo-nav">
      <button class="mcgeo-prev" aria-label="<?php _e('Previous', 'mcgeo'); ?>">◀</button>
      <button class="mcgeo-next" aria-label="<?php _e('Next', 'mcgeo'); ?>">▶</button>
    </div>
  </div>

  <?php
  // ===== Móvil: grupos de 4 (fila de 4)
  $groups_mobile = $chunk($items, 2);
  ?>
  <div class="mcgeo-swiper mcgeo-swiper--mob" data-space="<?php echo (int)$gap; ?>">
    <div class="swiper">
      <div class="swiper-wrapper">
        <?php foreach ($groups_mobile as $g): ?>
          <div class="swiper-slide">
            <div class="mcgeo-group mcgeo-group--mob" style="gap:<?php echo (int)$gap; ?>px">
              <?php foreach ($g as $it) $render_card($it); ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="mcgeo-nav">
      <button class="mcgeo-prev" aria-label="<?php _e('Previous', 'mcgeo'); ?>">◀</button>
      <button class="mcgeo-next" aria-label="<?php _e('Next', 'mcgeo'); ?>">▶</button>
    </div>
  </div>
  <?php

  return ob_get_clean();
}
