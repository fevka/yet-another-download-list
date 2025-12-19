<?php
defined('ABSPATH') || exit;
class YADL_Helper {
    public static function get_file_info($url) {
        $info = array('size' => '', 'ext' => 'file', 'icon' => 'f105');
        if (empty($url)) return $info;
        $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
        $info['ext'] = $ext;
        $icons = array('pdf'=>'f487','zip'=>'f497','rar'=>'f497','doc'=>'f495','docx'=>'f495','xls'=>'f496','xlsx'=>'f496');
        if (isset($icons[$ext])) $info['icon'] = $icons[$ext];
        
        $path = str_replace(wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $url);
        if (file_exists($path)) {
            $b = filesize($path);
            $info['size'] = ($b >= 1048576) ? number_format($b/1048576,2).' MB' : number_format($b/1024,0).' KB';
        }
        return $info;
    }
}