define([
    'Magento_Ui/js/grid/columns/column',
    'jquery',
    'Magento_Ui/js/modal/modal'
], function (Column, $, modal) {
    'use strict';

    /**
     * Renders any module-list column as a count badge + preview + "View All"
     * modal. Column-name agnostic: the field keys it reads (`{index}_count`,
     * `{index}_preview`, `{index}_more`, `{index}_list`) are derived from the
     * column's own `index` (its `name="..."` in the listing XML), matching
     * exactly what Ui\Component\Listing\Column\AllowedModules::prepareDataSource()
     * computes server-side from that same column name. This lets one column
     * class and one JS component serve every module-list column across every
     * grid — the License grid's "module_name" and the Validation Log grid's
     * "allowed_modules" / "requested_modules" alike — with no per-column code.
     */
    return Column.extend({
        defaults: {
            bodyTmpl: 'Focus_LicenseServer/grid/columns/allowed-modules'
        },

        /**
         * @param {Object} row
         * @returns {Boolean}
         */
        hasModules: function (row) {
            return (row[this.index + '_count'] || 0) > 0;
        },

        /**
         * @param {Object} row
         * @returns {String} e.g. "12 modules"
         */
        getCountLabel: function (row) {
            var n = row[this.index + '_count'] || 0;

            return n + (n === 1 ? ' module' : ' modules');
        },

        /**
         * @param {Object} row
         * @returns {String}
         */
        getPreview: function (row) {
            return row[this.index + '_preview'] || '';
        },

        /**
         * @param {Object} row
         * @returns {String} e.g. "+39 more" (empty when nothing is hidden)
         */
        getMoreLabel: function (row) {
            var more = row[this.index + '_more'] || 0;

            return more > 0 ? '+' + more + ' more' : '';
        },

        /**
         * Full, readable list in a modal.
         *
         * @param {Object} row
         */
        showModules: function (row) {
            var modules = row[this.index + '_list'] || [],
                missing = row[this.index + '_missing'] || [],
                label = this.label ? $.mage.__(this.label) : $.mage.__('Modules'),
                context = row['license_id'] || row['log_id'] || '',
                $wrap;

            $('#focus-allowed-modules-modal').remove();

            $wrap = $('<div id="focus-allowed-modules-modal">');

            $('<p>').css({ margin: '0 0 12px', color: '#666', fontSize: '13px' })
                .text(modules.length + ' module(s)')
                .appendTo($wrap);

            if (missing.length) {
                $('<p>').css({ margin: '0 0 12px', color: '#8a5200', fontSize: '12px' })
                    .text($.mage.__('%1 licensed but not reported as installed by this store — shown below with a "not installed" tag.').replace('%1', missing.length))
                    .appendTo($wrap);
            }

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
                $list.text('No modules in this list.');
            } else {
                $.each(modules, function (i, name) {
                    var isMissing = $.inArray(name, missing) !== -1,
                        $row = $('<div>').css({
                            fontFamily: 'monospace',
                            fontSize: '12px',
                            color: '#303030',
                            padding: '3px 0',
                            borderBottom: '1px solid #eceae8',
                            wordBreak: 'break-all'
                        }).text(name);

                    if (isMissing) {
                        $('<span>').css({
                            display: 'inline-block',
                            marginLeft: '6px',
                            padding: '1px 6px',
                            borderRadius: '8px',
                            fontSize: '10px',
                            fontWeight: 'bold',
                            background: '#fdf0d5',
                            color: '#8a5200'
                        }).text($.mage.__('not installed')).appendTo($row);
                    }

                    $row.appendTo($list);
                });
            }

            $list.appendTo($wrap);
            $('body').append($wrap);

            modal({
                title: label + (context !== '' ? ' — #' + context : ''),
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
