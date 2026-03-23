<?php
if (!defined('ABSPATH')) exit;

add_action('init', function () {
  $enabled_post_types = get_option('mcgeo_taxonomy_post_types');
  if($enabled_post_types === false){
    $enabled_post_types = ['country_page'];
  }
  register_taxonomy('country', $enabled_post_types, [
    'labels' => [
      'name'          => __('Countries', 'mcgeo'),
      'singular_name' => __('Country', 'mcgeo'),
    ],
    'public'            => true,
    'hierarchical'      => true,   // <-- esto da UI de selección (checkboxes)
    'show_ui'           => true,
    'show_admin_column' => true,
    'show_in_rest'      => true,
    'rewrite'           => ['slug' => 'pais', 'with_front' => false],
  ]);
}, 10);

// Add custom field to taxonomy
add_action('country_add_form_fields', function($taxonomy){
    ?>
    <div class="form-field">
        <label for="term_meta[custom_link]"><?php _e( 'Custom Link', 'mcgeo' ); ?></label>
        <input type="text" name="term_meta[custom_link]" id="term_meta[custom_link]" value="">
        <p class="description"><?php _e( 'If specified, the carousel will link to this URL instead of the default destination.', 'mcgeo' ); ?></p>
    </div>
    <?php
});

add_action('country_edit_form_fields', function($term, $taxonomy = ''){
    $custom_link = get_term_meta( $term->term_id, '_mcgeo_custom_link', true );
    ?>
    <tr class="form-field">
        <th scope="row" valign="top"><label for="term_meta[custom_link]"><?php _e( 'Custom Link', 'mcgeo' ); ?></label></th>
        <td>
            <input type="text" name="term_meta[custom_link]" id="term_meta[custom_link]" value="<?php echo esc_attr( $custom_link ); ?>">
            <p class="description"><?php _e( 'If specified, the carousel will link to this URL instead of the default destination.', 'mcgeo' ); ?></p>
        </td>
    </tr>
    <?php
});

// Save custom field
add_action('edit_term', function($term_id, $tt_id, $taxonomy){
    if ( isset( $_POST['term_meta'] ) ) {
        $t_id = $term_id;
        $term_meta = $_POST['term_meta'];
        if ( isset( $term_meta['custom_link'] ) ) {
            update_term_meta( $t_id, '_mcgeo_custom_link', esc_url_raw( $term_meta['custom_link'] ) );
        }
    }
}, 10, 3 );

add_action('create_term', function($term_id, $tt_id, $taxonomy){
    if ( isset( $_POST['term_meta'] ) ) {
        $t_id = $term_id;
        $term_meta = $_POST['term_meta'];
        if ( isset( $term_meta['custom_link'] ) ) {
            update_term_meta( $t_id, '_mcgeo_custom_link', esc_url_raw( $term_meta['custom_link'] ) );
        }
    }
}, 10, 3 );

