(function($){
    $(document).ready(function(){
        var nonce = yadl_vars.nonce;

        // --- GLOBAL: DYNAMIC NOTIFICATION ---
        function showNotification(msg, type='success') {
            var $n = $('<div class="yadl-sort-notice"></div>');
            var icon = type === 'success' ? 'dashicons-yes' : 'dashicons-warning';
            $n.html('<span class="dashicons '+icon+'"></span> ' + msg);
            $('body').append($n);
            $n.show().delay(2500).fadeOut(300, function(){ $(this).remove(); }); // Notification can keep fadeOut for smoothness
        }

        // --- SORTING: FILES (Grid & List) ---
        var isSortingFiles = false;
        $('#yadl-toggle-sort').on('click', function(){
            isSortingFiles = !isSortingFiles;
            $(this).toggleClass('active');
            
            if(isSortingFiles) {
                $('#yadl-file-container').sortable({
                    items: '.yadl-item',
                    placeholder: 'yadl-sortable-placeholder',
                    tolerance: 'pointer',
                    update: function() {
                        var order = [];
                        $('#yadl-file-container .yadl-item').each(function(i){ order.push($(this).data('id')); });
                        $.post(ajaxurl, { action:'yadl_save_file_order', security:nonce, order:order }, function(res){ if(res.success) showNotification(yadl_vars.order_saved); });
                    }
                }).addClass('sorting-active');
                $('#yadl-file-container').disableSelection();
                showNotification(yadl_vars.reorder_files_on);
            } else {
                if($('#yadl-file-container').hasClass('ui-sortable')) { $('#yadl-file-container').sortable('destroy'); }
                $('#yadl-file-container').removeClass('sorting-active');
                $('#yadl-file-container').enableSelection();
            }
        });

        // --- SORTING: CATEGORIES (Nested) ---
        var isSortingCats = false;
        $('#yadl-toggle-cat-sort').on('click', function(){
            isSortingCats = !isSortingCats;
            $(this).toggleClass('active');

            if(isSortingCats) {
                $('.yadl-dd-list').sortable({
                    items: 'li.yadl-dd-item', handle: '.yadl-dd-handle', placeholder: 'yadl-sortable-placeholder', connectWith: '.yadl-dd-list, .yadl-dd-list .children', tolerance: 'pointer', cursor: 'move', opacity: 0.8,
                    start: function(e, ui) { $('.yadl-dd-list .children').addClass('yadl-drop-active'); ui.placeholder.height(ui.item.height()); },
                    stop: function(e, ui) { $('.yadl-dd-list .children').removeClass('yadl-drop-active'); saveCategoryOrder(); }
                }).disableSelection();
                $('.yadl-dd-list .children').sortable({
                    items: 'li.yadl-dd-item', handle: '.yadl-dd-handle', placeholder: 'yadl-sortable-placeholder', connectWith: '.yadl-dd-list, .yadl-dd-list .children', tolerance: 'pointer',
                    stop: function(e, ui) { saveCategoryOrder(); }
                });
                showNotification(yadl_vars.reorder_cats_on);
            } else {
                if($('.yadl-dd-list').hasClass('ui-sortable')) { $('.yadl-dd-list').sortable('destroy'); $('.yadl-dd-list .children').sortable('destroy'); }
            }
        });

        function saveCategoryOrder() {
            var orderData = [];
            $('.yadl-dd-item').each(function(index) {
                var $this = $(this);
                var id = $this.data('id');
                var parent = $this.parent().closest('.yadl-dd-item').data('id') || 0;
                orderData.push({ id: id, parent: parent, order: index });
            });
            $.post(ajaxurl, { action: 'yadl_save_category_order', security: nonce, order: orderData }, function(res) { if(res.success) showNotification(yadl_vars.order_saved); });
        }

        // --- VIEW SWITCHER ---
        $('.yadl-view-btn').on('click', function(){
            $('.yadl-view-btn').removeClass('active');
            $(this).addClass('active');
            var view = $(this).data('view');
            $('#yadl-file-container').removeClass('yadl-view-grid yadl-view-list').addClass('yadl-view-' + view);
            localStorage.setItem('yadl_view_pref', view);
        });
        
        var savedView = localStorage.getItem('yadl_view_pref');
        if(savedView) { $('.yadl-view-btn[data-view="'+savedView+'"]').trigger('click'); }

        // --- FILE MANAGER OPERATIONS ---
        function loadFiles(paged=1) {
            var search = $('#yadl-manager-search').val();
            var cat = $('#yadl-filter-sub').val() != '0' ? $('#yadl-filter-sub').val() : $('#yadl-filter-parent').val();
            var lang = $('#yadl-filter-lang').val();
            var per_page = $('#yadl-per-page').val();

            $('#yadl-file-container').html('<div class="yadl-loading"><span class="spinner is-active"></span> '+yadl_vars.loading+'</div>');

            $.post(ajaxurl, { action: 'yadl_fetch_files', security: nonce, paged: paged, search: search, category: cat, lang: lang, per_page: per_page }, function(res) {
                if(res.success) { $('#yadl-file-container').html(res.data.html); renderPagination(res.data.current_page, res.data.max_pages); } else { $('#yadl-file-container').html('<div class="yadl-no-results">Error loading files.</div>'); }
            });
        }

        function renderPagination(current, max) {
            var html = '';
            if(max > 1) { for(var i=1; i<=max; i++) { var active = (i == current) ? 'active' : ''; html += '<button class="yadl-page-btn '+active+'" data-page="'+i+'">'+i+'</button>'; } }
            $('#yadl-pagination').html(html);
        }

        loadFiles(); loadCategories();

        $('#yadl-filter-lang, #yadl-filter-parent, #yadl-filter-sub, #yadl-per-page').on('change', function(){ loadFiles(1); });
        var searchTimer;
        $('#yadl-manager-search').on('keyup', function(){ clearTimeout(searchTimer); searchTimer = setTimeout(function(){ loadFiles(1); }, 500); });
        $(document).on('click', '.yadl-page-btn', function(){ loadFiles($(this).data('page')); });

        $('#yadl-filter-parent').on('change', function(){
            var pid = $(this).val();
            if(pid > 0) {
                $.post(ajaxurl, { action:'yadl_get_subcats', security:nonce, parent_id:pid }, function(res){
                    if(res.success && res.data.has_terms) { $('#yadl-filter-sub').html(res.data.html).show(); } else { $('#yadl-filter-sub').hide().val('0'); }
                });
            } else { $('#yadl-filter-sub').hide().val('0'); }
        });

        // --- MODAL OPERATIONS (NO ANIMATION) ---
        $('#yadl-open-add-modal').on('click', function(){ $('#yadl-add-form')[0].reset(); $('#yadl-add-modal').show(); });
        
        $('.yadl-modal-close, .yadl-modal-footer .button').on('click', function(e){
            if($(this).hasClass('button-primary')) return; 
            var target = $(this).data('target');
            if(target) $('#'+target).hide();
        });

        $('#yadl-save-new').on('click', function(){
            var btn = $(this);
            btn.text(yadl_vars.publishing).prop('disabled',true);
            $.post(ajaxurl, { action: 'yadl_add_file', security: nonce, title: $('#new_file_title').val(), info: $('#new_file_info').val(), url: $('#new_file_url').val(), cat: $('#new_file_cat').val(), polylang: $('#new_file_polylang').val() }, function(res){
                btn.text(yadl_vars.publish_btn).prop('disabled',false);
                if(res.success) { $('#yadl-add-modal').hide(); loadFiles(1); showNotification('File added successfully!'); } else { alert(res.data); }
            });
        });

        $(document).on('click', '.edit-file', function(e){
            e.stopPropagation();
            var $item = $(this).closest('.yadl-item');
            $('#qe_post_id').val($item.data('id'));
            $('#qe_title').val($item.data('title'));
            $('#qe_info').val($item.data('info'));
            $('#qe_url').val($item.data('url'));
            $('#qe_category').val($item.data('cat'));
            var lang = $item.data('pll'); if (!lang) lang = 'neutral';
            $('#qe_polylang').val(lang);
            $('#yadl-edit-modal').show();
        });

        $('#yadl-save-edit').on('click', function(){
            var btn = $(this);
            btn.text(yadl_vars.saving).prop('disabled',true);
            $.post(ajaxurl, { action: 'yadl_quick_save', security: nonce, id: $('#qe_post_id').val(), title: $('#qe_title').val(), info: $('#qe_info').val(), url: $('#qe_url').val(), cat: $('#qe_category').val(), polylang: $('#qe_polylang').val() }, function(res){
                btn.text(yadl_vars.save_btn).prop('disabled',false);
                if(res.success) { $('#yadl-edit-modal').hide(); loadFiles(); showNotification('Changes saved!'); }
            });
        });

        $('#yadl_upload_btn_new, #yadl_upload_btn_edit').on('click', function(e){
            e.preventDefault();
            var targetInput = $(this).prev('input');
            var image = wp.media({ title: 'Select File', multiple: false }).open().on('select', function(e){
                var uploaded_image = image.state().get('selection').first();
                targetInput.val(uploaded_image.toJSON().url);
            });
        });

        var duplicateTargetId = 0;
        var duplicateType = ''; 

        $(document).on('click', '.duplicate-file', function(e){ e.stopPropagation(); duplicateTargetId = $(this).data('id'); duplicateType = 'file'; $('#yadl-duplicate-modal').show(); });
        $(document).on('click', '.duplicate-cat', function(e){ e.stopPropagation(); duplicateTargetId = $(this).data('id'); duplicateType = 'cat'; $('#yadl-duplicate-modal').show(); });

        $('#yadl-confirm-duplicate').on('click', function(){
            var lang = $('#yadl-duplicate-lang-select').val();
            if(!lang) { alert(yadl_vars.select_lang_msg); return; }
            var action = (duplicateType === 'file') ? 'yadl_duplicate_file' : 'yadl_duplicate_category';
            $(this).text('Duplicating...').prop('disabled',true);
            $.post(ajaxurl, { action: action, security: nonce, id: duplicateTargetId, lang: lang }, function(res){
                $('#yadl-confirm-duplicate').text('Duplicate').prop('disabled',false);
                $('#yadl-duplicate-modal').hide();
                if(res.success) { showNotification(yadl_vars.copied); if(duplicateType === 'file') loadFiles(); else loadCategories(); } else { alert(res.data); }
            });
        });

        $(document).on('click', '.delete-file', function(e){ e.stopPropagation(); if(!confirm(yadl_vars.confirm_delete)) return; var id = $(this).data('id'); $.post(ajaxurl, { action:'yadl_delete_files', security:nonce, ids:[id] }, function(res){ if(res.success) loadFiles(); }); });
        $(document).on('click', '.yadl-item', function(e){ if($(e.target).closest('.yadl-item-actions').length) return; $(this).toggleClass('selected'); updateBulkActions(); });
        function updateBulkActions() { var count = $('.yadl-item.selected').length; if(count > 0) $('.yadl-bulk-actions').fadeIn(); else $('.yadl-bulk-actions').fadeOut(); }
        $('#yadl-bulk-delete').on('click', function(){ if(!confirm(yadl_vars.confirm_delete)) return; var ids = []; $('.yadl-item.selected').each(function(){ ids.push($(this).data('id')); }); $.post(ajaxurl, { action:'yadl_delete_files', security:nonce, ids:ids }, function(res){ if(res.success) { loadFiles(); $('.yadl-bulk-actions').hide(); } }); });

        $(document).on('click', '.copy-shortcode', function(e){
            e.stopPropagation(); var code = $(this).data('sc'); var $temp = $("<input>"); $("body").append($temp); $temp.val(code).select(); document.execCommand("copy"); $temp.remove();
            var $btn = $(this); var originalIcon = $btn.html(); $btn.html('<span class="dashicons dashicons-yes" style="color:green;"></span>'); setTimeout(function(){ $btn.html(originalIcon); }, 1500);
            var $msg = $('<div class="yadl-copy-msg">'+yadl_vars.copied+'</div>'); $btn.append($msg); setTimeout(function(){ $msg.fadeOut(function(){ $(this).remove(); }); }, 1000);
        });

        function loadCategories() {
            var search = $('#yadl-cat-search').val(); var lang = $('#yadl-filter-cat-lang').val(); var parent = $('#yadl-filter-cat-parent').val();
            $('#yadl-category-container').html('<div class="yadl-loading"><span class="spinner is-active"></span> '+yadl_vars.loading+'</div>');
            $.post(ajaxurl, { action: 'yadl_fetch_categories', security: nonce, search: search, lang: lang, filter_id: parent }, function(res){ if(res.success) { $('#yadl-category-container').html(res.data.html); } });
        }
        $('#yadl-cat-search').on('keyup', function(){ clearTimeout(searchTimer); searchTimer = setTimeout(function(){ loadCategories(); }, 500); });
        $('#yadl-filter-cat-lang, #yadl-filter-cat-parent').on('change', function(){ loadCategories(); });

        $('#yadl-open-add-cat-modal').on('click', function(){ $('#yadl-add-cat-form')[0].reset(); $('#yadl-add-cat-modal').show(); });

        $('#yadl-save-new-cat').on('click', function(){
            var btn = $(this); btn.text(yadl_vars.saving).prop('disabled',true);
            $.post(ajaxurl, { action: 'yadl_add_category', security: nonce, name: $('#new_cat_name').val(), desc: $('#new_cat_desc').val(), parent: $('#new_cat_parent').val(), polylang: $('#new_cat_polylang').val() }, function(res){
                btn.text('Add Category').prop('disabled',false);
                if(res.success) { $('#yadl-add-cat-modal').hide(); loadCategories(); reloadDropdowns(); showNotification('Category added successfully'); } else { alert(res.data); }
            });
        });

        $(document).on('click', '.edit-cat', function(e){
            e.stopPropagation(); var $item = $(this).closest('.yadl-item');
            $('#edit_cat_id').val($item.data('id')); $('#edit_cat_name').val($item.data('name')); $('#edit_cat_desc').val($item.data('desc')); $('#edit_cat_parent').val($item.data('parent'));
            var lang = $item.data('pll'); if (!lang) lang = 'neutral'; $('#edit_cat_polylang').val(lang);
            $('#yadl-edit-cat-modal').show();
        });

        $('#yadl-save-edit-cat').on('click', function(){
            var btn = $(this); btn.text(yadl_vars.saving).prop('disabled',true);
            $.post(ajaxurl, { action: 'yadl_update_category', security: nonce, id: $('#edit_cat_id').val(), name: $('#edit_cat_name').val(), desc: $('#edit_cat_desc').val(), parent: $('#edit_cat_parent').val(), polylang: $('#edit_cat_polylang').val() }, function(res){
                btn.text('Update Category').prop('disabled',false);
                if(res.success) { $('#yadl-edit-cat-modal').hide(); loadCategories(); reloadDropdowns(); showNotification('Category updated!'); } else { alert(res.data); }
            });
        });

        $(document).on('click', '.delete-cat', function(e){ e.stopPropagation(); if(!confirm(yadl_vars.confirm_delete)) return; var id = $(this).closest('.yadl-item').data('id'); $.post(ajaxurl, { action:'yadl_delete_category', security:nonce, id:id }, function(res){ if(res.success) { loadCategories(); reloadDropdowns(); } }); });

        function reloadDropdowns() { $.post(ajaxurl, { action:'yadl_reload_cat_dropdowns', security:nonce }, function(res){ if(res.success) { $('#new_file_cat, #qe_category, #new_cat_parent, #edit_cat_parent, #yadl-filter-parent, #yadl-filter-cat-parent').each(function(){ var val = $(this).val(); $(this).html(res.data.html); $(this).val(val); }); } }); }

        $('#yadl-start-scan').on('click', function(){
            if(!confirm(yadl_vars.scan_confirm)) return;
            var $btn = $(this); var $progress = $('#yadl-scan-progress'); var $bar = $('.yadl-progress-fill'); var $status = $('#yadl-scan-status'); var $percent = $('#yadl-scan-percent');
            $btn.prop('disabled', true); $progress.slideDown(); $status.text('Starting...'); $bar.css('width', '0%'); $percent.text('0%');
            function processBatch(paged) {
                $.post(ajaxurl, { action:'yadl_scan_sizes', security:nonce, paged:paged }, function(res){
                    if(res.success) { var data = res.data; var percent = Math.round((data.paged / data.max_pages) * 100); $bar.css('width', percent + '%'); $percent.text(percent + '%'); $status.text('Processing batch ' + data.paged + ' of ' + data.max_pages + '...'); if(!data.done) { processBatch(data.paged + 1); } else { $status.text(yadl_vars.scan_complete); $btn.prop('disabled', false); setTimeout(function(){ $progress.slideUp(); loadFiles(); }, 2000); } } else { $status.text('Error occurred.'); $btn.prop('disabled', false); }
                });
            }
            processBatch(1);
        });
    });
})(jQuery);