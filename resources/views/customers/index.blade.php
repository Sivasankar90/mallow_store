@extends('layouts.app')

@section('title', 'Customers — Directory & Order History')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Customers</h1>
            <p class="page-subtitle">Manage customers and inspect their order history indexed by email.</p>
        </div>
        <button type="button" id="add-customer-btn" class="btn btn-primary">+ Add Customer</button>
    </div>

    <section class="card">
        <div class="toolbar">
            <input type="search" id="customer-search" class="form-control search-input" placeholder="Search by customer name or email…">
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th class="text-center">Orders</th>
                        <th class="text-right">Total Spent</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="customers-tbody">
                    <tr><td colspan="5" class="empty-state">Loading customers…</td></tr>
                </tbody>
            </table>
        </div>

        <div id="customers-pagination" class="pagination"></div>
    </section>

    <div id="customer-modal" class="modal-backdrop" aria-hidden="true" role="dialog">
        <div class="modal">
            <div class="modal-header">
                <h3 id="customer-modal-title" class="modal-title">Add Customer</h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form id="customer-form">
                <div class="modal-body">
                    <div id="customer-modal-errors" class="alert alert-danger d-none"></div>
                    <input type="hidden" id="customer-id">
                    <div class="form-group">
                        <label for="cust-name" class="form-label">Name *</label>
                        <input type="text" id="cust-name" class="form-control" required>
                    </div>
                    <div class="form-group mt-1">
                        <label for="cust-email" class="form-label">Email *</label>
                        <input type="email" id="cust-email" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Customer</button>
                </div>
            </form>
        </div>
    </div>

    <div id="history-modal" class="modal-backdrop" aria-hidden="true" role="dialog">
        <div class="modal modal-lg">
            <div class="modal-header">
                <h3 class="modal-title">Order History &mdash; <span id="history-modal-email"></span></h3>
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
    <script src="{{ asset('js/customers.js') }}"></script>
@endpush
