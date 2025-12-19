jQuery(document).ready(function($) {
    function toggleSettings() {
        var v = $('#yadl_selected_theme').val();
        $('tr:has(#modern_shadow)').closest('table').toggle(v === 'modern-card');
        $('tr:has(#modern_shadow)').closest('table').prev('h2').toggle(v === 'modern-card');
    }
    $('#yadl_selected_theme').on('change', toggleSettings); toggleSettings();

    $('#yadl_upload_btn').on('click', function(e) {
        e.preventDefault();
        var f = wp.media({title:'Seç',button:{text:'Kullan'},multiple:false});
        f.on('select', function(){ $('#yadl_file_url').val(f.state().get('selection').first().toJSON().url); });
        f.open();
    });

    if ($('.wp-list-table tbody').length) {
        $('.wp-list-table tbody').sortable({ axis: 'y', handle: '.column-title',
            update: function(){ var o = $(this).sortable('toArray',{attribute:'id'}).map(i=>i.replace('post-',''));
            $.post(ajaxurl,{action:'yadl_update_order',order:o}); }
        });
    }
});