<?php
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function(){
  add_submenu_page('tools.php',__('MC Geo – Settings', 'mcgeo'),__('MC Geo – Settings', 'mcgeo'),'manage_options','mcgeo-settings','mcgeo_settings_page');
});

add_action('admin_init', function(){
  register_setting('mcgeo_settings','mcgeo_default_status');
  register_setting('mcgeo_settings','mcgeo_links_enabled');
  register_setting('mcgeo_settings','mcgeo_taxonomy_post_types');
});

function mcgeo_settings_page(){
  if (!current_user_can('manage_options')) return;

  // botón: rellenar status por defecto donde falte
  if (isset($_POST['mcgeo_fill_default_status']) && check_admin_referer('mcgeo_fill_default_status')) {
    global $wpdb;
    $def = get_option('mcgeo_default_status','staging');
    $wpdb->query( $wpdb->prepare("
      INSERT INTO {$wpdb->termmeta} (term_id, meta_key, meta_value)
      SELECT tt.term_id, 'status', %s
      FROM {$wpdb->term_taxonomy} tt
      LEFT JOIN {$wpdb->termmeta} tm ON tm.term_id=tt.term_id AND tm.meta_key='status'
      WHERE tt.taxonomy='country' AND tm.meta_id IS NULL
    ", $def) );
    echo '<div class="notice notice-success"><p>' . __('Default status assigned to countries without a status.', 'mcgeo') . '</p></div>';
  }

  $def = get_option('mcgeo_default_status','staging');
  $links = get_option('mcgeo_links_enabled','0');
  $enabled_post_types = get_option('mcgeo_taxonomy_post_types', []);
  if(empty($enabled_post_types)){
    echo '<div class="notice notice-warning"><p><strong>' . __('MC Geo:', 'mcgeo') . '</strong> ' . __('To get started, select the content types where you want to enable the country taxonomy.', 'mcgeo') . '</p></div>';
  }
?>
  <div class="wrap">
    <h1><?php _e('MC Geo — Settings', 'mcgeo'); ?></h1>
    <form method="post" action="options.php">
      <?php settings_fields('mcgeo_settings'); ?>
      <table class="form-table" role="presentation">
        <tr>
          <th scope="row"><label for="mcgeo_default_status"><?php _e('Default Status', 'mcgeo'); ?></label></th>
          <td>
            <select name="mcgeo_default_status" id="mcgeo_default_status">
              <?php foreach (['staging'=>__('Staging (initial)', 'mcgeo'),'initialized'=>__('Initialized', 'mcgeo'),'local'=>__('Local Section', 'mcgeo'),'seeding'=>__('Seeding', 'mcgeo')] as $val=>$label): ?>
                <option value="<?php echo esc_attr($val); ?>" <?php selected($def,$val); ?>><?php echo esc_html($label); ?></option>
              <?php endforeach; ?>
            </select>
            <p class="description"><?php _e('If a country has no status, it will be treated as this value.', 'mcgeo'); ?></p>
          </td>
        </tr>
        <tr>
          <th scope="row"><?php _e('Links on cards', 'mcgeo'); ?></th>
          <td>
            <label><input type="checkbox" name="mcgeo_links_enabled" value="1" <?php checked($links,'1'); ?>> <?php _e('Enable links by default', 'mcgeo'); ?></label>
            <p class="description"><?php _e('The shortcode accepts <code>link="0|1|auto"</code> to override per page.', 'mcgeo'); ?></p>
          </td>
        </tr>
        <tr>
          <th scope="row"><?php _e('Enable taxonomy on...', 'mcgeo'); ?></th>
          <td>
            <?php
            $post_types = get_post_types( [ 'public' => true ], 'objects' );
            $enabled_post_types = get_option('mcgeo_taxonomy_post_types', []);
            foreach ($post_types as $post_type) {
              if ($post_type->name === 'attachment') continue;
              $checked = in_array($post_type->name, $enabled_post_types) ? 'checked' : '';
              echo "<label style='margin-right: 15px;'><input type='checkbox' name='mcgeo_taxonomy_post_types[]' value='{$post_type->name}' {$checked}> {$post_type->label}</label>";
            }
            ?>
            <p class="description"><?php _e('Select the content types where the country taxonomy will appear.', 'mcgeo'); ?></p>
          </td>
        </tr>
      </table>
      <?php submit_button(); ?>
    </form>

    <hr>
    <h2><?php _e('Utilities', 'mcgeo'); ?></h2>
    <form method="post">
      <?php wp_nonce_field('mcgeo_fill_default_status'); ?>
      <p><button class="button button-secondary" name="mcgeo_fill_default_status" value="1"><?php _e('Fill default status where missing', 'mcgeo'); ?></button></p>
    </form>
  </div>
  <?php
}
