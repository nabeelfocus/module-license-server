define([
    'Magento_Ui/js/grid/columns/column',
    'jquery',
    'Magento_Ui/js/modal/modal'
], function (Column, $, modal) {
    'use strict';

    return Column.extend({
        defaults: {
            bodyTmpl: 'Focus_LicenseServer/grid/columns/allowed-modules'
        },

        /**
         * @param {Object} row
         * @returns {Boolean}
         */
        hasModules: function (row) {
            return (row['module_name_count'] || 0) > 0;
        },

        /**
         * @param {Object} row
         * @returns {String} e.g. "12 modules"
         */
        getCountLabel: function (row) {
            var n = row['module_name_count'] || 0;

            return n + (n === 1 ? ' module' : ' modules');
        },

        /**
         * @param {Object} row
         * @returns {String}
         */
        getPreview: function (row) {
            return row['module_name_preview'] || '';
        },

        /**
         * @param {Object} row
         * @returns {String} e.g. "+39 more" (empty when nothing is hidden)
         */
        getMoreLabel: function (row) {
            var more = row['module_name_more'] || 0;

            return more > 0 ? '+' + more + ' more' : '';
        },

        /**
         * Full, readable list in a modal — same UX as the K-System payload popup.
         *
         * @param {Object} row
         */
        showModules: function (row) {
            var modules = row['module_name_list'] || [],
                licenseId = row['license_id'] || '',
                $wrap;

            $('#focus-allowed-modules-modal').remove();

            $wrap = $('<div id="focus-allowed-modules-modal">');

            $('<p>').css({ margin: '0 0 12px', color: '#666', fontSize: '13px' })
                .text(modules.length + ' module(s) covered by this license')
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

            if (!modules.length) {
                $list.text('No modules assigned to this license.');
            } else {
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
            }

            $list.appendTo($wrap);
            $('body').append($wrap);

            modal({
                title: 'Allowed Modules — License #' + licenseId,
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
        }
    });
});
