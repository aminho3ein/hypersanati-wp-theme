jQuery(function ($) {
    const list = $('#hsb-legal-sections');
    const form = $('#hsb-legal-admin-form');

    if (!list.length || !form.length) return;

    let counter = Date.now();

    function renumber() {
        list.children('.hsb-legal-admin-row').each(function (i) {
            $(this).find('.hsb-section-number').text(
                (i + 1).toLocaleString('fa-IR')
            );
        });
    }

    function closeEditor(row) {
        const area = row.find('.hsb-section-body');
        const id = area.attr('id');

        if (area.data('visual-active')) {
            if (window.tinymce && tinymce.get(id)) {
                tinymce.get(id).save();
            }

            wp.editor.remove(id);
            area.removeData('visual-active');

            row.find('.hsb-visual').show();
        }
    }

    function closeAllEditors() {
        list.children('.hsb-legal-admin-row').each(function () {
            closeEditor($(this));
        });
    }

    list.sortable({
        handle: '.hsb-drag',
        items: '> .hsb-legal-admin-row',
        start: closeAllEditors,
        update: renumber,
        stop: function () {
            openAllEditors();
        }
    });

    $('#hsb-legal-add').on('click', function () {
        const template = $('#hsb-legal-row-template').html();
        const row = $(template.replace(/__INDEX__/g, String(counter++)));

        list.append(row);
        openEditor(row);
        renumber();
        row.find('.hsb-section-title').focus();
    });

    list.on('click', '.hsb-remove', function () {
        const row = $(this).closest('.hsb-legal-admin-row');

        if (window.confirm('این بخش حذف شود؟')) {
            closeEditor(row);
            row.remove();
            renumber();
        }
    });

    list.on('click', '.hsb-toggle', function () {
        $(this).closest('.hsb-legal-admin-row')
            .find('.hsb-section-content').toggle();
    });

    list.on('click', '.hsb-up, .hsb-down', function () {
        const row = $(this).closest('.hsb-legal-admin-row');

        closeAllEditors();

        if ($(this).hasClass('hsb-up')) {
            row.insertBefore(row.prev('.hsb-legal-admin-row'));
        } else {
            row.insertAfter(row.next('.hsb-legal-admin-row'));
        }

        renumber();
        openAllEditors();
    });

    function openEditor(row) {
        const area = row.find('.hsb-section-body');
        const id = area.attr('id');

        if (area.data('visual-active')) return;

        if (!window.wp || !wp.editor || !window.tinymce) {
            return;
        }

        wp.editor.initialize(id, {
            tinymce: {
                wpautop: true,
                directionality: 'rtl',
                height: 220,
                toolbar1: 'formatselect,bold,italic,bullist,numlist,link,unlink,undo,redo',
                setup: function(editor) {
                    editor.on('init', function() {
                        editor.getBody().setAttribute('dir', 'rtl');
                    });
                }
            },
            quicktags: true,
            mediaButtons: false
        });

        area.data('visual-active', true);

        row.find('.hsb-visual').hide();

        if (window.switchEditors) {
            switchEditors.go(id, 'tmce');
        }
    }

    function openAllEditors() {
        list.children('.hsb-legal-admin-row').each(function () {
            openEditor($(this));
        });
    }

    list.on('click', '.hsb-visual', function () {
        openEditor($(this).closest('.hsb-legal-admin-row'));
    });

    form.on('submit', function (event) {
        if (window.tinymce) {
            tinymce.triggerSave();
        }

        const sections = [];
        let valid = true;

        list.children('.hsb-legal-admin-row').each(function () {
            const row = $(this);
            const title = row.find('.hsb-section-title').val().trim();

            if (!title) {
                valid = false;
                row.find('.hsb-section-title').focus();
                return false;
            }

            sections.push({
                title: title,
                heading: row.find('.hsb-original-heading').val(),
                body: row.find('.hsb-section-body').val()
            });
        });

        if (!valid) {
            event.preventDefault();
            window.alert('عنوان تمام بخش‌ها را وارد کنید.');
            return;
        }

        $('#hsb-legal-payload').val(JSON.stringify({
            intro: $('#hsb_legal_intro').val(),
            sections: sections
        }));
    });

    renumber();
    openAllEditors();

    $(window).on('load', function () {
        openAllEditors();

        if (window.switchEditors && window.tinymce) {
            switchEditors.go('hsb_legal_intro', 'tmce');
        }
    });
});
