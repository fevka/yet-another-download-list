<?php
defined('ABSPATH') || exit;

class YADL_Shortcode {
    public static function init() {
        add_shortcode('indir_listesi', array(__CLASS__, 'render'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));
    }

    public static function assets() {
        // Font Awesome & Dashicons
        wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1');
        wp_enqueue_style('dashicons');
        wp_enqueue_style('yadl-style', YADL_URL . 'assets/css/style.css', array(), YADL_VERSION);
        
        $opt = get_option('yadl_options');
        if (!is_array($opt)) $opt = array();

        // --- GENEL & RENK ---
        $theme = $opt['selected_theme'] ?? 'modern-card';
        $is_anim = isset($opt['enable_animation']) && $opt['enable_animation'];
        $anim_css = $is_anim ? 'all 0.3s ease' : 'none';
        
        $primary = !empty($opt['primary_color']) ? $opt['primary_color'] : '#007cba';
        $hover   = !empty($opt['hover_color']) ? $opt['hover_color'] : '#005a87';
        $btn_txt = !empty($opt['btn_text_color']) ? $opt['btn_text_color'] : '#ffffff';
        $btn_hvr_txt = !empty($opt['btn_text_hover_color']) ? $opt['btn_text_hover_color'] : '#ffffff';

        // --- TEMA BAZLI AYARLAR ---
        $radius = '8px';
        $padding = '10px 20px';
        $font_size = '16px';
        $shadow = '0.1';
        $border_width = '1px';

        if ($theme === 'modern-card') {
            $radius = !empty($opt['modern_btn_radius']) ? $opt['modern_btn_radius'].'px' : '8px';
            $padding = !empty($opt['modern_btn_padding']) ? $opt['modern_btn_padding'] : '10px 20px';
            $font_size = !empty($opt['modern_font_size']) ? $opt['modern_font_size'].'px' : '17px';
            $shadow = !empty($opt['modern_shadow']) ? $opt['modern_shadow'] : '0.1';
        } elseif ($theme === 'minimal-list') {
            $radius = !empty($opt['minimal_btn_radius']) ? $opt['minimal_btn_radius'].'px' : '4px';
            $padding = !empty($opt['minimal_btn_padding']) ? $opt['minimal_btn_padding'] : '5px 10px';
            $font_size = !empty($opt['minimal_font_size']) ? $opt['minimal_font_size'].'px' : '16px';
            $border_width = !empty($opt['minimal_btn_border']) ? $opt['minimal_btn_border'].'px' : '1px';
            $shadow = '0';
        } elseif ($theme === 'table-style') {
            $radius = !empty($opt['table_btn_radius']) ? $opt['table_btn_radius'].'px' : '4px';
            $padding = !empty($opt['table_btn_padding']) ? $opt['table_btn_padding'] : '6px 15px';
            $font_size = !empty($opt['table_font_size']) ? $opt['table_font_size'].'px' : '15px';
            $shadow = '0';
        }

        $css = ":root {
            --yadl-primary: {$primary};
            --yadl-hover: {$hover};
            --yadl-btn-text: {$btn_txt};
            --yadl-btn-hover-text: {$btn_hvr_txt};
            --yadl-anim: {$anim_css};
            --yadl-shadow: {$shadow};
            --yadl-radius: {$radius};
            --yadl-padding: {$padding};
            --yadl-font-size: {$font_size};
            --yadl-border: {$border_width};
        }";
        
        if (!empty($opt['custom_css'])) $css .= $opt['custom_css'];
        
        wp_add_inline_style('yadl-style', $css);
    }

    public static function render($atts) {
        $atts = shortcode_atts(array('kategori' => 'all'), $atts);
        $opt = get_option('yadl_options');
        $theme = $opt['selected_theme'] ?? 'modern-card';
        $target_cat = $atts['kategori'];
        
        $output = '<div class="yadl-container yadl-theme-'.$theme.'">';

        // Toolbar
        if (isset($opt['show_search']) || isset($opt['show_filter'])) {
            $output .= '<div class="yadl-toolbar">';
            
            // Arama Kutusu (İkon Güncellendi)
            if (isset($opt['show_search'])) {
                $output .= '<div class="yadl-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="yadl-live-search" placeholder="Search file..." onkeyup="yadlEngine()">
                </div>';
            }

            if (isset($opt['show_filter'])) {
                $p_args = array('taxonomy' => 'yadl_category', 'parent' => 0, 'hide_empty' => true);
                if ($target_cat !== 'all') { $p_args['slug'] = $target_cat; }
                $parents = get_terms($p_args);
                
                $output .= '<div class="yadl-filter-group">';
                $output .= '<select id="yadl-parent-filter" onchange="yadlUpdateSubcats()">';
                if ($target_cat === 'all') { $output .= '<option value="all">All Categories</option>'; }
                foreach($parents as $p) {
                    $selected = ($target_cat === $p->slug) ? 'selected' : '';
                    $output .= '<option value="'.$p->slug.'" '.$selected.'>'.$p->name.'</option>';
                }
                $output .= '</select><select id="yadl-child-filter" onchange="yadlEngine()" style="display:none;"><option value="all">Select Subcategory</option></select></div>';
            }
            $output .= '</div>';
        }

        // Liste Render (Değişiklik Yok)
        $args = array('post_type'=>'yadl_download','posts_per_page'=>-1,'orderby'=>'menu_order','order'=>'ASC');
        if ($target_cat !== 'all') { $args['tax_query'] = array(array('taxonomy'=>'yadl_category','field'=>'slug','terms'=>$target_cat)); }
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
                $output .= '<div class="yadl-content-area">
                    <h4 class="yadl-title">'.get_the_title().'</h4>
                    <div class="yadl-meta"><span class="yadl-badge">'.strtoupper($info['ext']).'</span><span>'.$info['size'].'</span>'.($lang ? '<span class="yadl-divider">|</span> <span>'.$lang.'</span>' : '').'</div>
                </div>';
                $output .= '<div class="yadl-action-area"><a href="'.esc_url($url).'" class="yadl-modern-btn" download>DOWNLOAD</a></div>';
                $output .= '</div>';
            }
        } else { $output .= '<p>File not found.</p>'; }
        $output .= '</div></div>';

        // JS (Değişiklik Yok)
        $cat_map = self::get_category_map();
        $output .= '<script>
            var yadlHierarchy = ' . json_encode($cat_map) . ';
            function yadlUpdateSubcats() {
                var p=document.getElementById("yadl-parent-filter"), c=document.getElementById("yadl-child-filter");
                if(!p||!c)return;
                var val=p.value; c.innerHTML="<option value=\'all\'>Select Subcategory</option>";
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