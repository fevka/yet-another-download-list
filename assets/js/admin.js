jQuery(document).ready(function($){
    
    // --- 1. GÖRÜNÜM TERCİHİ ---
    var savedView = localStorage.getItem('yadl_view_pref') || 'grid';
    var currentPage = 1;
    var currentCat = 0; 

    applyView(savedView);

    // --- SAYFA KONTROLÜ ---
    if($('#yadl-file-container').length > 0) {
        fetchFiles();
    }
    if($('#yadl-category-container').length > 0) {
        fetchCategories();
    }

    $('.yadl-view-btn').on('click', function() {
        if($(this).attr('disabled')) return;
        var viewType = $(this).data('view');
        applyView(viewType);
        localStorage.setItem('yadl_view_pref', viewType);
    });

    function applyView(viewType) {
        $('.yadl-view-btn').removeClass('active');
        $('.yadl-view-btn[data-view="'+viewType+'"]').addClass('active');
        $('#yadl-file-container, #yadl-category-container')
            .removeClass('yadl-view-grid yadl-view-list')
            .addClass('yadl-view-' + viewType);
    }

    // --- DOSYA YÖNETİMİ ---
    $('#yadl-filter-parent').on('change', function() {
        var parentId = $(this).val();
        currentCat = parentId; 
        currentPage = 1;
        fetchFiles();
        if(parentId > 0) {
            $.post(ajaxurl, { action: 'yadl_get_subcats', security: yadl_vars.nonce, parent_id: parentId }, function(response) {
                if(response.success && response.data.has_terms) {
                    $('#yadl-filter-sub').html(response.data.html).show().css('display', 'inline-block');
                } else { $('#yadl-filter-sub').hide().val(0); }
            });
        } else { $('#yadl-filter-sub').hide().val(0); }
    });

    $('#yadl-filter-sub').on('change', function() {
        var subId = $(this).val();
        var parentId = $('#yadl-filter-parent').val();
        currentCat = (subId > 0) ? subId : parentId;
        currentPage = 1;
        fetchFiles();
    });

    var searchTimer;
    $('#yadl-manager-search').on('keyup', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function(){ currentPage = 1; fetchFiles(); }, 500);
    });

    $(document).on('click', '.yadl-page-btn', function() {
        if($(this).attr('disabled')) return;
        currentPage = $(this).data('page');
        fetchFiles();
    });

    function fetchFiles() {
        var search = $('#yadl-manager-search').val();
        $('#yadl-file-container').html('<div class="yadl-loading"><span class="spinner is-active"></span> ' + (yadl_vars.loading || 'Loading...') + '</div>');
        $.post(ajaxurl, { action: 'yadl_fetch_files', security: yadl_vars.nonce, paged: currentPage, search: search, category: currentCat }, function(response) {
            if(response.success) {
                $('#yadl-file-container').html(response.data.html);
                renderPagination(response.data.current_page, response.data.max_pages);
                updateBulkUI();
            } else { $('#yadl-file-container').html('<div class="yadl-no-results">Error loading files.</div>'); }
        });
    }

    function renderPagination(current, max) {
        var html = '';
        if(max > 1) {
            for(var i=1; i<=max; i++) {
                var active = (i == current) ? 'active' : '';
                var disabled = (i == current) ? 'disabled' : '';
                html += '<button type="button" class="yadl-page-btn '+active+'" data-page="'+i+'" '+disabled+'>'+i+'</button>';
            }
        }
        $('#yadl-pagination').html(html);
    }

    $(document).on('click', '.yadl-item', function(e) {
        if($(this).hasClass('yadl-category-item')) return; 
        if($(e.target).closest('button').length === 0) {
            $(this).toggleClass('selected');
            updateBulkUI();
        }
    });

    function updateBulkUI() {
        var count = $('.yadl-item.selected').length;
        if(count > 0) {
            $('.yadl-bulk-actions').show();
            $('.count-selected').text(count + ' selected');
        } else { $('.yadl-bulk-actions').hide(); }
    }

    $('#yadl-bulk-delete').click(function() {
        if(!confirm(yadl_vars.confirm_delete)) return;
        var ids = [];
        $('.yadl-item.selected').each(function() { ids.push($(this).data('id')); });
        $.post(ajaxurl, { action: 'yadl_delete_files', security: yadl_vars.nonce, ids: ids }, function(res) {
            if(res.success) { fetchFiles(); $('.yadl-bulk-actions').hide(); }
        });
    });

    // TEKİL DOSYA SİLME
    $(document).on('click', '.delete-file', function(e) {
        e.stopPropagation();
        if(!confirm(yadl_vars.confirm_delete)) return;
        var id = $(this).data('id');
        $.post(ajaxurl, { 
            action: 'yadl_delete_files', 
            security: yadl_vars.nonce, 
            ids: [id] 
        }, function(res) {
            if(res.success) { fetchFiles(); $('.yadl-bulk-actions').hide(); }
        });
    });

    // --- MODAL KAPATMA ---
    $(document).on('click', '[data-target]', function() {
        var target = $(this).data('target');
        if($(this).hasClass('yadl-modal-close') || $(this).text() === 'Cancel') {
            $('#' + target).hide();
        } 
    });
    
    // FILE MODALS
    $('#yadl-open-add-modal').click(function(){ $('#yadl-add-form')[0].reset(); $('#yadl-add-modal').css('display', 'flex'); });
    
    $('#yadl-save-new').click(function() {
        var btn = $(this);
        var originalText = btn.text();
        btn.text(yadl_vars.publishing).prop('disabled', true);
        var data = { action: 'yadl_add_file', security: yadl_vars.nonce, title: $('#new_file_title').val(), url: $('#new_file_url').val(), cat: $('#new_file_cat').val(), lang: $('#new_file_lang').val() };
        $.post(ajaxurl, data, function(res) {
            btn.text(originalText).prop('disabled', false);
            if(res.success) { $('#yadl-add-modal').hide(); $('#yadl-add-form')[0].reset(); fetchFiles(); } 
            else { alert(res.data || 'Error'); }
        });
    });

    $(document).on('click', '.edit-file', function(e) {
        e.stopPropagation();
        var item = $(this).closest('.yadl-item');
        $('#qe_post_id').val(item.data('id'));
        $('#qe_title').val(item.data('title'));
        $('#qe_url').val(item.data('url'));
        $('#qe_lang').val(item.data('lang'));
        $('#qe_category').val(item.data('cat'));
        $('#yadl-edit-modal').css('display', 'flex');
    });

    $('#yadl-save-edit').click(function() {
        var btn = $(this);
        btn.text(yadl_vars.saving).prop('disabled', true);
        $.post(ajaxurl, { action: 'yadl_quick_save', security: yadl_vars.nonce, id: $('#qe_post_id').val(), title: $('#qe_title').val(), url: $('#qe_url').val(), lang: $('#qe_lang').val(), cat: $('#qe_category').val() }, function(res) {
            btn.text(yadl_vars.save_btn).prop('disabled', false);
            if(res.success) { $('#yadl-edit-modal').hide(); fetchFiles(); }
        });
    });

    // --- KATEGORİ YÖNETİMİ ---
    
    function reloadCategoryDropdowns() {
        $.post(ajaxurl, { action: 'yadl_reload_cat_dropdowns', security: yadl_vars.nonce }, function(res) {
            if(res.success) {
                $('#new_cat_parent, #edit_cat_parent').html(res.data.html);
                var filterHtml = '<option value="0">'+ (yadl_vars.all_cats || 'All Categories') +'</option>' + res.data.html;
                $('#yadl-filter-cat-manager').html(filterHtml);
            }
        });
    }

    $('#yadl-filter-cat-manager').on('change', function() {
        fetchCategories();
    });

    var catSearchTimer;
    $('#yadl-cat-search').on('keyup', function() {
        clearTimeout(catSearchTimer);
        catSearchTimer = setTimeout(function(){ fetchCategories(); }, 500);
    });

    function fetchCategories() {
        var search = $('#yadl-cat-search').val();
        var filterId = $('#yadl-filter-cat-manager').val() || 0; 

        $('#yadl-category-container').html('<div class="yadl-loading"><span class="spinner is-active"></span> ' + (yadl_vars.loading || 'Loading...') + '</div>');
        $.post(ajaxurl, { 
            action: 'yadl_fetch_categories', 
            security: yadl_vars.nonce, 
            search: search,
            filter_id: filterId 
        }, function(response) {
            if(response.success) {
                $('#yadl-category-container').html(response.data.html);
            } else { $('#yadl-category-container').html('<div class="yadl-no-results">Error.</div>'); }
        });
    }

    $('#yadl-open-add-cat-modal').click(function(){ 
        $('#yadl-add-cat-form')[0].reset();
        $('#yadl-add-cat-modal').css('display', 'flex'); 
    });

    $('#yadl-save-new-cat').click(function() {
        var btn = $(this);
        btn.text(yadl_vars.saving).prop('disabled', true);
        $.post(ajaxurl, {
            action: 'yadl_add_category',
            security: yadl_vars.nonce,
            name: $('#new_cat_name').val(),
            desc: $('#new_cat_desc').val(),
            parent: $('#new_cat_parent').val()
        }, function(res) {
            btn.text('Add New').prop('disabled', false);
            if(res.success) { 
                $('#yadl-add-cat-modal').hide(); 
                fetchCategories(); 
                reloadCategoryDropdowns(); 
            } else { alert(res.data); }
        });
    });

    $(document).on('click', '.delete-cat', function(e) {
        e.stopPropagation();
        if(!confirm('Are you sure you want to delete this category?')) return;
        var id = $(this).closest('.yadl-item').data('id');
        $.post(ajaxurl, { action: 'yadl_delete_category', security: yadl_vars.nonce, id: id }, function(res) {
            if(res.success) { 
                fetchCategories(); 
                reloadCategoryDropdowns(); 
            } else { alert(res.data); }
        });
    });

    $(document).on('click', '.edit-cat', function(e) {
        e.stopPropagation();
        var item = $(this).closest('.yadl-item');
        var catId = item.data('id');
        $('#edit_cat_id').val(catId);
        $('#edit_cat_name').val(item.data('name'));
        $('#edit_cat_desc').val(item.data('desc'));
        $('#edit_cat_parent').val(item.data('parent'));
        
        // Kendi kendini ebeveyn seçmeyi engelle
        $('#edit_cat_parent option').prop('disabled', false);
        $('#edit_cat_parent option[value="'+catId+'"]').prop('disabled', true);

        $('#yadl-edit-cat-modal').css('display', 'flex');
    });

    $('#yadl-save-edit-cat').click(function() {
        var btn = $(this);
        btn.text(yadl_vars.saving).prop('disabled', true);
        $.post(ajaxurl, {
            action: 'yadl_update_category',
            security: yadl_vars.nonce,
            id: $('#edit_cat_id').val(),
            name: $('#edit_cat_name').val(),
            desc: $('#edit_cat_desc').val(),
            parent: $('#edit_cat_parent').val()
        }, function(res) {
            btn.text('Update Category').prop('disabled', false);
            if(res.success) { 
                $('#yadl-edit-cat-modal').hide(); 
                fetchCategories(); 
                reloadCategoryDropdowns(); 
            } else { alert(res.data); }
        });
    });

    // --- KOPYALAMA İŞLEMİ ---
    $(document).on('click', '.copy-shortcode', function(e) {
        e.stopPropagation();
        var sc = $(this).data('sc');
        var $temp = $("<input>");
        $("body").append($temp);
        $temp.val(sc).select();
        document.execCommand("copy");
        $temp.remove();
        
        var $btn = $(this);
        var $msg = $('<span class="yadl-copy-msg">'+(yadl_vars.copied || 'Copied!')+'</span>');
        $btn.find('.yadl-copy-msg').remove();
        $btn.append($msg);
        setTimeout(function(){ $msg.fadeOut(function(){ $(this).remove(); }); }, 1000);
    });

    $('.yadl-nav-tabs a').click(function(e) {
        e.preventDefault();
        $('.yadl-nav-tabs a').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        $('.yadl-tab-content').removeClass('active');
        $('#' + $(this).data('tab')).addClass('active');
    });

    var $themeSelect = $('#yadl_theme_selector');
    function updateThemeSettings() {
        var selected = $themeSelect.val(); 
        $('.yadl-dynamic-field').closest('tr').hide();
        var groupClass = '';
        if(selected === 'modern-card') groupClass = '.modern-group';
        else if(selected === 'minimal-list') groupClass = '.minimal-group';
        else if(selected === 'table-style') groupClass = '.table-group';
        if(groupClass) $(groupClass).closest('tr').show();
    }
    if($themeSelect.length) {
        $themeSelect.on('change', updateThemeSettings);
        updateThemeSettings(); 
        setTimeout(updateThemeSettings, 100); 
    }
});