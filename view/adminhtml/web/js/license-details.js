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
                missing = ($btn.data('missing') || '').toString().split(',').filter(Boolean),
                title = $btn.data('title') || $.mage.__('Allowed Modules'),
                $wrap;

            $('#focus-log-modules-modal').remove();

            $wrap = $('<div id="focus-log-modules-modal">');

            $('<p>').css({ margin: '0 0 12px', color: '#666', fontSize: '13px' })
                .text(modules.length + ' module(s)')
                .appendTo($wrap);

            if (missing.length) {
                $('<p>').css({ margin: '0 0 12px', color: '#8a5200', fontSize: '12px' })
                    .text(missing.length + ' licensed but not reported as installed by this store — shown below with a "not installed" tag.')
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
                    }).text('not installed').appendTo($row);
                }

                $row.appendTo($list);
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

        /**
         * Collapse/expand for the License Status / Registered Domains /
         * Recent Validation Activity sections. Each title declares which
         * panel it controls via a sibling [data-role="focus-section-collapsible"]
         * element, so no per-section wiring is needed here.
         *
         * State persists per section (keyed by its data-section attribute) in
         * localStorage and is re-applied on load, matching the same pattern
         * used on the customer-facing dashboard.
         */
        var STORAGE_PREFIX = 'focus_license_section_collapsed_';

        function setExpanded($toggle, $panel, expanded) {
            $panel.attr('hidden', expanded ? null : 'hidden');
            $toggle.attr('aria-expanded', expanded ? 'true' : 'false');
        }

        $root.find('[data-section]').each(function () {
            var $title = $(this),
                sectionId = $title.data('section'),
                $toggle = $title.find('[data-role="focus-section-toggle"]').first(),
                $panel = $title.next('[data-role="focus-section-collapsible"]'),
                collapsed;

            if (!$toggle.length || !$panel.length) {
                return;
            }

            try {
                collapsed = window.localStorage.getItem(STORAGE_PREFIX + sectionId) === '1';
            } catch (e) {
                collapsed = false;
            }
            setExpanded($toggle, $panel, !collapsed);
        });

        $root.on('click', '[data-role="focus-section-toggle"]', function () {
            var $toggle = $(this),
                $title = $toggle.closest('[data-section]'),
                $panel = $title.next('[data-role="focus-section-collapsible"]'),
                sectionId = $title.data('section'),
                nowExpanded = $toggle.attr('aria-expanded') !== 'true';

            setExpanded($toggle, $panel, nowExpanded);

            try {
                window.localStorage.setItem(STORAGE_PREFIX + sectionId, nowExpanded ? '0' : '1');
            } catch (e) {
                // Private-browsing storage denial is not worth surfacing here.
            }
        });
    };
});
