<?php
defined('ABSPATH') || exit;

class YADL_Helper {
    public static function get_file_info($url) {
        // Varsayılan ikon: f105 (admin-page / generic file)
        $info = array('size' => '', 'ext' => 'file', 'icon' => 'f105');
        
        if (empty($url)) return $info;
        
        $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
        $info['ext'] = $ext;
        
        // İkon Eşleştirmeleri (Dashicons Hex & Font Awesome Classes)
        $icons = array(
            'pdf'  => 'fa-solid fa-file-pdf', // Font Awesome
            'zip'  => 'f497', // Dashicons (Arşiv)
            'rar'  => 'f497',
            'doc'  => 'f495', // Dashicons (Belge)
            'docx' => 'f495',
            'xls'  => 'f496', // Dashicons (Tablo)
            'xlsx' => 'f496'
        );
        
        if (isset($icons[$ext])) $info['icon'] = $icons[$ext];
        
        // Dosya Boyutu Hesaplama
        $uploads = wp_upload_dir();
        $path = str_replace($uploads['baseurl'], $uploads['basedir'], $url);
        
        if (file_exists($path)) {
            $b = filesize($path);
            $info['size'] = ($b >= 1048576) ? number_format($b/1048576,2).' MB' : number_format($b/1024,0).' KB';
        }
        
        return $info;
    }
}