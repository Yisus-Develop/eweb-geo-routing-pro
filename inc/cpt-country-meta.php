<?php
if (!defined('ABSPATH')) exit;

add_action('add_meta_boxes', function(){
  add_meta_box('mcgeo_country_link', __('Link Country (ISO-2)', 'mcgeo'),
    function($post){
      $iso2 = get_post_meta($post->ID, '_mcgeo_iso2', true) ?: '';
      echo '<input type="text" name="mcgeo_iso2" value="'.esc_attr($iso2).'" class="regular-text" placeholder="co, es, mx" />';
      echo '<p class="description">'.__('ISO-2 slug of the country registered in the `country` taxonomy.', 'mcgeo').'</p>';
    },
    'country_page','side','high'
  );
});

add_action('save_post_country_page', function($post_id){
  if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
  if (!current_user_can('edit_post', $post_id)) return;
  if (isset($_POST['mcgeo_iso2'])) {
    update_post_meta($post_id, '_mcgeo_iso2', strtolower(sanitize_text_field($_POST['mcgeo_iso2'])));
  }
});
