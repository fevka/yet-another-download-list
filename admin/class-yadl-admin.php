<?php
/**
 * Admin File Manager (Dashboard Monochrome Update)
 * @package Yet_Another_Download_List
 */

defined('ABSPATH') || exit;

class YADL_Admin
{
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'register_menus'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));

        // AJAX: Files
        add_action('wp_ajax_yadl_fetch_files', array(__CLASS__, 'ajax_fetch_files'));
        add_action('wp_ajax_yadl_delete_files', array(__CLASS__, 'ajax_delete_files'));
        add_action('wp_ajax_yadl_quick_save', array(__CLASS__, 'ajax_quick_save'));
        add_action('wp_ajax_yadl_add_file', array(__CLASS__, 'ajax_add_file'));
        add_action('wp_ajax_yadl_get_subcats', array(__CLASS__, 'ajax_get_subcats'));
        add_action('wp_ajax_yadl_duplicate_file', array(__CLASS__, 'ajax_duplicate_file'));
        add_action('wp_ajax_yadl_save_file_order', array(__CLASS__, 'ajax_save_file_order'));

        // AJAX: Categories
        add_action('wp_ajax_yadl_fetch_categories', array(__CLASS__, 'ajax_fetch_categories'));
        add_action('wp_ajax_yadl_add_category', array(__CLASS__, 'ajax_add_category'));
        add_action('wp_ajax_yadl_delete_category', array(__CLASS__, 'ajax_delete_category'));
        add_action('wp_ajax_yadl_update_category', array(__CLASS__, 'ajax_update_category'));
        add_action('wp_ajax_yadl_duplicate_category', array(__CLASS__, 'ajax_duplicate_category'));
        add_action('wp_ajax_yadl_reload_cat_dropdowns', array(__CLASS__, 'ajax_reload_cat_dropdowns'));
        add_action('wp_ajax_yadl_save_category_order', array(__CLASS__, 'ajax_save_category_order'));

        // Utils
        add_action('wp_ajax_yadl_get_cats_by_lang', array(__CLASS__, 'ajax_get_cats_by_lang'));
        add_action('wp_ajax_yadl_scan_sizes', array(__CLASS__, 'ajax_scan_sizes'));

        // Settings & Content Management
        add_action('admin_post_yadl_export_settings', array(__CLASS__, 'handle_export_settings'));
        add_action('admin_post_yadl_export_content', array(__CLASS__, 'handle_export_content'));
        add_action('wp_ajax_yadl_import_settings', array(__CLASS__, 'ajax_import_settings'));
        add_action('wp_ajax_yadl_import_content', array(__CLASS__, 'ajax_import_content'));
        add_action('wp_ajax_yadl_reset_settings', array(__CLASS__, 'ajax_reset_settings'));
    }

    public static function register_menus()
    {
        // Ana Menü: Dashboard
        add_menu_page('YADL', 'YADL', 'manage_options', 'yadl-dashboard', array(__CLASS__, 'render_dashboard_page'), 'dashicons-download', 25);

        // Alt Menüler
        add_submenu_page('yadl-dashboard', __('Dashboard', 'yet-another-download-list'), __('Dashboard', 'yet-another-download-list'), 'manage_options', 'yadl-dashboard', array(__CLASS__, 'render_dashboard_page'));
        add_submenu_page('yadl-dashboard', __('YADL Files', 'yet-another-download-list'), __('Files', 'yet-another-download-list'), 'manage_options', 'yadl-manager', array(__CLASS__, 'render_manager_page'));
        add_submenu_page('yadl-dashboard', __('Categories', 'yet-another-download-list'), __('Categories', 'yet-another-download-list'), 'manage_categories', 'yadl-categories', array(__CLASS__, 'render_categories_page'));
        add_submenu_page('yadl-dashboard', __('Settings', 'yet-another-download-list'), __('Settings', 'yet-another-download-list'), 'manage_options', 'yadl-settings', array('YADL_Settings', 'render_page'));
    }

    public static function enqueue_assets($hook)
    {
        if (strpos($hook, 'yadl') === false)
            return;

        wp_enqueue_style('yadl-google-fonts', 'https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap', array(), null);
        wp_enqueue_script('jquery-ui-sortable');

        $fa_handles = array('font-awesome', 'fontawesome', 'font-awesome-free', 'fa-all', 'font-awesome-5', 'font-awesome-6', 'elementor-icons-fa-solid');
        $is_fa_loaded = false;
        foreach ($fa_handles as $handle) {
            if (wp_style_is($handle, 'enqueued') || wp_style_is($handle, 'done') || wp_script_is($handle, 'enqueued')) {
                $is_fa_loaded = true;
                break;
            }
        }
        if (!$is_fa_loaded) {
            wp_enqueue_script('yadl-fa-kit', 'https://kit.fontawesome.com/8408527364.js', array(), null, false);
            add_filter('script_loader_tag', function ($tag, $handle) {
                return ('yadl-fa-kit' === $handle) ? str_replace(' src', ' crossorigin="anonymous" src', $tag) : $tag;
            }, 10, 2);
        }

        wp_enqueue_media();
        wp_enqueue_style('yadl-admin-css', YADL_URL . 'assets/css/admin.css', array(), file_exists(YADL_PATH . 'assets/css/admin.css') ? filemtime(YADL_PATH . 'assets/css/admin.css') : YADL_VERSION);
        wp_enqueue_script('yadl-admin-js', YADL_URL . 'assets/js/admin.js', array('jquery', 'jquery-ui-sortable'), file_exists(YADL_PATH . 'assets/js/admin.js') ? filemtime(YADL_PATH . 'assets/js/admin.js') : YADL_VERSION, true);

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
            'select_lang_msg' => __('Please select a language.', 'yet-another-download-list'),
            'scan_confirm' => __('Start scanning all files?', 'yet-another-download-list'),
            'scan_complete' => __('Scan Completed Successfully!', 'yet-another-download-list'),
            'order_saved' => __('Order saved!', 'yet-another-download-list'),
            'loading' => __('Loading...', 'yet-another-download-list'),
            'reorder_files_on' => __('Sorting Mode Active: You can now drag and drop files to reorder them.', 'yet-another-download-list'),
            'reorder_cats_on' => __('Sorting Mode Active: Drag items right/left to create subcategories. Parent moves include children.', 'yet-another-download-list')
        ));
    }

    // --- HELPER FUNCTIONS ---
    private static function get_raw_languages()
    {
        $languages = array();
        if (function_exists('icl_get_languages')) {
            $raw_langs = icl_get_languages('skip_missing=0');
            if (!empty($raw_langs)) {
                foreach ($raw_langs as $l) {
                    $slug = $l['code'] ?? ($l['language_code'] ?? '');
                    $name = $l['native_name'] ?? ($l['translated_name'] ?? '');
                    if ($slug)
                        $languages[] = (object) array('slug' => $slug, 'name' => $name);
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

    public static function get_language_dropdown($id_attr, $context = 'filter')
    {
        $languages = self::get_raw_languages();
        $html = '<select id="' . $id_attr . '" class="yadl-input-select">';
        if ($context === 'filter') {
            $html .= '<option value="">' . __('Show All Languages', 'yet-another-download-list') . '</option>';
        }
        $html .= '<option value="neutral">' . __('Neutral (All Languages)', 'yet-another-download-list') . '</option>';
        if (!empty($languages)) {
            foreach ($languages as $lang) {
                $html .= '<option value="' . $lang->slug . '">' . $lang->name . '</option>';
            }
        }
        $html .= '</select>';
        return $html;
    }

    private static function set_item_language($id, $lang_code, $type = 'post')
    {
        if ($lang_code === 'neutral') {
            $lang_code = '';
        } elseif (empty($lang_code)) {
            return;
        }

        if (function_exists('pll_set_post_language') && $type === 'post')
            pll_set_post_language($id, $lang_code);
        elseif (function_exists('pll_set_term_language') && $type === 'term')
            pll_set_term_language($id, $lang_code);
        if (has_action('wpml_set_element_language_details')) {
            do_action('wpml_set_element_language_details', array('element_id' => $id, 'element_type' => ($type === 'post' ? 'post_yadl_download' : 'tax_yadl_category'), 'trid' => false, 'language_code' => $lang_code));
        }
    }

    private static function get_item_language($id, $type = 'post')
    {
        if ($type === 'post' && function_exists('pll_get_post_language'))
            return pll_get_post_language($id);
        if ($type === 'term' && function_exists('pll_get_term_language'))
            return pll_get_term_language($id);
        if (function_exists('wpml_get_language_information')) {
            $info = wpml_get_language_information(null, $id);
            if (!is_wp_error($info) && isset($info['language_code']))
                return $info['language_code'];
        }
        return '';
    }

    private static function get_language_flag_html($slug)
    {
        if (empty($slug))
            return '<i class="fa-solid fa-language" style="color:#3C4245; font-size:16px; vertical-align:middle;" title="' . __('All Languages', 'yet-another-download-list') . '"></i>';
        if (function_exists('icl_get_languages')) {
            $languages = icl_get_languages('skip_missing=0');
            if (isset($languages[$slug]['country_flag_url']))
                return '<img src="' . esc_url($languages[$slug]['country_flag_url']) . '" style="width:18px; vertical-align:middle;">';
        }
        if (function_exists('pll_languages_list')) {
            $languages = pll_languages_list(array('fields' => 'all'));
            if (!empty($languages)) {
                foreach ($languages as $lang) {
                    if (is_object($lang) && isset($lang->slug) && $lang->slug === $slug && !empty($lang->flag))
                        return '<span style="vertical-align:middle; display:inline-block;">' . $lang->flag . '</span>';
                }
            }
        }
        return '';
    }

    private static function duplicate_post_to_language($post_id, $lang)
    {
        $post = get_post($post_id);
        if (!$post)
            return new WP_Error('invalid_post', 'Post not found');

        $new_post_args = array(
            'post_title' => $post->post_title . ($lang ? ' (' . strtoupper($lang) . ')' : ' (Copy)'),
            'post_content' => $post->post_content,
            'post_status' => $post->post_status,
            'post_type' => $post->post_type,
            'post_author' => get_current_user_id(),
            'menu_order' => $post->menu_order
        );

        $new_post_id = wp_insert_post($new_post_args);
        if (is_wp_error($new_post_id))
            return $new_post_id;

        // Copy Meta
        $meta_keys = get_post_custom_keys($post_id);
        if ($meta_keys) {
            foreach ($meta_keys as $key) {
                if ($key === 'yadl_lang')
                    continue;
                $meta_values = get_post_custom_values($key, $post_id);
                foreach ($meta_values as $value) {
                    $value = maybe_unserialize($value);
                    add_post_meta($new_post_id, $key, $value);
                }
            }
        }

        // Set Language
        self::set_item_language($new_post_id, $lang, 'post');
        update_post_meta($new_post_id, 'yadl_lang', $lang);

        return $new_post_id;
    }

    private static function duplicate_term_to_language($term_id, $lang)
    {
        $term = get_term($term_id, 'yadl_category');
        if (!$term || is_wp_error($term))
            return false;

        $new_name = $term->name . ($lang ? ' (' . strtoupper($lang) . ')' : ' (Copy)');

        $new_term = wp_insert_term($new_name, 'yadl_category', array(
            'description' => $term->description,
            'parent' => 0
        ));

        if (is_wp_error($new_term))
            return false;

        $new_term_id = $new_term['term_id'];

        // Copy Meta
        $meta = get_term_meta($term_id);
        foreach ($meta as $key => $values) {
            if ($key === 'yadl_lang')
                continue;
            foreach ($values as $value) {
                $value = maybe_unserialize($value);
                add_term_meta($new_term_id, $key, $value);
            }
        }

        // Set Language
        self::set_item_language($new_term_id, $lang, 'term');
        update_term_meta($new_term_id, 'yadl_lang', $lang);

        return $new_term_id;
    }

    // --- DASHBOARD PAGE ---
    public static function render_dashboard_page()
    {
        global $wpdb;

        // Performance: Cache dashboard stats for 5 minutes
        $cached_stats = get_transient('yadl_dashboard_stats');
        if ($cached_stats !== false) {
            $total_files = $cached_stats['total_files'];
            $total_cats = $cached_stats['total_cats'];
            $total_downloads = $cached_stats['total_downloads'];
        } else {
            $total_files = wp_count_posts('yadl_download')->publish;
            $total_cats = wp_count_terms(array('taxonomy' => 'yadl_category', 'hide_empty' => false));
            $total_downloads = $wpdb->get_var("SELECT SUM(meta_value) FROM $wpdb->postmeta WHERE meta_key = '_yadl_download_count'");
            if (!$total_downloads)
                $total_downloads = 0;

            // Cache for 5 minutes
            set_transient('yadl_dashboard_stats', array(
                'total_files' => $total_files,
                'total_cats' => $total_cats,
                'total_downloads' => $total_downloads
            ), 5 * MINUTE_IN_SECONDS);
        }

        $popular_args = array(
            'post_type' => 'yadl_download',
            'posts_per_page' => 5,
            'meta_key' => '_yadl_download_count',
            'orderby' => 'meta_value_num',
            'order' => 'DESC',
            'post_status' => 'publish'
        );
        $popular_query = new WP_Query($popular_args);

        // Prepare chart data for top downloads
        $chart_labels = array();
        $chart_data = array();
        $chart_query = new WP_Query(array(
            'post_type' => 'yadl_download',
            'posts_per_page' => 8,
            'meta_key' => '_yadl_download_count',
            'orderby' => 'meta_value_num',
            'order' => 'DESC',
            'post_status' => 'publish'
        ));
        if ($chart_query->have_posts()) {
            while ($chart_query->have_posts()) {
                $chart_query->the_post();
                $chart_labels[] = get_the_title();
                $chart_data[] = (int) get_post_meta(get_the_ID(), '_yadl_download_count', true);
            }
            wp_reset_postdata();
        }

        // Prepare category distribution data
        $cat_labels = array();
        $cat_data = array();
        $cat_colors = array('#4f46e5', '#06b6d4', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#6366f1');
        $categories = get_terms(array('taxonomy' => 'yadl_category', 'hide_empty' => false));
        if (!is_wp_error($categories) && !empty($categories)) {
            foreach ($categories as $index => $cat) {
                $cat_labels[] = $cat->name;
                $cat_data[] = $cat->count;
            }
        }

        $recent_args = array(
            'post_type' => 'yadl_download',
            'posts_per_page' => 5,
            'orderby' => 'date',
            'order' => 'DESC',
            'post_status' => 'publish'
        );
        $recent_query = new WP_Query($recent_args);
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <h1 class="wp-heading-inline"><?php _e('YADL Dashboard', 'yet-another-download-list'); ?></h1>

            <div class="yadl-dashboard-widgets">
                <div class="yadl-widget-card stat-card">
                    <div class="stat-icon"><i class="dashicons dashicons-download"></i></div>
                    <div class="stat-info">
                        <h3><?php echo number_format_i18n($total_files); ?></h3>
                        <span><?php _e('Total Files', 'yet-another-download-list'); ?></span>
                    </div>
                </div>
                <div class="yadl-widget-card stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-cloud-arrow-down"></i></div>
                    <div class="stat-info">
                        <h3><?php echo number_format_i18n($total_downloads); ?></h3>
                        <span><?php _e('Total Downloads', 'yet-another-download-list'); ?></span>
                    </div>
                </div>
                <div class="yadl-widget-card stat-card">
                    <div class="stat-icon"><i class="dashicons dashicons-category"></i></div>
                    <div class="stat-info">
                        <h3><?php echo number_format_i18n($total_cats); ?></h3>
                        <span><?php _e('Categories', 'yet-another-download-list'); ?></span>
                    </div>
                </div>
            </div>

            <div class="yadl-dashboard-tables">
                <div class="yadl-widget-card table-card">
                    <div class="card-header">
                        <h2><?php _e('Most Downloaded Files', 'yet-another-download-list'); ?></h2>
                    </div>
                    <div class="card-body">
                        <?php if ($popular_query->have_posts()): ?>
                            <table class="yadl-simple-table">
                                <thead>
                                    <tr>
                                        <th><?php _e('File Name', 'yet-another-download-list'); ?></th>
                                        <th style="text-align:right;"><?php _e('Downloads', 'yet-another-download-list'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($popular_query->have_posts()):
                                        $popular_query->the_post();
                                        $id = get_the_ID();
                                        $count = get_post_meta($id, '_yadl_download_count', true);
                                        $url = get_post_meta($id, '_yadl_file_url', true);
                                        $info = get_post_meta($id, '_yadl_file_info', true);
                                        $terms = get_the_terms($id, 'yadl_category');
                                        $cat_id = ($terms && !is_wp_error($terms) && !empty($terms)) ? $terms[0]->term_id : 0;
                                        $pll = self::get_item_language($id, 'post');
                                        if (empty($pll))
                                            $pll = 'neutral';
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="#" class="yadl-dashboard-edit-file" data-id="<?php echo $id; ?>"
                                                    data-title="<?php echo esc_attr(get_the_title()); ?>"
                                                    data-url="<?php echo esc_url($url); ?>" data-info="<?php echo esc_attr($info); ?>"
                                                    data-cat="<?php echo $cat_id; ?>" data-pll="<?php echo esc_attr($pll); ?>">
                                                    <strong><?php the_title(); ?></strong>
                                                </a>
                                            </td>
                                            <td style="text-align:right;"><span class="yadl-badge-gray"><?php echo $count; ?></span>
                                            </td>
                                        </tr>
                                    <?php endwhile;
                                    wp_reset_postdata(); ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="yadl-empty-text"><?php _e('No downloads yet.', 'yet-another-download-list'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="yadl-widget-card table-card">
                    <div class="card-header">
                        <h2><?php _e('Recently Added', 'yet-another-download-list'); ?></h2>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_query->have_posts()): ?>
                            <table class="yadl-simple-table">
                                <thead>
                                    <tr>
                                        <th><?php _e('File Name', 'yet-another-download-list'); ?></th>
                                        <th style="text-align:right;"><?php _e('Date', 'yet-another-download-list'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($recent_query->have_posts()):
                                        $recent_query->the_post();
                                        $id = get_the_ID();
                                        $url = get_post_meta($id, '_yadl_file_url', true);
                                        $info = get_post_meta($id, '_yadl_file_info', true);
                                        $terms = get_the_terms($id, 'yadl_category');
                                        $cat_id = ($terms && !is_wp_error($terms) && !empty($terms)) ? $terms[0]->term_id : 0;
                                        $pll = self::get_item_language($id, 'post');
                                        if (empty($pll))
                                            $pll = 'neutral';
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="#" class="yadl-dashboard-edit-file" data-id="<?php echo $id; ?>"
                                                    data-title="<?php echo esc_attr(get_the_title()); ?>"
                                                    data-url="<?php echo esc_url($url); ?>" data-info="<?php echo esc_attr($info); ?>"
                                                    data-cat="<?php echo $cat_id; ?>" data-pll="<?php echo esc_attr($pll); ?>">
                                                    <strong><?php the_title(); ?></strong>
                                                </a>
                                            </td>
                                            <td style="text-align:right; color:#777;"><?php echo get_the_date('d M Y'); ?></td>
                                        </tr>
                                    <?php endwhile;
                                    wp_reset_postdata(); ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="yadl-empty-text"><?php _e('No files found.', 'yet-another-download-list'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div id="yadl-edit-modal" class="yadl-modal-overlay">
                <div class="yadl-modal">
                    <div class="yadl-modal-header">
                        <h3><?php _e('Quick Edit', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close"
                            data-target="yadl-edit-modal">&times;</span>
                    </div>
                    <div class="yadl-modal-body"><input type="hidden" id="qe_post_id">
                        <div class="yadl-form-group"><label><?php _e('Title', 'yet-another-download-list'); ?></label><input
                                type="text" id="qe_title" class="yadl-input"></div>
                        <div class="yadl-form-row">
                            <div class="yadl-form-group" style="width: 50%;">
                                <label><?php _e('Info', 'yet-another-download-list'); ?></label><input type="text" id="qe_info"
                                    class="yadl-input">
                            </div>
                            <div class="yadl-form-group" style="width: 50%;">
                                <label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('qe_polylang', 'editor'); ?>
                            </div>
                        </div>
                        <div class="yadl-form-row">
                            <div class="yadl-form-group yadl-col-category">
                                <label><?php _e('Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy' => 'yadl_category', 'hide_empty' => 0, 'hierarchical' => true, 'name' => 'qe_category', 'id' => 'qe_category', 'class' => 'yadl-input-select', 'value_field' => 'term_id', 'show_option_none' => __('Select Category', 'yet-another-download-list'))); ?>
                            </div>
                            <div class="yadl-form-group yadl-col-url">
                                <label><?php _e('File URL', 'yet-another-download-list'); ?></label>
                                <div class="yadl-upload-group"><input type="text" id="qe_url" class="yadl-input"><button
                                        type="button" class="button" id="yadl_upload_btn_edit"><span
                                            class="dashicons dashicons-cloud-upload"></span></button></div>
                            </div>
                        </div>
                    </div>
                    <div class="yadl-modal-footer"><button type="button" class="button"
                            data-target="yadl-edit-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button
                            type="button" class="button button-primary"
                            id="yadl-save-edit"><?php _e('Save Changes', 'yet-another-download-list'); ?></button></div>
                </div>
            </div>
        </div>
        <?php
    }

    // --- AJAX HANDLERS ---
    public static function ajax_delete_files()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts'))
            wp_send_json_error('Permission denied');

        $ids = isset($_POST['ids']) ? (array) $_POST['ids'] : array();
        if (empty($ids))
            wp_send_json_error('No files selected');

        // Security: Rate limiting - max 50 items per request
        if (count($ids) > 50) {
            wp_send_json_error(__('Maximum 50 files can be deleted at once.', 'yet-another-download-list'));
        }

        $deleted = 0;
        foreach ($ids as $id) {
            $id = intval($id);
            if (get_post_type($id) === 'yadl_download') {
                wp_delete_post($id, true);
                $deleted++;
            }
        }

        // Clear dashboard cache after deletion
        delete_transient('yadl_dashboard_stats');

        wp_send_json_success(sprintf(__('%d files deleted', 'yet-another-download-list'), $deleted));
    }

    public static function ajax_add_file()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts'))
            wp_send_json_error('Permission denied');

        $title = sanitize_text_field($_POST['title']);
        $url = esc_url_raw($_POST['url']);
        $cat = intval($_POST['cat']);
        $info = sanitize_text_field($_POST['info']);
        $lang = isset($_POST['polylang']) ? sanitize_text_field($_POST['polylang']) : '';

        if (empty($title))
            wp_send_json_error('Title is required');

        $post_data = array('post_title' => $title, 'post_type' => 'yadl_download', 'post_status' => 'publish');
        $post_id = wp_insert_post($post_data);

        if (is_wp_error($post_id))
            wp_send_json_error($post_id->get_error_message());

        update_post_meta($post_id, '_yadl_file_url', $url);
        update_post_meta($post_id, '_yadl_file_info', $info);
        update_post_meta($post_id, '_yadl_download_count', 0);

        if ($url) {
            $size = YADL_Helper::get_remote_file_size($url);
            update_post_meta($post_id, '_yadl_file_size', $size);
        }

        if ($cat > 0) {
            wp_set_post_terms($post_id, array($cat), 'yadl_category');
        }
        if (!empty($lang)) {
            self::set_item_language($post_id, $lang, 'post');
        }
        // Clear dashboard cache after adding file
        delete_transient('yadl_dashboard_stats');

        wp_send_json_success('File added successfully');
    }

    public static function ajax_save_file_order()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts'))
            wp_send_json_error('Permission denied');

        $order = isset($_POST['order']) ? (array) $_POST['order'] : array();

        if (!empty($order)) {
            // Güvenlik Hardening: indexlerin sıralı olduğundan emin ol (0, 1, 2...)
            $order = array_values($order);

            foreach ($order as $index => $post_id) {
                // Her ihtimale karşı ID'nin int olduğunu doğrula
                $pid = intval($post_id);
                if ($pid > 0) {
                    wp_update_post(array('ID' => $pid, 'menu_order' => intval($index)));
                }
            }
            wp_send_json_success('Order saved');
        }
        wp_send_json_error('No data');
    }

    public static function ajax_save_category_order()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('manage_categories'))
            wp_send_json_error('Permission denied');

        $order_data = isset($_POST['order']) ? (array) $_POST['order'] : array();

        if (!empty($order_data)) {
            foreach ($order_data as $item) {
                // Güvenlik Hardening: Anahtarların varlığını kontrol et
                if (isset($item['id'], $item['parent'], $item['order'])) {
                    $term_id = intval($item['id']);
                    $parent_id = intval($item['parent']);
                    $menu_order = intval($item['order']);

                    if ($term_id > 0) {
                        wp_update_term($term_id, 'yadl_category', array('parent' => $parent_id));
                        update_term_meta($term_id, 'yadl_term_order', $menu_order);
                    }
                }
            }
            wp_send_json_success('Category structure updated successfully.');
        }
        wp_send_json_error('No data received');
    }

    public static function ajax_scan_sizes()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('manage_options'))
            wp_send_json_error('Auth failed');
        $paged = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
        $per_page = 5;
        $args = array('post_type' => 'yadl_download', 'post_status' => 'any', 'posts_per_page' => $per_page, 'paged' => $paged, 'fields' => 'ids');
        $query = new WP_Query($args);
        $ids = $query->posts;
        $total = $query->found_posts;
        $max_pages = $query->max_num_pages;
        foreach ($ids as $id) {
            $url = get_post_meta($id, '_yadl_file_url', true);
            if ($url) {
                $size = YADL_Helper::get_remote_file_size($url);
                if ($size) {
                    update_post_meta($id, '_yadl_file_size', $size);
                }
            }
        }
        wp_send_json_success(array('paged' => $paged, 'max_pages' => $max_pages, 'total' => $total, 'processed_in_batch' => count($ids), 'done' => ($paged >= $max_pages)));
    }

    public static function ajax_fetch_files()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        $lang_filter = isset($_POST['lang']) ? sanitize_text_field($_POST['lang']) : '';
        $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 15;
        $args = array(
            'post_type' => 'yadl_download',
            'posts_per_page' => $per_page,
            'paged' => isset($_POST['paged']) ? intval($_POST['paged']) : 1,
            'post_status' => 'publish',
            'orderby' => 'menu_order',
            'order' => 'ASC'
        );

        $tax_queries = array();
        if (isset($_POST['category']) && intval($_POST['category']) > 0) {
            $tax_queries[] = array('taxonomy' => 'yadl_category', 'field' => 'term_id', 'terms' => intval($_POST['category']), 'include_children' => true);
        }

        if (!empty($lang_filter)) {
            if ($lang_filter === 'neutral') {
                $tax_queries[] = array('taxonomy' => 'language', 'operator' => 'NOT EXISTS');
            } else {
                $tax_queries[] = array('taxonomy' => 'language', 'field' => 'slug', 'terms' => $lang_filter);
            }
        }

        if (!empty($tax_queries)) {
            if (count($tax_queries) > 1) {
                $tax_queries['relation'] = 'AND';
            }
            $args['tax_query'] = $tax_queries;
        }

        if (!empty($_POST['search']))
            $args['s'] = sanitize_text_field($_POST['search']);

        $query = new WP_Query($args);
        $html = '';

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $url = get_post_meta($id, '_yadl_file_url', true);
                $info_text = get_post_meta($id, '_yadl_file_info', true);
                $file_size = get_post_meta($id, '_yadl_file_size', true);
                $download_count = (int) get_post_meta($id, '_yadl_download_count', true);
                $info = YADL_Helper::get_file_info($url);

                $terms = get_the_terms($id, 'yadl_category');
                $cat_name = 'Uncategorized';
                $cat_id = 0;
                if ($terms && !is_wp_error($terms) && !empty($terms)) {
                    $cat_name = $terms[0]->name;
                    $cat_id = $terms[0]->term_id;
                }

                $icon = (strpos($info['icon'], 'fa-') !== false) ? '<i class="' . $info['icon'] . '"></i>' : '<span class="dashicons">&#x' . $info['icon'] . ';</span>';

                $pll_lang = self::get_item_language($id, 'post');
                if (empty($pll_lang))
                    $pll_lang = 'neutral';

                $flag_html = self::get_language_flag_html($pll_lang === 'neutral' ? '' : $pll_lang);

                $html .= '<div class="yadl-item" data-id="' . $id . '" data-title="' . esc_attr(get_the_title()) . '" data-url="' . esc_url($url) . '" data-info="' . esc_attr($info_text) . '" data-cat="' . $cat_id . '" data-pll="' . esc_attr($pll_lang) . '">';
                $html .= '<div class="yadl-select-indicator"><span class="dashicons dashicons-yes"></span></div>';
                $html .= '<div class="yadl-stat-badge" title="' . sprintf(__('%s Total Downloads', 'yet-another-download-list'), $download_count) . '"><i class="fa-solid fa-download"></i><span class="yadl-stat-count">' . $download_count . '</span></div>';
                $html .= '<div class="yadl-item-icon">' . $icon . '</div>';
                $html .= '<div class="yadl-item-details"><div class="yadl-item-title">' . esc_html(get_the_title()) . '</div><div class="yadl-item-meta"><span>' . strtoupper($info['ext']) . '</span>';
                if ($file_size)
                    $html .= ' <span class="sep">&bull;</span> <span>' . esc_html($file_size) . '</span>';
                $html .= ' <span class="sep">&bull;</span> <span>' . esc_html($cat_name) . '</span></div></div><div class="yadl-item-actions"><button type="button" class="yadl-btn-icon duplicate-file" title="' . __('Duplicate to Language', 'yet-another-download-list') . '" data-id="' . $id . '"><span class="dashicons dashicons-admin-page"></span></button><button type="button" class="yadl-btn-icon copy-shortcode" title="Copy ID" data-sc="[yadl_list id=' . $id . ']"><span class="dashicons dashicons-shortcode"></span></button><button type="button" class="yadl-btn-icon edit-file" title="Edit"><span class="dashicons dashicons-edit"></span></button><button type="button" class="yadl-btn-icon delete-file" title="Delete" data-id="' . $id . '"><span class="dashicons dashicons-trash"></span></button><span class="yadl-flag-icon" style="margin-left:10px; display:inline-flex; align-items:center;">' . $flag_html . '</span></div></div>';
            }
            wp_reset_postdata();
        } else {
            $html = '<div class="yadl-no-results">' . __('No files found.', 'yet-another-download-list') . '</div>';
        }
        wp_send_json_success(array('html' => $html, 'max_pages' => $query->max_num_pages, 'current_page' => $args['paged']));
    }

    public static function ajax_quick_save()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts'))
            wp_send_json_error(__('Permission denied', 'yet-another-download-list'));

        $pid = intval($_POST['id']);
        if ($pid <= 0 || get_post_type($pid) !== 'yadl_download')
            wp_send_json_error(__('Invalid file ID', 'yet-another-download-list'));
        wp_update_post(array('ID' => $pid, 'post_title' => sanitize_text_field($_POST['title'])));
        $url = esc_url_raw($_POST['url']);
        update_post_meta($pid, '_yadl_file_url', $url);
        update_post_meta($pid, '_yadl_file_info', sanitize_text_field($_POST['info']));
        $size = YADL_Helper::get_remote_file_size($url);
        update_post_meta($pid, '_yadl_file_size', $size);
        $cat_id = intval($_POST['cat']);
        if ($cat_id > 0) {
            wp_set_post_terms($pid, array($cat_id), 'yadl_category');
        } else {
            wp_set_object_terms($pid, array(), 'yadl_category');
        }
        if (isset($_POST['polylang']))
            self::set_item_language($pid, sanitize_text_field($_POST['polylang']), 'post');
        wp_send_json_success();
    }

    public static function ajax_duplicate_file()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('edit_posts'))
            wp_send_json_error('Permission denied');
        $id = intval($_POST['id']);
        $lang = sanitize_text_field($_POST['lang']);
        if ($id > 0 && !empty($lang)) {
            $result = self::duplicate_post_to_language($id, $lang);
            if (is_wp_error($result)) {
                wp_send_json_error($result->get_error_message());
            } else {
                wp_send_json_success(array('message' => __('File duplicated!', 'yet-another-download-list'), 'id' => $result));
            }
        }
        wp_send_json_error('Invalid request');
    }
    public static function ajax_duplicate_category()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('manage_categories'))
            wp_send_json_error('Permission denied');
        $id = intval($_POST['id']);
        $lang = sanitize_text_field($_POST['lang']);
        if ($id > 0 && !empty($lang)) {
            $new_term = self::duplicate_term_to_language($id, $lang);
            if ($new_term) {
                wp_send_json_success(array('message' => __('Category duplicated!', 'yet-another-download-list')));
            } else {
                wp_send_json_error('Error duplicating category.');
            }
        }
        wp_send_json_error('Invalid request');
    }
    public static function ajax_get_subcats()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        $terms = get_terms(array('taxonomy' => 'yadl_category', 'parent' => intval($_POST['parent_id']), 'hide_empty' => false));
        $html = '<option value="0">' . __('All Subcategories', 'yet-another-download-list') . '</option>';
        foreach ($terms as $t)
            $html .= '<option value="' . $t->term_id . '">' . esc_html($t->name) . '</option>';
        wp_send_json_success(array('html' => $html, 'has_terms' => !empty($terms)));
    }

    // --- KATEGORİ LİSTELEME ---
    public static function ajax_fetch_categories()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $filter_id = isset($_POST['filter_id']) ? intval($_POST['filter_id']) : 0;
        $lang_filter = isset($_POST['lang']) ? sanitize_text_field($_POST['lang']) : '';

        $args = array(
            'taxonomy' => 'yadl_category',
            'hide_empty' => false,
            'suppress_filters' => true
        );
        if (!empty($search))
            $args['name__like'] = $search;

        $terms = get_terms($args);

        $html = '';
        if (!empty($terms) && !is_wp_error($terms)) {

            $filtered_terms = array();
            foreach ($terms as $t) {
                $t->order_val = (int) get_term_meta($t->term_id, 'yadl_term_order', true);

                $lang = self::get_item_language($t->term_id, 'term');
                if (!empty($lang_filter)) {
                    if ($lang_filter === 'neutral') {
                        if (empty($lang))
                            $filtered_terms[] = $t;
                    } else {
                        if ($lang === $lang_filter)
                            $filtered_terms[] = $t;
                    }
                } else {
                    $filtered_terms[] = $t;
                }
            }
            $terms = $filtered_terms;

            usort($terms, function ($a, $b) {
                if ($a->order_val == $b->order_val)
                    return 0;
                return ($a->order_val < $b->order_val) ? -1 : 1;
            });

            if (!empty($search)) {
                foreach ($terms as $term)
                    $html .= self::build_category_item_html($term, 0, false);
            } elseif ($filter_id > 0) {
                $root = get_term($filter_id);
                if ($root) {
                    $html .= '<ol class="yadl-dd-list">';
                    $html .= self::build_category_item_html($root, 0, true);
                    $html .= self::build_category_tree($filter_id, $terms);
                    $html .= '</ol>';
                }
            } else {
                $html .= '<ol class="yadl-dd-list">';
                $html .= self::build_category_tree(0, $terms);
                $html .= '</ol>';
            }
        } else {
            $html = '<div class="yadl-no-results">' . __('No categories found.', 'yet-another-download-list') . '</div>';
        }

        wp_send_json_success(array('html' => $html));
    }

    private static function build_category_tree($parent_id, $all_terms)
    {
        $html = '';
        foreach ($all_terms as $term) {
            if ($term->parent == $parent_id) {
                $children_html = self::build_category_tree($term->term_id, $all_terms);
                $html .= self::build_category_item_html($term, 0, true, $children_html);
            }
        }
        return $html;
    }

    private static function build_category_item_html($term, $level, $is_nested = false, $children_html = '')
    {
        $shortcode = '[yadl_list category="' . $term->slug . '"]';
        $pll_lang = self::get_item_language($term->term_id, 'term');
        if (empty($pll_lang))
            $pll_lang = 'neutral';
        $flag_html = self::get_language_flag_html($pll_lang === 'neutral' ? '' : $pll_lang);

        $wrapper_tag = $is_nested ? 'li' : 'div';
        $item_class = 'yadl-dd-item';

        $output = '<' . $wrapper_tag . ' class="' . $item_class . '" data-id="' . $term->term_id . '">';
        $output .= '<div class="yadl-dd-handle yadl-item" data-id="' . $term->term_id . '" data-name="' . esc_attr($term->name) . '" data-desc="' . esc_attr($term->description) . '" data-parent="' . $term->parent . '" data-pll="' . esc_attr($pll_lang) . '">';
        $output .= '<div class="yadl-item-icon"><span class="dashicons dashicons-category"></span></div>';
        $output .= '<div class="yadl-item-details"><div class="yadl-item-title">' . esc_html($term->name) . '</div><div class="yadl-item-meta"><code style="background:transparent; padding:0; color:#555;">' . $shortcode . '</code> <span class="sep">&bull;</span> <span>Count: ' . $term->count . '</span></div></div>';
        $output .= '<div class="yadl-item-actions"><button type="button" class="yadl-btn-icon duplicate-cat" title="' . __('Duplicate to Language', 'yet-another-download-list') . '" data-id="' . $term->term_id . '"><span class="dashicons dashicons-admin-page"></span></button><button type="button" class="yadl-btn-icon copy-shortcode" title="Copy Shortcode" data-sc="' . esc_attr($shortcode) . '"><span class="dashicons dashicons-shortcode"></span></button><button type="button" class="yadl-btn-icon edit-cat" title="Edit"><span class="dashicons dashicons-edit"></span></button><button type="button" class="yadl-btn-icon delete-cat" title="Delete"><span class="dashicons dashicons-trash"></span></button><span class="yadl-flag-icon" style="margin-left:10px; display:inline-flex; align-items:center;">' . $flag_html . '</span></div>';
        $output .= '</div>';

        if ($is_nested) {
            $output .= '<ol class="children">';
            if (!empty($children_html)) {
                $output .= $children_html;
            }
            $output .= '</ol>';
        }
        $output .= '</' . $wrapper_tag . '>';
        return $output;
    }

    public static function ajax_add_category()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('manage_categories'))
            wp_send_json_error();
        $name = sanitize_text_field($_POST['name']);
        $parent = intval($_POST['parent']);
        $slug = sanitize_title($name);
        if ($parent > 0) {
            $p = get_term($parent, 'yadl_category');
            if ($p)
                $slug = $p->slug . '-' . $slug;
        }
        $res = wp_insert_term($name, 'yadl_category', array('description' => sanitize_text_field($_POST['desc']), 'parent' => $parent, 'slug' => $slug));
        if (is_wp_error($res)) {
            wp_send_json_error($res->get_error_message());
        } else {
            update_term_meta($res['term_id'], 'yadl_term_order', 0);
            if (isset($_POST['polylang']))
                self::set_item_language($res['term_id'], sanitize_text_field($_POST['polylang']), 'term');
            wp_send_json_success();
        }
    }
    public static function ajax_update_category()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('manage_categories'))
            wp_send_json_error();
        $id = intval($_POST['id']);
        $name = sanitize_text_field($_POST['name']);
        $parent = intval($_POST['parent']);
        $slug = sanitize_title($name);
        if ($parent > 0) {
            $p = get_term($parent, 'yadl_category');
            if ($p)
                $slug = $p->slug . '-' . $slug;
        }
        $res = wp_update_term($id, 'yadl_category', array('name' => $name, 'description' => sanitize_text_field($_POST['desc']), 'parent' => $parent, 'slug' => $slug));
        if (is_wp_error($res)) {
            wp_send_json_error($res->get_error_message());
        } else {
            if (isset($_POST['polylang']))
                self::set_item_language($id, sanitize_text_field($_POST['polylang']), 'term');
            wp_send_json_success();
        }
    }
    public static function ajax_delete_category()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        if (!current_user_can('manage_categories'))
            wp_send_json_error(__('Permission denied', 'yet-another-download-list'));

        $term_id = intval($_POST['id']);
        if ($term_id <= 0)
            wp_send_json_error(__('Invalid category ID', 'yet-another-download-list'));

        $res = wp_delete_term($term_id, 'yadl_category');
        if (is_wp_error($res))
            wp_send_json_error();
        wp_send_json_success();
    }
    public static function ajax_reload_cat_dropdowns()
    {
        check_ajax_referer('yadl_manager_nonce', 'security');
        $args = array('taxonomy' => 'yadl_category', 'hide_empty' => false, 'hierarchical' => true, 'show_option_none' => __('None', 'yet-another-download-list'), 'echo' => 0, 'value_field' => 'term_id', 'name' => 'dummy');
        $html = wp_dropdown_categories($args);
        preg_match_all('/<option.*?<\/option>/s', $html, $matches);
        wp_send_json_success(array('html' => implode('', $matches[0])));
    }

    public static function render_manager_page()
    {
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <div class="yadl-header-area">
                <h1 class="wp-heading-inline"><?php _e('File Manager', 'yet-another-download-list'); ?></h1><button
                    type="button" class="page-title-action"
                    id="yadl-open-add-modal"><?php _e('Add New', 'yet-another-download-list'); ?></button>
            </div>
            <div class="yadl-manager-toolbar">
                <div class="yadl-toolbar-left">
                    <div class="yadl-view-switcher"><button type="button" class="yadl-view-btn active" data-view="grid"><span
                                class="dashicons dashicons-grid-view"></span></button><button type="button"
                            class="yadl-view-btn" data-view="list"><span class="dashicons dashicons-list-view"></span></button>
                    </div>
                    <button type="button" class="button yadl-icon-btn" id="yadl-toggle-sort"
                        title="<?php esc_attr_e('Reorder Files', 'yet-another-download-list'); ?>"><i
                            class="fa-solid fa-sort"></i></button>
                    <div class="yadl-filter-wrap" style="display:flex; gap:10px;">
                        <?php echo self::get_language_dropdown('yadl-filter-lang', 'filter'); ?>
                        <?php wp_dropdown_categories(array('taxonomy' => 'yadl_category', 'name' => 'yadl-filter-parent', 'id' => 'yadl-filter-parent', 'show_option_all' => __('All Main Categories', 'yet-another-download-list'), 'parent' => 0, 'hide_empty' => false, 'class' => 'yadl-input-select', 'value_field' => 'term_id')); ?>
                        <select id="yadl-filter-sub" class="yadl-input-select"
                            style="display:none; width: auto; min-width:150px;">
                            <option value="0"><?php _e('All Subcategories', 'yet-another-download-list'); ?></option>
                        </select>
                        <select id="yadl-per-page" class="yadl-input-select" style="width: auto; min-width: 60px;">
                            <option value="10">10</option>
                            <option value="15" selected>15</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                    <div class="yadl-bulk-actions" style="display:none;"><button type="button" class="button button-link-delete"
                            id="yadl-bulk-delete"><span class="dashicons dashicons-trash"></span>
                            <?php _e('Delete Selected', 'yet-another-download-list'); ?></button></div>
                </div>
                <div class="yadl-search-wrap"><span class="dashicons dashicons-search"></span><input type="text"
                        id="yadl-manager-search"
                        placeholder="<?php esc_attr_e('Search files...', 'yet-another-download-list'); ?>"></div>
            </div>
            <div id="yadl-file-container" class="yadl-view-grid">
                <div class="yadl-loading"><span class="spinner is-active"></span>
                    <?php _e('Loading files...', 'yet-another-download-list'); ?></div>
            </div>
            <div id="yadl-pagination" class="yadl-pagination"></div>
            <div id="yadl-add-modal" class="yadl-modal-overlay">
                <div class="yadl-modal">
                    <div class="yadl-modal-header">
                        <h3><?php _e('Add New File', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close"
                            data-target="yadl-add-modal">&times;</span>
                    </div>
                    <div class="yadl-modal-body">
                        <form id="yadl-add-form">
                            <div class="yadl-form-group"><label><?php _e('Title', 'yet-another-download-list'); ?></label><input
                                    type="text" id="new_file_title" class="yadl-input" required></div>
                            <div class="yadl-form-row">
                                <div class="yadl-form-group" style="width: 50%;">
                                    <label><?php _e('Info', 'yet-another-download-list'); ?></label><input type="text"
                                        id="new_file_info" class="yadl-input">
                                </div>
                                <div class="yadl-form-group" style="width: 50%;">
                                    <label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('new_file_polylang', 'editor'); ?>
                                </div>
                            </div>
                            <div class="yadl-form-row">
                                <div class="yadl-form-group yadl-col-category">
                                    <label><?php _e('Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy' => 'yadl_category', 'hide_empty' => 0, 'hierarchical' => true, 'name' => 'new_file_cat', 'id' => 'new_file_cat', 'class' => 'yadl-input-select', 'value_field' => 'term_id', 'show_option_none' => __('Select Category', 'yet-another-download-list'))); ?>
                                </div>
                                <div class="yadl-form-group yadl-col-url">
                                    <label><?php _e('File URL', 'yet-another-download-list'); ?></label>
                                    <div class="yadl-upload-group"><input type="text" id="new_file_url"
                                            class="yadl-input"><button type="button" class="button"
                                            id="yadl_upload_btn_new"><span
                                                class="dashicons dashicons-cloud-upload"></span></button></div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="yadl-modal-footer"><button type="button" class="button"
                            data-target="yadl-add-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button
                            type="button" class="button button-primary"
                            id="yadl-save-new"><?php _e('Publish File', 'yet-another-download-list'); ?></button></div>
                </div>
            </div>
            <div id="yadl-edit-modal" class="yadl-modal-overlay">
                <div class="yadl-modal">
                    <div class="yadl-modal-header">
                        <h3><?php _e('Quick Edit', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close"
                            data-target="yadl-edit-modal">&times;</span>
                    </div>
                    <div class="yadl-modal-body"><input type="hidden" id="qe_post_id">
                        <div class="yadl-form-group"><label><?php _e('Title', 'yet-another-download-list'); ?></label><input
                                type="text" id="qe_title" class="yadl-input"></div>
                        <div class="yadl-form-row">
                            <div class="yadl-form-group" style="width: 50%;">
                                <label><?php _e('Info', 'yet-another-download-list'); ?></label><input type="text" id="qe_info"
                                    class="yadl-input">
                            </div>
                            <div class="yadl-form-group" style="width: 50%;">
                                <label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('qe_polylang', 'editor'); ?>
                            </div>
                        </div>
                        <div class="yadl-form-row">
                            <div class="yadl-form-group yadl-col-category">
                                <label><?php _e('Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy' => 'yadl_category', 'hide_empty' => 0, 'hierarchical' => true, 'name' => 'qe_category', 'id' => 'qe_category', 'class' => 'yadl-input-select', 'value_field' => 'term_id', 'show_option_none' => __('Select Category', 'yet-another-download-list'))); ?>
                            </div>
                            <div class="yadl-form-group yadl-col-url">
                                <label><?php _e('File URL', 'yet-another-download-list'); ?></label>
                                <div class="yadl-upload-group"><input type="text" id="qe_url" class="yadl-input"><button
                                        type="button" class="button" id="yadl_upload_btn_edit"><span
                                            class="dashicons dashicons-cloud-upload"></span></button></div>
                            </div>
                        </div>
                    </div>
                    <div class="yadl-modal-footer"><button type="button" class="button"
                            data-target="yadl-edit-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button
                            type="button" class="button button-primary"
                            id="yadl-save-edit"><?php _e('Save Changes', 'yet-another-download-list'); ?></button></div>
                </div>
            </div>
            <?php self::render_duplicate_modal(); ?>
        </div>
        <?php
    }

    public static function render_categories_page()
    {
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <div class="yadl-header-area">
                <h1 class="wp-heading-inline"><?php _e('Category Manager', 'yet-another-download-list'); ?></h1><button
                    type="button" class="page-title-action"
                    id="yadl-open-add-cat-modal"><?php _e('Add New', 'yet-another-download-list'); ?></button>
            </div>
            <div class="yadl-manager-toolbar">
                <div class="yadl-toolbar-left">
                    <button type="button" class="button yadl-icon-btn" id="yadl-toggle-cat-sort"
                        title="<?php esc_attr_e('Reorder Categories', 'yet-another-download-list'); ?>"><i
                            class="fa-solid fa-sort"></i></button>
                    <div class="yadl-filter-wrap" style="display:flex; gap:10px;">
                        <?php echo self::get_language_dropdown('yadl-filter-cat-lang', 'filter'); ?>
                        <?php wp_dropdown_categories(array('taxonomy' => 'yadl_category', 'name' => 'yadl-filter-cat-parent', 'id' => 'yadl-filter-cat-parent', 'show_option_all' => __('All Main Categories', 'yet-another-download-list'), 'parent' => 0, 'hide_empty' => false, 'class' => 'yadl-input-select', 'value_field' => 'term_id')); ?>
                        <select id="yadl-filter-cat-sub" class="yadl-input-select"
                            style="display:none; width: auto; min-width:150px;">
                            <option value="0"><?php _e('All Subcategories', 'yet-another-download-list'); ?></option>
                        </select>
                    </div>
                </div>
                <div class="yadl-search-wrap"><span class="dashicons dashicons-search"></span><input type="text"
                        id="yadl-cat-search"
                        placeholder="<?php esc_attr_e('Search categories...', 'yet-another-download-list'); ?>"></div>
            </div>

            <div class="yadl-inline-help"
                style="margin-bottom: 15px; background: #fff; border-left: 4px solid #2271b1; padding: 10px 15px; box-shadow: 0 1px 1px rgba(0,0,0,0.04); font-size: 13px; color: #555; display: none;">
                <strong><?php _e('Tip:', 'yet-another-download-list'); ?></strong>
                <?php _e('To nest a category, drag it slightly to the <strong>right</strong>. To move it to the top level, drag it to the <strong>left</strong>.', 'yet-another-download-list'); ?>
            </div>

            <div id="yadl-category-container" class="yadl-category-container">
                <div class="yadl-loading"><span class="spinner is-active"></span>
                    <?php _e('Loading categories...', 'yet-another-download-list'); ?></div>
            </div>

            <div id="yadl-add-cat-modal" class="yadl-modal-overlay">
                <div class="yadl-modal">
                    <div class="yadl-modal-header">
                        <h3><?php _e('Add New Category', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close"
                            data-target="yadl-add-cat-modal">&times;</span>
                    </div>
                    <div class="yadl-modal-body">
                        <form id="yadl-add-cat-form">
                            <div class="yadl-form-group"><label><?php _e('Name', 'yet-another-download-list'); ?></label><input
                                    type="text" id="new_cat_name" class="yadl-input" required></div>
                            <div class="yadl-form-group">
                                <label><?php _e('Description', 'yet-another-download-list'); ?></label><textarea
                                    id="new_cat_desc" class="yadl-input" style="height:80px;"></textarea>
                            </div>
                            <div class="yadl-form-row">
                                <div class="yadl-form-group" style="width: 50%;">
                                    <label><?php _e('Parent Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy' => 'yadl_category', 'hide_empty' => 0, 'hierarchical' => true, 'name' => 'new_cat_parent', 'id' => 'new_cat_parent', 'class' => 'yadl-input-select', 'show_option_none' => __('None', 'yet-another-download-list'))); ?>
                                </div>
                                <div class="yadl-form-group" style="width: 50%;">
                                    <label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('new_cat_polylang', 'editor'); ?>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="yadl-modal-footer"><button type="button" class="button"
                            data-target="yadl-add-cat-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button
                            type="button" class="button button-primary"
                            id="yadl-save-new-cat"><?php _e('Add Category', 'yet-another-download-list'); ?></button></div>
                </div>
            </div>
            <div id="yadl-edit-cat-modal" class="yadl-modal-overlay">
                <div class="yadl-modal">
                    <div class="yadl-modal-header">
                        <h3><?php _e('Edit Category', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close"
                            data-target="yadl-edit-cat-modal">&times;</span>
                    </div>
                    <div class="yadl-modal-body"><input type="hidden" id="edit_cat_id">
                        <div class="yadl-form-group"><label><?php _e('Name', 'yet-another-download-list'); ?></label><input
                                type="text" id="edit_cat_name" class="yadl-input" required></div>
                        <div class="yadl-form-group">
                            <label><?php _e('Description', 'yet-another-download-list'); ?></label><textarea id="edit_cat_desc"
                                class="yadl-input" style="height:80px;"></textarea>
                        </div>
                        <div class="yadl-form-row">
                            <div class="yadl-form-group" style="width: 50%;">
                                <label><?php _e('Parent Category', 'yet-another-download-list'); ?></label><?php wp_dropdown_categories(array('taxonomy' => 'yadl_category', 'hide_empty' => 0, 'hierarchical' => true, 'name' => 'edit_cat_parent', 'id' => 'edit_cat_parent', 'class' => 'yadl-input-select', 'show_option_none' => __('None', 'yet-another-download-list'))); ?>
                            </div>
                            <div class="yadl-form-group" style="width: 50%;">
                                <label><?php _e('Language', 'yet-another-download-list'); ?></label><?php echo self::get_language_dropdown('edit_cat_polylang', 'editor'); ?>
                            </div>
                        </div>
                    </div>
                    <div class="yadl-modal-footer"><button type="button" class="button"
                            data-target="yadl-edit-cat-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button
                            type="button" class="button button-primary"
                            id="yadl-save-edit-cat"><?php _e('Update Category', 'yet-another-download-list'); ?></button></div>
                </div>
            </div>
            <?php self::render_duplicate_modal(); ?>
        </div>
        <?php
    }

    private static function render_duplicate_modal()
    {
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
                    <h3><?php _e('Duplicate to Language', 'yet-another-download-list'); ?></h3><span class="yadl-modal-close"
                        data-target="yadl-duplicate-modal">&times;</span>
                </div>
                <div class="yadl-modal-body">
                    <p><?php _e('Select the target language to duplicate this item:', 'yet-another-download-list'); ?></p>
                    <div class="yadl-form-group"><select id="yadl-duplicate-lang-select" class="yadl-input-select"
                            style="width:100%;"><?php echo $options; ?></select></div>
                </div>
                <div class="yadl-modal-footer"><button type="button" class="button"
                        data-target="yadl-duplicate-modal"><?php _e('Cancel', 'yet-another-download-list'); ?></button><button
                        type="button" class="button button-primary"
                        id="yadl-confirm-duplicate"><?php _e('Duplicate', 'yet-another-download-list'); ?></button></div>
            </div>
        </div>
        <?php
    }

    // --- SETTINGS & CONTENT MANAGEMENT HANDLERS ---

    public static function handle_export_settings()
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to view this page.', 'yet-another-download-list'));
        }

        $data = get_option('yadl_options');
        if (!$data) {
            $data = array();
        }

        $filename = 'yadl-settings-export-' . date('Y-m-d') . '.json';

        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');

        echo json_encode($data, JSON_PRETTY_PRINT);
        exit;
    }

    public static function handle_export_content()
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to view this page.', 'yet-another-download-list'));
        }

        $export_data = array('categories' => array(), 'files' => array());

        // Categories
        $terms = get_terms(array('taxonomy' => 'yadl_category', 'hide_empty' => false));
        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                $export_data['categories'][] = array(
                    'name' => $term->name,
                    'slug' => $term->slug,
                    'description' => $term->description,
                    'parent_slug' => ($term->parent > 0) ? get_term($term->parent)->slug : '',
                    'order' => get_term_meta($term->term_id, 'yadl_order', true)
                );
            }
        }

        // Files
        $posts = get_posts(array('post_type' => 'yadl_download', 'posts_per_page' => -1, 'post_status' => 'publish'));
        if (!empty($posts)) {
            foreach ($posts as $post) {
                $cats = array();
                $post_terms = get_the_terms($post->ID, 'yadl_category');
                if ($post_terms && !is_wp_error($post_terms)) {
                    foreach ($post_terms as $t) {
                        $cats[] = $t->slug;
                    }
                }

                $export_data['files'][] = array(
                    'title' => $post->post_title,
                    'url' => get_post_meta($post->ID, '_yadl_file_url', true),
                    'info' => get_post_meta($post->ID, '_yadl_file_info', true),
                    'size' => get_post_meta($post->ID, '_yadl_file_size', true),
                    'categories' => $cats,
                    'order' => $post->menu_order
                );
            }
        }

        $filename = 'yadl-content-export-' . date('Y-m-d') . '.json';

        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');

        echo json_encode($export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function ajax_import_settings()
    {
        check_ajax_referer('yadl_manager_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'yet-another-download-list'));
        }

        if (empty($_FILES['import_file'])) {
            wp_send_json_error(__('No file uploaded.', 'yet-another-download-list'));
        }

        $file = $_FILES['import_file'];

        // Security: MIME Type Check
        $mime = mime_content_type($file['tmp_name']);
        if ($mime !== 'application/json' && $mime !== 'text/plain') {
            wp_send_json_error(__('Invalid file type. Only JSON files are allowed.', 'yet-another-download-list'));
        }

        $content = file_get_contents($file['tmp_name']);
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            wp_send_json_error(__('Invalid JSON format.', 'yet-another-download-list'));
        }

        // Security: Validation Schema Check (Ensure it's actually YADL Settings)
        $allowed_keys = array('primary_color', 'selected_theme', 'show_search', 'custom_css', 'card_bg_color');
        $is_valid_schema = false;
        foreach ($allowed_keys as $key) {
            if (isset($data[$key])) {
                $is_valid_schema = true;
                break;
            }
        }

        if (!$is_valid_schema) {
            wp_send_json_error(__('Invalid Settings File. Missing required YADL configuration keys.', 'yet-another-download-list'));
        }

        update_option('yadl_options', $data);
        wp_send_json_success(__('Settings imported successfully.', 'yet-another-download-list'));
    }

    public static function ajax_import_content()
    {
        check_ajax_referer('yadl_manager_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'yet-another-download-list'));
        }

        if (empty($_FILES['import_file'])) {
            wp_send_json_error(__('No file uploaded.', 'yet-another-download-list'));
        }

        $file = $_FILES['import_file'];

        // Security: MIME Type Check
        $mime = mime_content_type($file['tmp_name']);
        if ($mime !== 'application/json' && $mime !== 'text/plain') {
            wp_send_json_error(__('Invalid file type. Only JSON files are allowed.', 'yet-another-download-list'));
        }

        $content = file_get_contents($file['tmp_name']);
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data) || (!isset($data['categories']) && !isset($data['files']))) {
            wp_send_json_error(__('Invalid Content JSON file. Missing required keys.', 'yet-another-download-list'));
        }

        $overwrite = isset($_POST['overwrite']) && $_POST['overwrite'] == '1';

        // Import Categories
        if (!empty($data['categories'])) {
            foreach ($data['categories'] as $cat) {
                // Check if term exists
                $term_check = term_exists($cat['slug'], 'yadl_category');

                if (!$term_check) {
                    $args = array('description' => $cat['description'], 'slug' => $cat['slug']);
                    if (!empty($cat['parent_slug'])) {
                        $parent = get_term_by('slug', $cat['parent_slug'], 'yadl_category');
                        if ($parent) {
                            $args['parent'] = $parent->term_id;
                        }
                    }

                    $new_term = wp_insert_term($cat['name'], 'yadl_category', $args);
                    if (!is_wp_error($new_term)) {
                        update_term_meta($new_term['term_id'], 'yadl_order', $cat['order']);
                    }
                } elseif ($overwrite && $term_check) {
                    // Update existing category
                    $term_id = is_array($term_check) ? $term_check['term_id'] : $term_check;
                    wp_update_term($term_id, 'yadl_category', array('name' => $cat['name'], 'description' => $cat['description']));
                    update_term_meta($term_id, 'yadl_order', $cat['order']);
                }
            }
            // Second pass for Parents (fix parent relationship if needed)
            foreach ($data['categories'] as $cat) {
                if (!empty($cat['parent_slug'])) {
                    $term = get_term_by('slug', $cat['slug'], 'yadl_category');
                    $parent = get_term_by('slug', $cat['parent_slug'], 'yadl_category');
                    if ($term && $parent) {
                        wp_update_term($term->term_id, 'yadl_category', array('parent' => $parent->term_id));
                    }
                }
            }
        }

        // Import Files
        if (!empty($data['files'])) {
            foreach ($data['files'] as $file) {
                // Check duplicate by title + url (basic check)
                $exists = get_posts(array(
                    'post_type' => 'yadl_download',
                    'meta_key' => '_yadl_file_url',
                    'meta_value' => $file['url'],
                    'posts_per_page' => 1
                ));

                $post_id = 0;

                if (empty($exists)) {
                    $post_id = wp_insert_post(array(
                        'post_title' => $file['title'],
                        'post_type' => 'yadl_download',
                        'post_status' => 'publish',
                        'menu_order' => $file['order']
                    ));
                } elseif ($overwrite) {
                    $post_id = $exists[0]->ID;
                    wp_update_post(array(
                        'ID' => $post_id,
                        'post_title' => $file['title'],
                        'menu_order' => $file['order']
                    ));
                }

                if ($post_id) {
                    update_post_meta($post_id, '_yadl_file_url', $file['url']);
                    update_post_meta($post_id, '_yadl_file_info', $file['info']);
                    update_post_meta($post_id, '_yadl_file_size', $file['size']);

                    if (!empty($file['categories'])) {
                        foreach ($file['categories'] as $cat_slug) {
                            $term = get_term_by('slug', $cat_slug, 'yadl_category');
                            if ($term) {
                                wp_set_object_terms($post_id, $term->term_id, 'yadl_category', true);
                            }
                        }
                    }
                }
            }
        }

        wp_send_json_success(__('Content imported successfully.', 'yet-another-download-list'));
    }

    public static function ajax_reset_settings()
    {
        check_ajax_referer('yadl_manager_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'yet-another-download-list'));
        }

        delete_option('yadl_options');
        wp_send_json_success(__('Settings reset to defaults.', 'yet-another-download-list'));
    }
}
YADL_Admin::init();