<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.accounts.index'))->assertRedirect(route('login'));
    }

    public function test_resellers_cannot_access_accounts(): void
    {
        $this->actingAs($this->createUser('reseller'));

        $this->get(route('admin.accounts.index'))->assertForbidden();
        $this->importCsv("email,password\na@example.com,secret\n")->assertForbidden();
        $this->assertDatabaseEmpty('accounts');
    }

    public function test_admin_can_search_and_filter_accounts(): void
    {
        Account::factory()->create(['userid' => 'match@example.com', 'status' => 'used', 'expires_at' => '2020-01-01 00:00:00']);
        Account::factory()->create(['userid' => 'match-unused@example.com']);
        Account::factory()->create(['userid' => 'other@example.com', 'status' => 'used']);

        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.accounts.index', ['search' => 'match', 'status' => 'used']))
            ->assertOk()
            ->assertSee('match@example.com')
            ->assertSee('2020-01-01 06:00 AM')
            ->assertDontSee('match-unused@example.com')
            ->assertDontSee('other@example.com');
    }

    public function test_admin_can_add_an_account_with_expiry_converted_from_dhaka_time(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->post(route('admin.accounts.store'), $this->formData(['userid' => 'New@Example.com']))
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('accounts', [
            'userid' => 'new@example.com',
            'password' => 'secret',
            'expires_at' => '2027-01-31 12:30:00',
            'status' => 'unused',
        ]);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidFormData')]
    public function test_invalid_accounts_are_rejected(array $overrides, string $field): void
    {
        Account::factory()->create(['userid' => 'taken@example.com']);

        $this->actingAs($this->createUser('admin'))
            ->post(route('admin.accounts.store'), $this->formData($overrides))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('accounts', 1);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function invalidFormData(): array
    {
        return [
            'duplicate user ID in another case' => [['userid' => 'TAKEN@example.com'], 'userid'],
            'missing password' => [['password' => ''], 'password'],
            'missing expiry' => [['expires_at' => ''], 'expires_at'],
            'unknown status' => [['status' => 'unknown'], 'status'],
        ];
    }

    public function test_admin_can_edit_an_account_keeping_its_user_id(): void
    {
        $account = Account::factory()->create(['userid' => 'same@example.com']);

        $this->actingAs($this->createUser('admin'))
            ->put(route('admin.accounts.update', $account), $this->formData([
                'userid' => 'same@example.com',
                'password' => 'changed',
                'status' => 'used',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'password' => 'changed', 'status' => 'used']);
    }

    public function test_admin_can_delete_an_account(): void
    {
        [$account, $kept] = Account::factory()->count(2)->create();

        $this->actingAs($this->createUser('admin'))
            ->delete(route('admin.accounts.destroy', $account))
            ->assertRedirect(route('admin.accounts.index'));

        $this->assertModelMissing($account);
        $this->assertModelExists($kept);
    }

    public function test_admin_can_bulk_delete_only_selected_accounts(): void
    {
        [$first, $second, $kept] = Account::factory()->count(3)->create();

        $this->actingAs($this->createUser('admin'))
            ->delete(route('admin.accounts.bulk-destroy'), ['ids' => [$first->id, $second->id]])
            ->assertSessionHas('status', '2 accounts deleted successfully.');

        $this->assertModelMissing($first);
        $this->assertModelMissing($second);
        $this->assertModelExists($kept);
    }

    public function test_csv_import_adds_new_and_updates_existing_accounts_without_changing_status(): void
    {
        Account::factory()->create(['userid' => 'old@example.com', 'password' => 'before', 'status' => 'used']);

        $this->actingAs($this->createUser('admin'));
        $this->importCsv("email,password\nOld@example.com,after\nnew@example.com,\"pa,ss\"\n")
            ->assertSessionHas('status', 'CSV imported: 1 added (Lot #2), 1 updated, 0 skipped.');

        $this->assertDatabaseCount('accounts', 2);
        $this->assertDatabaseHas('accounts', ['userid' => 'old@example.com', 'password' => 'after', 'status' => 'used', 'expires_at' => '2027-01-31 12:30:00']);
        $this->assertDatabaseHas('accounts', ['userid' => 'new@example.com', 'password' => 'pa,ss', 'status' => 'unused', 'expires_at' => '2027-01-31 12:30:00']);
    }

    public function test_csv_import_accepts_excel_bom_semicolons_and_reordered_columns(): void
    {
        $this->actingAs($this->createUser('admin'));
        $this->importCsv("\xEF\xBB\xBFPassword;Note;Email\r\nsecret;x;a@example.com\r\n")->assertSessionHasNoErrors();

        $this->assertDatabaseHas('accounts', ['userid' => 'a@example.com', 'password' => 'secret']);
    }

    public function test_csv_import_skips_invalid_rows_and_keeps_the_last_duplicate(): void
    {
        $this->actingAs($this->createUser('admin'));
        $this->importCsv("email,password\na@example.com,first\n,nouser\nb@example.com,\n\nA@example.com,last\n")
            ->assertSessionHas('status', 'CSV imported: 1 added (Lot #1), 0 updated, 3 skipped.');

        $this->assertDatabaseCount('accounts', 1);
        $this->assertDatabaseHas('accounts', ['userid' => 'a@example.com', 'password' => 'last']);
    }

    public function test_csv_import_handles_more_rows_than_one_batch(): void
    {
        $lines = array_map(fn (int $number): string => "user{$number}@example.com,pass{$number}", range(1, 501));

        $this->actingAs($this->createUser('admin'));
        $this->importCsv("email,password\n".implode("\n", $lines))
            ->assertSessionHas('status', 'CSV imported: 501 added (Lot #1), 0 updated, 0 skipped.');

        $this->assertDatabaseCount('accounts', 501);
    }

    public function test_csv_import_with_a_future_expiry_makes_expired_accounts_unused(): void
    {
        $this->travelTo('2027-01-01 00:00:00');
        Account::factory()->create(['userid' => 'renewed@example.com', 'status' => 'expired']);
        Account::factory()->create(['userid' => 'untouched@example.com', 'status' => 'expired']);

        $this->actingAs($this->createUser('admin'));
        $this->importCsv("email,password\nrenewed@example.com,secret\n")->assertSessionHasNoErrors();

        $this->assertDatabaseHas('accounts', ['userid' => 'renewed@example.com', 'status' => 'unused']);
        $this->assertDatabaseHas('accounts', ['userid' => 'untouched@example.com', 'status' => 'expired']);
    }

    public function test_csv_import_with_a_past_expiry_keeps_expired_accounts_expired(): void
    {
        $this->travelTo('2027-03-01 00:00:00');
        Account::factory()->create(['userid' => 'old@example.com', 'status' => 'expired']);

        $this->actingAs($this->createUser('admin'));
        $this->importCsv("email,password\nold@example.com,secret\n")->assertSessionHasNoErrors();

        $this->assertDatabaseHas('accounts', ['userid' => 'old@example.com', 'status' => 'expired']);
    }

    public function test_scheduler_expires_accounts_once_their_expiry_time_is_reached(): void
    {
        $this->travelTo('2027-01-31 12:30:00');
        $unused = Account::factory()->create(['expires_at' => '2027-01-31 12:30:00']);
        $used = Account::factory()->create(['expires_at' => '2027-01-31 12:29:00', 'status' => 'used']);
        $active = Account::factory()->create(['expires_at' => '2027-01-31 12:31:00']);

        $this->artisan('accounts:expire')->assertSuccessful();

        $this->assertSame('expired', $unused->refresh()->status);
        $this->assertSame('expired', $used->refresh()->status);
        $this->assertSame('unused', $active->refresh()->status);
    }

    public function test_each_single_add_or_csv_import_gets_the_next_lot_number(): void
    {
        Account::factory()->create(['userid' => 'old@example.com', 'lot_number' => 4]);
        $this->actingAs($this->createUser('admin'));

        $this->post(route('admin.accounts.store'), $this->formData(['userid' => 'single@example.com', 'lot_number' => '99']));
        $this->importCsv("email,password\nold@example.com,x\na@example.com,x\nb@example.com,x\n");
        $this->importCsv("email,password\nold@example.com,y\n")
            ->assertSessionHas('status', 'CSV imported: 0 added, 1 updated, 0 skipped.');
        $this->post(route('admin.accounts.store'), $this->formData(['userid' => 'last@example.com']));

        $this->assertSame([
            'old@example.com' => 4,
            'single@example.com' => 5,
            'a@example.com' => 6,
            'b@example.com' => 6,
            'last@example.com' => 7,
        ], Account::orderBy('id')->pluck('lot_number', 'userid')->all());
    }

    public function test_editing_an_account_keeps_its_lot_number(): void
    {
        $account = Account::factory()->create(['lot_number' => 3]);

        $this->actingAs($this->createUser('admin'))
            ->put(route('admin.accounts.update', $account), $this->formData(['lot_number' => '99']))
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $account->refresh()->lot_number);
    }

    #[DataProvider('unusableCsv')]
    public function test_unusable_csv_is_rejected(string $contents): void
    {
        $this->actingAs($this->createUser('admin'));
        $this->importCsv($contents)->assertSessionHasErrors('file');

        $this->assertDatabaseEmpty('accounts');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unusableCsv(): array
    {
        return [
            'missing header' => ["a@example.com,secret\n"],
            'no valid rows' => ["email,password\n,\n"],
        ];
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => "{$role}@example.com",
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function importCsv(string $contents): TestResponse
    {
        return $this->post(route('admin.accounts.import'), [
            'file' => UploadedFile::fake()->createWithContent('accounts.csv', $contents),
            'expires_at' => '2027-01-31T18:30',
        ]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function formData(array $overrides = []): array
    {
        return [
            'userid' => 'new@example.com',
            'password' => 'secret',
            'expires_at' => '2027-01-31T18:30',
            'status' => 'unused',
            ...$overrides,
        ];
    }
}
