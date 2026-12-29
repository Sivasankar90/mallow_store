@extends('layouts.app')

@section('title', 'Store Billing — New Order')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Store Billing &mdash; New Order</h1>
            <p class="page-subtitle">Fast AJAX billing with real-time stock synchronization &amp; concurrent counter protection.</p>
        </div>
        <div class="counter-select-wrap">
            <label for="counter-select"><strong>Counter:</strong></label>
            <select id="counter-select" class="form-select">
                @foreach($counters as $counter)
                    <option value="{{ $counter }}">{{ $counter }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div id="billing-errors" class="alert alert-danger d-none" role="alert"></div>

    <div class="billing-grid">
        <div>

            <section class="card" aria-label="Customer details">
                <div class="card-header">
                    <h2 class="card-title">Customer</h2>
                    <button type="button" id="view-customer-history-btn" class="btn btn-outline btn-sm d-none">
                        View Order History
                    </button>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="customer-email" class="form-label">Email *</label>
                        <input
                            type="email"
                            id="customer-email"
                            class="form-control"
                            placeholder="e.g. thomas@example.com"
                            autocomplete="off"
                        >
                        <span id="customer-hint" class="field-hint"></span>
                    </div>
                    <div class="form-group">
                        <label for="customer-name" class="form-label">Name</label>
                        <input
                            type="text"
                            id="customer-name"
                            class="form-control"
                            placeholder="Auto-filled if email exists"
                        >
                        <span class="field-hint">Saved automatically for new customers.</span>
                    </div>
                </div>
            </section>

            <section class="card" aria-label="Products">
                <div class="card-header">
                    <h2 class="card-title">Products</h2>
                    <span id="rows-count-badge" class="badge badge-neutral">0 items</span>
                </div>

                <div id="stock-warning-inline" class="alert alert-danger d-none">
                    One or more rows exceed available stock. Adjust quantities before generating the bill.
                </div>

                <div class="table-wrap">
                    <table class="table billing-table" id="billing-table">
                        <thead>
                            <tr>
                                <th class="col-product">Product</th>
                                <th class="col-qty text-right">Qty</th>
                                <th class="col-price text-right">Unit Price</th>
                                <th class="col-tax text-right">Tax</th>
                                <th class="col-total text-right">Line Total</th>
                                <th class="col-action text-center"></th>
                            </tr>
                        </thead>
                        <tbody id="billing-rows"></tbody>
                    </table>
                </div>

                <div class="table-footer-actions">
                    <span class="text-muted" style="font-size:0.8rem;">Tip: Press <strong>Alt+N</strong> to add a row quickly.</span>
                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                        <button type="button" id="reset-bill-btn" class="btn btn-outline">Clear Draft</button>
                        <button type="button" id="add-row-btn" class="btn btn-accent">+ Add Product</button>
                    </div>
                </div>
            </section>

            <section class="card" aria-label="Payment">
                <div class="card-header">
                    <h2 class="card-title">Payment</h2>
                </div>

                <div class="payment-grid">
                    <div class="summary-box">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span id="summary-subtotal" class="tabular">{{ $currencySymbol }}0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Tax</span>
                            <span id="summary-tax" class="tabular">{{ $currencySymbol }}0.00</span>
                        </div>
                        <div class="summary-row total">
                            <span>Grand Total</span>
                            <span id="summary-grand-total" class="tabular">{{ $currencySymbol }}0.00</span>
                        </div>

                        <div class="cash-box">
                            <label for="amount-paid" class="form-label">Amount Given by Customer ({{ $currencySymbol }})</label>
                            <input
                                type="number"
                                id="amount-paid"
                                class="form-control tabular"
                                min="0"
                                step="0.01"
                                placeholder="e.g. 500"
                            >
                            <div class="quick-cash">
                                <button type="button" class="btn btn-outline btn-sm quick-cash-btn" data-amount="exact">Exact</button>
                                <button type="button" class="btn btn-outline btn-sm quick-cash-btn" data-amount="100">{{ $currencySymbol }}100</button>
                                <button type="button" class="btn btn-outline btn-sm quick-cash-btn" data-amount="200">{{ $currencySymbol }}200</button>
                                <button type="button" class="btn btn-outline btn-sm quick-cash-btn" data-amount="500">{{ $currencySymbol }}500</button>
                                <button type="button" class="btn btn-outline btn-sm quick-cash-btn" data-amount="1000">{{ $currencySymbol }}1000</button>
                            </div>

                            <div id="balance-box" class="balance-box d-none">
                                <div>
                                    <span id="balance-label">Balance to Return:</span>
                                    <strong id="balance-amount" class="tabular"></strong>
                                </div>
                                <span id="balance-breakdown" class="balance-breakdown tabular"></span>
                            </div>
                        </div>
                    </div>

                    <div class="generate-panel">
                        <button type="button" id="generate-bill-btn" class="btn btn-success btn-lg btn-block">
                            Generate Bill
                        </button>
                        <p class="generate-note">
                            Shows itemized bill instantly, updates shared stock atomically &amp; queues confirmation email.
                        </p>
                    </div>
                </div>
            </section>
        </div>

        <aside class="card low-stock-card" aria-label="Low stock alerts">
            <div class="card-header" style="margin-bottom:0.25rem;">
                <h2 class="low-stock-title">
                    <span aria-hidden="true">&#9888;</span>
                    Low Stock Alert
                    <span id="low-stock-count" class="badge badge-warn">0</span>
                </h2>
                <button type="button" id="refresh-low-stock-btn" class="btn btn-outline btn-sm">Refresh</button>
            </div>
            <p class="text-muted" style="font-size:0.78rem;margin:0;">
                Products below <strong id="low-stock-threshold-label">{{ $lowStockThreshold }}</strong> units in stock.
            </p>
            <ul id="low-stock-list" class="low-stock-list">
                <li class="empty-state" style="padding:1rem;">Loading alerts…</li>
            </ul>
        </aside>
    </div>

    <div id="bill-modal" class="modal-backdrop" aria-hidden="true" role="dialog" aria-labelledby="bill-modal-title">
        <div class="modal modal-lg">
            <div class="modal-header">
                <h3 id="bill-modal-title" class="modal-title">Generated Bill</h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="modal-body" id="bill-modal-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal>New Bill</button>
                <a href="#" id="bill-invoice-link" target="_blank" class="btn btn-primary">Open Printable Invoice</a>
            </div>
        </div>
    </div>

    <div id="history-modal" class="modal-backdrop" aria-hidden="true" role="dialog" aria-labelledby="history-modal-title">
        <div class="modal modal-lg">
            <div class="modal-header">
                <h3 id="history-modal-title" class="modal-title">Order History &mdash; <span id="history-modal-email"></span></h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="modal-body" id="history-modal-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal>Close</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/billing.js') }}"></script>
@endpush
