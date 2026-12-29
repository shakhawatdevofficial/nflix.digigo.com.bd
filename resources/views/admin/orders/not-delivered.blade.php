@extends('layouts.admin')

@section('title', 'Not Delivered')
@section('page_title', 'Not Delivered Orders')

@push('styles')
<style>
    .toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }

    .search-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        flex: 1;
        min-width: 240px;
    }

    .search-input-wrap {
        position: relative;
        flex: 1;
        min-width: 200px;
        max-width: 340px;
    }

    .search-input {
        width: 100%;
        height: 40px;
        padding: 0 14px 0 38px;
        border-radius: 10px;
        background-color: var(--color-surface);
        border: 1px solid var(--color-hairline);
        color: var(--color-ink);
        font-family: 'Inter', sans-serif;
        font-size: 13px;
        font-weight: 500;
        outline: none;
    }

    .search-input:focus {
        border-color: var(--color-primary);
    }

    .search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--color-muted);
        pointer-events: none;
    }

    .btn-primary {
        height: 34px;
        padding: 0 12px;
        border: none;
        border-radius: 8px;
        background-color: var(--color-primary);
        color: var(--color-on-primary);
        font-family: 'Inter', sans-serif;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-primary:hover {
        background-color: var(--color-primary-hover);
    }

    .btn-secondary {
        height: 34px;
        padding: 0 12px;
        border: 1px solid var(--color-hairline);
        border-radius: 8px;
        background-color: var(--color-surface);
        color: var(--color-ink);
        font-family: 'Inter', sans-serif;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }

    .table-wrap {
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .data-table th {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--color-muted);
        padding: 12px 14px;
        border-bottom: 1px solid var(--color-hairline);
    }

    .data-table td {
        padding: 13px 14px;
        font-size: 13px;
        font-weight: 500;
        color: var(--color-ink);
        border-bottom: 1px solid var(--color-hairline);
        vertical-align: middle;
    }

    .data-table tbody tr:last-child td {
        border-bottom: none;
    }

    .coupon-code-text {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.06em;
        color: var(--color-primary);
    }

    .badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        text-transform: capitalize;
    }

    .badge-sending {
        background-color: rgba(0, 117, 255, 0.16);
        color: #60a5fa;
    }

    .action-group {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-icon {
        height: 32px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid var(--color-hairline);
        background-color: var(--color-surface);
        color: var(--color-ink);
        font-family: 'Inter', sans-serif;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }

    .btn-icon:hover {
        background-color: #383b42;
    }

    .pagination-bar {
        margin-top: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        color: var(--color-muted);
    }

    .pagination-links {
        display: flex;
        gap: 6px;
    }

    .page-btn {
        padding: 6px 11px;
        border-radius: 8px;
        background-color: var(--color-surface);
        border: 1px solid var(--color-hairline);
        color: var(--color-ink);
        text-decoration: none;
        font-weight: 600;
    }

    .page-btn.disabled {
        opacity: 0.45;
        pointer-events: none;
    }

    @media (max-width: 640px) {
        .toolbar {
            flex-direction: column;
            align-items: stretch;
        }
        .search-input-wrap {
            flex: 1 1 100%;
            max-width: 100%;
        }
    }

    .badge-waiting {
        background-color: rgba(245, 158, 11, 0.16);
        color: #fbbf24;
    }

    .badge-failed {
        background-color: rgba(239, 68, 68, 0.16);
        color: #fca5a5;
    }
</style>
@endpush

@section('content')
    @if (session('status'))
        <div class="alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert-error">{{ $errors->first() }}</div>
    @endif

    <div class="panel-card">
        <div class="toolbar">
            <form action="{{ route('admin.orders.not-delivered') }}" method="GET" class="search-form">
                <div class="search-input-wrap">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input type="text" name="search" value="{{ $search }}" class="search-input" placeholder="Search name, email, phone or code..." aria-label="Search orders">
                </div>

                <button type="submit" class="btn-secondary">Search</button>

                @if ($search !== '')
                    <a href="{{ route('admin.orders.not-delivered') }}" class="btn-secondary">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Coupon Code</th>
                        <th>Claimed At</th>
                        <th>Reason</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td style="font-weight: 700; white-space: nowrap;">ORD-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                <div style="font-weight: 600;">{{ $order->name }}</div>
                                <div style="font-size: 12px; color: var(--color-muted);">{{ $order->email }} &middot; {{ $order->phone }}</div>
                            </td>
                            <td><span class="coupon-code-text">{{ $order->coupon_code }}</span></td>
                            <td style="color: var(--color-muted); white-space: nowrap;">{{ $order->created_at?->timezone(\App\Models\Account::DISPLAY_TIMEZONE)->format('Y-m-d h:i A') }}</td>
                            <td style="white-space: nowrap;">
                                <span @class([
                                    'badge',
                                    'badge-waiting' => $order->account_id === null,
                                    'badge-failed' => $order->account_id !== null && $order->delivery_failed_at !== null,
                                    'badge-sending' => $order->account_id !== null && $order->delivery_failed_at === null,
                                ])>{{ $order->deliveryState() }}</span>
                            </td>
                            <td style="text-align: right;">
                                <div class="action-group">
                                    <form action="{{ route('admin.orders.deliver', $order) }}" method="POST" style="margin: 0;">
                                        @csrf
                                        <button type="submit" class="btn-primary" style="white-space: nowrap;">{{ $order->account_id === null ? 'Deliver Now' : 'Resend' }}</button>
                                    </form>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn-icon" style="text-decoration: none; display: inline-flex; align-items: center;">
                                        Details
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--color-muted); padding: 28px;">
                                No undelivered orders.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="pagination-bar">
                <span>Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</span>
                <div class="pagination-links">
                    <a href="{{ $orders->previousPageUrl() ?? '#' }}" class="page-btn {{ $orders->onFirstPage() ? 'disabled' : '' }}">Prev</a>
                    <a href="{{ $orders->nextPageUrl() ?? '#' }}" class="page-btn {{ $orders->hasMorePages() ? '' : 'disabled' }}">Next</a>
                </div>
            </div>
        @endif
    </div>
@endsection
