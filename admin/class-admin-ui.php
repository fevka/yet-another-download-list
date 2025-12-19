<?php
/**
 * Meta Box İşlemleri: Dosya Yükleme ve Bilgi Alanları
 * * @package Yet_Another_Download_List
 */

defined( 'ABSPATH' ) || exit;

class YADL_MetaBox {

    /**
     * Hook'ları Başlat
     */
    public static function init() {
        add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
        add_action( 'save_post', array( __CLASS__, 'save_post' ) );
    }

    /**
     * Meta Kutularını Ekle
     */
    public static function add_meta_boxes() {
        add_meta_box(
            'yadl_file_details',          // ID
            __( 'Dosya Bilgileri', 'yet-another-download-list' ), // Başlık
            array( __CLASS__, 'render_meta_box' ), // Callback Fonksiyonu
            'yadl_download',              // Post Type
            'normal',                     // Konum (Normal, Side, Advanced)
            'high'                        // Öncelik
        );
    }

    /**
     * Meta Kutu İçeriğini Oluştur (HTML)
     * * @param WP_Post $post Mevcut post nesnesi.
     */
    public static function render_meta_box( $post ) {
        // Güvenlik için Nonce ekle
        wp_nonce_field( 'yadl_inner_custom_box', 'yadl_inner_custom_box_nonce' );

        // Mevcut değerleri çek
        $file_url  = get_post_meta( $post->ID, '_yadl_file_url', true );
        $file_lang = get_post_meta( $post->ID, '_yadl_file_lang', true );
        ?>
        
        <div class="yadl-metabox-wrapper">
            
            <div class="yadl-form-group">
                <label for="yadl_file_url"><strong><?php _e( 'Dosya URL', 'yet-another-download-list' ); ?></strong></label>
                <p class="description"><?php _e( 'Dosyayı medya kütüphanesinden seçin veya harici bir link girin.', 'yet-another-download-list' ); ?></p>
                
                <div style="display: flex; gap: 10px;">
                    <input type="text" id="yadl_file_url" name="yadl_file_url" value="<?php echo esc_url( $file_url ); ?>" style="flex: 1;" placeholder="https://..." />
                    <button type="button" class="button button-secondary" id="yadl_upload_btn">
                        <?php _e( 'Dosya Seç', 'yet-another-download-list' ); ?>
                    </button>
                </div>
            </div>

            <hr>

            <div class="yadl-form-group">
                <label for="yadl_file_lang"><strong><?php _e( 'Dil (Opsiyonel)', 'yet-another-download-list' ); ?></strong></label>
                <p class="description"><?php _e( 'Dosyanın dili (Örn: Türkçe, English, Deutsch). Boş bırakılırsa görünmez.', 'yet-another-download-list' ); ?></p>
                <input type="text" id="yadl_file_lang" name="yadl_file_lang" value="<?php echo esc_attr( $file_lang ); ?>" style="width: 100%;" />
            </div>

        </div>
        <?php
    }

    /**
     * Verileri Kaydet
     * * @param int $post_id Post ID.
     */
    public static function save_post( $post_id ) {
        // 1. Nonce kontrolü (Güvenlik)
        if ( ! isset( $_POST['yadl_inner_custom_box_nonce'] ) ) {
            return;
        }
        if ( ! wp_verify_nonce( $_POST['yadl_inner_custom_box_nonce'], 'yadl_inner_custom_box' ) ) {
            return;
        }

        // 2. Otomatik kaydetme kontrolü
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // 3. Yetki kontrolü
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // 4. Verileri Temizle ve Kaydet
        
        // Dosya URL
        if ( isset( $_POST['yadl_file_url'] ) ) {
            update_post_meta( $post_id, '_yadl_file_url', esc_url_raw( $_POST['yadl_file_url'] ) );
        }

        // Dil Bilgisi
        if ( isset( $_POST['yadl_file_lang'] ) ) {
            update_post_meta( $post_id, '_yadl_file_lang', sanitize_text_field( $_POST['yadl_file_lang'] ) );
        }
    }
}

YADL_MetaBox::init();