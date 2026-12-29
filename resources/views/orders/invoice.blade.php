@extends('layouts.app')

@section('title', "Invoice {$order->order_number}")

@section('content')
    <div class="page-header no-print">
        <div>
            <h1 class="page-title">Tax Invoice &mdash; {{ $order->order_number }}</h1>
            <p class="page-subtitle">Use Print / Save as PDF to export this invoice.</p>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <a href="{{ route('billing.index') }}" class="btn btn-outline">Back to Billing</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save PDF</button>
        </div>
    </div>

    <section class="card" style="max-width:820px;margin:0 auto;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;border-bottom:2px solid #0f172a;padding-bottom:1rem;margin-bottom:1rem;">
            <div>
                <h2 style="margin:0;font-size:1.5rem;color:#1e3a5f;">{{ $storeName }}</h2>
                <div class="text-muted">Retail Tax Invoice</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:1.1rem;font-weight:700;">{{ $order->order_number }}</div>
                <div class="text-muted" style="font-size:0.86rem;">{{ $order->created_at?->format('d M Y, h:i A') }}</div>
                <div class="text-muted" style="font-size:0.86rem;">{{ $order->counter_name }}</div>
            </div>
        </div>

        <div style="margin-bottom:1.25rem;">
            <div class="text-muted" style="font-size:0.78rem;text-transform:uppercase;font-weight:700;">Billed To</div>
            <div style="font-weight:700;font-size:1rem;">{{ $order->customer->name }}</div>
            <div>{{ $order->customer->email }}</div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Unit Price</th>
                        <th class="text-right">Tax %</th>
                        <th class="text-right">Tax Amt</th>
                        <th class="text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $item->product_name }}</strong>
                                <div class="text-muted" style="font-size:0.75rem;">{{ $item->product_code }}</div>
                            </td>
                            <td class="text-right tabular">{{ $item->quantity }}</td>
                            <td class="text-right tabular">{{ $currencySymbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="text-right tabular">{{ number_format((float) $item->tax_percentage, 2) }}%</td>
                            <td class="text-right tabular">{{ $currencySymbol }}{{ number_format((float) $item->tax_amount, 2) }}</td>
                            <td class="text-right tabular"><strong>{{ $currencySymbol }}{{ number_format((float) $item->line_total, 2) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="summary-box mt-2" style="max-width:360px;margin-left:auto;">
            <div class="summary-row">
                <span>Subtotal</span>
                <span class="tabular">{{ $currencySymbol }}{{ number_format((float) $order->subtotal, 2) }}</span>
            </div>
            <div class="summary-row">
                <span>Tax Total</span>
                <span class="tabular">{{ $currencySymbol }}{{ number_format((float) $order->tax_total, 2) }}</span>
            </div>
            <div class="summary-row total">
                <span>Grand Total</span>
                <span class="tabular">{{ $currencySymbol }}{{ number_format((float) $order->grand_total, 2) }}</span>
            </div>
            @if($order->amount_paid !== null)
                <div class="summary-row">
                    <span>Amount Given</span>
                    <span class="tabular">{{ $currencySymbol }}{{ number_format((float) $order->amount_paid, 2) }}</span>
                </div>
                <div class="summary-row">
                    <span>Balance Returned</span>
                    <span class="tabular">{{ $currencySymbol }}{{ number_format((float) $order->change_due, 2) }}</span>
                </div>
                @if($changeBreakdown && (float) $order->change_due > 0)
                    <div class="summary-row">
                        <span>Cash Breakdown</span>
                        <span class="balance-breakdown">{{ $changeBreakdown['formatted'] }}</span>
                    </div>
                @endif
            @endif
        </div>

        <p class="text-muted" style="text-align:center;margin-top:1.75rem;font-size:0.85rem;">
            Thank you for shopping with {{ $storeName }}!
        </p>
    </section>
@endsection
