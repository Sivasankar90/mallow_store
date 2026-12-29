@extends('layouts.app')

@section('title', 'Orders — Billing History')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Order History</h1>
            <p class="page-subtitle">Browse recent bills with eager-loaded customers &amp; items and printable invoices.</p>
        </div>
        <a href="{{ route('billing.index') }}" class="btn btn-success">+ New Order</a>
    </div>

    <section class="card">
        <div class="toolbar">
            <input type="email" id="order-email-filter" class="form-control search-input" placeholder="Filter by exact customer email…">
            <input type="date" id="order-date-from" class="form-control" style="width:auto;" aria-label="From date">
            <input type="date" id="order-date-to" class="form-control" style="width:auto;" aria-label="To date">
            <button type="button" id="filter-orders-btn" class="btn btn-primary">Filter</button>
            <button type="button" id="clear-orders-filter-btn" class="btn btn-outline">Reset</button>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th class="text-center">Lines</th>
                        <th class="text-right">Grand Total</th>
                        <th class="text-center">Email</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="orders-tbody">
                    <tr><td colspan="7" class="empty-state">Loading orders…</td></tr>
                </tbody>
            </table>
        </div>

        <div id="orders-pagination" class="pagination"></div>
    </section>

    <div id="order-detail-modal" class="modal-backdrop" aria-hidden="true" role="dialog">
        <div class="modal modal-lg">
            <div class="modal-header">
                <h3 class="modal-title">Order Details</h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="modal-body" id="order-detail-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal>Close</button>
                <a href="#" id="order-detail-invoice-link" target="_blank" class="btn btn-primary">Open Printable Invoice</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/orders.js') }}"></script>
@endpush
