<?php
defined('ABSPATH') || exit;

class YADL_Helper {
    public static function get_file_info($url) {
        $info = array('size' => '', 'ext' => 'file', 'icon' => 'f105');
        
        if (empty($url)) return $info;
        
        // Uzantı ve İkon Belirleme
        $parsed_path = parse_url($url, PHP_URL_PATH);
        $ext = $parsed_path ? strtolower(pathinfo($parsed_path, PATHINFO_EXTENSION)) : '';
        $info['ext'] = $ext ? $ext : 'file';
        
        // İkon Eşleştirmeleri (Dashicons Hex & Font Awesome Classes)
        $icons = array(
            'pdf'  => 'fa-solid fa-file-pdf', // Font Awesome
            'zip'  => 'f497', // Dashicons (Arşiv)
            'rar'  => 'f497',
            'doc'  => 'f495', // Dashicons (Belge)
            'docx' => 'f495',
            'xls'  => 'f496', // Dashicons (Tablo)
            'xlsx' => 'f496',
            'jpg'  => 'f128', 
            'jpeg' => 'f128', 
            'png'  => 'f128',
            'ppt'  => 'f498',
            'pptx' => 'f498'
        );
        
        if (isset($icons[$info['ext']])) $info['icon'] = $icons[$info['ext']];
        
        // --- DOSYA BOYUTU HESAPLAMA (GÜNCELLENDİ) ---
        $uploads = wp_upload_dir();
        
        // 1. Yerel Dosya Kontrolü (Sunucuda varsa doğrudan bak)
        if (strpos($url, $uploads['baseurl']) !== false) {
            $path = str_replace($uploads['baseurl'], $uploads['basedir'], $url);
            if (file_exists($path)) {
                $info['size'] = self::format_size(filesize($path));
            }
        } 
        // 2. Harici Dosya Kontrolü (Uzaktan Başlık İsteği)
        else {
            // Transient (Önbellek) kullanarak performansı koruyalım (24 saat)
            $cache_key = 'yadl_size_' . md5($url);
            $cached_size = get_transient($cache_key);

            if ($cached_size !== false) {
                $info['size'] = $cached_size;
            } else {
                // Sadece başlık bilgisini çek (dosyayı indirmeden)
                $response = wp_remote_head($url, array('timeout' => 5));
                
                if (!is_wp_error($response)) {
                    $headers = wp_remote_retrieve_headers($response);
                    // Content-Length başlığı varsa boyutu al
                    if (isset($headers['content-length'])) {
                        $size = self::format_size($headers['content-length']);
                        $info['size'] = $size;
                        set_transient($cache_key, $size, DAY_IN_SECONDS);
                    }
                }
            }
        }
        
        return $info;
    }

    /**
     * Byte değerini okunabilir formata çevirir
     */
    private static function format_size($bytes) {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 0) . ' KB';
        return $bytes . ' B';
    }
}