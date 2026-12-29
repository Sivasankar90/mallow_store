(function (window, $) {
    'use strict';

    const App = window.StoreApp;
    let state = { page: 1, search: '', low_stock: '', sort: 'name', direction: 'asc' };

    function loadProducts() {
        $('#products-tbody').html('<tr><td colspan="6" class="empty-state">Loading products…</td></tr>');

        $.getJSON('/api/products', {
            page: state.page,
            search: state.search,
            low_stock: state.low_stock ? 1 : '',
            sort: state.sort,
            direction: state.direction,
            per_page: 12
        }).done(function (res) {
            const items = res.data || [];
            if (!items.length) {
                $('#products-tbody').html('<tr><td colspan="6" class="empty-state">No products found.</td></tr>');
                $('#products-pagination').empty();
                return;
            }

            const html = items.map(function (p) {
                const stockBadge = p.stock_quantity <= 0
                    ? `<span class="badge badge-danger">Out (0)</span>`
                    : (p.is_low_stock
                        ? `<span class="badge badge-warn">Low (${p.stock_quantity})</span>`
                        : `<span class="badge badge-ok">${p.stock_quantity}</span>`);
                return `
                    <tr>
                        <td><strong>${App.escapeHtml(p.name)}</strong></td>
                        <td><code>${App.escapeHtml(p.code)}</code></td>
                        <td class="text-right tabular">${App.formatMoney(p.price)}</td>
                        <td class="text-right tabular">${p.tax_percentage}%</td>
                        <td class="text-center">${stockBadge}</td>
                        <td class="text-right" style="white-space:nowrap;">
                            <button type="button" class="btn btn-outline btn-sm stock-btn" data-id="${p.id}" data-name="${App.escapeHtml(p.name)}" data-stock="${p.stock_quantity}">± Stock</button>
                            <button type="button" class="btn btn-outline btn-sm edit-btn" data-product='${App.escapeHtml(JSON.stringify(p))}'>Edit</button>
                            <button type="button" class="btn btn-danger-outline btn-sm delete-btn" data-id="${p.id}" data-name="${App.escapeHtml(p.name)}">Delete</button>
                        </td>
                    </tr>
                `;
            }).join('');

            $('#products-tbody').html(html);
            App.renderPagination($('#products-pagination'), res.meta, function (page) {
                state.page = page;
                loadProducts();
            });
        }).fail(function (xhr) {
            $('#products-tbody').html(`<tr><td colspan="6" class="empty-state text-muted">${App.escapeHtml(App.extractErrorMessages(xhr)[0])}</td></tr>`);
        });
    }

    function openProductModal(product) {
        $('#product-modal-errors').addClass('d-none').empty();
        if (product) {
            $('#product-modal-title').text('Edit Product');
            $('#product-id').val(product.id);
            $('#product-name').val(product.name);
            $('#product-code').val(product.code);
            $('#product-price').val(product.price);
            $('#product-tax').val(product.tax_percentage);
            $('#product-stock').val(product.stock_quantity);
        } else {
            $('#product-modal-title').text('Add Product');
            $('#product-form')[0].reset();
            $('#product-id').val('');
        }
        App.openModal('#product-modal');
    }

    $(function () {
        loadProducts();

        $('#product-search').on('input', App.debounce(function () {
            state.search = $(this).val().trim();
            state.page = 1;
            loadProducts();
        }, 300));

        $('#filter-low-stock').on('change', function () {
            state.low_stock = $(this).is(':checked');
            state.page = 1;
            loadProducts();
        });

        $('#sort-products').on('change', function () {
            const parts = $(this).val().split(':');
            state.sort = parts[0];
            state.direction = parts[1] || 'asc';
            state.page = 1;
            loadProducts();
        });

        $('#add-product-btn').on('click', () => openProductModal(null));

        $('#products-tbody').on('click', '.edit-btn', function () {
            const product = JSON.parse($(this).attr('data-product'));
            openProductModal(product);
        });

        $('#products-tbody').on('click', '.stock-btn', function () {
            $('#stock-modal-errors').addClass('d-none').empty();
            $('#stock-product-id').val($(this).data('id'));
            $('#stock-product-name').text($(this).data('name'));
            $('#stock-current').text($(this).data('stock'));
            $('#stock-adjustment').val(10);
            App.openModal('#stock-modal');
        });

        $('#products-tbody').on('click', '.delete-btn', function () {
            const id = $(this).data('id');
            const name = $(this).data('name');
            if (!window.confirm(`Delete "${name}"?`)) return;

            $.ajax({ url: `/api/products/${id}`, method: 'DELETE' })
                .done(function (res) {
                    App.toast(res.message || 'Product deleted.', 'success');
                    loadProducts();
                })
                .fail(function (xhr) {
                    App.toast(App.extractErrorMessages(xhr)[0], 'error');
                });
        });

        $('#product-form').on('submit', function (e) {
            e.preventDefault();
            const id = $('#product-id').val();
            const data = {
                name: $('#product-name').val().trim(),
                code: $('#product-code').val().trim(),
                price: Number($('#product-price').val()),
                tax_percentage: Number($('#product-tax').val()),
                stock_quantity: parseInt($('#product-stock').val(), 10)
            };

            $.ajax({
                url: id ? `/api/products/${id}` : '/api/products',
                method: id ? 'PUT' : 'POST',
                contentType: 'application/json',
                data: JSON.stringify(data)
            }).done(function (res) {
                App.closeModal('#product-modal');
                App.toast(res.message || 'Saved.', 'success');
                loadProducts();
            }).fail(function (xhr) {
                const errs = App.extractErrorMessages(xhr);
                $('#product-modal-errors').removeClass('d-none').html('<ul>' + errs.map(m => `<li>${App.escapeHtml(m)}</li>`).join('') + '</ul>');
            });
        });

        $('#stock-form').on('submit', function (e) {
            e.preventDefault();
            const id = $('#stock-product-id').val();
            const adjustment = parseInt($('#stock-adjustment').val(), 10);

            $.ajax({
                url: `/api/products/${id}/stock`,
                method: 'PATCH',
                contentType: 'application/json',
                data: JSON.stringify({ adjustment })
            }).done(function (res) {
                App.closeModal('#stock-modal');
                App.toast(res.message || 'Stock updated.', 'success');
                loadProducts();
            }).fail(function (xhr) {
                const errs = App.extractErrorMessages(xhr);
                $('#stock-modal-errors').removeClass('d-none').html('<ul>' + errs.map(m => `<li>${App.escapeHtml(m)}</li>`).join('') + '</ul>');
            });
        });
    });
})(window, jQuery);
