(function (window, $) {
    'use strict';

    const App = window.StoreApp;
    let state = { page: 1, search: '' };

    function loadCustomers() {
        $('#customers-tbody').html('<tr><td colspan="5" class="empty-state">Loading customers…</td></tr>');

        $.getJSON('/api/customers', {
            page: state.page,
            search: state.search,
            per_page: 12
        }).done(function (res) {
            const items = res.data || [];
            if (!items.length) {
                $('#customers-tbody').html('<tr><td colspan="5" class="empty-state">No customers found.</td></tr>');
                $('#customers-pagination').empty();
                return;
            }

            const html = items.map(function (c) {
                return `
                    <tr>
                        <td><strong>${App.escapeHtml(c.name)}</strong></td>
                        <td>${App.escapeHtml(c.email)}</td>
                        <td class="text-center"><span class="badge badge-info">${c.orders_count || 0}</span></td>
                        <td class="text-right tabular">${App.formatMoney(c.total_spent || 0)}</td>
                        <td class="text-right" style="white-space:nowrap;">
                            <button type="button" class="btn btn-outline btn-sm history-btn" data-email="${App.escapeHtml(c.email)}">Orders</button>
                            <button type="button" class="btn btn-outline btn-sm edit-btn" data-customer='${App.escapeHtml(JSON.stringify(c))}'>Edit</button>
                            <button type="button" class="btn btn-danger-outline btn-sm delete-btn" data-id="${c.id}" data-name="${App.escapeHtml(c.name)}">Delete</button>
                        </td>
                    </tr>
                `;
            }).join('');

            $('#customers-tbody').html(html);
            App.renderPagination($('#customers-pagination'), res.meta, function (page) {
                state.page = page;
                loadCustomers();
            });
        }).fail(function (xhr) {
            $('#customers-tbody').html(`<tr><td colspan="5" class="empty-state">${App.escapeHtml(App.extractErrorMessages(xhr)[0])}</td></tr>`);
        });
    }

    function openCustomerModal(customer) {
        $('#customer-modal-errors').addClass('d-none').empty();
        if (customer) {
            $('#customer-modal-title').text('Edit Customer');
            $('#customer-id').val(customer.id);
            $('#cust-name').val(customer.name);
            $('#cust-email').val(customer.email);
        } else {
            $('#customer-modal-title').text('Add Customer');
            $('#customer-form')[0].reset();
            $('#customer-id').val('');
        }
        App.openModal('#customer-modal');
    }

    function openHistory(email, page) {
        $('#history-modal-email').text(email);
        $('#history-modal-body').html('<div class="empty-state">Loading order history…</div>');
        App.openModal('#history-modal');

        $.getJSON('/api/customers/orders', { email, page: page || 1, per_page: 10 })
            .done(function (res) {
                const orders = res.data?.orders || [];
                if (!orders.length) {
                    $('#history-modal-body').html('<div class="empty-state">This customer has not placed any orders yet.</div>');
                    return;
                }
                const rows = orders.map(function (o) {
                    const summary = (o.items || []).map(i => `${App.escapeHtml(i.product_name)} × ${i.quantity}`).join(', ');
                    return `
                        <tr>
                            <td><strong>${App.escapeHtml(o.order_number)}</strong></td>
                            <td>${App.escapeHtml(App.formatDate(o.created_at))}</td>
                            <td>${summary}</td>
                            <td class="text-right tabular"><strong>${App.formatMoney(o.grand_total)}</strong></td>
                            <td class="text-right"><a class="btn btn-outline btn-sm" href="${App.escapeHtml(o.invoice_url)}" target="_blank">Invoice</a></td>
                        </tr>
                    `;
                }).join('');

                $('#history-modal-body').html(`
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th class="text-right">Total</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>
                    <div id="history-pagination" class="pagination"></div>
                `);
                App.renderPagination($('#history-pagination'), res.meta, p => openHistory(email, p));
            })
            .fail(function (xhr) {
                $('#history-modal-body').html(`<div class="alert alert-danger">${App.escapeHtml(App.extractErrorMessages(xhr)[0])}</div>`);
            });
    }

    $(function () {
        loadCustomers();

        $('#customer-search').on('input', App.debounce(function () {
            state.search = $(this).val().trim();
            state.page = 1;
            loadCustomers();
        }, 300));

        $('#add-customer-btn').on('click', () => openCustomerModal(null));

        $('#customers-tbody').on('click', '.history-btn', function () {
            openHistory($(this).data('email'), 1);
        });

        $('#customers-tbody').on('click', '.edit-btn', function () {
            openCustomerModal(JSON.parse($(this).attr('data-customer')));
        });

        $('#customers-tbody').on('click', '.delete-btn', function () {
            const id = $(this).data('id');
            const name = $(this).data('name');
            if (!window.confirm(`Delete customer "${name}"?`)) return;

            $.ajax({ url: `/api/customers/${id}`, method: 'DELETE' })
                .done(function (res) {
                    App.toast(res.message || 'Customer deleted.', 'success');
                    loadCustomers();
                })
                .fail(function (xhr) {
                    App.toast(App.extractErrorMessages(xhr)[0], 'error');
                });
        });

        $('#customer-form').on('submit', function (e) {
            e.preventDefault();
            const id = $('#customer-id').val();
            const data = {
                name: $('#cust-name').val().trim(),
                email: $('#cust-email').val().trim()
            };

            $.ajax({
                url: id ? `/api/customers/${id}` : '/api/customers',
                method: id ? 'PUT' : 'POST',
                contentType: 'application/json',
                data: JSON.stringify(data)
            }).done(function (res) {
                App.closeModal('#customer-modal');
                App.toast(res.message || 'Saved.', 'success');
                loadCustomers();
            }).fail(function (xhr) {
                const errs = App.extractErrorMessages(xhr);
                $('#customer-modal-errors').removeClass('d-none').html('<ul>' + errs.map(m => `<li>${App.escapeHtml(m)}</li>`).join('') + '</ul>');
            });
        });
    });
})(window, jQuery);
