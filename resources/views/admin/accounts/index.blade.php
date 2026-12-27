@extends('layouts.admin')

@section('title', 'Accounts')
@section('page_title', 'Accounts Management')

@push('styles')
<style>
    .toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
    }

    .bulk-bar {
        display: none;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        margin-bottom: 14px;
        border-radius: 10px;
        background-color: rgba(46, 48, 53, 0.65);
        border: 1px solid var(--color-hairline);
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
        max-width: 320px;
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

    .filter-select {
        height: 40px;
        padding: 0 12px;
        border-radius: 10px;
        background-color: var(--color-surface);
        border: 1px solid var(--color-hairline);
        color: var(--color-ink);
        font-family: 'Inter', sans-serif;
        font-size: 13px;
        font-weight: 600;
        outline: none;
        cursor: pointer;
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

    .btn-primary:disabled,
    .btn-bulk:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }

    .btn-bulk {
        height: 34px;
        padding: 0 12px;
        border: none;
        border-radius: 8px;
        background-color: var(--color-secondary);
        color: var(--color-on-primary);
        font-family: 'Inter', sans-serif;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-bulk:hover {
        opacity: 0.92;
    }

    .toolbar-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    @media (max-width: 640px) {
        .toolbar {
            flex-direction: column;
            align-items: stretch;
        }
        .search-form {
            width: 100%;
        }
        .search-input-wrap {
            flex: 1 1 100%;
            max-width: 100%;
        }
        .toolbar-actions {
            width: 100%;
        }
        .toolbar-actions .btn-primary,
        .toolbar-actions .btn-bulk {
            flex: 1;
            justify-content: center;
        }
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

    .account-text {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 13px;
        font-weight: 600;
        color: var(--color-ink);
    }

    .copy-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    .copy-icon-btn {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        border: 1px solid var(--color-hairline);
        background-color: var(--color-surface);
        color: var(--color-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: color 0.15s ease, background-color 0.15s ease;
    }

    .copy-icon-btn:hover {
        color: var(--color-ink);
        background-color: #383b42;
    }

    .copy-tooltip {
        position: absolute;
        bottom: calc(100% + 6px);
        left: 50%;
        transform: translateX(-50%) translateY(4px);
        background-color: var(--color-primary);
        color: var(--color-on-primary);
        font-size: 10px;
        font-weight: 700;
        padding: 3px 7px;
        border-radius: 6px;
        white-space: nowrap;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.15s ease, transform 0.15s ease;
        z-index: 20;
    }

    .copy-tooltip.show {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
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

    .badge-used {
        background-color: rgba(0, 117, 255, 0.16);
        color: #60a5fa;
    }

    .badge-expired {
        background-color: rgba(245, 158, 11, 0.16);
        color: #fbbf24;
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

    .btn-icon.danger {
        color: #f87171;
        border-color: rgba(239, 68, 68, 0.25);
    }

    .btn-icon.danger:hover {
        background-color: rgba(239, 68, 68, 0.15);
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

    /* Modals */
    .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.72);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        z-index: 100;
    }

    .modal-backdrop.open {
        display: flex;
    }

    .modal-card {
        width: 100%;
        max-width: 440px;
        max-height: 90dvh;
        overflow-y: auto;
        background-color: var(--color-surface-card);
        border: 1px solid var(--color-hairline);
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 24px 64px rgba(0, 0, 0, 0.7);
    }

    .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 18px;
    }

    .modal-title {
        font-size: 17px;
        font-weight: 800;
    }

    .modal-close {
        background: transparent;
        border: none;
        color: var(--color-muted);
        font-size: 20px;
        cursor: pointer;
        line-height: 1;
    }

    .form-group {
        margin-bottom: 14px;
    }

    .form-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--color-ink);
        margin-bottom: 6px;
    }

    .form-input {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        border-radius: 10px;
        background-color: var(--color-surface);
        border: 1px solid var(--color-hairline);
        color: var(--color-ink);
        font-family: 'Inter', sans-serif;
        font-size: 13px;
        outline: none;
    }

    .form-input:focus {
        border-color: var(--color-primary);
    }

    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 20px;
    }

    .btn-danger {
        height: 40px;
        padding: 0 16px;
        border: none;
        border-radius: 10px;
        background-color: #dc2626;
        color: #ffffff;
        font-family: 'Inter', sans-serif;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }

    .btn-danger:hover {
        background-color: #ef4444;
    }

    .badge-unused {
        background-color: rgba(0, 178, 75, 0.16);
        color: #4ade80;
    }

    .value-cell {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .row-checkbox {
        width: 16px;
        height: 16px;
        accent-color: var(--color-primary);
        cursor: pointer;
    }

    .label-row {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: 0 10px;
    }

    .sample-link {
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #60a5fa;
    }

    .sample-link:hover {
        color: var(--color-ink);
    }

    .form-hint {
        margin-top: 6px;
        font-size: 12px;
        line-height: 1.5;
        color: var(--color-muted);
    }

    .form-input[readonly] {
        color: var(--color-muted);
        cursor: default;
    }

    .form-input[type="file"] {
        padding: 9px 12px;
    }

    .form-input[type="datetime-local"] {
        color-scheme: dark;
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
            <form action="{{ route('admin.accounts.index') }}" method="GET" class="search-form">
                <div class="search-input-wrap">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input type="text" name="search" value="{{ $search }}" class="search-input" placeholder="Search by user ID..." aria-label="Search by user ID">
                </div>

                <select name="status" class="filter-select" aria-label="Filter by status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="unused" @selected($status === 'unused')>Unused</option>
                    <option value="used" @selected($status === 'used')>Used</option>
                    <option value="expired" @selected($status === 'expired')>Expired</option>
                </select>

                <button type="submit" class="btn-secondary">Search</button>

                @if ($search !== '' || $status !== '')
                    <a href="{{ route('admin.accounts.index') }}" class="btn-secondary">Reset</a>
                @endif
            </form>

            <div class="toolbar-actions">
                <button type="button" class="btn-bulk" id="openImportModal">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <path d="m17 8-5-5-5 5" />
                        <path d="M12 3v12" />
                    </svg>
                    <span>Upload CSV</span>
                </button>

                <button type="button" class="btn-primary" id="openAddModal">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14" />
                        <path d="M12 5v14" />
                    </svg>
                    <span>Add Account</span>
                </button>
            </div>
        </div>

        <div class="bulk-bar" id="bulkBar">
            <span style="font-size: 13px; font-weight: 700; color: var(--color-ink);">
                <span id="selectedCount">0</span> account(s) selected
            </span>

            <button type="button" class="btn-danger" id="bulkDeleteBtn" style="height: 34px; font-size: 12px;">
                Delete Selected
            </button>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="selectAllAccounts" class="row-checkbox" aria-label="Select all accounts">
                        </th>
                        <th>Lot</th>
                        <th>User ID</th>
                        <th>Password</th>
                        <th>Expired At</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>
                                <input type="checkbox" class="account-checkbox row-checkbox" value="{{ $account->id }}" aria-label="Select {{ $account->userid }}">
                            </td>
                            <td style="color: var(--color-muted); white-space: nowrap;">#{{ $account->lot_number }}</td>
                            <td>
                                <div class="value-cell">
                                    <span class="account-text">{{ $account->userid }}</span>
                                    <span class="copy-wrap">
                                        <button type="button" class="copy-icon-btn copy-btn" data-copy="{{ $account->userid }}" title="Copy user ID" aria-label="Copy user ID">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="14" height="14" x="8" y="8" rx="2" ry="2" />
                                                <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" />
                                            </svg>
                                        </button>
                                        <span class="copy-tooltip">Copied!</span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="value-cell">
                                    <span class="account-text password-text">••••••••</span>
                                    <button type="button" class="copy-icon-btn toggle-password-btn" data-password="{{ $account->password }}" title="Show password" aria-label="Show password" aria-pressed="false">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>
                                    <span class="copy-wrap">
                                        <button type="button" class="copy-icon-btn copy-btn" data-copy="{{ $account->password }}" title="Copy password" aria-label="Copy password">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="14" height="14" x="8" y="8" rx="2" ry="2" />
                                                <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" />
                                            </svg>
                                        </button>
                                        <span class="copy-tooltip">Copied!</span>
                                    </span>
                                </div>
                            </td>
                            <td style="color: var(--color-muted); white-space: nowrap;">
                                {{ $account->formattedExpiry('Y-m-d h:i A') }}
                            </td>
                            <td>
                                <span class="badge badge-{{ $account->status }}">{{ $account->status }}</span>
                            </td>
                            <td style="text-align: right;">
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn-icon edit-account-btn"
                                        data-id="{{ $account->id }}"
                                        data-userid="{{ $account->userid }}"
                                        data-password="{{ $account->password }}"
                                        data-expires="{{ $account->formattedExpiry('Y-m-d\TH:i') }}"
                                        data-lot="{{ $account->lot_number }}"
                                        data-status="{{ $account->status }}"
                                    >
                                        Edit
                                    </button>
                                    <button type="button" class="btn-icon danger delete-account-btn" data-id="{{ $account->id }}" data-userid="{{ $account->userid }}">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--color-muted); padding: 28px;">
                                No accounts found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($accounts->hasPages())
            <div class="pagination-bar">
                <span>Showing {{ $accounts->firstItem() }}–{{ $accounts->lastItem() }} of {{ $accounts->total() }}</span>
                <div class="pagination-links">
                    <a href="{{ $accounts->previousPageUrl() ?? '#' }}" class="page-btn {{ $accounts->onFirstPage() ? 'disabled' : '' }}">Prev</a>
                    <a href="{{ $accounts->nextPageUrl() ?? '#' }}" class="page-btn {{ $accounts->hasMorePages() ? '' : 'disabled' }}">Next</a>
                </div>
            </div>
        @endif
    </div>

    <!-- Add / Edit Account Modal -->
    <div class="modal-backdrop" id="accountModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title" id="accountModalTitle">Add Account</h3>
                <button type="button" class="modal-close" data-close="accountModal" aria-label="Close">&times;</button>
            </div>

            <form id="accountForm" action="{{ route('admin.accounts.store') }}" method="POST" autocomplete="off">
                @csrf
                <input type="hidden" name="_method" id="accountFormMethod" value="POST">

                <div class="form-group">
                    <label for="modal_lot_number" class="form-label">Lot Number (Automatic)</label>
                    <input type="text" id="modal_lot_number" class="form-input" value="{{ $nextLotNumber }}" readonly tabindex="-1">
                </div>

                <div class="form-group">
                    <label for="modal_userid" class="form-label">User ID / Email</label>
                    <input type="text" id="modal_userid" name="userid" class="form-input" maxlength="255" required>
                </div>

                <div class="form-group">
                    <label for="modal_password" class="form-label">Password</label>
                    <input type="text" id="modal_password" name="password" class="form-input" maxlength="255" required>
                </div>

                <div class="form-group">
                    <label for="modal_expires_at" class="form-label">Expired Date &amp; Time (Bangladesh time)</label>
                    <input type="datetime-local" id="modal_expires_at" name="expires_at" class="form-input" required>
                </div>

                <div class="form-group">
                    <label for="modal_status" class="form-label">Status</label>
                    <select id="modal_status" name="status" class="form-input" required>
                        <option value="unused">Unused</option>
                        <option value="used">Used</option>
                        <option value="expired">Expired</option>
                    </select>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-close="accountModal">Cancel</button>
                    <button type="submit" class="btn-primary">Save Account</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Upload CSV Modal -->
    <div class="modal-backdrop" id="importModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title">Upload Accounts CSV</h3>
                <button type="button" class="modal-close" data-close="importModal" aria-label="Close">&times;</button>
            </div>

            <form id="importForm" action="{{ route('admin.accounts.import') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="form-group">
                    <label for="import_lot_number" class="form-label">Lot Number (Automatic)</label>
                    <input type="text" id="import_lot_number" class="form-input" value="{{ $nextLotNumber }}" readonly tabindex="-1">
                </div>

                <div class="form-group">
                    <div class="label-row">
                        <label for="import_file" class="form-label">CSV File (Max 2 MB)</label>
                        <a href="data:text/csv;charset=utf-8,{{ rawurlencode("email,password\r\nuser1@example.com,password1\r\nuser2@example.com,password2\r\n") }}" download="accounts-sample.csv" class="sample-link">Download sample CSV</a>
                    </div>
                    <input type="file" id="import_file" name="file" class="form-input" accept=".csv,.txt" required>
                    <p class="form-hint">
                        The first row must be <strong>email,password</strong>. Accounts that already exist get the new password and expiry; their lot number and status stay the same, but expired accounts become unused again if the new expiry is in the future.
                    </p>
                </div>

                <div class="form-group">
                    <label for="import_expires_at" class="form-label">Expired Date &amp; Time (Bangladesh time)</label>
                    <input type="datetime-local" id="import_expires_at" name="expires_at" class="form-input" required>
                    <p class="form-hint">Applies to every account in the file.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-close="importModal">Cancel</button>
                    <button type="submit" class="btn-bulk" id="importSubmitBtn">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal-backdrop" id="deleteModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title" style="color: #f87171;">Confirm Delete</h3>
                <button type="button" class="modal-close" data-close="deleteModal" aria-label="Close">&times;</button>
            </div>

            <p style="font-size: 13px; color: var(--color-muted); line-height: 1.5;">
                Are you sure you want to delete account <strong id="deleteAccountUserid" style="color: var(--color-ink); overflow-wrap: anywhere;"></strong>? This action cannot be undone.
            </p>

            <form id="deleteForm" action="#" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-close="deleteModal">Cancel</button>
                    <button type="submit" class="btn-danger">Yes, Delete</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bulk Delete Confirmation Modal -->
    <div class="modal-backdrop" id="bulkDeleteModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3 class="modal-title" style="color: #f87171;">Confirm Bulk Delete</h3>
                <button type="button" class="modal-close" data-close="bulkDeleteModal" aria-label="Close">&times;</button>
            </div>

            <p style="font-size: 13px; color: var(--color-muted); line-height: 1.5;">
                Are you sure you want to delete <strong id="bulkDeleteCountText" style="color: var(--color-ink);"></strong> selected accounts? This action cannot be undone.
            </p>

            <form action="{{ route('admin.accounts.bulk-destroy') }}" method="POST">
                @csrf
                @method('DELETE')
                <div id="bulkDeleteInputs"></div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-close="bulkDeleteModal">Cancel</button>
                    <button type="submit" class="btn-danger">Yes, Delete Selected</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const accountForm = document.getElementById('accountForm');
            const accountFormMethod = document.getElementById('accountFormMethod');
            const accountModalTitle = document.getElementById('accountModalTitle');

            const storeUrl = @json(route('admin.accounts.store'));
            const baseUrl = @json(url('/admin/accounts'));

            function openModal(id) {
                document.getElementById(id).classList.add('open');
            }

            document.querySelectorAll('[data-close]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById(this.dataset.close).classList.remove('open');
                });
            });

            document.getElementById('openAddModal').addEventListener('click', function () {
                accountForm.reset();
                accountModalTitle.textContent = 'Add Account';
                accountForm.action = storeUrl;
                accountFormMethod.value = 'POST';
                openModal('accountModal');
            });

            document.getElementById('openImportModal').addEventListener('click', function () {
                openModal('importModal');
            });

            document.getElementById('importForm').addEventListener('submit', function () {
                const submitBtn = document.getElementById('importSubmitBtn');
                submitBtn.disabled = true;
                submitBtn.textContent = 'Uploading...';
            });

            document.querySelectorAll('.copy-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const tooltip = this.parentElement.querySelector('.copy-tooltip');
                    navigator.clipboard.writeText(this.dataset.copy).then(function () {
                        tooltip.classList.add('show');
                        setTimeout(() => tooltip.classList.remove('show'), 1200);
                    });
                });
            });

            document.querySelectorAll('.toggle-password-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const show = this.getAttribute('aria-pressed') !== 'true';
                    const label = show ? 'Hide password' : 'Show password';
                    this.parentElement.querySelector('.password-text').textContent = show ? this.dataset.password : '••••••••';
                    this.setAttribute('aria-pressed', String(show));
                    this.setAttribute('aria-label', label);
                    this.title = label;
                });
            });

            document.querySelectorAll('.edit-account-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    accountModalTitle.textContent = 'Edit Account';
                    accountForm.action = baseUrl + '/' + this.dataset.id;
                    accountFormMethod.value = 'PUT';
                    document.getElementById('modal_lot_number').value = this.dataset.lot;
                    document.getElementById('modal_userid').value = this.dataset.userid;
                    document.getElementById('modal_password').value = this.dataset.password;
                    document.getElementById('modal_expires_at').value = this.dataset.expires;
                    document.getElementById('modal_status').value = this.dataset.status;
                    openModal('accountModal');
                });
            });

            document.querySelectorAll('.delete-account-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('deleteAccountUserid').textContent = this.dataset.userid;
                    document.getElementById('deleteForm').action = baseUrl + '/' + this.dataset.id;
                    openModal('deleteModal');
                });
            });

            // Bulk select & delete
            const selectAll = document.getElementById('selectAllAccounts');
            const checkboxes = Array.from(document.querySelectorAll('.account-checkbox'));

            function updateBulkState() {
                const count = checkboxes.filter(cb => cb.checked).length;
                document.getElementById('selectedCount').textContent = count;
                document.getElementById('bulkBar').style.display = count > 0 ? 'flex' : 'none';
                selectAll.checked = count > 0 && count === checkboxes.length;
            }

            selectAll.addEventListener('change', function () {
                checkboxes.forEach(cb => { cb.checked = selectAll.checked; });
                updateBulkState();
            });

            checkboxes.forEach(function (cb) {
                cb.addEventListener('change', updateBulkState);

                const row = cb.closest('tr');
                row.style.cursor = 'pointer';
                row.addEventListener('click', function (e) {
                    if (e.target.closest('button, a, input') || window.getSelection().toString() !== '') return;
                    cb.checked = !cb.checked;
                    updateBulkState();
                });
            });

            document.getElementById('bulkDeleteBtn').addEventListener('click', function () {
                const checked = checkboxes.filter(cb => cb.checked);
                const container = document.getElementById('bulkDeleteInputs');
                container.replaceChildren(...checked.map(function (cb) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = cb.value;
                    return input;
                }));
                document.getElementById('bulkDeleteCountText').textContent = checked.length;
                openModal('bulkDeleteModal');
            });
        })();
    </script>
@endsection
