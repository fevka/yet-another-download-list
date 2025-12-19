<?php
defined('ABSPATH') || exit;
class YADL_Shortcode {
    public static function init() {
        add_shortcode('indir_listesi', array(__CLASS__, 'render'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));
    }

    public static function assets() {
        wp_enqueue_style('dashicons');
        wp_enqueue_style('yadl-style', YADL_URL . 'assets/css/style.css', array(), YADL_VERSION);
        $opt = get_option('yadl_options');
        $anim = isset($opt['enable_animation']) ? 'all 0.3s ease' : 'none !important';
        $css = ":root {
            --yadl-primary: ".($opt['primary_color'] ?? '#007cba').";
            --yadl-hover: ".($opt['hover_color'] ?? '#005a87').";
            --yadl-btn-text: ".($opt['text_color'] ?? '#ffffff').";
            --yadl-anim: {$anim};
            --yadl-shadow: ".($opt['modern_shadow'] ?? '0.1').";
        }";
        if (!empty($opt['custom_css'])) $css .= $opt['custom_css'];
        wp_add_inline_style('yadl-style', $css);
    }

    public static function render($atts) {
        $atts = shortcode_atts(array('kategori' => 'all'), $atts);
        $opt = get_option('yadl_options');
        $theme = $opt['selected_theme'] ?? 'modern-card';
        $output = '<div class="yadl-container yadl-theme-'.$theme.'">';

        if (isset($opt['show_search']) || isset($opt['show_filter'])) {
            $output .= '<div class="yadl-toolbar">';
            if (isset($opt['show_search'])) $output .= '<div class="yadl-search-box"><span class="dashicons dashicons-search"></span><input type="text" id="yadl-live-search" placeholder="Ara..." onkeyup="yadlEngine()"></div>';
            if (isset($opt['show_filter'])) {
                $terms = get_terms(array('taxonomy'=>'yadl_category','hide_empty'=>true));
                $output .= '<div class="yadl-filter-box"><select id="yadl-cat-filter" onchange="yadlEngine()"><option value="all">Filtrele</option>';
                foreach($terms as $t) $output .= '<option value="cat-'.$t->slug.'">'.$t->name.'</option>';
                $output .= '</select></div>';
            }
            $output .= '</div>';
        }

        $query = new WP_Query(array('post_type'=>'yadl_download','posts_per_page'=>-1,'orderby'=>'menu_order','order'=>'ASC'));
        $output .= '<div class="yadl-list-wrapper" id="yadl-main-list">';
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $url = get_post_meta(get_the_ID(), '_yadl_file_url', true);
                $lang = get_post_meta(get_the_ID(), '_yadl_file_lang', true);
                $info = YADL_Helper::get_file_info($url);
                $cats = get_the_terms(get_the_ID(), 'yadl_category');
                $c_cls = ''; if($cats) foreach($cats as $c) $c_cls .= ' cat-'.$c->slug;
                $output .= '<div class="yadl-card '.$c_cls.'" data-title="'.esc_attr(get_the_title()).'"><div class="yadl-icon-area"><span class="dashicons">&#x'.$info['icon'].';</span></div><div class="yadl-content-area"><h4 class="yadl-title">'.get_the_title().'</h4><div class="yadl-meta">'.strtoupper($info['ext']).' | '.$info['size'].($lang ? ' — '.$lang : '').'</div></div><div class="yadl-action-area"><a href="'.esc_url($url).'" class="yadl-modern-btn" download>İNDİR</a></div></div>';
            }
        }
        $output .= '</div></div><script>function yadlEngine(){
            var s = document.getElementById("yadl-live-search") ? document.getElementById("yadl-live-search").value.toLowerCase() : "";
            var c = document.getElementById("yadl-cat-filter") ? document.getElementById("yadl-cat-filter").value : "all";
            var items = document.querySelectorAll(".yadl-card");
            items.forEach(function(i){
                var t = i.getAttribute("data-title").toLowerCase();
                var hasC = (c === "all" || i.classList.contains(c));
                var hasS = (t.indexOf(s) > -1);
                i.style.display = (hasC && hasS) ? "flex" : "none";
            });
        }</script>';
        wp_reset_postdata(); return $output;
    }
}
YADL_Shortcode::init();