<?php
defined('ABSPATH') || exit;
class YADL_Admin {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'modify_menu'), 999);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_action('admin_post_yadl_save_file', array(__CLASS__, 'handle_save'));
        add_action('wp_ajax_yadl_update_order', array(__CLASS__, 'update_order'));
        add_action('restrict_manage_posts', array(__CLASS__, 'add_list_filter'));
    }

    public static function modify_menu() {
        remove_submenu_page('edit.php?post_type=yadl_download', 'post-new.php?post_type=yadl_download');
        add_submenu_page('edit.php?post_type=yadl_download', 'Yeni Dosya Ekle', 'Yeni Dosya Ekle', 'manage_options', 'yadl-add-new', array(__CLASS__, 'render_add_page'));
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
            wp_dropdown_categories(array('show_option_all'=>'Tüm Kategoriler','taxonomy'=>'yadl_category','name'=>'yadl_category','value_field'=>'slug','selected'=>$_GET['yadl_category']??''));
        }
    }

    public static function render_add_page() {
        ?>
        <div class="wrap yadl-admin-wrapper">
            <h1>Yeni Dosya Ekle</h1>
            <form action="<?php echo admin_url('admin-post.php'); ?>" method="post" class="yadl-full-form">
                <input type="hidden" name="action" value="yadl_save_file">
                <?php wp_nonce_field('yadl_secure_save', 'yadl_nonce'); ?>
                <div class="yadl-form-container">
                    <div class="yadl-main-col">
                        <div class="yadl-section"><label>Dosya Başlığı</label><input type="text" name="file_title" required></div>
                        <div class="yadl-section"><label>Dosya Seç</label><div class="yadl-input-group"><input type="text" id="yadl_file_url" name="file_url" readonly><button type="button" class="button" id="yadl_upload_btn">Seç</button></div></div>
                    </div>
                    <div class="yadl-side-col">
                        <div class="yadl-section"><label>Kategori</label><?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','name'=>'file_category','hide_empty'=>false,'hierarchical'=>true)); ?></div>
                        <div class="yadl-section"><label>Dil</label><input type="text" name="file_lang"></div>
                        <button type="submit" class="button button-primary button-hero">KAYDET</button>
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
        foreach ($_POST['order'] as $index => $id) { wp_update_post(array('ID'=>(int)$id,'menu_order'=>$index)); }
        wp_send_json_success();
    }
}
YADL_Admin::init();