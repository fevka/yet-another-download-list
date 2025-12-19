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
        add_submenu_page('edit.php?post_type=yadl_download', 'Add New File', 'Add New File', 'manage_options', 'yadl-add-new', array(__CLASS__, 'render_add_page'));
    }

    public static function enqueue_assets($hook) {
        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_style('yadl-admin-css', YADL_URL . 'assets/css/admin.css', array(), YADL_VERSION);
        wp_enqueue_script('yadl-admin-js', YADL_URL . 'assets/js/admin.js', array('jquery'), YADL_VERSION, true);
    }

    public static function add_list_filter() {
        global $typenow;
        if ($typenow === 'yadl_download') {
            $parent_slug = isset($_GET['yadl_parent_filter']) ? $_GET['yadl_parent_filter'] : '';

            // 1. Ana Kategori Dropdown (Sadece Parent=0)
            wp_dropdown_categories(array(
                'show_option_all' => 'All Main Categories',
                'taxonomy'        => 'yadl_category',
                'name'            => 'yadl_parent_filter', // Özel isim
                'value_field'     => 'slug',
                'parent'          => 0,
                'selected'        => $parent_slug,
                'hierarchical'    => true,
                'hide_empty'      => true,
                'id'              => 'yadl-admin-parent-filter' // JS'in yakalaması için ID
            ));

            // 2. Alt Kategori Dropdown (Eğer Ana Kategori seçiliyse)
            if ($parent_slug) {
                $parent_term = get_term_by('slug', $parent_slug, 'yadl_category');
                if ($parent_term) {
                    wp_dropdown_categories(array(
                        'show_option_all' => 'All Subcategories',
                        'taxonomy'        => 'yadl_category',
                        'name'            => 'yadl_category', // WP'nin otomatik tanıması için native isim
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

    // Filtreleme Mantığını İşle
    public static function handle_filter_logic($query) {
        global $pagenow, $typenow;
        if (is_admin() && $pagenow === 'edit.php' && $typenow === 'yadl_download') {
            // Eğer Ana Kategori seçili ama Alt Kategori "Tümü" ise, Ana Kategoriyi filtrele
            if (isset($_GET['yadl_parent_filter']) && $_GET['yadl_parent_filter'] !== '' && (empty($_GET['yadl_category']) || $_GET['yadl_category'] === '0')) {
                $query->query_vars['yadl_category'] = $_GET['yadl_parent_filter'];
            }
        }
    }

    public static function render_add_page() {
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <h1 class="wp-heading-inline">Add New File</h1>
            <hr class="wp-header-end">
            
            <form action="<?php echo admin_url('admin-post.php'); ?>" method="post" class="yadl-minimal-form">
                <input type="hidden" name="action" value="yadl_save_file">
                <?php wp_nonce_field('yadl_secure_save', 'yadl_nonce'); ?>
                
                <div class="yadl-grid-layout">
                    <div class="yadl-main-content">
                        <div class="yadl-card">
                            <div class="yadl-field-row">
                                <label for="file_title">File Title</label>
                                <input type="text" id="file_title" name="file_title" placeholder="Enter a name for the file..." required>
                            </div>
                            
                            <div class="yadl-field-row">
                                <label for="yadl_file_url">File Selection</label>
                                <div class="yadl-upload-group">
                                    <input type="text" id="yadl_file_url" name="file_url" placeholder="File URL will appear here..." readonly>
                                    <button type="button" class="button button-secondary" id="yadl_upload_btn">
                                        <span class="dashicons dashicons-cloud-upload"></span> Select File
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="yadl-side-content">
                        <div class="yadl-card">
                            <div class="yadl-field-row">
                                <label for="file_category">Category</label>
                                <?php wp_dropdown_categories(array(
                                    'taxonomy'     => 'yadl_category',
                                    'name'         => 'file_category',
                                    'hide_empty'   => false,
                                    'hierarchical' => true,
                                    'class'        => 'yadl-select-full',
                                    'show_option_none' => 'Select Category'
                                )); ?>
                            </div>
                            
                            <div class="yadl-field-row">
                                <label for="file_lang">File Language</label>
                                <input type="text" name="file_lang" placeholder="Ex: English">
                            </div>

                            <div class="yadl-action-row">
                                <button type="submit" class="button button-primary button-large yadl-submit-btn">
                                    Publish File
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
        if (!isset($_POST['yadl_nonce']) || !wp_verify_nonce($_POST['yadl_nonce'], 'yadl_secure_save')) die();
        $id = wp_insert_post(array('post_title'=>sanitize_text_field($_POST['file_title']),'post_type'=>'yadl_download','post_status'=>'publish'));
        if ($id) {
            update_post_meta($id, '_yadl_file_url', esc_url_raw($_POST['file_url']));
            update_post_meta($id, '_yadl_file_lang', sanitize_text_field($_POST['file_lang']));
            wp_set_post_terms($id, array((int)$_POST['file_category']), 'yadl_category');
        }
        wp_redirect(admin_url('edit.php?post_type=yadl_download')); exit;
    }

    public static function update_order() {
        if (!current_user_can('edit_posts')) wp_send_json_error();
        if (isset($_POST['order'])) {
            foreach ($_POST['order'] as $index => $id) { wp_update_post(array('ID'=>(int)$id,'menu_order'=>$index)); }
            wp_send_json_success();
        }
        wp_send_json_error();
    }
}
YADL_Admin::init();