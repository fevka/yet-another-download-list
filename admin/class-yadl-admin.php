<?php
/**
 * Admin File Manager (Secure & Optimized)
 * @package Yet_Another_Download_List
 */

defined('ABSPATH') || exit;

class YADL_Admin {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'register_menus'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        
        // AJAX: Files
        add_action('wp_ajax_yadl_fetch_files', array(__CLASS__, 'ajax_fetch_files'));
        add_action('wp_ajax_yadl_delete_files', array(__CLASS__, 'ajax_delete_files'));
        add_action('wp_ajax_yadl_quick_save', array(__CLASS__, 'ajax_quick_save'));
        add_action('wp_ajax_yadl_add_file', array(__CLASS__, 'ajax_add_file'));
        add_action('wp_ajax_yadl_get_subcats', array(__CLASS__, 'ajax_get_subcats'));
        add_action('wp_ajax_yadl_duplicate_file', array(__CLASS__, 'ajax_duplicate_file'));

        // AJAX: Categories
        add_action('wp_ajax_yadl_fetch_categories', array(__CLASS__, 'ajax_fetch_categories'));
        add_action('wp_ajax_yadl_add_category', array(__CLASS__, 'ajax_add_category'));
        add_action('wp_ajax_yadl_delete_category', array(__CLASS__, 'ajax_delete_category'));
        add_action('wp_ajax_yadl_update_category', array(__CLASS__, 'ajax_update_category'));
        add_action('wp_ajax_yadl_duplicate_category', array(__CLASS__, 'ajax_duplicate_category'));
        add_action('wp_ajax_yadl_reload_cat_dropdowns', array(__CLASS__, 'ajax_reload_cat_dropdowns'));
        
        // CASCADING DROPDOWN (Dil -> Kategori)
        add_action('wp_ajax_yadl_get_cats_by_lang', array(__CLASS__, 'ajax_get_cats_by_lang'));
    }

    public static function register_menus() {
        add_menu_page(__('YADL Files', 'yet-another-download-list'), __('YADL Files', 'yet-another-download-list'), 'manage_options', 'yadl-manager', array(__CLASS__, 'render_manager_page'), 'dashicons-download', 25);
        add_submenu_page('yadl-manager', __('Categories', 'yet-another-download-list'), __('Categories', 'yet-another-download-list'), 'manage_categories', 'yadl-categories', array(__CLASS__, 'render_categories_page'));
        add_submenu_page('yadl-manager', __('Settings', 'yet-another-download-list'), __('Settings', 'yet-another-download-list'), 'manage_options', 'yadl-settings', array('YADL_Settings', 'render_page'));
    }

    public static function enqueue_assets($hook) {
        if (strpos($hook, 'yadl') === false) return;
        
        wp_enqueue_style('yadl-google-fonts', 'https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap', array(), null);
        
        $fa_handles = array('font-awesome', 'fontawesome', 'font-awesome-free', 'fa-all', 'font-awesome-5', 'font-awesome-6', 'elementor-icons-fa-solid');
        $is_fa_loaded = false;
        foreach ($fa_handles as $handle) {
            if (wp_style_is($handle, 'enqueued') || wp_style_is($handle, 'done') || wp_script_is($handle, 'enqueued')) { $is_fa_loaded = true; break; }
        }
        if (!$is_fa_loaded) {
            wp_enqueue_script('yadl-fa-kit', 'https://kit.fontawesome.com/8408527364.js', array(), null, false);
            add_filter('script_loader_tag', function($tag, $handle) { return ('yadl-fa-kit' === $handle) ? str_replace(' src', ' crossorigin="anonymous" src', $tag) : $tag; }, 10, 2);
        }

        wp_enqueue_media(); 
        wp_enqueue_style('yadl-admin-css', YADL_URL . 'assets/css/admin.css', array(), YADL_VERSION);
        wp_enqueue_script('yadl-admin-js', YADL_URL . 'assets/js/admin.js', array('jquery'), YADL_VERSION, true);
        
        $active_langs = self::get_raw_languages();

        wp_localize_script('yadl-admin-js', 'yadl_vars', array(
            'nonce' => wp_create_nonce('yadl_manager_nonce'),
            'confirm_delete' => __('Are you sure you want to delete selected items?', 'yet-another-download-list'),
            'saving' => __('Saving...', 'yet-another-download-list'),
            'save_btn' => __('Save Changes', 'yet-another-download-list'),
            'publish_btn' => __('Publish', 'yet-another-download-list'),
            'publishing' => __('Publishing...', 'yet-another-download-list'),
            'copied' => __('Copied!', 'yet-another-download-list'),
            'all_cats' => __('All Categories', 'yet-another-download-list'),
            'active_languages' => $active_langs, 
            'select_lang_msg' => __('Please select a language.', 'yet-another-download-list')
        ));
    }

    private static function get_raw_languages() {
        $languages = array();
        if (function_exists('icl_get_languages')) {
            $raw_langs = icl_get_languages('skip_missing=0');
            if (!empty($raw_langs)) {
                foreach ($raw_langs as $l) {
                    $slug = isset($l['code']) ? $l['code'] : (isset($l['language_code']) ? $l['language_code'] : '');
                    $name = isset($l['native_name']) ? $l['native_name'] : (isset($l['translated_name']) ? $l['translated_name'] : '');
                    if ($slug) $languages[] = (object) array('slug' => $slug, 'name' => $name);
                }
            }
        } elseif (function_exists('pll_languages_list')) {
            $raw_langs = pll_languages_list(array('fields' => 'all'));
            if (!empty($raw_langs)) {
                foreach ($raw_langs as $l) {
                    if (is_object($l) && isset($l->slug) && isset($l->name)) {
                        $languages[] = $l;
                    }
                }
            }
        }
        return $languages;
    }

    public static function get_language_dropdown($id_attr) {
        $languages = self::get_raw_languages(); 
        $html = '<select id="'.$id_attr.'" class="yadl-input-select">';
        $html .= '<option value="">'.__('All Languages', 'yet-another-download-list').'</option>';
        if (!empty($languages)) {
            foreach ($languages as $lang) {
                $html .= '<option value="'.$lang->slug.'">'.$lang->name.'</option>';
            }
        }
        $html .= '</select>';
        return $html;
    }

    private static function set_item_language($id, $lang_code, $type = 'post') {
        if (function_exists('pll_set_post_language') && $type === 'post') pll_set_post_language($id, $lang_code);
        elseif (function_exists('pll_set_term_language') && $type === 'term') pll_set_term_language($id, $lang_code);
        if (has_action('wpml_set_element_language_details')) { do_action('wpml_set_element_language_details', array('element_id'=>$id, 'element_type'=>($type==='post'?'post_yadl_download':'tax_yadl_category'), 'trid'=>false, 'language_code'=>$lang_code)); }
    }

    private static function get_item_language($id, $type = 'post') {
        if ($type === 'post' && function_exists('pll_get_post_language')) return pll_get_post_language($id);
        if ($type === 'term' && function_exists('pll_get_term_language')) return pll_get_term_language($id);
        if (function_exists('wpml_get_language_information')) { $info = wpml_get_language_information(null, $id); if (!is_wp_error($info) && isset($info['language_code'])) return $info['language_code']; }
        return '';
    }

    private static function get_language_flag_html($slug) {
        if (empty($slug)) return '<i class="fa-solid fa-language" style="color:#3C4245; font-size:16px; vertical-align:middle;" title="' . __('All Languages', 'yet-another-download-list') . '"></i>';
        if (function_exists('icl_get_languages')) { $languages = icl_get_languages('skip_missing=0'); if (isset($languages[$slug]['country_flag_url'])) return '<img src="' . esc_url($languages[$slug]['country_flag_url']) . '" style="width:18px; vertical-align:middle;">'; }
        if (function_exists('pll_languages_list')) {
            $languages = pll_languages_list(array('fields' => 'all'));
            if (!empty($languages)) {
                foreach ($languages as $lang) {
                    if (is_object($lang) && isset($lang->slug) && $lang->slug === $slug && !empty($lang->flag)) return '<span style="vertical-align:middle; display:inline-block;">' . $lang->flag . '</span>'; 
                }
            }
        }
        return '';
    }

    // --- SAYFA RENDER ---
    public static function render_manager_page() {
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <div class="yadl-header-area"><h1 class="wp-heading-inline"><?php _e('File Manager', 'yet-another-download-list'); ?></h1><button type="button" class="page-title-action" id="yadl-open-add-modal"><?php _e('Add New', 'yet-another-download-list'); ?></button></div>
            <div class="yadl-manager-toolbar">
                <div class="yadl-toolbar-left">
                    <div class="yadl-view-switcher"><button type="button" class="yadl-view-btn active" data-view="grid"><span class="dashicons dashicons-grid-view"></span></button><button type="button" class="yadl-view-btn" data-view="list"><span class="dashicons dashicons-list-view"></span></button></div>
                    <div class="yadl-filter-wrap" style="display:flex; gap:10px;">
                        <?php echo self::get_language_dropdown('yadl-filter-lang'); ?>
                        <?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','name'=>'yadl-filter-parent','id'=>'yadl-filter-parent','show_option_all'=>__('All Main Categories','yet-another-download-list'),'parent'=>0,'hide_empty'=>false,'class'=>'yadl-input-select','value_field'=>'term_id')); ?>
                        <select id="yadl-filter-sub" class="yadl-input-select" style="display:none; width: auto; min-width:150px;"><option value="0"><?php _e('All Subcategories', 'yet-another-download-list'); ?></option></select>
                    </div>
                    <div class="yadl-bulk-actions" style="display:none;"><button type="button" class="button button-link-delete" id="yadl-bulk-delete"><span class="dashicons dashicons-trash"></span> <?php _e('Delete Selected', 'yet-another-download-list'); ?></button></div>
                </div>
                <div class="yadl-search-wrap"><span class="dashicons dashicons-search"></span><input type="text" id="yadl-manager-search" placeholder="<?php esc_attr_e('Search files...', 'yet-another-download-list'); ?>"></div>
            </div>
            <div id="yadl-file-container" class="yadl-view-grid"><div class="yadl-loading"><span class="spinner is-active"></span> <?php _e('Loading files...', 'yet-another-download-list'); ?></div></div>
            <div id="yadl-pagination" class="yadl-pagination"></div>

            <div id="yadl-add-modal" class="yadl-modal-overlay"><div class="yadl-modal"><div class="yadl-modal-header"><h3><?php _e('Add New File', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close" data-target="yadl-add-modal">&times;</span></div><div class="yadl-modal-body"><form id="yadl-add-form">
                <div class="yadl-form-group"><label><?php _e('Title', 'yet-another-download-list'); ?></label><input type="text" id="new_file_title" class="yadl-input" required></div>
                <div class="yadl-form-row">
                    <div class="yadl-form-group" style="width: 50%;"><label><?php _e('Info', 'yet-another-download-list'); ?></label><input type="text" id="new_file_info" class="yadl-input"></div>
                    <div class="yadl-form-group" style="width: 50%;"><label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('new_file_polylang'); ?></div>
                </div>
                <div class="yadl-form-row"><div class="yadl-form-group yadl-col-category"><label><?php _e('Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','hide_empty'=>0,'hierarchical'=>true,'name'=>'new_file_cat','id'=>'new_file_cat','class'=>'yadl-input-select','value_field'=>'term_id','show_option_none'=>__('Select Category','yet-another-download-list'))); ?></div><div class="yadl-form-group yadl-col-url"><label><?php _e('File URL', 'yet-another-download-list'); ?></label><div class="yadl-upload-group"><input type="text" id="new_file_url" class="yadl-input"><button type="button" class="button" id="yadl_upload_btn_new"><span class="dashicons dashicons-cloud-upload"></span></button></div></div></div>
            </form></div><div class="yadl-modal-footer"><button type="button" class="button" data-target="yadl-add-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button type="button" class="button button-primary" id="yadl-save-new"><?php _e('Publish File', 'yet-another-download-list'); ?></button></div></div></div>
            
            <div id="yadl-edit-modal" class="yadl-modal-overlay"><div class="yadl-modal"><div class="yadl-modal-header"><h3><?php _e('Quick Edit', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close" data-target="yadl-edit-modal">&times;</span></div><div class="yadl-modal-body"><input type="hidden" id="qe_post_id">
                <div class="yadl-form-group"><label><?php _e('Title', 'yet-another-download-list'); ?></label><input type="text" id="qe_title" class="yadl-input"></div>
                <div class="yadl-form-row">
                    <div class="yadl-form-group" style="width: 50%;"><label><?php _e('Info', 'yet-another-download-list'); ?></label><input type="text" id="qe_info" class="yadl-input"></div>
                    <div class="yadl-form-group" style="width: 50%;"><label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('qe_polylang'); ?></div>
                </div>
                <div class="yadl-form-row"><div class="yadl-form-group yadl-col-category"><label><?php _e('Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','hide_empty'=>0,'hierarchical'=>true,'name'=>'qe_category','id'=>'qe_category','class'=>'yadl-input-select','value_field'=>'term_id','show_option_none'=>__('Select Category','yet-another-download-list'))); ?></div><div class="yadl-form-group yadl-col-url"><label><?php _e('File URL', 'yet-another-download-list'); ?></label><div class="yadl-upload-group"><input type="text" id="qe_url" class="yadl-input"><button type="button" class="button" id="yadl_upload_btn_edit"><span class="dashicons dashicons-cloud-upload"></span></button></div></div></div>
            </div><div class="yadl-modal-footer"><button type="button" class="button" data-target="yadl-edit-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button type="button" class="button button-primary" id="yadl-save-edit"><?php _e('Save Changes', 'yet-another-download-list'); ?></button></div></div></div>

            <?php self::render_duplicate_modal(); ?>
        </div>
        <?php
    }

    public static function render_categories_page() {
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <div class="yadl-header-area"><h1 class="wp-heading-inline"><?php _e('Category Manager', 'yet-another-download-list'); ?></h1><button type="button" class="page-title-action" id="yadl-open-add-cat-modal"><?php _e('Add New', 'yet-another-download-list'); ?></button></div>
            <div class="yadl-manager-toolbar">
                <div class="yadl-toolbar-left"><div class="yadl-filter-wrap" style="display:flex; gap:10px;">
                    <?php echo self::get_language_dropdown('yadl-filter-cat-lang'); ?>
                    <?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','name'=>'yadl-filter-cat-parent','id'=>'yadl-filter-cat-parent','show_option_all'=>__('All Main Categories','yet-another-download-list'),'parent'=>0,'hide_empty'=>false,'class'=>'yadl-input-select','value_field'=>'term_id')); ?>
                    <select id="yadl-filter-cat-sub" class="yadl-input-select" style="display:none; width: auto; min-width:150px;"><option value="0"><?php _e('All Subcategories', 'yet-another-download-list'); ?></option></select>
                </div></div>
                <div class="yadl-search-wrap"><span class="dashicons dashicons-search"></span><input type="text" id="yadl-cat-search" placeholder="<?php esc_attr_e('Search categories...', 'yet-another-download-list'); ?>"></div>
            </div>
            <div id="yadl-category-container" class="yadl-view-list"><div class="yadl-loading"><span class="spinner is-active"></span> <?php _e('Loading categories...', 'yet-another-download-list'); ?></div></div>
            
            <div id="yadl-add-cat-modal" class="yadl-modal-overlay"><div class="yadl-modal"><div class="yadl-modal-header"><h3><?php _e('Add New Category', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close" data-target="yadl-add-cat-modal">&times;</span></div><div class="yadl-modal-body"><form id="yadl-add-cat-form"><div class="yadl-form-group"><label><?php _e('Name', 'yet-another-download-list'); ?></label><input type="text" id="new_cat_name" class="yadl-input" required></div><div class="yadl-form-group"><label><?php _e('Description', 'yet-another-download-list'); ?></label><textarea id="new_cat_desc" class="yadl-input" style="height:80px;"></textarea></div><div class="yadl-form-row"><div class="yadl-form-group" style="width: 50%;"><label><?php _e('Parent Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','hide_empty'=>0,'hierarchical'=>true,'name'=>'new_cat_parent','id'=>'new_cat_parent','class'=>'yadl-input-select','show_option_none'=>__('None','yet-another-download-list'))); ?></div><div class="yadl-form-group" style="width: 50%;"><label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('new_cat_polylang'); ?></div></div></form></div><div class="yadl-modal-footer"><button type="button" class="button" data-target="yadl-add-cat-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button type="button" class="button button-primary" id="yadl-save-new-cat"><?php _e('Add Category', 'yet-another-download-list'); ?></button></div></div></div>
            <div id="yadl-edit-cat-modal" class="yadl-modal-overlay"><div class="yadl-modal"><div class="yadl-modal-header"><h3><?php _e('Edit Category', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close" data-target="yadl-edit-cat-modal">&times;</span></div><div class="yadl-modal-body"><input type="hidden" id="edit_cat_id"><div class="yadl-form-group"><label><?php _e('Name', 'yet-another-download-list'); ?></label><input type="text" id="edit_cat_name" class="yadl-input" required></div><div class="yadl-form-group"><label><?php _e('Description', 'yet-another-download-list'); ?></label><textarea id="edit_cat_desc" class="yadl-input" style="height:80px;"></textarea></div><div class="yadl-form-row"><div class="yadl-form-group" style="width: 50%;"><label><?php _e('Parent Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy'=>'yadl_category','hide_empty'=>0,'hierarchical'=>true,'name'=>'edit_cat_parent','id'=>'edit_cat_parent','class'=>'yadl-input-select','show_option_none'=>__('None','yet-another-download-list'))); ?></div><div class="yadl-form-group" style="width: 50%;"><label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('edit_cat_polylang'); ?></div></div></div><div class="yadl-modal-footer"><button type="button" class="button" data-target="yadl-edit-cat-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button type="button" class="button button-primary" id="yadl-save-edit-cat"><?php _e('Update Category', 'yet-another-download-list'); ?></button></div></div></div>

            <?php self::render_duplicate_modal(); ?>
        </div>
        <?php
    }

    private static function render_duplicate_modal() {
        $langs = self::get_raw_languages();
        $options = '<option value="">' . __('Select Language...', 'yet-another-download-list') . '</option>';
        if (!empty($langs)) {
            foreach ($langs as $lang) {
                $options .= '<option value="' . esc_attr($lang->slug) . '">' . esc_html($lang->name) . '</option>';
            }
        } else {
            $options .= '<option value="" disabled>' . __('No active languages found', 'yet-another-download-list') . '</option>';
        }
        ?>
        <div id="yadl-duplicate-modal" class="yadl-modal-overlay">
            <div class="yadl-modal" style="max-width:400px;">
                <div class="yadl-modal-header">
                    <h3><?php _e('Duplicate to Language', 'yet-another-download-list'); ?></h3>
                    <span class="yadl-modal-close" data-target="yadl-duplicate-modal">&times;</span>
                </div>
                <div class="yadl-modal-body">
                    <p><?php _e('Select the target language to duplicate this item:', 'yet-another-download-list'); ?></p>
                    <div class="yadl-form-group"><select id="yadl-duplicate-lang-select" class="yadl-input-select" style="width:100%;"><?php echo $options; ?></select></div>
                </div>
                <div class="yadl-modal-footer">
                    <button type="button" class="button" data-target="yadl-duplicate-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button>
                    <button type="button" class="button button-primary" id="yadl-confirm-duplicate"><?php _e('Duplicate', 'yet-another-download-list'); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    // --- YENİ EKLENEN: DİLE GÖRE KATEGORİ GETİRME ---
    public static function ajax_get_cats_by_lang() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        
        $lang = isset($_POST['lang']) ? sanitize_text_field($_POST['lang']) : '';
        
        $args = array(
            'taxonomy' => 'yadl_category',
            'hide_empty' => false,
            'hierarchical' => true,
            'show_option_all' => __('All Main Categories', 'yet-another-download-list'),
            'parent' => 0,
            'value_field' => 'term_id',
            'name' => 'dummy', 
            'echo' => 0
        );

        if(!empty($lang)) {
            $args['lang'] = $lang; // Polylang parametresi
        }

        $html = wp_dropdown_categories($args);
        
        // Option taglarını al
        preg_match_all('/<option.*?<\/option>/s', $html, $matches);
        $options_html = implode('', $matches[0]);
        
        if (empty($options_html)) {
            $options_html = '<option value="0">'.__('All Main Categories', 'yet-another-download-list').'</option>';
        }

        wp_send_json_success(array('html' => $options_html));
    }

    // --- MEVCUT AJAX HANDLERS ---

    public static function ajax_add_file() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts')) wp_send_json_error('Permission denied');
        $id = wp_insert_post(array('post_title'=>sanitize_text_field($_POST['title']), 'post_type'=>'yadl_download', 'post_status'=>'publish'));
        if ($id && !is_wp_error($id)) {
            $url = esc_url_raw($_POST['url']);
            update_post_meta($id, '_yadl_file_url', $url);
            update_post_meta($id, '_yadl_file_info', sanitize_text_field($_POST['info']));
            $size = YADL_Helper::get_remote_file_size($url);
            update_post_meta($id, '_yadl_file_size', $size);
            $cat_id = intval($_POST['cat']);
            if ($cat_id > 0) { wp_set_post_terms($id, array($cat_id), 'yadl_category'); } else { wp_set_object_terms($id, array(), 'yadl_category'); }
            if (isset($_POST['polylang'])) self::set_item_language($id, sanitize_text_field($_POST['polylang']), 'post');
            wp_send_json_success();
        }
        wp_send_json_error('Error creating post');
    }

    public static function ajax_fetch_files() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        
        $lang_filter = isset($_POST['lang']) ? sanitize_text_field($_POST['lang']) : '';
        
        $args = array(
            'post_type'      => 'yadl_download',
            'posts_per_page' => 12,
            'paged'          => isset($_POST['paged']) ? intval($_POST['paged']) : 1,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        
        // Tax Query (Garanti Filtreleme)
        $tax_queries = array();

        if(isset($_POST['category']) && intval($_POST['category']) > 0) {
            $tax_queries[] = array(
                'taxonomy'         => 'yadl_category',
                'field'            => 'term_id',
                'terms'            => intval($_POST['category']),
                'include_children' => true
            );
        }

        if (!empty($lang_filter)) {
            $tax_queries[] = array(
                'taxonomy' => 'language', // Polylang taxonomy
                'field'    => 'slug',
                'terms'    => $lang_filter
            );
        }

        if (!empty($tax_queries)) {
            if (count($tax_queries) > 1) { $tax_queries['relation'] = 'AND'; }
            $args['tax_query'] = $tax_queries;
        }
        
        if(!empty($_POST['search'])) $args['s'] = sanitize_text_field($_POST['search']);
        
        $query = new WP_Query($args);
        $html = '';
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $url = get_post_meta($id, '_yadl_file_url', true);
                
                $info_text = get_post_meta($id, '_yadl_file_info', true);
                $file_size = get_post_meta($id, '_yadl_file_size', true);
                $info = YADL_Helper::get_file_info($url); 
                
                $terms = get_the_terms($id, 'yadl_category');
                $cat_name = ($terms && !is_wp_error($terms)) ? $terms[0]->name : 'Uncategorized';
                $cat_id = ($terms && !is_wp_error($terms)) ? $terms[0]->term_id : 0;
                $icon = (strpos($info['icon'], 'fa-') !== false) ? '<i class="'.$info['icon'].'"></i>' : '<span class="dashicons">&#x'.$info['icon'].';</span>';
                
                $pll_lang = self::get_item_language($id, 'post');
                $flag_html = self::get_language_flag_html($pll_lang);

                $html .= '<div class="yadl-item" data-id="'.$id.'" data-title="'.esc_attr(get_the_title()).'" data-url="'.esc_url($url).'" data-info="'.esc_attr($info_text).'" data-cat="'.$cat_id.'" data-pll="'.esc_attr($pll_lang).'">';
                $html .= '<div class="yadl-select-indicator"><span class="dashicons dashicons-yes"></span></div>';
                $html .= '<div class="yadl-item-icon">'.$icon.'</div>';
                $html .= '<div class="yadl-item-details">';
                $html .= '<div class="yadl-item-title">'.esc_html(get_the_title()).'</div>';
                $html .= '<div class="yadl-item-meta"><span>'.strtoupper($info['ext']).'</span>';
                if($file_size) $html .= ' <span class="sep">&bull;</span> <span>'.esc_html($file_size).'</span>';
                $html .= ' <span class="sep">&bull;</span> <span>'.esc_html($cat_name).'</span></div>';
                $html .= '</div>';
                $html .= '<div class="yadl-item-actions">';
                $html .= '<button type="button" class="yadl-btn-icon duplicate-file" title="'.__('Duplicate to Language', 'yet-another-download-list').'" data-id="'.$id.'"><span class="dashicons dashicons-admin-page"></span></button>';
                $html .= '<button type="button" class="yadl-btn-icon copy-shortcode" title="Copy ID" data-sc="[yadl_list id='.$id.']"><span class="dashicons dashicons-shortcode"></span></button>';
                $html .= '<button type="button" class="yadl-btn-icon edit-file" title="Edit"><span class="dashicons dashicons-edit"></span></button>';
                $html .= '<button type="button" class="yadl-btn-icon delete-file" title="Delete" data-id="'.$id.'"><span class="dashicons dashicons-trash"></span></button>';
                $html .= '<span class="yadl-flag-icon" style="margin-left:10px; display:inline-flex; align-items:center;">'.$flag_html.'</span>';
                $html .= '</div>';
                $html .= '</div>'; 
            }
            wp_reset_postdata();
        } else { $html = '<div class="yadl-no-results">'.__('No files found.', 'yet-another-download-list').'</div>'; }
        wp_send_json_success(array('html'=>$html, 'max_pages'=>$query->max_num_pages, 'current_page'=>$args['paged']));
    }
    
    public static function ajax_quick_save() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        $pid=intval($_POST['id']);
        wp_update_post(array('ID'=>$pid,'post_title'=>sanitize_text_field($_POST['title'])));
        $url = esc_url_raw($_POST['url']);
        update_post_meta($pid,'_yadl_file_url', $url);
        update_post_meta($pid,'_yadl_file_info',sanitize_text_field($_POST['info']));
        $size = YADL_Helper::get_remote_file_size($url);
        update_post_meta($pid, '_yadl_file_size', $size);
        $cat_id = intval($_POST['cat']);
        if ($cat_id > 0) { wp_set_post_terms($pid, array($cat_id), 'yadl_category'); } else { wp_set_object_terms($pid, array(), 'yadl_category'); }
        if (isset($_POST['polylang'])) self::set_item_language($pid, sanitize_text_field($_POST['polylang']), 'post');
        wp_send_json_success();
    }

    public static function ajax_duplicate_file() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts')) wp_send_json_error('Permission denied');
        $id = intval($_POST['id']); $lang = sanitize_text_field($_POST['lang']);
        if($id > 0 && !empty($lang)) {
            $result = self::duplicate_post_to_language($id, $lang);
            if(is_wp_error($result)) { wp_send_json_error($result->get_error_message()); } else { wp_send_json_success($result); }
        }
        wp_send_json_error('Invalid request');
    }

    private static function duplicate_post_to_language($original_id, $target_lang) {
        if (!function_exists('pll_get_post') || !function_exists('pll_set_post_language')) return new WP_Error('no_polylang', 'Polylang not active.');
        $post = get_post($original_id); if (!$post) return new WP_Error('no_post', 'File not found.');
        $translations = pll_get_post_translations($original_id);
        if (isset($translations[$target_lang])) return new WP_Error('exists', __('Translation already exists.', 'yet-another-download-list'));
        $new_post_id = wp_insert_post(array('post_title'=>$post->post_title . ' (' . strtoupper($target_lang) . ')', 'post_content'=>$post->post_content, 'post_status'=>$post->post_status, 'post_type'=>$post->post_type, 'menu_order'=>$post->menu_order));
        if (is_wp_error($new_post_id)) return $new_post_id;
        $meta_keys = array('_yadl_file_url', '_yadl_file_info', '_yadl_file_size');
        foreach ($meta_keys as $key) { $val = get_post_meta($original_id, $key, true); if ($val) update_post_meta($new_post_id, $key, $val); }
        $original_terms = get_the_terms($original_id, 'yadl_category'); $new_terms = array(); $warning_msg = '';
        if ($original_terms && !is_wp_error($original_terms)) {
            foreach($original_terms as $term) {
                $translated_term_id = pll_get_term($term->term_id, $target_lang);
                if ($translated_term_id) $new_terms[] = $translated_term_id;
                else $warning_msg = __('Category not found in target language. File is Uncategorized.', 'yet-another-download-list');
            }
        }
        if (!empty($new_terms)) wp_set_post_terms($new_post_id, $new_terms, 'yadl_category');
        pll_set_post_language($new_post_id, $target_lang);
        $translations[$target_lang] = $new_post_id;
        pll_save_post_translations($translations);
        $msg = __('File duplicated!', 'yet-another-download-list');
        if ($warning_msg) $msg .= "\n" . $warning_msg;
        return array('message' => $msg);
    }

    public static function ajax_duplicate_category() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('manage_categories')) wp_send_json_error('Permission denied');
        $id = intval($_POST['id']); $lang = sanitize_text_field($_POST['lang']);
        if ($id > 0 && !empty($lang)) {
            $new_term = self::duplicate_term_to_language($id, $lang);
            if ($new_term) {
                self::clear_category_cache(); wp_send_json_success(array('message' => __('Category duplicated!', 'yet-another-download-list')));
            } else { wp_send_json_error('Error duplicating category.'); }
        }
        wp_send_json_error('Invalid request');
    }

    private static function duplicate_term_to_language($original_term_id, $target_lang) {
        if (!function_exists('pll_get_term')) return false;
        $term = get_term($original_term_id, 'yadl_category'); if (!$term) return false;
        $translations = pll_get_term_translations($original_term_id); if (isset($translations[$target_lang])) return false;
        $new_parent = 0;
        if ($term->parent > 0) {
            $trans_parent = pll_get_term($term->parent, $target_lang);
            if ($trans_parent) $new_parent = $trans_parent;
        }
        $res = wp_insert_term($term->name . ' (' . strtoupper($target_lang) . ')', 'yadl_category', array('slug' => $term->slug . '-' . $target_lang, 'description' => $term->description, 'parent' => $new_parent));
        if (is_wp_error($res)) return false;
        pll_set_term_language($res['term_id'], $target_lang);
        $translations[$target_lang] = $res['term_id'];
        pll_save_term_translations($translations);
        return $res['term_id'];
    }

    public static function ajax_get_subcats() { check_ajax_referer('yadl_manager_nonce', 'security'); $terms = get_terms(array('taxonomy'=>'yadl_category','parent'=>intval($_POST['parent_id']),'hide_empty'=>false)); $html = '<option value="0">'.__('All Subcategories','yet-another-download-list').'</option>'; foreach($terms as $t) $html.='<option value="'.$t->term_id.'">'.esc_html($t->name).'</option>'; wp_send_json_success(array('html'=>$html,'has_terms'=>!empty($terms))); }

    public static function ajax_fetch_categories() {
        check_ajax_referer('yadl_manager_nonce', 'security');
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $filter_id = isset($_POST['filter_id']) ? intval($_POST['filter_id']) : 0;
        $lang_filter = isset($_POST['lang']) ? sanitize_text_field($_POST['lang']) : '';
        
        $cache_key = 'yadl_cat_tree_html_v5_' . $lang_filter; 
        $use_cache = empty($search) && $filter_id === 0;

        if ($use_cache) {
            $cached_html = get_transient($cache_key);
            if ($cached_html !== false) { wp_send_json_success(array('html' => $cached_html)); return; }
        }

        $args = array('taxonomy'=>'yadl_category','hide_empty'=>false, 'lang' => $lang_filter); 
        if(!empty($search)) $args['name__like'] = $search;
        
        $terms = get_terms($args);
        $html = '';
        if(!empty($terms) && !is_wp_error($terms)){
            if(!empty($search)){
                foreach($terms as $term) $html .= self::build_category_item_html($term, 0);
            } elseif($filter_id > 0) {
                $root = get_term($filter_id); if($root) { $html .= self::build_category_item_html($root, 0); $html .= self::build_category_tree($filter_id, $terms, 1); }
            } else {
                $html = self::build_category_tree(0, $terms);
            }
        } else { $html = '<div class="yadl-no-results">'.__('No categories found.', 'yet-another-download-list').'</div>'; }

        if ($use_cache) { set_transient($cache_key, $html, 12 * HOUR_IN_SECONDS); }
        wp_send_json_success(array('html'=>$html));
    }
    
    private static function clear_category_cache() { 
        global $wpdb;
        $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_yadl_cat_tree_html_v5_%'");
    }

    private static function build_category_tree($parent_id, $all_terms, $level = 0) {
        $html = ''; foreach ($all_terms as $term) { if ($term->parent == $parent_id) { $html .= self::build_category_item_html($term, $level); $html .= self::build_category_tree($term->term_id, $all_terms, $level + 1); } } return $html;
    }

    private static function build_category_item_html($term, $level) {
        $indent_class = 'level-' . $level; $indent_style = ($level > 0) ? 'style="margin-left: ' . ($level * 30) . 'px;"' : '';
        $shortcode = '[yadl_list category="' . $term->slug . '"]';
        $pll_lang = self::get_item_language($term->term_id, 'term');
        $flag_html = self::get_language_flag_html($pll_lang);
        
        return '<div class="yadl-item yadl-category-item '.$indent_class.'" '.$indent_style.' data-id="'.$term->term_id.'" data-name="'.esc_attr($term->name).'" data-desc="'.esc_attr($term->description).'" data-parent="'.$term->parent.'" data-pll="'.esc_attr($pll_lang).'"><div class="yadl-tree-line"></div><div class="yadl-item-icon"><span class="dashicons dashicons-category"></span></div><div class="yadl-item-details"><div class="yadl-item-title">'.esc_html($term->name).'</div><div class="yadl-item-meta"><code style="background:transparent; padding:0; color:#555;">'.$shortcode.'</code> <span class="sep">&bull;</span> <span>Count: '.$term->count.'</span></div></div><div class="yadl-item-actions">'
        . '<button type="button" class="yadl-btn-icon duplicate-cat" title="'.__('Duplicate to Language', 'yet-another-download-list').'" data-id="'.$term->term_id.'"><span class="dashicons dashicons-admin-page"></span></button>'
        . '<button type="button" class="yadl-btn-icon copy-shortcode" title="Copy Shortcode" data-sc="'.esc_attr($shortcode).'"><span class="dashicons dashicons-shortcode"></span></button><button type="button" class="yadl-btn-icon edit-cat" title="Edit"><span class="dashicons dashicons-edit"></span></button><button type="button" class="yadl-btn-icon delete-cat" title="Delete"><span class="dashicons dashicons-trash"></span></button><span class="yadl-flag-icon" style="margin-left:10px; display:inline-flex; align-items:center;">'.$flag_html.'</span></div></div>';
    }

    public static function ajax_add_category() { check_ajax_referer('yadl_manager_nonce', 'security'); if(!current_user_can('manage_categories')) wp_send_json_error(); $name = sanitize_text_field($_POST['name']); $parent = intval($_POST['parent']); $slug = sanitize_title($name); if($parent > 0) { $p = get_term($parent, 'yadl_category'); if($p) $slug = $p->slug . '-' . $slug; } $res = wp_insert_term($name, 'yadl_category', array('description'=>sanitize_text_field($_POST['desc']),'parent'=>$parent, 'slug'=>$slug)); if(is_wp_error($res)) { wp_send_json_error($res->get_error_message()); } else { if (isset($_POST['polylang'])) self::set_item_language($res['term_id'], sanitize_text_field($_POST['polylang']), 'term'); self::clear_category_cache(); wp_send_json_success(); } }
    public static function ajax_update_category() { check_ajax_referer('yadl_manager_nonce', 'security'); if(!current_user_can('manage_categories')) wp_send_json_error(); $id=intval($_POST['id']); $name=sanitize_text_field($_POST['name']); $parent=intval($_POST['parent']); $slug = sanitize_title($name); if($parent > 0) { $p = get_term($parent, 'yadl_category'); if($p) $slug = $p->slug . '-' . $slug; } $res = wp_update_term($id, 'yadl_category', array('name'=>$name,'description'=>sanitize_text_field($_POST['desc']),'parent'=>$parent, 'slug'=>$slug)); if(is_wp_error($res)) { wp_send_json_error($res->get_error_message()); } else { if (isset($_POST['polylang'])) self::set_item_language($id, sanitize_text_field($_POST['polylang']), 'term'); self::clear_category_cache(); wp_send_json_success(); } }
    public static function ajax_delete_category() { check_ajax_referer('yadl_manager_nonce', 'security'); $res = wp_delete_term(intval($_POST['id']), 'yadl_category'); if(is_wp_error($res)) wp_send_json_error(); self::clear_category_cache(); wp_send_json_success(); }
    public static function ajax_reload_cat_dropdowns() { check_ajax_referer('yadl_manager_nonce', 'security'); $args = array('taxonomy'=>'yadl_category','hide_empty'=>false,'hierarchical'=>true,'show_option_none'=>__('None','yet-another-download-list'),'echo'=>0,'value_field'=>'term_id','name'=>'dummy'); $html = wp_dropdown_categories($args); preg_match_all('/<option.*?<\/option>/s', $html, $matches); wp_send_json_success(array('html'=>implode('', $matches[0]))); }
}
YADL_Admin::init();