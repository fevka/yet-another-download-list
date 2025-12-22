<?php
/**
 * Shortcode Handler (Full Version)
 * @package Yet_Another_Download_List
 */

defined('ABSPATH') || exit;

class YADL_Shortcode {

    public static function init() {
        // Eski 'indir_listesi' yerine artık 'yadl_list' kullanıyoruz.
        add_shortcode('yadl_list', array(__CLASS__, 'render'));
        
        // Geriye dönük uyumluluk (Eski shortcodelar bozulmasın diye)
        add_shortcode('indir_listesi', array(__CLASS__, 'render'));

        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));
    }

    public static function assets() {
        wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1');
        wp_enqueue_style('dashicons');
        wp_enqueue_style('yadl-style', YADL_URL . 'assets/css/style.css', array(), YADL_VERSION);
        
        $opt = get_option('yadl_options');
        if (!is_array($opt)) $opt = array();

        $theme = $opt['selected_theme'] ?? 'modern-card';
        $is_anim = isset($opt['enable_animation']) && $opt['enable_animation'];
        $color_dur = !empty($opt['hover_transition']) ? $opt['hover_transition'] : '0.3';
        
        $move_dur = '0.3'; 
        if ($theme === 'modern-card') {
            $move_dur = !empty($opt['modern_anim_speed']) ? $opt['modern_anim_speed'] : '0.3';
        }

        $btn_move_enabled = isset($opt['enable_btn_move']) && $opt['enable_btn_move'];
        $btn_transform_val = $btn_move_enabled ? 'translateY(-2px)' : 'none'; 

        $css_color_dur = $is_anim ? "{$color_dur}s" : '0s';
        $css_move_dur  = $is_anim ? "{$move_dur}s" : '0s';
        
        $primary = !empty($opt['primary_color']) ? $opt['primary_color'] : '#007cba';
        $hover   = !empty($opt['hover_color']) ? $opt['hover_color'] : '#005a87';
        $btn_txt = !empty($opt['btn_text_color']) ? $opt['btn_text_color'] : '#ffffff';
        $btn_hvr_txt = !empty($opt['btn_text_hover_color']) ? $opt['btn_text_hover_color'] : '#ffffff';

        $radius = '8px'; $padding = '10px 20px'; $font_size = '16px'; $shadow = '0.1'; 
        $border_width = '1px'; $border_color = '#eeeeee'; $row_bg = '#fafafa';
        $sub_size = '13px'; $sub_weight = 'normal'; $sub_style = 'normal';
        $title_weight = 'normal'; $title_style = 'normal';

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

        $css = ":root {
            --yadl-primary: {$primary}; --yadl-hover: {$hover};
            --yadl-btn-text: {$btn_txt}; --yadl-btn-hover-text: {$btn_hvr_txt};
            --yadl-t-color: {$css_color_dur}; --yadl-t-move: {$css_move_dur};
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
        // Hem eski 'kategori' hem yeni 'category' hem de 'id' desteği
        $atts = shortcode_atts(array(
            'category' => 'all',
            'kategori' => '', // Geriye dönük uyumluluk
            'id' => 0
        ), $atts);

        // Kategori parametresini eşle (Eskisi varsa yenisine ata)
        if (!empty($atts['kategori'])) {
            $atts['category'] = $atts['kategori'];
        }

        $opt = get_option('yadl_options');
        $theme = $opt['selected_theme'] ?? 'modern-card';
        $target_cat = $atts['category'];
        $target_id = intval($atts['id']);
        
        // Eğer tekil ID ile çağrıldıysa filtreleri gizle
        if ($target_id > 0) {
            $opt['show_search'] = false;
            $opt['show_filter'] = false;
        }

        $output = '<div class="yadl-container yadl-theme-'.$theme.'">';

        if (isset($opt['show_search']) || isset($opt['show_filter'])) {
            $output .= '<div class="yadl-toolbar">';
            if (isset($opt['show_search'])) {
                $output .= '<div class="yadl-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="yadl-live-search" placeholder="'.__('Search file...', 'yet-another-download-list').'" onkeyup="yadlEngine()">
                </div>';
            }
            if (isset($opt['show_filter'])) {
                $p_args = array('taxonomy' => 'yadl_category', 'parent' => 0, 'hide_empty' => true);
                if ($target_cat !== 'all') { $p_args['slug'] = $target_cat; }
                $parents = get_terms($p_args);
                $output .= '<div class="yadl-filter-group"><select id="yadl-parent-filter" onchange="yadlUpdateSubcats()">';
                if ($target_cat === 'all') { $output .= '<option value="all">'.__('All Categories', 'yet-another-download-list').'</option>'; }
                foreach($parents as $p) {
                    $selected = ($target_cat === $p->slug) ? 'selected' : '';
                    $output .= '<option value="'.$p->slug.'" '.$selected.'>'.$p->name.'</option>';
                }
                $output .= '</select><select id="yadl-child-filter" onchange="yadlEngine()" style="display:none;"><option value="all">'.__('All Categories', 'yet-another-download-list').'</option></select></div>';
            }
            $output .= '</div>';
        }

        $args = array('post_type'=>'yadl_download','posts_per_page'=>-1,'orderby'=>'menu_order','order'=>'ASC');
        
        // SORGULAMA MANTIĞI: ID varsa sadece onu getir, yoksa kategoriye bak
        if ($target_id > 0) {
            $args['post__in'] = array($target_id);
        } elseif ($target_cat !== 'all') { 
            $args['tax_query'] = array(array('taxonomy'=>'yadl_category','field'=>'slug','terms'=>$target_cat)); 
        }

        $query = new WP_Query($args);
        
        $output .= '<div class="yadl-list-wrapper" id="yadl-main-list">';
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $url = get_post_meta(get_the_ID(), '_yadl_file_url', true);
                $lang = get_post_meta(get_the_ID(), '_yadl_file_lang', true);
                $info = YADL_Helper::get_file_info($url);
                $cats = get_the_terms(get_the_ID(), 'yadl_category');
                $class_list = ''; 
                if($cats && !is_wp_error($cats)) { foreach($cats as $c) { $class_list .= ' cat-'.$c->slug; if($c->parent != 0) { $p = get_term($c->parent, 'yadl_category'); $class_list .= ' pcat-'.$p->slug; } else { $class_list .= ' pcat-'.$c->slug; } } }

                $icon_html = (strpos($info['icon'], 'fa-') !== false) ? '<i class="'.$info['icon'].'"></i>' : '<span class="dashicons">&#x'.$info['icon'].';</span>';

                $output .= '<div class="yadl-card '.$class_list.'" data-title="'.esc_attr(get_the_title()).'">';
                $output .= '<div class="yadl-icon-area">'.$icon_html.'</div>';
                $output .= '<div class="yadl-content-area">';
                $output .= '<h4 class="yadl-title">'.get_the_title().'</h4>';
                $lang_html = $lang ? '<span>'.$lang.'</span> <span class="yadl-divider">|</span> ' : '';
                $output .= '<div class="yadl-meta">'.$lang_html.'<span class="yadl-file-info">'.strtoupper($info['ext']).' '.$info['size'].'</span></div>';
                $output .= '</div>';
                $output .= '<div class="yadl-action-area"><a href="'.esc_url($url).'" class="yadl-modern-btn" download>'.__('Download', 'yet-another-download-list').'</a></div>';
                $output .= '</div>';
            }
        } else { $output .= '<p>'.__('File not found.', 'yet-another-download-list').'</p>'; }
        $output .= '</div></div>';

        $cat_map = self::get_category_map();
        $output .= '<script>
            var yadlHierarchy = ' . json_encode($cat_map) . ';
            function yadlUpdateSubcats() {
                var p=document.getElementById("yadl-parent-filter"), c=document.getElementById("yadl-child-filter");
                if(!p||!c)return;
                var val=p.value; c.innerHTML="<option value=\'all\'>'.__('All Categories', 'yet-another-download-list').'</option>";
                if(val!=="all" && yadlHierarchy[val] && yadlHierarchy[val].length>0){ c.style.display="inline-block"; yadlHierarchy[val].forEach(function(i){ var o=document.createElement("option");o.value=i.slug;o.innerHTML=i.name;c.appendChild(o); }); }
                else{ c.style.display="none"; }
                yadlEngine();
            }
            function yadlEngine() {
                var s=document.getElementById("yadl-live-search")?document.getElementById("yadl-live-search").value.toLowerCase():"";
                var p=document.getElementById("yadl-parent-filter")?document.getElementById("yadl-parent-filter").value:"all";
                var c=document.getElementById("yadl-child-filter")?document.getElementById("yadl-child-filter").value:"all";
                var cVis = document.getElementById("yadl-child-filter").style.display !== "none";
                document.querySelectorAll(".yadl-card").forEach(function(i){
                    var t=i.getAttribute("data-title").toLowerCase();
                    var mS=(t.indexOf(s)>-1), mP=(p==="all"||i.classList.contains("pcat-"+p)), mC=true;
                    if(cVis) mC=(c==="all"||i.classList.contains("cat-"+c));
                    i.style.display=(mS&&mP&&mC)?"flex":"none";
                });
            }
            window.addEventListener("load", function() { yadlUpdateSubcats(); });
        </script>';
        wp_reset_postdata(); return $output;
    }

    private static function get_category_map() {
        $h = array(); $ps = get_terms(array('taxonomy'=>'yadl_category','parent'=>0,'hide_empty'=>true));
        foreach($ps as $p){ $cs = get_terms(array('taxonomy'=>'yadl_category','parent'=>$p->term_id,'hide_empty'=>true)); $h[$p->slug]=array(); foreach($cs as $c) $h[$p->slug][]=array('slug'=>$c->slug,'name'=>$c->name); }
        return $h;
    }
}

YADL_Shortcode::init();