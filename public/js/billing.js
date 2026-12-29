(function (window, $) {
    'use strict';

    const App = window.StoreApp;
    const config = window.STORE_CONFIG || {};

    let productsMap = new Map();
    let productsList = [];
    let lowStockThreshold = Number(config.lowStockThreshold || 10);
    let currentIdempotencyKey = App.uuid();
    let isSubmitting = false;
    let lastGrandTotal = 0;

    function buildProductOptions(selectedId) {
        let html = '<option value="">-- Select Product --</option>';
        productsList.forEach(function (p) {
            const selected = Number(selectedId) === Number(p.id) ? 'selected' : '';
            const disabled = p.stock_quantity <= 0 && !selected ? 'disabled' : '';
            const stockTag = p.stock_quantity <= 0
                ? ' [OUT OF STOCK]'
                : (p.stock_quantity < lowStockThreshold ? ` [Low: ${p.stock_quantity}]` : ` [${p.stock_quantity} left]`);
            html += `<option value="${p.id}" ${selected} ${disabled}>${App.escapeHtml(p.name)} (${App.escapeHtml(p.code)}) — ${App.formatMoney(p.price)}${stockTag}</option>`;
        });
        return html;
    }

    function addRow(selectedId, qty) {
        const rowId = 'row-' + App.uuid().slice(0, 8);
        const $row = $(`
            <tr data-row-id="${rowId}">
                <td class="col-product" data-label="Product">
                    <select class="form-select product-select" aria-label="Select product">
                        ${buildProductOptions(selectedId)}
                    </select>
                    <div class="stock-meta"></div>
                </td>
                <td class="col-qty" data-label="Qty">
                    <input type="number" class="form-control qty-input text-right tabular" min="1" step="1" value="${qty || 1}" aria-label="Quantity">
                </td>
                <td class="col-price text-right tabular unit-price" data-label="Unit Price">—</td>
                <td class="col-tax text-right tabular tax-cell" data-label="Tax">—</td>
                <td class="col-total text-right tabular line-total" data-label="Line Total" style="font-weight:700;">—</td>
                <td class="col-action text-center">
                    <button type="button" class="btn btn-danger-outline btn-sm remove-row-btn" title="Remove row" aria-label="Remove product row">&times;</button>
                </td>
            </tr>
        `);

        $('#billing-rows').append($row);
        updateRow($row);
        recalculateTotals();
        updateEmptyState();
    }

    function updateEmptyState() {
        const count = $('#billing-rows tr').length;
        $('#rows-count-badge').text(`${count} item${count === 1 ? '' : 's'}`);
    }

    function updateRow($row) {
        const productId = Number($row.find('.product-select').val());
        const $qtyInput = $row.find('.qty-input');
        const $meta = $row.find('.stock-meta');

        if (!productId || !productsMap.has(productId)) {
            $row.find('.unit-price').text('—');
            $row.find('.tax-cell').text('—');
            $row.find('.line-total').text('—');
            $meta.empty();
            $qtyInput.removeClass('is-invalid').removeAttr('max');
            return { subtotal: 0, tax: 0, total: 0, valid: false };
        }

        const product = productsMap.get(productId);
        let qty = parseInt($qtyInput.val(), 10);
        if (Number.isNaN(qty) || qty < 1) {
            qty = 1;
        }

        $qtyInput.attr('max', product.stock_quantity);

        const lineSubtotal = App.roundMoney(product.price * qty);
        const lineTax = App.roundMoney(lineSubtotal * (product.tax_percentage / 100));
        const lineTotal = App.roundMoney(lineSubtotal + lineTax);

        $row.find('.unit-price').text(App.formatMoney(product.price));
        $row.find('.tax-cell').html(`${product.tax_percentage}%<div class="text-muted" style="font-size:0.75rem;">${App.formatMoney(lineTax)}</div>`);
        $row.find('.line-total').text(App.formatMoney(lineTotal));

        let badgeClass = 'badge-ok';
        let badgeText = `${product.stock_quantity} in stock`;
        let validStock = true;

        if (product.stock_quantity <= 0) {
            badgeClass = 'badge-danger';
            badgeText = 'Out of stock';
            validStock = false;
        } else if (qty > product.stock_quantity) {
            badgeClass = 'badge-danger';
            badgeText = `Only ${product.stock_quantity} available`;
            validStock = false;
        } else if (product.stock_quantity < lowStockThreshold) {
            badgeClass = 'badge-warn';
            badgeText = `Low stock: ${product.stock_quantity} left`;
        }

        $qtyInput.toggleClass('is-invalid', !validStock);
        $meta.html(`
            <span class="badge ${badgeClass}">${App.escapeHtml(badgeText)}</span>
            <span>SKU: ${App.escapeHtml(product.code)}</span>
        `);

        return { subtotal: lineSubtotal, tax: lineTax, total: lineTotal, valid: validStock };
    }

    function recalculateTotals() {
        let subtotal = 0;
        let taxTotal = 0;
        let hasInvalidStock = false;

        $('#billing-rows tr').each(function () {
            const $row = $(this);
            const productId = Number($row.find('.product-select').val());
            if (!productId || !productsMap.has(productId)) {
                return;
            }
            const res = updateRow($row);
            subtotal += res.subtotal;
            taxTotal += res.tax;
            if (!res.valid) {
                hasInvalidStock = true;
            }
        });

        subtotal = App.roundMoney(subtotal);
        taxTotal = App.roundMoney(taxTotal);
        const grandTotal = App.roundMoney(subtotal + taxTotal);
        lastGrandTotal = grandTotal;

        $('#summary-subtotal').text(App.formatMoney(subtotal));
        $('#summary-tax').text(App.formatMoney(taxTotal));
        $('#summary-grand-total').text(App.formatMoney(grandTotal));

        updateBalance();

        if (hasInvalidStock) {
            $('#stock-warning-inline').removeClass('d-none');
        } else {
            $('#stock-warning-inline').addClass('d-none');
        }
    }

    function updateBalance() {
        const raw = $('#amount-paid').val();
        const $box = $('#balance-box');

        if (raw === '' || raw === null) {
            $box.addClass('d-none').removeClass('due');
            return;
        }

        const paid = Number(raw);
        if (Number.isNaN(paid) || paid < 0) {
            $box.addClass('d-none');
            return;
        }

        const diff = App.roundMoney(paid - lastGrandTotal);
        $box.removeClass('d-none');

        if (diff < 0) {
            $box.addClass('due');
            $('#balance-label').text('Amount Short:');
            $('#balance-amount').text(App.formatMoney(Math.abs(diff)));
            $('#balance-breakdown').text('');
            return;
        }

        $box.removeClass('due');
        const info = App.denominationBreakdown(diff, config.denominations);
        $('#balance-label').text('Balance to Return:');
        $('#balance-amount').text(App.formatMoney(info.exact));
        $('#balance-breakdown').text(diff > 0 ? `→ ${info.formatted}` : 'Exact amount');
    }

    function renderLowStock(items, threshold) {
        const $list = $('#low-stock-list');
        const $count = $('#low-stock-count');
        $('#low-stock-threshold-label').text(threshold);
        $count.text(items.length);

        if (!items.length) {
            $list.html('<li class="empty-state" style="padding:1rem;">All products are adequately stocked.</li>');
            return;
        }

        const html = items.map(function (p) {
            const cls = p.stock_quantity <= 3 ? 'critical' : 'warn';
            return `
                <li class="low-stock-item">
                    <div>
                        <span class="low-stock-name">${App.escapeHtml(p.name)}</span>
                        <span class="low-stock-code">${App.escapeHtml(p.code)}</span>
                    </div>
                    <span class="low-stock-qty ${cls}">${p.stock_quantity} left</span>
                </li>
            `;
        }).join('');

        $list.html(html);
    }

    function refreshAllSelects() {
        $('#billing-rows .product-select').each(function () {
            const val = $(this).val();
            $(this).html(buildProductOptions(val));
            if (val) {
                $(this).val(val);
            }
        });
    }

    function loadInitialData() {
        const catalogReq = $.getJSON('/api/products/catalog');
        const lowStockReq = $.getJSON('/api/products/low-stock');

        $.when(catalogReq, lowStockReq)
            .done(function (catalogRes, lowStockRes) {
                const cPayload = catalogRes[0];
                const lPayload = lowStockRes[0];

                productsList = cPayload.data || [];
                productsMap = new Map(productsList.map(p => [Number(p.id), p]));
                lowStockThreshold = Number(cPayload.meta?.low_stock_threshold || lowStockThreshold);

                renderLowStock(lPayload.data || [], Number(lPayload.meta?.threshold || lowStockThreshold));

                if ($('#billing-rows tr').length === 0) {
                    addRow();
                } else {
                    refreshAllSelects();
                    recalculateTotals();
                }
            })
            .fail(function (xhr) {
                showErrors(App.extractErrorMessages(xhr));
            });
    }

    function lookupCustomerByEmail() {
        const email = $('#customer-email').val().trim().toLowerCase();
        const $hint = $('#customer-hint');
        const $historyBtn = $('#view-customer-history-btn');

        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            $hint.removeClass('ok err').text('');
            $historyBtn.addClass('d-none');
            return;
        }

        $hint.removeClass('ok err').text('Checking customer…');

        $.getJSON('/api/customers/lookup', { email })
            .done(function (res) {
                if (res.found && res.data) {
                    $('#customer-name').val(res.data.name).removeClass('is-invalid');
                    const count = res.data.orders_count || 0;
                    $hint.addClass('ok').text(`Returning customer • ${count} previous order${count === 1 ? '' : 's'}`);
                    $historyBtn.removeClass('d-none').data('email', res.data.email);
                } else {
                    $hint.removeClass('ok err').text('New customer — enter name to save automatically.');
                    $historyBtn.addClass('d-none');
                }
            })
            .fail(function () {
                $hint.removeClass('ok').addClass('err').text('Could not verify customer email.');
                $historyBtn.addClass('d-none');
            });
    }

    function openCustomerHistory(email) {
        if (!email) return;
        $('#history-modal-email').text(email);
        $('#history-modal-body').html('<div class="empty-state">Loading order history…</div>');
        App.openModal('#history-modal');

        $.getJSON('/api/customers/orders', { email, per_page: 20 })
            .done(function (res) {
                const orders = res.data?.orders || [];
                if (!orders.length) {
                    $('#history-modal-body').html('<div class="empty-state">No orders found for this customer.</div>');
                    return;
                }
                const rows = orders.map(function (o) {
                    const itemsText = (o.items || []).map(i => `${App.escapeHtml(i.product_name)} × ${i.quantity}`).join(', ');
                    return `
                        <tr>
                            <td><strong>${App.escapeHtml(o.order_number)}</strong></td>
                            <td>${App.escapeHtml(App.formatDate(o.created_at))}</td>
                            <td>${itemsText}</td>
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
                `);
            })
            .fail(function (xhr) {
                $('#history-modal-body').html(`<div class="alert alert-danger">${App.escapeHtml(App.extractErrorMessages(xhr)[0])}</div>`);
            });
    }

    function showErrors(messages) {
        const $box = $('#billing-errors');
        if (!messages || !messages.length) {
            $box.addClass('d-none').empty();
            return;
        }
        const items = messages.map(m => `<li>${App.escapeHtml(m)}</li>`).join('');
        $box.removeClass('d-none').html(`<strong>Please fix the following:</strong><ul>${items}</ul>`);
        $('html, body').animate({ scrollTop: Math.max(0, $box.offset().top - 90) }, 200);
    }

    function clearErrors() {
        $('#billing-errors').addClass('d-none').empty();
        $('.is-invalid').removeClass('is-invalid');
    }

    function collectItems() {
        const items = [];
        $('#billing-rows tr').each(function () {
            const productId = Number($(this).find('.product-select').val());
            const qty = parseInt($(this).find('.qty-input').val(), 10);
            if (productId > 0) {
                items.push({ product_id: productId, quantity: Number.isNaN(qty) ? 0 : qty });
            }
        });
        return items;
    }

    function showBillModal(payload) {
        const order = payload.order;
        const changeInfo = payload.change_breakdown;
        const rowsHtml = (order.items || []).map(function (item) {
            return `
                <tr>
                    <td>
                        <strong>${App.escapeHtml(item.product_name)}</strong>
                        <div class="text-muted" style="font-size:0.78rem;">${App.escapeHtml(item.product_code)}</div>
                    </td>
                    <td class="text-right tabular">${item.quantity}</td>
                    <td class="text-right tabular">${App.formatMoney(item.unit_price)}</td>
                    <td class="text-right tabular">${item.tax_percentage}%</td>
                    <td class="text-right tabular"><strong>${App.formatMoney(item.line_total)}</strong></td>
                </tr>
            `;
        }).join('');

        let cashHtml = '';
        if (order.amount_paid !== null) {
            cashHtml = `
                <div class="summary-row"><span>Amount Given</span><span class="tabular">${App.formatMoney(order.amount_paid)}</span></div>
                <div class="summary-row"><span>Balance to Return</span><span class="tabular"><strong>${App.formatMoney(order.change_due)}</strong></span></div>
                ${changeInfo && order.change_due > 0 ? `<div class="summary-row"><span>Cash Breakdown</span><span class="balance-breakdown">${App.escapeHtml(changeInfo.formatted)}</span></div>` : ''}
            `;
        }

        $('#bill-modal-body').html(`
            <div class="alert alert-success">
                Order <strong>${App.escapeHtml(order.order_number)}</strong> confirmed!
                Confirmation email queued for <strong>${App.escapeHtml(order.customer?.email || '')}</strong>.
            </div>
            <div class="form-grid-2" style="margin-bottom:1rem;font-size:0.9rem;">
                <div>
                    <div class="text-muted">Customer</div>
                    <strong>${App.escapeHtml(order.customer?.name || '')}</strong><br>
                    <span>${App.escapeHtml(order.customer?.email || '')}</span>
                </div>
                <div style="text-align:right;">
                    <div class="text-muted">Order Details</div>
                    <strong>${App.escapeHtml(order.order_number)}</strong><br>
                    <span>${App.escapeHtml(order.counter_name || '')} • ${App.escapeHtml(App.formatDate(order.created_at))}</span>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Price</th>
                            <th class="text-right">Tax</th>
                            <th class="text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
            <div class="summary-box mt-2">
                <div class="summary-row"><span>Subtotal</span><span class="tabular">${App.formatMoney(order.subtotal)}</span></div>
                <div class="summary-row"><span>Tax</span><span class="tabular">${App.formatMoney(order.tax_total)}</span></div>
                <div class="summary-row total"><span>Grand Total</span><span class="tabular">${App.formatMoney(order.grand_total)}</span></div>
                ${cashHtml}
            </div>
        `);

        $('#bill-invoice-link').attr('href', order.invoice_url);
        App.openModal('#bill-modal');
    }

    function resetForm() {
        currentIdempotencyKey = App.uuid();
        clearErrors();
        $('#customer-email').val('');
        $('#customer-name').val('');
        $('#customer-hint').removeClass('ok err').text('');
        $('#view-customer-history-btn').addClass('d-none');
        $('#amount-paid').val('');
        $('#billing-rows').empty();
        addRow();
        recalculateTotals();
    }

    function submitOrder() {
        if (isSubmitting) return;
        clearErrors();

        const email = $('#customer-email').val().trim();
        const name = $('#customer-name').val().trim();
        const items = collectItems();
        const amountPaidRaw = $('#amount-paid').val();
        const counterName = $('#counter-select').val();

        const clientErrors = [];
        if (!email) {
            clientErrors.push('Customer email is required.');
            $('#customer-email').addClass('is-invalid');
        }
        if (items.length === 0) {
            clientErrors.push('Please select at least one product row.');
        }

        if (amountPaidRaw !== '' && Number(amountPaidRaw) < lastGrandTotal) {
            clientErrors.push(`Amount given (${App.formatMoney(amountPaidRaw)}) must cover the grand total (${App.formatMoney(lastGrandTotal)}).`);
            $('#amount-paid').addClass('is-invalid');
        }

        if (clientErrors.length) {
            showErrors(clientErrors);
            return;
        }

        isSubmitting = true;
        const $btn = $('#generate-bill-btn');
        $btn.prop('disabled', true).text('Generating Bill…');

        $.ajax({
            url: '/api/orders',
            method: 'POST',
            contentType: 'application/json',
            headers: {
                'Idempotency-Key': currentIdempotencyKey
            },
            data: JSON.stringify({
                customer_email: email,
                customer_name: name || null,
                counter_name: counterName,
                amount_paid: amountPaidRaw === '' ? null : Number(amountPaidRaw),
                idempotency_key: currentIdempotencyKey,
                items
            })
        })
        .done(function (res) {
            const payload = res.data || {};

            const updatedStocks = payload.updated_stocks || {};
            Object.keys(updatedStocks).forEach(function (id) {
                const pid = Number(id);
                if (productsMap.has(pid)) {
                    const p = productsMap.get(pid);
                    p.stock_quantity = Number(updatedStocks[id]);
                    p.is_low_stock = p.stock_quantity < lowStockThreshold;
                }
            });

            if (Array.isArray(payload.low_stock_products)) {
                renderLowStock(payload.low_stock_products, Number(payload.low_stock_threshold || lowStockThreshold));
            }

            refreshAllSelects();
            App.toast(res.message || 'Order generated successfully!', 'success');
            showBillModal(payload);

            resetForm();
        })
        .fail(function (xhr) {
            const messages = App.extractErrorMessages(xhr);
            showErrors(messages);
            App.toast(messages[0], 'error');
        })
        .always(function () {
            isSubmitting = false;
            $btn.prop('disabled', false).text('Generate Bill');
        });
    }

    $(function () {
        loadInitialData();

        $('#add-row-btn').on('click', function () {
            addRow();
            $('#billing-rows tr:last .product-select').focus();
        });

        $('#reset-bill-btn').on('click', function () {
            resetForm();
            App.toast('Bill draft cleared.');
        });

        $('#billing-rows').on('change', '.product-select', function () {
            const $select = $(this);
            const chosenId = Number($select.val());

            if (chosenId > 0) {
                let duplicateRow = null;
                $('#billing-rows .product-select').not($select).each(function () {
                    if (Number($(this).val()) === chosenId) {
                        duplicateRow = $(this).closest('tr');
                    }
                });

                if (duplicateRow) {
                    $select.val('');
                    const $qty = duplicateRow.find('.qty-input');
                    $qty.val((parseInt($qty.val(), 10) || 1) + 1);
                    duplicateRow.addClass('row-highlight');
                    setTimeout(() => duplicateRow.removeClass('row-highlight'), 1300);
                    App.toast('Product already added — incremented its quantity.', 'warning');
                }
            }

            updateRow($select.closest('tr'));
            recalculateTotals();
        });

        $('#billing-rows').on('input change', '.qty-input', function () {
            updateRow($(this).closest('tr'));
            recalculateTotals();
        });

        $('#billing-rows').on('click', '.remove-row-btn', function () {
            if ($('#billing-rows tr').length === 1) {
                const $row = $(this).closest('tr');
                $row.find('.product-select').val('');
                $row.find('.qty-input').val(1);
                updateRow($row);
            } else {
                $(this).closest('tr').remove();
            }
            updateEmptyState();
            recalculateTotals();
        });

        $('#customer-email').on('input', App.debounce(lookupCustomerByEmail, 350));
        $('#customer-email').on('blur', lookupCustomerByEmail);

        $('#view-customer-history-btn').on('click', function () {
            openCustomerHistory($(this).data('email'));
        });

        $('#amount-paid').on('input change', updateBalance);

        $(document).on('click', '.quick-cash-btn', function () {
            const mode = $(this).data('amount');
            if (mode === 'exact') {
                $('#amount-paid').val(lastGrandTotal.toFixed(2));
            } else {
                $('#amount-paid').val(Number(mode));
            }
            updateBalance();
        });

        $('#generate-bill-btn').on('click', submitOrder);

        $('#refresh-low-stock-btn').on('click', function () {
            $.getJSON('/api/products/low-stock').done(function (res) {
                renderLowStock(res.data || [], Number(res.meta?.threshold || lowStockThreshold));
                App.toast('Low-stock alerts refreshed.');
            });
        });

        $(document).on('keydown', function (e) {
            if (e.altKey && e.key.toLowerCase() === 'n') {
                e.preventDefault();
                addRow();
            }
        });
    });
})(window, jQuery);
