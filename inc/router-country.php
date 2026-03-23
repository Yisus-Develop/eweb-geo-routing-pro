<?php
if (!defined('ABSPATH')) exit;

add_action('template_redirect', function () {
  if (is_tax('country')) {
    $term = get_queried_object();
    if (!$term || empty($term->slug)) return;

    $iso2 = $term->slug;
    $page = get_posts([
      'post_type'   => 'country_page',
      'meta_key'    => '_mcgeo_iso2',
      'meta_value'  => $iso2,
      'post_status' => 'publish',
      'numberposts' => 1,
    ]);
    if ($page) {
      // Render single template for the found country_page in the same URL
      global $post;
      $post = $page[0];
      setup_postdata($post);
      status_header(200);
      $template = get_single_template();
      if (!$template) $template = get_index_template();
      include $template;
      wp_reset_postdata();
      exit;
    }
  }
});
