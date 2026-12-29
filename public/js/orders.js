(function (window, $) {
    'use strict';

    const App = window.StoreApp;
    let state = { page: 1, email: '', date_from: '', date_to: '' };

    function loadOrders() {
        $('#orders-tbody').html('<tr><td colspan="7" class="empty-state">Loading orders…</td></tr>');

        $.getJSON('/api/orders', {
            page: state.page,
            email: state.email,
            date_from: state.date_from,
            date_to: state.date_to,
            per_page: 12
        }).done(function (res) {
            const items = res.data || [];
            if (!items.length) {
                $('#orders-tbody').html('<tr><td colspan="7" class="empty-state">No orders matched your filter.</td></tr>');
                $('#orders-pagination').empty();
                return;
            }

            const html = items.map(function (o) {
                const mailBadge = o.confirmation_sent_at
                    ? '<span class="badge badge-ok">Sent</span>'
                    : '<span class="badge badge-warn">Queued</span>';
                return `
                    <tr>
                        <td><strong>${App.escapeHtml(o.order_number)}</strong><div class="text-muted" style="font-size:0.75rem;">${App.escapeHtml(o.counter_name || '')}</div></td>
                        <td>
                            <strong>${App.escapeHtml(o.customer?.name || '')}</strong>
                            <div class="text-muted" style="font-size:0.78rem;">${App.escapeHtml(o.customer?.email || '')}</div>
                        </td>
                        <td>${App.escapeHtml(App.formatDate(o.created_at))}</td>
                        <td class="text-center">${(o.items || []).length}</td>
                        <td class="text-right tabular"><strong>${App.formatMoney(o.grand_total)}</strong></td>
                        <td class="text-center">${mailBadge}</td>
                        <td class="text-right" style="white-space:nowrap;">
                            <button type="button" class="btn btn-outline btn-sm view-order-btn" data-id="${o.id}">View</button>
                            <a href="${App.escapeHtml(o.invoice_url)}" target="_blank" class="btn btn-primary btn-sm">Invoice</a>
                        </td>
                    </tr>
                `;
            }).join('');

            $('#orders-tbody').html(html);
            App.renderPagination($('#orders-pagination'), res.meta, function (page) {
                state.page = page;
                loadOrders();
            });
        }).fail(function (xhr) {
            $('#orders-tbody').html(`<tr><td colspan="7" class="empty-state">${App.escapeHtml(App.extractErrorMessages(xhr)[0])}</td></tr>`);
        });
    }

    function openOrderDetail(id) {
        $('#order-detail-body').html('<div class="empty-state">Loading order details…</div>');
        App.openModal('#order-detail-modal');

        $.getJSON(`/api/orders/${id}`).done(function (res) {
            const order = res.data?.order;
            const breakdown = res.data?.change_breakdown;
            const rows = (order.items || []).map(i => `
                <tr>
                    <td><strong>${App.escapeHtml(i.product_name)}</strong><div class="text-muted" style="font-size:0.75rem;">${App.escapeHtml(i.product_code)}</div></td>
                    <td class="text-right tabular">${i.quantity}</td>
                    <td class="text-right tabular">${App.formatMoney(i.unit_price)}</td>
                    <td class="text-right tabular">${i.tax_percentage}%</td>
                    <td class="text-right tabular"><strong>${App.formatMoney(i.line_total)}</strong></td>
                </tr>
            `).join('');

            $('#order-detail-invoice-link').attr('href', order.invoice_url);
            $('#order-detail-body').html(`
                <div class="form-grid-2" style="margin-bottom:1rem;font-size:0.9rem;">
                    <div>
                        <div class="text-muted">Customer</div>
                        <strong>${App.escapeHtml(order.customer?.name || '')}</strong><br>
                        ${App.escapeHtml(order.customer?.email || '')}
                    </div>
                    <div style="text-align:right;">
                        <div class="text-muted">Order</div>
                        <strong>${App.escapeHtml(order.order_number)}</strong><br>
                        ${App.escapeHtml(order.counter_name || '')} • ${App.escapeHtml(App.formatDate(order.created_at))}
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Product</th><th class="text-right">Qty</th><th class="text-right">Price</th><th class="text-right">Tax</th><th class="text-right">Total</th></tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
                <div class="summary-box mt-2">
                    <div class="summary-row"><span>Subtotal</span><span class="tabular">${App.formatMoney(order.subtotal)}</span></div>
                    <div class="summary-row"><span>Tax</span><span class="tabular">${App.formatMoney(order.tax_total)}</span></div>
                    <div class="summary-row total"><span>Grand Total</span><span class="tabular">${App.formatMoney(order.grand_total)}</span></div>
                    ${order.amount_paid !== null ? `
                        <div class="summary-row"><span>Amount Given</span><span class="tabular">${App.formatMoney(order.amount_paid)}</span></div>
                        <div class="summary-row"><span>Balance Returned</span><span class="tabular">${App.formatMoney(order.change_due)}${breakdown && order.change_due > 0 ? ' (' + App.escapeHtml(breakdown.formatted) + ')' : ''}</span></div>
                    ` : ''}
                </div>
            `);
        });
    }

    $(function () {
        loadOrders();

        $('#filter-orders-btn').on('click', function () {
            state.email = $('#order-email-filter').val().trim();
            state.date_from = $('#order-date-from').val();
            state.date_to = $('#order-date-to').val();
            state.page = 1;
            loadOrders();
        });

        $('#clear-orders-filter-btn').on('click', function () {
            $('#order-email-filter, #order-date-from, #order-date-to').val('');
            state = { page: 1, email: '', date_from: '', date_to: '' };
            loadOrders();
        });

        $('#orders-tbody').on('click', '.view-order-btn', function () {
            openOrderDetail($(this).data('id'));
        });
    });
})(window, jQuery);
