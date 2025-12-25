<?php
/**
 * Shortcode Handler - Fixed Query & Filter Logic
 * @package Yet_Another_Download_List
 */

defined('ABSPATH') || exit;

class YADL_Shortcode {

    public static function init() {
        add_shortcode('yadl_list', array(__CLASS__, 'render'));
        add_shortcode('indir_listesi', array(__CLASS__, 'render')); 
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));
    }

    public static function assets() {
        wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1');
        wp_enqueue_style('dashicons');
        wp_enqueue_style('yadl-style', YADL_URL . 'assets/css/style.css', array(), YADL_VERSION);
        
        $opt = get_option('yadl_options');
        if (!is_array($opt)) $opt = array();
        self::generate_inline_css($opt);
    }

    private static function generate_inline_css($opt) {
        $theme = $opt['selected_theme'] ?? 'modern-card';
        $is_anim = isset($opt['enable_animation']) && $opt['enable_animation'];
        
        $primary = !empty($opt['primary_color']) ? $opt['primary_color'] : '#007cba';
        $hover   = !empty($opt['hover_color']) ? $opt['hover_color'] : '#005a87';
        $btn_txt = !empty($opt['btn_text_color']) ? $opt['btn_text_color'] : '#ffffff';
        $btn_hvr_txt = !empty($opt['btn_text_hover_color']) ? $opt['btn_text_hover_color'] : '#ffffff';
        $color_dur = !empty($opt['hover_transition']) ? $opt['hover_transition'] : '0.3';
        
        $radius = '8px'; $padding = '10px 20px'; $font_size = '16px'; $shadow = '0.1'; 
        $border_width = '1px'; $border_color = '#eeeeee'; $row_bg = '#fafafa';
        $title_weight = 'normal'; $title_style = 'normal';
        $sub_size = '13px'; $sub_weight = 'normal'; $sub_style = 'normal';

        if ($theme === 'modern-card') {
            $radius = !empty($opt['modern_btn_radius']) ? $opt['modern_btn_radius'].'px' : '8px';
            $padding = !empty($opt['modern_btn_padding']) ? $opt['modern_btn_padding'] : '10px 20px';
            $font_size = !empty($opt['modern_font_size']) ? $opt['modern_font_size'].'px' : '17px';
            $shadow = !empty($opt['modern_shadow']) ? $opt['modern_shadow'] : '0.1';
            $border_color = !empty($opt['modern_border_color']) ? $opt['modern_border_color'] : '#eeeeee';
            $title_weight = !empty($opt['modern_title_bold']) ? 'bold' : 'normal';
            $title_style = !empty($opt['modern_title_italic']) ? 'italic' : 'normal';
            $sub_size = !empty($opt['modern_sub_size']) ? $opt['modern_sub_size'].'px' : '13px';
            $sub_weight = !empty($opt['modern_sub_bold']) ? 'bold' : 'normal';
            $sub_style = !empty($opt['modern_sub_italic']) ? 'italic' : 'normal';
        } elseif ($theme === 'minimal-list') {
            $radius = !empty($opt['minimal_btn_radius']) ? $opt['minimal_btn_radius'].'px' : '4px';
            $padding = !empty($opt['minimal_btn_padding']) ? $opt['minimal_btn_padding'] : '5px 10px';
            $font_size = !empty($opt['minimal_font_size']) ? $opt['minimal_font_size'].'px' : '16px';
            $border_width = !empty($opt['minimal_btn_border']) ? $opt['minimal_btn_border'].'px' : '1px';
            $border_color = !empty($opt['minimal_border_color']) ? $opt['minimal_border_color'] : '#f0f0f0';
            $shadow = '0';
            $title_weight = !empty($opt['minimal_title_bold']) ? 'bold' : 'normal';
            $title_style = !empty($opt['minimal_title_italic']) ? 'italic' : 'normal';
            $sub_size = !empty($opt['minimal_sub_size']) ? $opt['minimal_sub_size'].'px' : '13px';
            $sub_weight = !empty($opt['minimal_sub_bold']) ? 'bold' : 'normal';
            $sub_style = !empty($opt['minimal_sub_italic']) ? 'italic' : 'normal';
        } elseif ($theme === 'table-style') {
            $radius = !empty($opt['table_btn_radius']) ? $opt['table_btn_radius'].'px' : '4px';
            $padding = !empty($opt['table_btn_padding']) ? $opt['table_btn_padding'] : '6px 15px';
            $font_size = !empty($opt['table_font_size']) ? $opt['table_font_size'].'px' : '15px';
            $row_bg = !empty($opt['table_row_even']) ? $opt['table_row_even'] : '#fafafa';
            $shadow = '0';
            $title_weight = !empty($opt['table_title_bold']) ? 'bold' : 'normal';
            $title_style = !empty($opt['table_title_italic']) ? 'italic' : 'normal';
            $sub_size = !empty($opt['table_sub_size']) ? $opt['table_sub_size'].'px' : '13px';
            $sub_weight = !empty($opt['table_sub_bold']) ? 'bold' : 'normal';
            $sub_style = !empty($opt['table_sub_italic']) ? 'italic' : 'normal';
        }

        $btn_move_enabled = isset($opt['enable_btn_move']) && $opt['enable_btn_move'];
        $btn_transform_val = $btn_move_enabled ? 'translateY(-2px)' : 'none';
        $css_color_dur = $is_anim ? "{$color_dur}s" : '0s';

        $css = ":root {
            --yadl-primary: {$primary}; --yadl-hover: {$hover};
            --yadl-btn-text: {$btn_txt}; --yadl-btn-hover-text: {$btn_hvr_txt};
            --yadl-t-color: {$css_color_dur};
            --yadl-btn-transform: {$btn_transform_val};
            --yadl-shadow: {$shadow}; --yadl-radius: {$radius}; --yadl-padding: {$padding};
            --yadl-font-size: {$font_size}; 
            --yadl-title-weight: {$title_weight}; --yadl-title-style: {$title_style};
            --yadl-border: {$border_width};
            --yadl-border-color: {$border_color}; --yadl-row-bg: {$row_bg};
            --yadl-sub-size: {$sub_size}; --yadl-sub-weight: {$sub_weight}; --yadl-sub-style: {$sub_style};
        }";
        
        if ($theme === 'modern-card') $css .= " .yadl-theme-modern-card .yadl-card { border-color: var(--yadl-border-color); }";
        if ($theme === 'minimal-list') $css .= " .yadl-theme-minimal-list .yadl-card { border-bottom: 1px solid var(--yadl-border-color); }";
        if ($theme === 'table-style') $css .= " .yadl-theme-table-style .yadl-card:nth-child(even) { background-color: var(--yadl-row-bg); }";
        if (!empty($opt['custom_css'])) $css .= $opt['custom_css'];
        
        wp_add_inline_style('yadl-style', $css);
    }

    public static function render($atts) {
        $atts = shortcode_atts(array(
            'category' => 'all',
            'kategori' => '', 
            'id' => 0
        ), $atts);

        if (!empty($atts['kategori'])) $atts['category'] = $atts['kategori'];

        $opt = get_option('yadl_options');
        $theme = $opt['selected_theme'] ?? 'modern-card';
        
        $raw_btn_label = !empty($opt['btn_custom_text']) ? $opt['btn_custom_text'] : 'Download';
        if (function_exists('pll__')) {
            $btn_label = pll__($raw_btn_label);
        } else {
            $btn_label = esc_html($raw_btn_label);
        }

        $target_cat_slug = $atts['category'];
        $target_id = intval($atts['id']);
        
        if ($target_id > 0) {
            $opt['show_search'] = false;
            $opt['show_filter'] = false;
        }

        $output = '<div class="yadl-container yadl-theme-'.$theme.'">';

        // FİLTRE VE ARAMA ÇUBUĞU OLUŞTURMA
        if ((isset($opt['show_search']) && $opt['show_search']) || (isset($opt['show_filter']) && $opt['show_filter'])) {
            $output .= '<div class="yadl-toolbar">';
            
            if (isset($opt['show_search']) && $opt['show_search']) {
                $output .= '<div class="yadl-search-box"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="yadl-live-search" placeholder="'.__('Search file...', 'yet-another-download-list').'" onkeyup="yadlEngine()"></div>';
            }
            
            if (isset($opt['show_filter']) && $opt['show_filter']) {
                $parents = array();
                
                // ÖNEMLİ DÜZELTME: Eğer shortcode ile özel kategori (tissin-tr) istendiyse,
                // filtre menüsüne SADECE o kategoriyi koy. Başkalarını getirme.
                if ($target_cat_slug !== 'all') {
                    $target_term = get_term_by('slug', $target_cat_slug, 'yadl_category');
                    if ($target_term && !is_wp_error($target_term)) {
                        $parents = array($target_term); // Sadece hedef kategoriyi listeye al
                    }
                } else {
                    // Eğer hepsi isteniyorsa normal akış
                    $args_cat = array('taxonomy' => 'yadl_category', 'parent' => 0, 'hide_empty' => true);
                    $parents = get_terms($args_cat);
                }
                
                $output .= '<div class="yadl-filter-group"><select id="yadl-parent-filter" onchange="yadlUpdateSubcats()">';
                // "Tüm Kategoriler" seçeneği zaten kaldırılmıştı
                
                if (!is_wp_error($parents) && !empty($parents)) {
                    foreach($parents as $p) {
                        $selected = ($target_cat_slug === $p->slug) ? 'selected' : '';
                        $output .= '<option value="'.$p->slug.'" '.$selected.'>'.$p->name.'</option>';
                    }
                }
                $output .= '</select><select id="yadl-child-filter" onchange="yadlEngine()" style="display:none;"><option value="all">'.__('All Categories', 'yet-another-download-list').'</option></select></div>';
            }
            $output .= '</div>';
        }

        // --- WP QUERY (İÇERİK SORGUSU) ---
        $args = array(
            'post_type' => 'yadl_download',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'suppress_filters' => false 
        );
        
        if ($target_id > 0) {
            $args['post__in'] = array($target_id);
        } 
        elseif ($target_cat_slug !== 'all') { 
            // KRİTİK DÜZELTME: Slug'ı ID'ye çevirerek kesinlik sağla
            $target_term = get_term_by('slug', $target_cat_slug, 'yadl_category');
            
            if ($target_term && !is_wp_error($target_term)) {
                $args['tax_query'] = array(
                    array(
                        'taxonomy' => 'yadl_category',
                        'field'    => 'term_id', // ID ile sorgula (En güvenlisi)
                        'terms'    => $target_term->term_id,
                        'include_children' => true
                    )
                );
            } else {
                // Kategori bulunamazsa hiçbir şey getirme
                $args['post__in'] = array(0); 
            }
        }

        $query = new WP_Query($args);
        
        $output .= '<div class="yadl-list-wrapper" id="yadl-main-list">';
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $url = get_post_meta($id, '_yadl_file_url', true);
                
                $info_text = get_post_meta($id, '_yadl_file_info', true);
                
                $file_size = get_post_meta($id, '_yadl_file_size', true);
                if (empty($file_size)) {
                    $file_size = YADL_Helper::get_remote_file_size($url);
                    if ($file_size) update_post_meta($id, '_yadl_file_size', $file_size);
                }
                
                $info = YADL_Helper::get_file_info($url);
                
                $cats = get_the_terms($id, 'yadl_category');
                $class_list = ''; 
                
                if($cats && !is_wp_error($cats)) { 
                    foreach($cats as $c) { 
                        $class_list .= ' cat-'.$c->slug; 
                        
                        $parent_id = $c->parent;
                        while($parent_id != 0) {
                            $parent_term = get_term($parent_id, 'yadl_category');
                            if($parent_term && !is_wp_error($parent_term)) {
                                $class_list .= ' pcat-'.$parent_term->slug; 
                                $parent_id = $parent_term->parent;
                            } else {
                                break;
                            }
                        }
                        
                        if($c->parent == 0) {
                            $class_list .= ' pcat-'.$c->slug;
                        }
                    } 
                }

                $icon_html = (strpos($info['icon'], 'fa-') !== false) ? '<i class="'.$info['icon'].'"></i>' : '<span class="dashicons">&#x'.$info['icon'].';</span>';

                $output .= '<div class="yadl-card '.$class_list.'" data-title="'.esc_attr(get_the_title()).'">';
                $output .= '<div class="yadl-icon-area">'.$icon_html.'</div>';
                $output .= '<div class="yadl-content-area">';
                $output .= '<h4 class="yadl-title">'.esc_html(get_the_title()).'</h4>';
                
                $info_html = $info_text ? '<span>'.esc_html($info_text).'</span> <span class="yadl-divider">|</span> ' : '';
                $size_html = $file_size ? ' <span class="sep">&bull;</span> '.$file_size : '';
                
                $output .= '<div class="yadl-meta">' . $info_html . '<span class="yadl-file-info">'.strtoupper($info['ext']).$size_html.'</span></div>';
                $output .= '</div>';
                
                $output .= '<div class="yadl-action-area"><a href="'.esc_url($url).'" class="yadl-modern-btn" download>'.$btn_label.'</a></div>';
                $output .= '</div>';
            }
            wp_reset_postdata();
        } else { 
            $output .= '<p>'.__('File not found.', 'yet-another-download-list').'</p>'; 
        }
        $output .= '</div></div>';

        // JS İÇİN KATEGORİ HARİTASI (Düzeltildi)
        $cat_map = self::get_category_map($target_cat_slug);
        
        $output .= '<script>
            var yadlHierarchy = ' . json_encode($cat_map) . ';
            function yadlUpdateSubcats() {
                var p = document.getElementById("yadl-parent-filter");
                var c = document.getElementById("yadl-child-filter");
                if(!p || !c) return;
                
                var val = p.value;
                var allText = "'.__('All Categories', 'yet-another-download-list').'";
                c.innerHTML = "<option value=\'all\'>" + allText + "</option>";
                
                if(val !== "all" && yadlHierarchy[val] && yadlHierarchy[val].length > 0) { 
                    c.style.display = "inline-block"; 
                    yadlHierarchy[val].forEach(function(i){ 
                        var o = document.createElement("option");
                        o.value = i.slug;
                        o.innerHTML = i.name;
                        c.appendChild(o); 
                    }); 
                } else { 
                    c.style.display = "none"; 
                }
                yadlEngine();
            }

            function yadlEngine() {
                var sInput = document.getElementById("yadl-live-search");
                var s = sInput ? sInput.value.toLowerCase() : "";
                var pInput = document.getElementById("yadl-parent-filter");
                var p = pInput ? pInput.value : "all";
                var cInput = document.getElementById("yadl-child-filter");
                var c = cInput ? cInput.value : "all";
                var cVis = cInput && cInput.style.display !== "none";
                
                var cards = document.querySelectorAll(".yadl-card");
                cards.forEach(function(i){
                    var t = i.getAttribute("data-title").toLowerCase();
                    var mS = (t.indexOf(s) > -1);
                    var mP = (p === "all" || i.classList.contains("pcat-" + p) || i.classList.contains("cat-" + p)); 
                    var mC = true;
                    if(cVis && c !== "all") { mC = i.classList.contains("cat-" + c); }
                    i.style.display = (mS && mP && mC) ? "flex" : "none";
                });
            }
            if (document.readyState === "loading") { document.addEventListener("DOMContentLoaded", yadlUpdateSubcats); } else { yadlUpdateSubcats(); }
        </script>';
        
        return $output;
    }

    // --- HARİTA FONKSİYONU GÜNCELLENDİ ---
    private static function get_category_map($root_slug = 'all') {
        $h = array(); 
        
        $terms_to_process = array();
        
        if ($root_slug === 'all') {
            $terms_to_process = get_terms(array('taxonomy'=>'yadl_category','parent'=>0,'hide_empty'=>true));
        } else {
            // Sadece spesifik kategori ve onun çocuklarını haritala
            $t = get_term_by('slug', $root_slug, 'yadl_category');
            if ($t && !is_wp_error($t)) {
                $terms_to_process[] = $t;
            }
        }
        
        if(!empty($terms_to_process) && !is_wp_error($terms_to_process)) {
            foreach($terms_to_process as $p){ 
                $h[$p->slug] = array(); 
                
                $cs = get_terms(array(
                    'taxonomy'   => 'yadl_category',
                    'child_of'   => $p->term_id, 
                    'hide_empty' => true
                )); 

                if(!is_wp_error($cs)) { 
                    foreach($cs as $c) {
                        $h[$p->slug][] = array('slug'=>$c->slug, 'name'=>$c->name); 
                    }
                } 
            }
        }
        return $h;
    }
}

YADL_Shortcode::init();