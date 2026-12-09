(function ($) {
    'use strict';

    Object.assign($.fn.bootstrapTable.defaults, {
        reorderableColumns: false,
        dragaccept: null,
        onReorderColumn: function () {}
    });
    $.fn.bootstrapTable.events['reorder-column.bs.table'] = 'onReorderColumn';
    $.fn.bootstrapTable.methods.push('orderColumns');

    $.BootstrapTable = class extends $.BootstrapTable {
        applyColumnOrder(order) {
            if (!order || typeof order !== 'object' || Array.isArray(order)) {
                return;
            }

            const columnsByField = new Map(this.columns.map(column => [String(column.field), column]));
            const orderedColumns = [];
            Object.entries(order)
                .filter(([, position]) => Number.isInteger(position) && position >= 0)
                .sort((left, right) => left[1] - right[1])
                .forEach(([field]) => {
                    if (columnsByField.has(field)) {
                        orderedColumns.push(columnsByField.get(field));
                        columnsByField.delete(field);
                    }
                });
            orderedColumns.push(...columnsByField.values());

            // Header, body, footer and formatters must all use the same column definitions.
            this.columns = orderedColumns;
            this.options.columns = [orderedColumns];
            this.fieldsColumnsIndex = [];
            orderedColumns.forEach((column, index) => {
                column.fieldIndex = index;
                this.fieldsColumnsIndex[column.field] = index;
            });
        }

        initHeader(...args) {
            if (this.options.reorderableColumns && this.options.cookie) {
                let order = null;
                try {
                    order = JSON.parse($.fn.bootstrapTable.utils.getCookie(this, 'bs.table.reorderColumns'));
                    if (order !== null && (typeof order !== 'object' || Array.isArray(order))) {
                        this.deleteCookie('reorderColumns');
                        order = null;
                    }
                } catch (error) {
                    this.deleteCookie('reorderColumns');
                }
                this.applyColumnOrder(order);
            }
            super.initHeader(...args);
            this.makeColumnsReorderable();
        }

        makeColumnsReorderable() {
            if (!this.options.reorderableColumns || this.options.cardView) {
                return;
            }
            if (this.$el.data('akottr-dragtable')) {
                this.$el.dragtable('destroy');
            }
            this.$el.dragtable({
                maxMovingRows: 1,
                dragaccept: this.options.dragaccept,
                clickDelay: 200,
                dragHandle: '.th-inner',
                // Restore through the column model, never by moving header DOM alone.
                restoreState: null,
                beforeStop: () => {
                    const visibleFields = this.$header.find('th[data-field]').map(function () {
                        return this.dataset.field;
                    }).get();
                    const visibleSet = new Set(visibleFields);
                    let visibleIndex = 0;
                    const fields = this.columns.map(column => visibleSet.has(String(column.field))
                        ? visibleFields[visibleIndex++] : String(column.field));
                    this.orderColumns(Object.fromEntries(fields.map((field, index) => [field, index])));
                }
            });
        }

        orderColumns(order) {
            this.applyColumnOrder(order);
            this.columnsSortOrder = Object.fromEntries(this.columns.map((column, index) => [column.field, index]));
            if (this.options.cookie) {
                this.persistReorderColumnsState(this);
            }
            this.initHeader();
            this.initToolbar();
            this.initBody();
            this.resetView();
            this.trigger('reorder-column', this.columns.map(column => column.field));
        }
    };
})(jQuery);
