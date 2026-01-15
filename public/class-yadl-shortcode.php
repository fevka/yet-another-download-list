<?php
defined('ABSPATH') || exit;

class YADL_Shortcode
{

    public static function init()
    {
        add_shortcode('yadl_list', array(__CLASS__, 'render'));
        add_shortcode('indir_listesi', array(__CLASS__, 'render'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));

        add_action('wp_ajax_yadl_frontend_fetch', array(__CLASS__, 'ajax_frontend_fetch'));
        add_action('wp_ajax_nopriv_yadl_frontend_fetch', array(__CLASS__, 'ajax_frontend_fetch'));
    }

    public static function assets()
    {
        wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1');
        wp_enqueue_style('dashicons');
        wp_enqueue_style('yadl-style', YADL_URL . 'assets/css/style.css', array(), YADL_VERSION);
        wp_enqueue_script('jquery');

        $opt = get_option('yadl_options');
        if (!is_array($opt))
            $opt = array();
        self::generate_inline_css($opt);
    }

    private static function generate_inline_css($opt)
    {
        $theme = $opt['selected_theme'] ?? 'modern-card';
        $is_anim = isset($opt['enable_animation']) && $opt['enable_animation'];

        $primary = !empty($opt['primary_color']) ? $opt['primary_color'] : '#007cba';
        $icon_col = !empty($opt['icon_color']) ? $opt['icon_color'] : '#007cba';
        $hover = !empty($opt['hover_color']) ? $opt['hover_color'] : '#005a87';

        $card_bg = !empty($opt['card_bg_color']) ? $opt['card_bg_color'] : '#ffffff';
        $title_col = !empty($opt['title_color']) ? $opt['title_color'] : '#1e293b';
        $text_col = !empty($opt['text_color']) ? $opt['text_color'] : '#64748b';

        $badge_bg = !empty($opt['badge_bg_color']) ? $opt['badge_bg_color'] : '#f1f5f9';
        if (isset($opt['badge_bg_transparent']) && $opt['badge_bg_transparent']) {
            $badge_bg = 'transparent';
        }
        $badge_txt = !empty($opt['badge_text_color']) ? $opt['badge_text_color'] : '#475569';

        $div_col = !empty($opt['divider_color']) ? $opt['divider_color'] : '#cbd5e1';
        $div_width = (isset($opt['divider_bold']) && $opt['divider_bold']) ? '3px' : '1px';

        $btn_txt = !empty($opt['btn_text_color']) ? $opt['btn_text_color'] : '#ffffff';
        $btn_hvr_txt = !empty($opt['btn_text_hover_color']) ? $opt['btn_text_hover_color'] : '#ffffff';
        $btn_text_weight = !empty($opt['btn_text_bold']) ? 'bold' : 'normal';
        $btn_text_style = !empty($opt['btn_text_italic']) ? 'italic' : 'normal';

        $color_dur = !empty($opt['hover_transition']) ? $opt['hover_transition'] : '0.3';

        $radius = '8px';
        $padding = '10px 20px';
        $font_size = '16px';
        $shadow = '0.1';
        $border_width = '1px';
        $border_color = '#eeeeee';
        $row_bg = '#fafafa';
        $title_weight = 'normal';
        $title_style = 'normal';
        $sub_size = '13px';
        $sub_weight = 'normal';
        $sub_style = 'normal';

        if ($theme === 'modern-card') {
            $radius = !empty($opt['modern_btn_radius']) ? $opt['modern_btn_radius'] . 'px' : '8px';
            $padding = !empty($opt['modern_btn_padding']) ? $opt['modern_btn_padding'] : '10px 20px';
            $font_size = !empty($opt['modern_font_size']) ? $opt['modern_font_size'] . 'px' : '17px';
            $shadow = !empty($opt['modern_shadow']) ? $opt['modern_shadow'] : '0.1';
            $border_color = !empty($opt['modern_border_color']) ? $opt['modern_border_color'] : '#eeeeee';
            $title_weight = !empty($opt['modern_title_bold']) ? 'bold' : 'normal';
            $title_style = !empty($opt['modern_title_italic']) ? 'italic' : 'normal';
            $sub_size = !empty($opt['modern_sub_size']) ? $opt['modern_sub_size'] . 'px' : '13px';
            $sub_weight = !empty($opt['modern_sub_bold']) ? 'bold' : 'normal';
            $sub_style = !empty($opt['modern_sub_italic']) ? 'italic' : 'normal';
        } elseif ($theme === 'minimal-list') {
            $radius = !empty($opt['minimal_btn_radius']) ? $opt['minimal_btn_radius'] . 'px' : '4px';
            $padding = !empty($opt['minimal_btn_padding']) ? $opt['minimal_btn_padding'] : '5px 10px';
            $font_size = !empty($opt['minimal_font_size']) ? $opt['minimal_font_size'] . 'px' : '16px';
            $border_width = !empty($opt['minimal_btn_border']) ? $opt['minimal_btn_border'] . 'px' : '1px';
            $border_color = !empty($opt['minimal_border_color']) ? $opt['minimal_border_color'] : '#f0f0f0';
            $shadow = '0';
            $title_weight = !empty($opt['minimal_title_bold']) ? 'bold' : 'normal';
            $title_style = !empty($opt['minimal_title_italic']) ? 'italic' : 'normal';
            $sub_size = !empty($opt['minimal_sub_size']) ? $opt['minimal_sub_size'] . 'px' : '13px';
            $sub_weight = !empty($opt['minimal_sub_bold']) ? 'bold' : 'normal';
            $sub_style = !empty($opt['minimal_sub_italic']) ? 'italic' : 'normal';
        } elseif ($theme === 'table-style') {
            $radius = !empty($opt['table_btn_radius']) ? $opt['table_btn_radius'] . 'px' : '4px';
            $padding = !empty($opt['table_btn_padding']) ? $opt['table_btn_padding'] : '6px 15px';
            $font_size = !empty($opt['table_font_size']) ? $opt['table_font_size'] . 'px' : '15px';
            $row_bg = !empty($opt['table_row_even']) ? $opt['table_row_even'] : '#fafafa';
            $shadow = '0';
            $title_weight = !empty($opt['table_title_bold']) ? 'bold' : 'normal';
            $title_style = !empty($opt['table_title_italic']) ? 'italic' : 'normal';
            $sub_size = !empty($opt['table_sub_size']) ? $opt['table_sub_size'] . 'px' : '13px';
            $sub_weight = !empty($opt['table_sub_bold']) ? 'bold' : 'normal';
            $sub_style = !empty($opt['table_sub_italic']) ? 'italic' : 'normal';
        }

        $btn_move_enabled = isset($opt['enable_btn_move']) && $opt['enable_btn_move'];
        $btn_transform_val = $btn_move_enabled ? 'translateY(-2px)' : 'none';
        $css_color_dur = $is_anim ? "{$color_dur}s" : '0s';

        $css = ":root {
            --yadl-primary: {$primary}; --yadl-icon-color: {$icon_col}; --yadl-hover: {$hover};
            --yadl-card-bg: {$card_bg};
            --yadl-title-color: {$title_col}; --yadl-text-color: {$text_col};
            --yadl-badge-bg: {$badge_bg}; --yadl-badge-text: {$badge_txt};
            --yadl-divider-color: {$div_col}; --yadl-divider-width: {$div_width};
            --yadl-btn-text: {$btn_txt}; --yadl-btn-hover-text: {$btn_hvr_txt};
            --yadl-btn-text-weight: {$btn_text_weight}; --yadl-btn-text-style: {$btn_text_style};
            --yadl-t-color: {$css_color_dur}; --yadl-btn-transform: {$btn_transform_val};
            --yadl-shadow: {$shadow}; --yadl-radius: {$radius}; --yadl-padding: {$padding};
            --yadl-font-size: {$font_size}; 
            --yadl-title-weight: {$title_weight}; --yadl-title-style: {$title_style};
            --yadl-border: {$border_width}; --yadl-border-color: {$border_color}; --yadl-row-bg: {$row_bg};
            --yadl-sub-size: {$sub_size}; --yadl-sub-weight: {$sub_weight}; --yadl-sub-style: {$sub_style};
        }
        .yadl-pagination { margin-top: 20px; text-align: center; display:flex; justify-content:center; gap:5px; } 
        .yadl-pagination a, .yadl-pagination span { display: inline-block; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; background: #fff; cursor: pointer; } 
        .yadl-pagination span.current { background: var(--yadl-primary); color: #fff; border-color: var(--yadl-primary); } 
        .yadl-pagination a:hover { background: #f0f0f0; }
        .yadl-loading-overlay { text-align:center; padding:20px; color:#666; display:none; }";

        if (!empty($opt['custom_css']))
            $css .= $opt['custom_css'];
        wp_add_inline_style('yadl-style', $css);
    }

    public static function ajax_frontend_fetch()
    {
        check_ajax_referer('yadl_frontend_nonce', 'nonce');
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $cat_slug = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : 'all';
        $paged = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 50;

        $args = array(
            'post_type' => 'yadl_download',
            'posts_per_page' => $limit,
            'paged' => $paged,
            'post_status' => 'publish',
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'suppress_filters' => false
        );

        if (!empty($search)) {
            $args['s'] = $search;
        }

        if ($cat_slug !== 'all' && !empty($cat_slug)) {
            $target_term = get_term_by('slug', $cat_slug, 'yadl_category');
            if ($target_term && !is_wp_error($target_term)) {
                $args['tax_query'] = array(array('taxonomy' => 'yadl_category', 'field' => 'term_id', 'terms' => $target_term->term_id, 'include_children' => true));
            } else {
                $args['post__in'] = array(0);
            }
        }

        $query = new WP_Query($args);
        $html = '';

        $opt = get_option('yadl_options');
        $raw_btn_label = !empty($opt['btn_custom_text']) ? $opt['btn_custom_text'] : 'Download';
        $btn_label = function_exists('pll__') ? pll__($raw_btn_label) : esc_html($raw_btn_label);
        $show_copy = isset($opt['enable_copy_btn']) && $opt['enable_copy_btn'];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $url = get_post_meta($id, '_yadl_file_url', true);
                $info_text = get_post_meta($id, '_yadl_file_info', true);
                $file_size = get_post_meta($id, '_yadl_file_size', true);

                $info = YADL_Helper::get_file_info($url);
                $icon_html = (strpos($info['icon'], 'fa-') !== false) ? '<i class="' . $info['icon'] . '"></i>' : '<span class="dashicons">&#x' . $info['icon'] . ';</span>';

                // BOŞLUKLAR SİLİNDİ, CSS MARGIN İLE YÖNETİLECEK
                $info_html = $info_text ? '<span>' . esc_html($info_text) . '</span><span class="yadl-divider"></span>' : '';
                // Bullet için de boşluklar silindi
                $size_html = $file_size ? '<span class="sep">&bull;</span>' . $file_size : '';

                $download_link = home_url('?yadl_download_id=' . $id);

                $html .= '<div class="yadl-card" data-title="' . esc_attr(get_the_title()) . '">';
                $html .= '<div class="yadl-icon-area">' . $icon_html . '</div>';
                $html .= '<div class="yadl-content-area">';
                $html .= '<h4 class="yadl-title">' . esc_html(get_the_title()) . '</h4>';
                $html .= '<div class="yadl-meta">' . $info_html . '<span class="yadl-file-info">' . strtoupper($info['ext']) . $size_html . '</span></div>';
                $html .= '</div>';

                $html .= '<div class="yadl-action-area">';
                $html .= '<a href="' . $download_link . '" class="yadl-modern-btn" target="_blank">' . $btn_label . '</a>';
                if ($show_copy) {
                    $html .= '<button type="button" class="yadl-copy-btn" data-link="' . $download_link . '" title="' . __('Copy Link', 'yet-another-download-list') . '"><i class="fa-regular fa-copy"></i></button>';
                }
                $html .= '</div>';

                $html .= '</div>';
            }
            wp_reset_postdata();
        } else {
            $html = '<p style="text-align:center; color:#777;">' . __('No files found.', 'yet-another-download-list') . '</p>';
        }

        $pagination_html = '';
        $total_pages = $query->max_num_pages;
        if ($total_pages > 1) {
            $pagination_html = paginate_links(array(
                'base' => '#',
                'format' => '',
                'current' => max(1, $paged),
                'total' => $total_pages,
                'prev_text' => '&laquo;',
                'next_text' => '&raquo;',
                'mid_size' => 2
            ));
        }

        wp_send_json_success(array('html' => $html, 'pagination' => $pagination_html));
    }

    public static function render($atts)
    {
        $atts = shortcode_atts(array('category' => 'all', 'kategori' => '', 'id' => 0, 'limit' => 50), $atts);
        if (!empty($atts['kategori']))
            $atts['category'] = $atts['kategori'];

        $opt = get_option('yadl_options');
        $theme = $opt['selected_theme'] ?? 'modern-card';
        $raw_btn_label = !empty($opt['btn_custom_text']) ? $opt['btn_custom_text'] : 'Download';
        $btn_label = function_exists('pll__') ? pll__($raw_btn_label) : esc_html($raw_btn_label);
        $show_copy = isset($opt['enable_copy_btn']) && $opt['enable_copy_btn'];

        $target_cat_slug = $atts['category'];
        $target_id = intval($atts['id']);
        $limit = intval($atts['limit']);

        if ($target_id > 0) {
            $opt['show_search'] = false;
            $opt['show_filter'] = false;
        }

        $unique_id = uniqid('yadl-');
        $output = '<div class="yadl-container yadl-theme-' . $theme . '" id="' . $unique_id . '">';

        if ((isset($opt['show_search']) && $opt['show_search']) || (isset($opt['show_filter']) && $opt['show_filter'])) {
            $output .= '<div class="yadl-toolbar">';
            if (isset($opt['show_search']) && $opt['show_search']) {
                $output .= '<div class="yadl-search-box"><i class="fa-solid fa-magnifying-glass"></i><input type="text" class="yadl-live-search" placeholder="' . __('Search file...', 'yet-another-download-list') . '"></div>';
            }
            if (isset($opt['show_filter']) && $opt['show_filter']) {
                $parents = array();
                if ($target_cat_slug !== 'all') {
                    $target_term = get_term_by('slug', $target_cat_slug, 'yadl_category');
                    if ($target_term && !is_wp_error($target_term)) {
                        $parents = array($target_term);
                    }
                } else {
                    $parents = get_terms(array('taxonomy' => 'yadl_category', 'parent' => 0, 'hide_empty' => true));
                }
                $output .= '<div class="yadl-filter-group"><select class="yadl-parent-filter">';
                if ($target_cat_slug === 'all') {
                    $output .= '<option value="all" selected>' . __('All Categories', 'yet-another-download-list') . '</option>';
                }
                if (!is_wp_error($parents) && !empty($parents)) {
                    foreach ($parents as $p) {
                        $selected = ($target_cat_slug === $p->slug) ? 'selected' : '';
                        $output .= '<option value="' . $p->slug . '" ' . $selected . '>' . $p->name . '</option>';
                    }
                }
                $output .= '</select><select class="yadl-child-filter" style="display:none;"><option value="all">' . __('All Subcategories', 'yet-another-download-list') . '</option></select></div>';
            }
            $output .= '</div>';
        }

        $args = array(
            'post_type' => 'yadl_download',
            'posts_per_page' => $limit,
            'paged' => 1,
            'post_status' => 'publish',
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'suppress_filters' => false
        );

        if ($target_id > 0) {
            $args['post__in'] = array($target_id);
        } elseif ($target_cat_slug !== 'all') {
            $target_term = get_term_by('slug', $target_cat_slug, 'yadl_category');
            if ($target_term && !is_wp_error($target_term)) {
                $args['tax_query'] = array(array('taxonomy' => 'yadl_category', 'field' => 'term_id', 'terms' => $target_term->term_id, 'include_children' => true));
            } else {
                $args['post__in'] = array(0);
            }
        }

        $query = new WP_Query($args);

        $output .= '<div class="yadl-list-wrapper"><div class="yadl-loading-overlay"><i class="fa-solid fa-spinner fa-spin"></i> Loading...</div><div class="yadl-items">';

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $url = get_post_meta($id, '_yadl_file_url', true);
                $info_text = get_post_meta($id, '_yadl_file_info', true);
                $file_size = get_post_meta($id, '_yadl_file_size', true);
                $info = YADL_Helper::get_file_info($url);

                $icon_html = (strpos($info['icon'], 'fa-') !== false) ? '<i class="' . $info['icon'] . '"></i>' : '<span class="dashicons">&#x' . $info['icon'] . ';</span>';

                // BOŞLUKLAR SİLİNDİ
                $info_html = $info_text ? '<span>' . esc_html($info_text) . '</span><span class="yadl-divider"></span>' : '';
                $size_html = $file_size ? '<span class="sep">&bull;</span>' . $file_size : '';

                $download_link = home_url('?yadl_download_id=' . $id);

                $output .= '<div class="yadl-card" data-title="' . esc_attr(get_the_title()) . '">';
                $output .= '<div class="yadl-icon-area">' . $icon_html . '</div>';
                $output .= '<div class="yadl-content-area"><h4 class="yadl-title">' . esc_html(get_the_title()) . '</h4><div class="yadl-meta">' . $info_html . '<span class="yadl-file-info">' . strtoupper($info['ext']) . $size_html . '</span></div></div>';

                $output .= '<div class="yadl-action-area">';
                $output .= '<a href="' . $download_link . '" class="yadl-modern-btn" target="_blank">' . $btn_label . '</a>';
                if ($show_copy) {
                    $output .= '<button type="button" class="yadl-copy-btn" data-link="' . $download_link . '" title="' . __('Copy Link', 'yet-another-download-list') . '"><i class="fa-regular fa-copy"></i></button>';
                }
                $output .= '</div>';
                $output .= '</div>';
            }
            wp_reset_postdata();
        } else {
            $output .= '<p style="text-align:center; color:#777;">' . __('No files found.', 'yet-another-download-list') . '</p>';
        }

        $output .= '</div></div>';

        $total_pages = $query->max_num_pages;
        $output .= '<div class="yadl-pagination-container">';
        if ($total_pages > 1) {
            $output .= '<div class="yadl-pagination">';
            $output .= paginate_links(array(
                'base' => '#',
                'format' => '',
                'current' => 1,
                'total' => $total_pages,
                'prev_text' => '&laquo;',
                'next_text' => '&raquo;',
                'mid_size' => 2
            ));
            $output .= '</div>';
        }
        $output .= '</div>';
        $output .= '</div>';

        $cat_map = self::get_category_map($target_cat_slug);
        $ajax_url = admin_url('admin-ajax.php');

        $output .= "<script>
        (function($){
            $(document).ready(function(){
                var wrapperId = '#$unique_id';
                var \$wrapper = $(wrapperId);
                var hierarchy = " . json_encode($cat_map) . ";
                var ajaxUrl = '$ajax_url';
                var nonce = '" . wp_create_nonce('yadl_frontend_nonce') . "';
                var limit = $limit;
                var currentCat = '$target_cat_slug';
                var searchTimer;

                \$wrapper.on('click', '.yadl-copy-btn', function(e){
                    e.preventDefault();
                    var link = $(this).data('link');
                    var \$btn = $(this);
                    var originalHtml = \$btn.html();
                    if(navigator.clipboard) {
                        navigator.clipboard.writeText(link).then(function() {
                            \$btn.html('<i class=\"fa-solid fa-check\" style=\"color:var(--yadl-primary);\"></i>');
                            setTimeout(function(){ \$btn.html(originalHtml); }, 2000);
                        });
                    } else {
                        var tempInput = document.createElement('input');
                        tempInput.value = link;
                        document.body.appendChild(tempInput);
                        tempInput.select();
                        document.execCommand('copy');
                        document.body.removeChild(tempInput);
                        \$btn.html('<i class=\"fa-solid fa-check\" style=\"color:var(--yadl-primary);\"></i>');
                        setTimeout(function(){ \$btn.html(originalHtml); }, 2000);
                    }
                });

                \$wrapper.find('.yadl-parent-filter').on('change', function(){
                    var val = $(this).val();
                    currentCat = val;
                    var \$childSelect = \$wrapper.find('.yadl-child-filter');
                    
                    if(val !== 'all' && hierarchy[val] && hierarchy[val].length > 0) { 
                        var options = '<option value=\"all\">" . __('All Subcategories', 'yet-another-download-list') . "</option>';
                        hierarchy[val].forEach(function(i){ options += '<option value=\"'+i.slug+'\">'+i.name+'</option>'; });
                        \$childSelect.html(options).show();
                    } else { 
                        \$childSelect.hide().val('all'); 
                    }
                    yadlAjaxFetch(1);
                });

                var initialParent = \$wrapper.find('.yadl-parent-filter').val();
                if(initialParent !== 'all' && hierarchy[initialParent] && hierarchy[initialParent].length > 0) {
                     var \$childSelect = \$wrapper.find('.yadl-child-filter');
                     var allText = '" . __('All Subcategories', 'yet-another-download-list') . "';
                     var options = '<option value=\"all\">' + allText + '</option>';
                     hierarchy[initialParent].forEach(function(i){ options += '<option value=\"'+i.slug+'\">'+i.name+'</option>'; });
                     \$childSelect.html(options).show();
                }

                \$wrapper.find('.yadl-child-filter').on('change', function(){
                    var val = $(this).val();
                    var parentVal = \$wrapper.find('.yadl-parent-filter').val();
                    currentCat = (val !== 'all') ? val : parentVal;
                    yadlAjaxFetch(1);
                });

                \$wrapper.find('.yadl-live-search').on('keyup', function(){
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function(){ yadlAjaxFetch(1); }, 500);
                });

                \$wrapper.on('click', '.yadl-pagination a', function(e){
                    e.preventDefault();
                    var link = $(this).attr('href');
                    var paged = 1;
                    if(link.indexOf('paged=') > -1) {
                        var parts = link.split('paged=');
                        if(parts.length > 1) paged = parseInt(parts[1]);
                    } else if(link.indexOf('/page/') > -1) {
                        var parts = link.split('/page/');
                        if(parts.length > 1) paged = parseInt(parts[1]);
                    } else {
                        var text = $(this).text();
                        if(!isNaN(text)) paged = parseInt(text);
                    }
                    yadlAjaxFetch(paged);
                });

                function yadlAjaxFetch(page) {
                    var search = \$wrapper.find('.yadl-live-search').val();
                    \$wrapper.find('.yadl-items').css('opacity', '0.5');
                    \$wrapper.find('.yadl-loading-overlay').show();

                    $.post(ajaxUrl, {
                        action: 'yadl_frontend_fetch',
                        nonce: nonce,
                        search: search,
                        category: currentCat,
                        paged: page,
                        limit: limit
                    }, function(res) {
                        \$wrapper.find('.yadl-loading-overlay').hide();
                        \$wrapper.find('.yadl-items').css('opacity', '1');
                        if(res.success) {
                            \$wrapper.find('.yadl-items').html(res.data.html);
                            if(res.data.pagination) { \$wrapper.find('.yadl-pagination-container').html('<div class=\"yadl-pagination\">' + res.data.pagination + '</div>'); } 
                            else { \$wrapper.find('.yadl-pagination-container').empty(); }
                        }
                    });
                }
            });
        })(jQuery);
        </script>";
        return $output;
    }

    private static function get_category_map($root_slug = 'all')
    {
        $h = array();
        $terms_to_process = array();

        if ($root_slug === 'all') {
            $terms_to_process = get_terms(array('taxonomy' => 'yadl_category', 'parent' => 0, 'hide_empty' => true));
        } else {
            $t = get_term_by('slug', $root_slug, 'yadl_category');
            if ($t && !is_wp_error($t)) {
                $terms_to_process[] = $t;
            }
        }

        if (!empty($terms_to_process) && !is_wp_error($terms_to_process)) {
            foreach ($terms_to_process as $p) {
                $h[$p->slug] = array();
                $cs = get_terms(array(
                    'taxonomy' => 'yadl_category',
                    'child_of' => $p->term_id,
                    'hide_empty' => true
                ));
                if (!is_wp_error($cs)) {
                    foreach ($cs as $c) {
                        if ($c->parent == $p->term_id) {
                            $h[$p->slug][] = array('slug' => $c->slug, 'name' => $c->name);
                        }
                    }
                }
            }
        }
        return $h;
    }
}
YADL_Shortcode::init();