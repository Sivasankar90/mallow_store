@extends('layouts.app')

@section('title', 'Products — Inventory Management')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Product Inventory</h1>
            <p class="page-subtitle">Manage products, prices, tax percentages, and real-time stock quantities.</p>
        </div>
        <button type="button" id="add-product-btn" class="btn btn-primary">+ Add Product</button>
    </div>

    <section class="card">
        <div class="toolbar">
            <input type="search" id="product-search" class="form-control search-input" placeholder="Search by product name or SKU code…">
            <select id="sort-products" class="form-select" style="width:auto;min-width:170px;">
                <option value="name:asc">Sort: Name (A–Z)</option>
                <option value="name:desc">Sort: Name (Z–A)</option>
                <option value="stock_quantity:asc">Stock: Low to High</option>
                <option value="stock_quantity:desc">Stock: High to Low</option>
                <option value="price:asc">Price: Low to High</option>
                <option value="price:desc">Price: High to Low</option>
            </select>
            <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.88rem;cursor:pointer;white-space:nowrap;">
                <input type="checkbox" id="filter-low-stock"> Low stock only (&lt; {{ $lowStockThreshold }})
            </label>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th class="text-right">Price</th>
                        <th class="text-right">Tax %</th>
                        <th class="text-center">Stock</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="products-tbody">
                    <tr><td colspan="6" class="empty-state">Loading products…</td></tr>
                </tbody>
            </table>
        </div>

        <div id="products-pagination" class="pagination"></div>
    </section>

    <div id="product-modal" class="modal-backdrop" aria-hidden="true" role="dialog">
        <div class="modal">
            <div class="modal-header">
                <h3 id="product-modal-title" class="modal-title">Add Product</h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form id="product-form">
                <div class="modal-body">
                    <div id="product-modal-errors" class="alert alert-danger d-none"></div>
                    <input type="hidden" id="product-id">
                    <div class="form-group">
                        <label for="product-name" class="form-label">Product Name *</label>
                        <input type="text" id="product-name" class="form-control" required>
                    </div>
                    <div class="form-group mt-1">
                        <label for="product-code" class="form-label">Unique Code / SKU *</label>
                        <input type="text" id="product-code" class="form-control" required placeholder="e.g. PRD-APP-025">
                    </div>
                    <div class="form-grid-3 mt-1">
                        <div class="form-group">
                            <label for="product-price" class="form-label">Price ({{ $currencySymbol }}) *</label>
                            <input type="number" id="product-price" class="form-control" min="0.01" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="product-tax" class="form-label">Tax % *</label>
                            <input type="number" id="product-tax" class="form-control" min="0" max="100" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="product-stock" class="form-label">Stock *</label>
                            <input type="number" id="product-stock" class="form-control" min="0" step="1" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Product</button>
                </div>
            </form>
        </div>
    </div>

    <div id="stock-modal" class="modal-backdrop" aria-hidden="true" role="dialog">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Adjust Stock &mdash; <span id="stock-product-name"></span></h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form id="stock-form">
                <div class="modal-body">
                    <div id="stock-modal-errors" class="alert alert-danger d-none"></div>
                    <input type="hidden" id="stock-product-id">
                    <p>Current stock on hand: <strong id="stock-current">0</strong> units</p>
                    <div class="form-group">
                        <label for="stock-adjustment" class="form-label">Adjustment (use positive to restock, negative to deduct)</label>
                        <input type="number" id="stock-adjustment" class="form-control" step="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                    <button type="submit" class="btn btn-success">Update Stock</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/products.js') }}"></script>
@endpush
