<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\AccountDeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private AccountDeliveryService $accountDelivery) {}

    /**
     * Display a paginated, searchable list of accounts.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');

        $accounts = Account::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('userid', 'like', "%{$search}%");
            })
            ->when(in_array($status, ['unused', 'used', 'expired'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $nextLotNumber = Account::nextLotNumber();

        return view('admin.accounts.index', compact('accounts', 'search', 'status', 'nextLotNumber'));
    }

    /**
     * Store a newly created account.
     */
    public function store(Request $request): RedirectResponse
    {
        $account = Account::create([
            ...$this->validateAccount($request),
            'lot_number' => Account::nextLotNumber(),
        ]);

        return redirect()->route('admin.accounts.index')
            ->with('status', "Account created successfully (Lot #{$account->lot_number}).".$this->deliverPendingOrders());
    }

    /**
     * Update an existing account.
     */
    public function update(Request $request, Account $account): RedirectResponse
    {
        $account->update($this->validateAccount($request, $account));

        return redirect()->route('admin.accounts.index')->with('status', 'Account updated successfully.'.$this->deliverPendingOrders());
    }

    /**
     * Import accounts from a CSV file, applying one expiry time to every row.
     *
     * All accounts added by one file share the next lot number. Existing accounts get
     * the new password and expiry but keep their lot number and status,
     * except expired accounts, which become unused again when the new expiry is in the future.
     */
    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'extensions:csv,txt', 'mimes:csv,txt', 'max:2048'],
            'expires_at' => ['required', 'date_format:Y-m-d\TH:i'],
        ]);

        [$rows, $skipped] = $this->readCsv($validated['file']);

        $expiresAt = $this->parseExpiry($validated['expires_at']);
        $lotNumber = Account::nextLotNumber();
        $updated = 0;

        DB::transaction(function () use ($rows, $expiresAt, $lotNumber, &$updated) {
            foreach (array_chunk($rows, 500) as $chunk) {
                $updated += Account::whereIn('userid', array_column($chunk, 'userid'))->count();

                Account::upsert(
                    array_map(fn (array $row): array => [
                        ...$row,
                        'lot_number' => $lotNumber,
                        'expires_at' => $expiresAt,
                        'status' => 'unused',
                    ], $chunk),
                    ['userid'],
                    ['password', 'expires_at', 'updated_at'],
                );

                if ($expiresAt->isFuture()) {
                    Account::whereIn('userid', array_column($chunk, 'userid'))
                        ->where('status', 'expired')
                        ->update(['status' => 'unused']);
                }
            }
        });

        $added = count($rows) - $updated;
        $lotLabel = $added > 0 ? " (Lot #{$lotNumber})" : '';

        return redirect()->route('admin.accounts.index')
            ->with('status', "CSV imported: {$added} added{$lotLabel}, {$updated} updated, {$skipped} skipped.".$this->deliverPendingOrders());
    }

    /**
     * Delete an account.
     */
    public function destroy(Account $account): RedirectResponse
    {
        $account->delete();

        return redirect()->route('admin.accounts.index')->with('status', 'Account deleted successfully.');
    }

    /**
     * Delete multiple selected accounts in bulk.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:accounts,id'],
        ]);

        $count = Account::whereIn('id', $validated['ids'])->delete();

        return redirect()->route('admin.accounts.index')->with('status', "{$count} accounts deleted successfully.");
    }

    /**
     * Deliver the available accounts to waiting orders and describe the result.
     */
    private function deliverPendingOrders(): string
    {
        $delivered = $this->accountDelivery->deliverPending();

        return $delivered > 0 ? " {$delivered} pending order(s) are being delivered." : '';
    }

    /**
     * Validate the add / edit form and convert the expiry time to UTC.
     *
     * @return array{userid: string, password: string, expires_at: Carbon, status: string}
     */
    private function validateAccount(Request $request, ?Account $account = null): array
    {
        if (is_string($request->input('userid'))) {
            $request->merge(['userid' => mb_strtolower($request->input('userid'))]);
        }

        $validated = $request->validate([
            'userid' => ['required', 'string', 'max:255', Rule::unique('accounts', 'userid')->ignore($account?->id)],
            'password' => ['required', 'string', 'max:255'],
            'expires_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'status' => ['required', Rule::in(['unused', 'used', 'expired'])],
        ], attributes: ['userid' => 'user ID', 'expires_at' => 'expired date & time']);

        $validated['expires_at'] = $this->parseExpiry($validated['expires_at']);

        return $validated;
    }

    /**
     * Convert an expiry time entered in the display timezone to UTC.
     */
    private function parseExpiry(string $value): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d\TH:i', $value, Account::DISPLAY_TIMEZONE)->utc();
    }

    /**
     * Read the email and password columns from an uploaded CSV file.
     *
     * @return array{0: list<array{userid: string, password: string}>, 1: int} Unique valid rows and the skipped row count.
     *
     * @throws ValidationException
     */
    private function readCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($handle));
        $separator = substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';

        $header = array_map(
            fn (?string $column): string => strtolower(trim((string) $column)),
            str_getcsv($headerLine, $separator, '"', ''),
        );
        $emailIndex = array_search('email', $header, true);
        $passwordIndex = array_search('password', $header, true);

        if ($emailIndex === false || $passwordIndex === false) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => 'The first row of the CSV must contain "email" and "password" columns.',
            ]);
        }

        $rows = [];
        $skipped = 0;

        while (($line = fgetcsv($handle, null, $separator, '"', '')) !== false) {
            if ($line === [null]) {
                continue;
            }

            $email = trim((string) ($line[$emailIndex] ?? ''));
            $password = trim((string) ($line[$passwordIndex] ?? ''));

            if (! $this->isImportable($email) || ! $this->isImportable($password)) {
                $skipped++;

                continue;
            }

            $userid = mb_strtolower($email);

            if (isset($rows[$userid])) {
                $skipped++;
            }

            $rows[$userid] = ['userid' => $userid, 'password' => $password];
        }

        fclose($handle);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'The CSV does not contain any valid accounts.',
            ]);
        }

        return [array_values($rows), $skipped];
    }

    /**
     * Determine whether a CSV value can be stored.
     */
    private function isImportable(string $value): bool
    {
        return $value !== '' && mb_check_encoding($value, 'UTF-8') && mb_strlen($value) <= 255;
    }
}
