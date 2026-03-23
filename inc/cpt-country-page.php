<?php
if (!defined('ABSPATH')) exit;

add_action('init', function () {
  register_post_type('country_page', [
    'labels' => [
      'name' => __('Country Pages', 'mcgeo'),
      'singular_name' => __('Country Page', 'mcgeo'),
      'add_new_item' => __('Add New Country Page', 'mcgeo'),
      'edit_item' => __('Edit Country Page', 'mcgeo'),
    ],
    'public' => true,
    'show_in_menu' => true,
    'menu_position' => 20,
    'menu_icon' => 'dashicons-flag',
    'supports' => ['title','editor','thumbnail','excerpt','revisions'],
    'show_in_rest' => true,
    'has_archive' => false,
    'rewrite' => ['slug' => 'country-page', 'with_front' => false],
  ]);
});
