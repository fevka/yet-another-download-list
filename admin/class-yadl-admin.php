<?php
/**
 * Admin File Manager (Unified & Modern)
 * @package Yet_Another_Download_List
 */

defined('ABSPATH') || exit;

class YADL_Admin {
    public static function init() {
        // Menü ve Scriptler
        add_action('admin_menu', array(__CLASS__, 'register_menus'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        
        // AJAX İşleyiciler
        add_action('wp_ajax_yadl_fetch_files', array(__CLASS__, 'ajax_fetch_files'));
        add_action('wp_ajax_yadl_delete_files', array(__CLASS__, 'ajax_delete_files'));
        add_action('wp_ajax_yadl_quick_save', array(__CLASS__, 'ajax_quick_save'));
        add_action('wp_ajax_yadl_add_file', array(__CLASS__, 'ajax_add_file'));
        
        // YENİ: Alt Kategorileri Getir
        add_action('wp_ajax_yadl_get_subcats', array(__CLASS__, 'ajax_get_subcats'));
    }

    /**
     * Menüleri Kayıt Et
     */
    public static function register_menus() {
        // Ana Menü: YADL Files (Modern Manager)
        add_menu_page(
            __('YADL Files', 'yet-another-download-list'),
            __('YADL Files', 'yet-another-download-list'),
            'manage_options',
            'yadl-manager',
            array(__CLASS__, 'render_manager_page'),
            'dashicons-download',
            25
        );

        // Alt Menü: Kategoriler
        add_submenu_page(
            'yadl-manager',
            __('Categories', 'yet-another-download-list'),
            __('Categories', 'yet-another-download-list'),
            'manage_categories',
            'edit-tags.php?taxonomy=yadl_category&post_type=yadl_download'
        );
        
        // Alt Menü: Ayarlar
        add_submenu_page(
            'yadl-manager',
            __('Settings', 'yet-another-download-list'),
            __('Settings', 'yet-another-download-list'),
            'manage_options',
            'yadl-settings',
            array('YADL_Settings', 'render_page')
        );
    }

    /**
     * Script ve Stil Dosyaları
     */
    public static function enqueue_assets($hook) {
        // Sadece kendi sayfalarımızda çalışsın
        if (strpos($hook, 'yadl') === false && strpos($hook, 'edit-tags.php') === false) return;

        // Google Fonts: Roboto
        wp_enqueue_style('yadl-google-fonts', 'https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap', array(), null);

        wp_enqueue_media();
        wp_enqueue_style('yadl-admin-css', YADL_URL . 'assets/css/admin.css', array(), YADL_VERSION);
        wp_enqueue_script('yadl-admin-js', YADL_URL . 'assets/js/admin.js', array('jquery'), YADL_VERSION, true);

        wp_localize_script('yadl-admin-js', 'yadl_vars', array(
            'nonce' => wp_create_nonce('yadl_manager_nonce'),
            'confirm_delete' => __('Are you sure you want to delete selected files?', 'yet-another-download-list'),
            'saving' => __('Saving...', 'yet-another-download-list'),
            'save_btn' => __('Save Changes', 'yet-another-download-list'),
            'publish_btn' => __('Publish File', 'yet-another-download-list'),
            'publishing' => __('Publishing...', 'yet-another-download-list')
        ));
    }

    /**
     * ANA EKRAN: FILE MANAGER ARAYÜZÜ
     */
    public static function render_manager_page() {
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <div class="yadl-header-area">
                <h1 class="wp-heading-inline"><?php _e('File Manager', 'yet-another-download-list'); ?></h1>
                <button type="button" class="page-title-action" id="yadl-open-add-modal"><?php _e('Add New', 'yet-another-download-list'); ?></button>
            </div>

            <div class="yadl-manager-toolbar">
                <div class="yadl-toolbar-left">
                    <div class="yadl-view-switcher">
                        <button type="button" class="yadl-view-btn active" data-view="grid" title="Grid View"><span class="dashicons dashicons-grid-view"></span></button>
                        <button type="button" class="yadl-view-btn" data-view="list" title="List View"><span class="dashicons dashicons-list-view"></span></button>
                    </div>

                    <div class="yadl-filter-wrap" style="display:flex; gap:10px;">
                        <?php 
                        // 1. Ana Kategori Seçimi (Sadece Parent'lar)
                        wp_dropdown_categories(array(
                            'taxonomy' => 'yadl_category',
                            'name' => 'yadl-filter-parent',
                            'id' => 'yadl-filter-parent',
                            'show_option_all' => __('All Main Categories', 'yet-another-download-list'),
                            'parent' => 0, // Sadece Ana Kategoriler
                            'hide_empty' => false,
                            'class' => 'yadl-input-select',
                            'value_field' => 'term_id'
                        )); 
                        ?>

                        <select id="yadl-filter-sub" class="yadl-input-select" style="display:none; width: auto; min-width:150px;">
                            <option value="0"><?php _e('All Subcategories', 'yet-another-download-list'); ?></option>
                        </select>
                    </div>

                    <div class="yadl-bulk-actions" style="display:none;">
                        <span class="count-selected">0 <?php _e('selected', 'yet-another-download-list'); ?></span>
                        <button type="button" class="button button-link-delete" id="yadl-bulk-delete">
                            <span class="dashicons dashicons-trash"></span> <?php _e('Delete Selected', 'yet-another-download-list'); ?>
                        </button>
                    </div>
                </div>
                
                <div class="yadl-search-wrap">
                    <span class="dashicons dashicons-search"></span>
                    <input type="text" id="yadl-manager-search" placeholder="<?php esc_attr_e('Search files...', 'yet-another-download-list'); ?>">
                </div>
            </div>

            <div id="yadl-file-container" class="yadl-view-grid">
                <div class="yadl-loading"><span class="spinner is-active"></span> <?php _e('Loading files...', 'yet-another-download-list'); ?></div>
            </div>

            <div id="yadl-pagination" class="yadl-pagination"></div>

            <div id="yadl-add-modal" class="yadl-modal-overlay">
                <div class="yadl-modal yadl-modal-large">
                    <div class="yadl-modal-header">
                        <h3><?php _e('Add New File', 'yet-another-download-list'); ?></h3>
                        <span class="yadl-modal-close" data-target="yadl-add-modal">&times;</span>
                    </div>
                    <div class="yadl-modal-body">
                        <form id="yadl-add-form">
                            <div class="yadl-grid-layout">
                                <div class="yadl-main-content">
                                    <div class="yadl-form-group">
                                        <label><?php _e('File Title', 'yet-another-download-list'); ?></label>
                                        <input type="text" id="new_file_title" class="yadl-input" placeholder="<?php esc_attr_e('Enter file name...', 'yet-another-download-list'); ?>" required>
                                    </div>
                                    <div class="yadl-form-group">
                                        <label><?php _e('File Selection', 'yet-another-download-list'); ?></label>
                                        <div class="yadl-upload-group">
                                            <input type="text" id="new_file_url" class="yadl-input" placeholder="<?php esc_attr_e('File URL...', 'yet-another-download-list'); ?>" readonly>
                                            <button type="button" class="button" id="yadl_upload_btn_new"><span class="dashicons dashicons-cloud-upload"></span></button>
                                        </div>
                                    </div>
                                </div>
                                <div class="yadl-side-content">
                                    <div class="yadl-form-group">
                                        <label><?php _e('Category', 'yet-another-download-list'); ?></label>
                                        <?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','hide_empty'=>0,'hierarchical'=>true,'name'=>'new_file_cat','id'=>'new_file_cat','class'=>'yadl-input-select','show_option_none'=>__('Select Category','yet-another-download-list'))); ?>
                                    </div>
                                    <div class="yadl-form-group">
                                        <label><?php _e('File Language', 'yet-another-download-list'); ?></label>
                                        <input type="text" id="new_file_lang" class="yadl-input" placeholder="<?php esc_attr_e('Ex: English', 'yet-another-download-list'); ?>">
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="yadl-modal-footer">
                        <button type="button" class="button" data-target="yadl-add-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button>
                        <button type="button" class="button button-primary" id="yadl-save-new"><?php _e('Publish File', 'yet-another-download-list'); ?></button>
                    </div>
                </div>
            </div>

            <div id="yadl-edit-modal" class="yadl-modal-overlay">
                <div class="yadl-modal">
                    <div class="yadl-modal-header">
                        <h3><?php _e('Quick Edit', 'yet-another-download-list'); ?></h3>
                        <span class="yadl-modal-close" data-target="yadl-edit-modal">&times;</span>
                    </div>
                    <div class="yadl-modal-body">
                        <input type="hidden" id="qe_post_id">
                        <div class="yadl-form-group">
                            <label><?php _e('Title', 'yet-another-download-list'); ?></label>
                            <input type="text" id="qe_title" class="yadl-input">
                        </div>
                        <div class="yadl-form-group">
                            <label><?php _e('Category', 'yet-another-download-list'); ?></label>
                            <?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','hide_empty'=>0,'hierarchical'=>true,'name'=>'qe_category','id'=>'qe_category','class'=>'yadl-input-select','show_option_none'=>__('Select Category','yet-another-download-list'))); ?>
                        </div>
                        <div class="yadl-form-group">
                            <label><?php _e('File Language', 'yet-another-download-list'); ?></label>
                            <input type="text" id="qe_lang" class="yadl-input">
                        </div>
                        <div class="yadl-form-group">
                            <label><?php _e('File URL', 'yet-another-download-list'); ?></label>
                            <div class="yadl-upload-group">
                                <input type="text" id="qe_url" class="yadl-input">
                                <button type="button" class="button" id="yadl_upload_btn_edit"><span class="dashicons dashicons-cloud-upload"></span></button>
                            </div>
                        </div>
                    </div>
                    <div class="yadl-modal-footer">
                        <button type="button" class="button" data-target="yadl-edit-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button>
                        <button type="button" class="button button-primary" id="yadl-save-edit"><?php _e('Save Changes', 'yet-another-download-list'); ?></button>
                    </div>
                </div>
            </div>

        </div>
        <script>
        // Edit ve New butonları için medya yükleyicisi
        jQuery(document).ready(function($){
            function openMedia(targetInput) {
                var frame = wp.media({ title: '<?php _e("Select File", "yet-another-download-list"); ?>', button: { text: '<?php _e("Use File", "yet-another-download-list"); ?>' }, multiple: false });
                frame.on('select', function() {
                    var attachment = frame.state().get('selection').first().toJSON();
                    $(targetInput).val(attachment.url);
                });
                frame.open();
            }
            $('#yadl_upload_btn_edit').click(function(e){ e.preventDefault(); openMedia('#qe_url'); });
            $('#yadl_upload_btn_new').click(function(e){ e.preventDefault(); openMedia('#new_file_url'); });
        });
        </script>
        <?php
    }

    // --- AJAX HANDLERS ---

    public static function ajax_add_file() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts')) wp_send_json_error('Permission denied');

        $title = sanitize_text_field($_POST['title']);
        $url = esc_url_raw($_POST['url']);
        $cat = intval($_POST['cat']);
        $lang = sanitize_text_field($_POST['lang']);

        if (!$title) wp_send_json_error('Title is required');

        $id = wp_insert_post(array('post_title'=>$title, 'post_type'=>'yadl_download', 'post_status'=>'publish'));
        
        if ($id && !is_wp_error($id)) {
            update_post_meta($id, '_yadl_file_url', $url);
            update_post_meta($id, '_yadl_file_lang', $lang);
            if ($cat > 0) wp_set_post_terms($id, array($cat), 'yadl_category');
            wp_send_json_success();
        }
        wp_send_json_error('Error creating post');
    }

    public static function ajax_fetch_files() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        $paged = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $cat = isset($_POST['category']) ? intval($_POST['category']) : 0;
        
        $args = array(
            'post_type' => 'yadl_download', 
            'posts_per_page' => 12, 
            'paged' => $paged,
            'post_status' => 'publish', 
            'orderby' => 'date', 
            'order' => 'DESC'
        );
        
        if ($search) $args['s'] = $search;
        
        if ($cat > 0) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'yadl_category',
                    'field' => 'term_id',
                    'terms' => $cat,
                    'include_children' => true
                )
            );
        }

        $query = new WP_Query($args);
        $html = '';

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $url = get_post_meta($id, '_yadl_file_url', true);
                $lang = get_post_meta($id, '_yadl_file_lang', true);
                $info = YADL_Helper::get_file_info($url);
                $terms = get_the_terms($id, 'yadl_category');
                $cat_name = ($terms && !is_wp_error($terms)) ? $terms[0]->name : __('Uncategorized', 'yet-another-download-list');
                $cat_id = ($terms && !is_wp_error($terms)) ? $terms[0]->term_id : 0;
                $icon = (strpos($info['icon'], 'fa-') !== false) ? '<i class="'.$info['icon'].'"></i>' : '<span class="dashicons">&#x'.$info['icon'].';</span>';

                $html .= '<div class="yadl-item" data-id="'.$id.'" data-title="'.esc_attr(get_the_title()).'" data-url="'.esc_url($url).'" data-lang="'.esc_attr($lang).'" data-cat="'.$cat_id.'">';
                $html .= '<div class="yadl-select-indicator"><span class="dashicons dashicons-yes"></span></div>';
                $html .= '<div class="yadl-item-icon">'.$icon.'</div>';
                $html .= '<div class="yadl-item-details">';
                $html .= '<div class="yadl-item-title">'.get_the_title().'</div>';
                $html .= '<div class="yadl-item-meta"><span>'.strtoupper($info['ext']).'</span> <span class="sep">&bull;</span> <span>'.$cat_name.'</span></div>';
                $html .= '</div>';
                $html .= '<div class="yadl-item-actions">';
                $html .= '<button type="button" class="yadl-btn-icon edit-file" title="Edit"><span class="dashicons dashicons-edit"></span></button>';
                $html .= '<button type="button" class="yadl-btn-icon copy-shortcode" title="Copy ID" data-sc="[indir_listesi id='.$id.']"><span class="dashicons dashicons-shortcode"></span></button>';
                $html .= '</div>';
                $html .= '</div>'; 
            }
            wp_reset_postdata();
        } else {
            $html = '<div class="yadl-no-results">'.__('No files found.', 'yet-another-download-list').'</div>';
        }

        wp_send_json_success(array('html'=>$html, 'max_pages'=>$query->max_num_pages, 'current_page'=>$paged));
    }

    public static function ajax_delete_files() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('delete_posts')) wp_send_json_error('Permission denied');
        $ids = isset($_POST['ids']) ? $_POST['ids'] : array();
        foreach ($ids as $pid) wp_delete_post($pid, true);
        wp_send_json_success();
    }

    public static function ajax_quick_save() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts')) wp_send_json_error('Permission denied');
        $pid = intval($_POST['id']);
        if (!$pid) wp_send_json_error('Invalid ID');

        wp_update_post(array('ID'=>$pid, 'post_title'=>sanitize_text_field($_POST['title'])));
        update_post_meta($pid, '_yadl_file_url', esc_url_raw($_POST['url']));
        update_post_meta($pid, '_yadl_file_lang', sanitize_text_field($_POST['lang']));
        if(isset($_POST['cat'])) wp_set_post_terms($pid, array((int)$_POST['cat']), 'yadl_category');
        wp_send_json_success();
    }

    /**
     * YENİ: Alt Kategorileri Getiren AJAX Fonksiyonu
     */
    public static function ajax_get_subcats() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        
        $parent_id = intval($_POST['parent_id']);
        $terms = get_terms(array(
            'taxonomy' => 'yadl_category',
            'parent'   => $parent_id,
            'hide_empty' => false
        ));

        // Varsayılan seçenek
        $html = '<option value="0">' . __('All Subcategories', 'yet-another-download-list') . '</option>';
        
        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                $html .= '<option value="' . $term->term_id . '">' . $term->name . '</option>';
            }
            // Başarılı ve terim var
            wp_send_json_success(array('html' => $html, 'has_terms' => true));
        } else {
            // Başarılı ama alt kategori yok
            wp_send_json_success(array('html' => '', 'has_terms' => false));
        }
    }
}
YADL_Admin::init();