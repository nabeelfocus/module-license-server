define([
    'jquery',
    'Magento_Ui/js/modal/modal'
], function ($, modal) {
    'use strict';

    /**
     * License edit page — "License Status" panel.
     *
     * Only job here: open the per-row "N module(s)" button in the Recent
     * Validation Activity table as a modal. That table is a plain PHP loop,
     * not a Ui Component grid, so it cannot reuse the grid column's JS
     * component directly — this is the same list-in-a-modal treatment, sized
     * for a handful of rows instead of a paginated grid.
     */
    return function (config, element) {
        var $root = $(element);

        $root.on('click', '[data-role="focus-view-log-modules"]', function () {
            var $btn = $(this),
                modules = ($btn.data('modules') || '').toString().split(',').filter(Boolean),
                title = $btn.data('title') || $.mage.__('Allowed Modules'),
                $wrap;

            $('#focus-log-modules-modal').remove();

            $wrap = $('<div id="focus-log-modules-modal">');

            $('<p>').css({ margin: '0 0 12px', color: '#666', fontSize: '13px' })
                .text(modules.length + ' module(s)')
                .appendTo($wrap);

            var $list = $('<div>').css({
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fill, minmax(260px, 1fr))',
                gap: '6px 16px',
                maxHeight: '460px',
                overflowY: 'auto',
                background: '#f5f5f5',
                padding: '14px',
                borderRadius: '4px'
            });

            $.each(modules, function (i, name) {
                $('<div>').css({
                    fontFamily: 'monospace',
                    fontSize: '12px',
                    color: '#303030',
                    padding: '3px 0',
                    borderBottom: '1px solid #eceae8',
                    wordBreak: 'break-all'
                }).text(name).appendTo($list);
            });

            $list.appendTo($wrap);
            $('body').append($wrap);

            modal({
                title: title,
                type: 'popup',
                responsive: true,
                innerScroll: true,
                buttons: [{
                    text: $.mage.__('Close'),
                    class: 'action-primary',
                    click: function () { this.closeModal(); }
                }]
            }, $wrap);

            $wrap.trigger('openModal');
        });
    };
});
