<?php
/**
 * Admin File Add Page Management
 * @package Yet_Another_Download_List
 */

defined('ABSPATH') || exit;

class YADL_Admin {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'modify_menu'), 999);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_action('admin_post_yadl_save_file', array(__CLASS__, 'handle_save'));
        add_action('wp_ajax_yadl_update_order', array(__CLASS__, 'update_order'));
        add_action('restrict_manage_posts', array(__CLASS__, 'add_list_filter'));
        add_action('parse_query', array(__CLASS__, 'handle_filter_logic'));
    }

    public static function modify_menu() {
        remove_submenu_page('edit.php?post_type=yadl_download', 'post-new.php?post_type=yadl_download');
        add_submenu_page(
            'edit.php?post_type=yadl_download', 
            __('Add New File', 'yet-another-download-list'), 
            __('Add New File', 'yet-another-download-list'), 
            'manage_options', 
            'yadl-add-new', 
            array(__CLASS__, 'render_add_page')
        );
    }

    public static function enqueue_assets($hook) {
        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_style('yadl-admin-css', YADL_URL . 'assets/css/admin.css', array(), YADL_VERSION);
        wp_enqueue_script('yadl-admin-js', YADL_URL . 'assets/js/admin.js', array('jquery'), YADL_VERSION, true);

        // GÜVENLİK GÜNCELLEMESİ: Nonce (Güvenlik Anahtarı) eklendi
        wp_localize_script('yadl-admin-js', 'yadl_i18n', array(
            'title_modern'  => __('Modern Card Settings', 'yet-another-download-list'),
            'title_minimal' => __('Minimal List Settings', 'yet-another-download-list'),
            'title_table'   => __('Corporate Table Settings', 'yet-another-download-list'),
            'nonce'         => wp_create_nonce('yadl_admin_action_nonce') // AJAX güvenliği için
        ));
    }

    public static function add_list_filter() {
        global $typenow;
        if ($typenow === 'yadl_download') {
            $parent_slug = isset($_GET['yadl_parent_filter']) ? $_GET['yadl_parent_filter'] : '';

            wp_dropdown_categories(array(
                'show_option_all' => __('All Main Categories', 'yet-another-download-list'),
                'taxonomy'        => 'yadl_category',
                'name'            => 'yadl_parent_filter', 
                'value_field'     => 'slug',
                'parent'          => 0,
                'selected'        => $parent_slug,
                'hierarchical'    => true,
                'hide_empty'      => true,
                'id'              => 'yadl-admin-parent-filter' 
            ));

            if ($parent_slug) {
                $parent_term = get_term_by('slug', $parent_slug, 'yadl_category');
                if ($parent_term) {
                    wp_dropdown_categories(array(
                        'show_option_all' => __('All Subcategories', 'yet-another-download-list'),
                        'taxonomy'        => 'yadl_category',
                        'name'            => 'yadl_category', 
                        'value_field'     => 'slug',
                        'parent'          => $parent_term->term_id,
                        'selected'        => isset($_GET['yadl_category']) ? $_GET['yadl_category'] : '',
                        'hide_empty'      => true,
                        'show_option_none' => false
                    ));
                }
            }
        }
    }

    public static function handle_filter_logic($query) {
        global $pagenow, $typenow;
        if (is_admin() && $pagenow === 'edit.php' && $typenow === 'yadl_download') {
            if (isset($_GET['yadl_parent_filter']) && $_GET['yadl_parent_filter'] !== '' && (empty($_GET['yadl_category']) || $_GET['yadl_category'] === '0')) {
                $query->query_vars['yadl_category'] = $_GET['yadl_parent_filter'];
            }
        }
    }

    public static function render_add_page() {
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <h1 class="wp-heading-inline"><?php _e('Add New File', 'yet-another-download-list'); ?></h1>
            <hr class="wp-header-end">
            
            <form action="<?php echo admin_url('admin-post.php'); ?>" method="post" class="yadl-minimal-form">
                <input type="hidden" name="action" value="yadl_save_file">
                <?php wp_nonce_field('yadl_secure_save', 'yadl_nonce'); ?>
                
                <div class="yadl-grid-layout">
                    <div class="yadl-main-content">
                        <div class="yadl-card">
                            <div class="yadl-field-row">
                                <label for="file_title"><?php _e('File Title', 'yet-another-download-list'); ?></label>
                                <input type="text" id="file_title" name="file_title" placeholder="<?php esc_attr_e('Enter a name for the file...', 'yet-another-download-list'); ?>" required>
                            </div>
                            
                            <div class="yadl-field-row">
                                <label for="yadl_file_url"><?php _e('File Selection', 'yet-another-download-list'); ?></label>
                                <div class="yadl-upload-group">
                                    <input type="text" id="yadl_file_url" name="file_url" placeholder="<?php esc_attr_e('File URL will appear here...', 'yet-another-download-list'); ?>" readonly>
                                    <button type="button" class="button button-secondary" id="yadl_upload_btn">
                                        <span class="dashicons dashicons-cloud-upload"></span> <?php _e('Select File', 'yet-another-download-list'); ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="yadl-side-content">
                        <div class="yadl-card">
                            <div class="yadl-field-row">
                                <label for="file_category"><?php _e('Category', 'yet-another-download-list'); ?></label>
                                <?php wp_dropdown_categories(array(
                                    'taxonomy'     => 'yadl_category',
                                    'name'         => 'file_category',
                                    'hide_empty'   => false,
                                    'hierarchical' => true,
                                    'class'        => 'yadl-select-full',
                                    'show_option_none' => __('Select Category', 'yet-another-download-list')
                                )); ?>
                            </div>
                            
                            <div class="yadl-field-row">
                                <label for="file_lang"><?php _e('File Language', 'yet-another-download-list'); ?></label>
                                <input type="text" name="file_lang" placeholder="<?php esc_attr_e('Ex: English', 'yet-another-download-list'); ?>">
                            </div>

                            <div class="yadl-action-row">
                                <button type="submit" class="button button-primary button-large yadl-submit-btn">
                                    <?php _e('Publish File', 'yet-another-download-list'); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }

    public static function handle_save() {
        // GÜVENLİK KONTROLÜ: Nonce Kontrolü
        if (!isset($_POST['yadl_nonce']) || !wp_verify_nonce($_POST['yadl_nonce'], 'yadl_secure_save')) {
            wp_die(__('Security check failed', 'yet-another-download-list'));
        }

        // GÜVENLİK KONTROLÜ: Yetki Kontrolü
        if (!current_user_can('edit_posts')) {
            wp_die(__('You are not allowed to edit posts.', 'yet-another-download-list'));
        }

        $id = wp_insert_post(array('post_title'=>sanitize_text_field($_POST['file_title']),'post_type'=>'yadl_download','post_status'=>'publish'));
        
        if ($id && !is_wp_error($id)) {
            update_post_meta($id, '_yadl_file_url', esc_url_raw($_POST['file_url']));
            update_post_meta($id, '_yadl_file_lang', sanitize_text_field($_POST['file_lang']));
            if(isset($_POST['file_category'])) {
                wp_set_post_terms($id, array((int)$_POST['file_category']), 'yadl_category');
            }
        }
        
        wp_redirect(admin_url('edit.php?post_type=yadl_download')); exit;
    }

    public static function update_order() {
        // GÜVENLİK KONTROLÜ: AJAX Nonce Kontrolü
        check_ajax_referer('yadl_admin_action_nonce', 'security');

        // GÜVENLİK KONTROLÜ: Yetki Kontrolü
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(__('Permission denied', 'yet-another-download-list'));
        }

        if (isset($_POST['order'])) {
            foreach ($_POST['order'] as $index => $id) { 
                wp_update_post(array('ID'=>(int)$id, 'menu_order'=>$index)); 
            }
            wp_send_json_success();
        }
        wp_send_json_error(__('No order data provided', 'yet-another-download-list'));
    }
}
YADL_Admin::init();