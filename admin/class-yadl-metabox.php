<?php
defined('ABSPATH') || exit;

class YADL_MetaBox {
    public static function init() {
        add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));
        add_action('save_post_yadl_download', array(__CLASS__, 'save_post'), 10, 2);
    }

    public static function add_meta_boxes() {
        add_meta_box('yadl_file_info', '📥 DOSYA AYARLARI', array(__CLASS__, 'render'), 'yadl_download', 'normal', 'high');
    }

    public static function render($post) {
        wp_nonce_field('yadl_meta_save_action', 'yadl_meta_nonce');
        $url  = get_post_meta($post->ID, '_yadl_file_url', true);
        $lang = get_post_meta($post->ID, '_yadl_file_lang', true);
        ?>
        <div class="yadl-admin-ui">
            <div class="yadl-field-group">
                <label><strong>Dosya Seçin:</strong></label>
                <div class="yadl-flex">
                    <input type="text" id="yadl_file_url" name="yadl_file_url" value="<?php echo esc_url($url); ?>" placeholder="Dosya Seç butonuna basın..." readonly>
                    <button type="button" class="button button-primary" id="yadl_upload_btn">Dosya Seç / Yükle</button>
                </div>
            </div>
            <div class="yadl-field-group" style="margin-top:15px;">
                <label><strong>Dosya Dili:</strong></label>
                <input type="text" name="yadl_file_lang" value="<?php echo esc_attr($lang); ?>" placeholder="Örn: Türkçe" style="width:100%;">
            </div>
        </div>
        <?php
    }

    public static function save_post($post_id, $post) {
        // Güvenlik Kontrolleri
        if (!isset($_POST['yadl_meta_nonce']) || !wp_verify_nonce($_POST['yadl_meta_nonce'], 'yadl_meta_save_action')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if ($post->post_type !== 'yadl_download') return;

        // Verileri Kaydet
        if (isset($_POST['yadl_file_url'])) {
            update_post_meta($post_id, '_yadl_file_url', esc_url_raw($_POST['yadl_file_url']));
        }
        if (isset($_POST['yadl_file_lang'])) {
            update_post_meta($post_id, '_yadl_file_lang', sanitize_text_field($_POST['yadl_file_lang']));
        }
    }
}
YADL_MetaBox::init();