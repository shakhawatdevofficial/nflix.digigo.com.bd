<?php

namespace Tests\Feature;

use App\Jobs\SendAccountDeliveryJob;
use App\Mail\AccountDeliveredMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Account;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AccountDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_claiming_a_coupon_emails_an_account_from_the_oldest_lot(): void
    {
        Mail::fake();
        $newerLot = Account::factory()->create(['lot_number' => 2, 'expires_at' => now()->addDay()]);
        $olderLot = Account::factory()->create(['lot_number' => 1, 'expires_at' => now()->addMonth()]);

        $this->claimCoupon('customer@example.com')->assertOk()->assertJson(['success' => true]);

        $order = Order::sole();
        $this->assertSame($olderLot->id, $order->account_id);
        $this->assertSame('delivered', $order->status);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame('used', $olderLot->refresh()->status);
        $this->assertSame('unused', $newerLot->refresh()->status);
        $this->assertSame('used', Coupon::sole()->status);
        Mail::assertSent(AccountDeliveredMail::class, fn (AccountDeliveredMail $mail): bool => $mail->hasTo('customer@example.com'));
        Mail::assertNotSent(OrderStatusUpdatedMail::class);
    }

    public function test_a_later_lot_is_used_when_earlier_lots_have_no_deliverable_account(): void
    {
        Mail::fake();
        $this->freezeSecond();
        Account::factory()->create(['lot_number' => 1, 'status' => 'used']);
        Account::factory()->create(['lot_number' => 1, 'status' => 'expired']);
        Account::factory()->create(['lot_number' => 2, 'expires_at' => now()->addHours(2)->subSecond()]);
        $exactlyTwoHours = Account::factory()->create(['lot_number' => 3, 'expires_at' => now()->addHours(2)]);

        $this->claimCoupon()->assertOk();

        $this->assertSame($exactlyTwoHours->id, Order::sole()->account_id);
    }

    public function test_two_claims_receive_different_accounts(): void
    {
        Mail::fake();
        Account::factory()->count(2)->create();

        $this->claimCoupon()->assertOk();
        $this->claimCoupon()->assertOk();

        $this->assertCount(2, Order::pluck('account_id')->filter()->unique());
    }

    public function test_a_claim_without_stock_waits_and_is_listed_as_not_delivered(): void
    {
        Mail::fake();

        $this->claimCoupon('waiting@example.com')->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('orders', ['email' => 'waiting@example.com', 'status' => 'processing', 'account_id' => null]);
        Mail::assertSent(OrderStatusUpdatedMail::class);
        Mail::assertNotSent(AccountDeliveredMail::class);

        Order::factory()->create(['email' => 'done@example.com', 'status' => 'delivered']);
        $this->actingAsAdmin()
            ->get(route('admin.orders.not-delivered'))
            ->assertOk()
            ->assertSee('waiting@example.com')
            ->assertSee('No Account Available')
            ->assertDontSee('done@example.com');
    }

    public function test_adding_one_account_delivers_to_the_oldest_waiting_order(): void
    {
        Mail::fake();
        [$first, $second] = Order::factory()->count(2)->create();

        $this->actingAsAdmin()
            ->post(route('admin.accounts.store'), [
                'userid' => 'new@example.com',
                'password' => 'secret',
                'expires_at' => $this->expiryInput(),
                'status' => 'unused',
            ])
            ->assertSessionHas('status', 'Account created successfully (Lot #1). 1 pending order(s) are being delivered.');

        $this->assertSame('delivered', $first->refresh()->status);
        $this->assertSame('processing', $second->refresh()->status);
    }

    public function test_csv_import_delivers_only_orders_that_qualify(): void
    {
        Mail::fake();
        $legacy = Order::factory()->withoutAutoDelivery()->create();
        $cancelled = Order::factory()->create(['status' => 'cancelled']);
        $waiting = Order::factory()->count(2)->create();

        $this->actingAsAdmin()
            ->post(route('admin.accounts.import'), [
                'file' => UploadedFile::fake()->createWithContent('a.csv', "email,password\na@example.com,x\nb@example.com,x\nc@example.com,x\nd@example.com,x\n"),
                'expires_at' => $this->expiryInput(),
            ])
            ->assertSessionHas('status', 'CSV imported: 4 added (Lot #1), 0 updated, 0 skipped. 2 pending order(s) are being delivered.');

        $waiting->each(fn (Order $order) => $this->assertSame('delivered', $order->refresh()->status));
        $this->assertNull($legacy->refresh()->account_id);
        $this->assertNull($cancelled->refresh()->account_id);
        $this->assertSame(2, Account::where('status', 'unused')->count());
    }

    public function test_admin_can_deliver_an_existing_order_by_hand(): void
    {
        Mail::fake();
        $legacy = Order::factory()->withoutAutoDelivery()->create();
        $this->actingAsAdmin();

        $this->post(route('admin.orders.deliver', $legacy))
            ->assertSessionHasErrors(['order' => 'No unused account with at least 2 hours of validity is available.']);

        Account::factory()->create();
        $this->post(route('admin.orders.deliver', $legacy))->assertSessionHasNoErrors();

        $this->assertSame('delivered', $legacy->refresh()->status);
    }

    #[DataProvider('finishedStatuses')]
    public function test_finished_orders_cannot_be_delivered_again(string $status): void
    {
        Mail::fake();
        $account = Account::factory()->create();
        $order = Order::factory()->create(['status' => $status]);

        $this->actingAsAdmin()
            ->post(route('admin.orders.deliver', $order))
            ->assertSessionHasErrors('order');

        $this->assertSame('unused', $account->refresh()->status);
        Mail::assertNothingSent();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function finishedStatuses(): array
    {
        return ['delivered' => ['delivered'], 'cancelled' => ['cancelled']];
    }

    public function test_admin_created_processing_order_receives_an_account(): void
    {
        Mail::fake();
        Account::factory()->create();
        $coupon = Coupon::factory()->create();

        $this->actingAsAdmin()
            ->post(route('admin.orders.store'), [
                'name' => 'Customer',
                'email' => 'customer@example.com',
                'phone' => '01712345678',
                'coupon_code' => $coupon->code,
                'status' => 'processing',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('delivered', Order::sole()->status);
    }

    public function test_failed_email_is_listed_and_resending_keeps_the_same_account(): void
    {
        Mail::fake();
        $account = Account::factory()->create(['status' => 'used']);
        $spare = Account::factory()->create();
        $order = Order::factory()->for($account)->create();

        (new SendAccountDeliveryJob($order))->failed(new RuntimeException('SMTP down'));

        $this->actingAsAdmin()->get(route('admin.orders.not-delivered'))->assertSee('Email Failed');
        $this->post(route('admin.orders.deliver', $order))->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertSame($account->id, $order->account_id);
        $this->assertNull($order->delivery_failed_at);
        $this->assertSame('unused', $spare->refresh()->status);
    }

    public function test_resending_replaces_an_account_that_is_about_to_expire(): void
    {
        Mail::fake();
        $expiring = Account::factory()->create(['status' => 'used', 'expires_at' => now()->addHour()]);
        $replacement = Account::factory()->create();
        $order = Order::factory()->for($expiring)->deliveryFailed()->create();

        $this->actingAsAdmin()->post(route('admin.orders.deliver', $order))->assertSessionHasNoErrors();

        $this->assertSame($replacement->id, $order->refresh()->account_id);
    }

    public function test_queued_email_is_not_sent_when_the_order_was_cancelled(): void
    {
        Mail::fake();
        $order = Order::factory()->for(Account::factory())->create(['status' => 'cancelled']);

        SendAccountDeliveryJob::dispatch($order);

        Mail::assertNothingSent();
        $this->assertSame('cancelled', $order->refresh()->status);
    }

    public function test_queued_email_is_not_sent_when_the_account_has_expired(): void
    {
        Mail::fake();
        $order = Order::factory()->for(Account::factory()->state(['expires_at' => now()->subMinute()]))->create();

        SendAccountDeliveryJob::dispatch($order);

        Mail::assertNothingSent();
        $this->assertNotNull($order->refresh()->delivery_failed_at);
    }

    public function test_queued_job_does_not_contain_the_account_password(): void
    {
        $order = Order::factory()->for(Account::factory()->state(['password' => 'TopSecret123']))->create();
        $order->load('account');

        $this->assertStringNotContainsString('TopSecret123', serialize(new SendAccountDeliveryJob($order)));
    }

    public function test_email_shows_escaped_credentials_and_expiry_in_bangladesh_time(): void
    {
        $account = Account::factory()->create([
            'userid' => 'account@example.com',
            'password' => 'p<b>&1',
            'expires_at' => '2027-01-31 12:30:00',
        ]);
        $order = Order::factory()->for($account)->create();

        $mail = new AccountDeliveredMail($order);

        $mail->assertHasSubject('Your Digigo Subscription — ORD-'.str_pad($order->id, 4, '0', STR_PAD_LEFT));
        $mail->assertSeeInHtml('account@example.com');
        $mail->assertSeeInHtml('p<b>&1');
        $mail->assertSeeInHtml('31 Jan 2027, 06:30 PM');
        $mail->assertFrom(config('mail.from.address'), 'Digigo');
        $mail->assertSeeInHtml('Thank you for purchasing a subscription from');
        $mail->assertSeeInHtml('alt="Netflix"', false);
    }

    public function test_order_details_show_the_delivered_account(): void
    {
        $order = Order::factory()->for(Account::factory()->state(['userid' => 'netflix@example.com']))->create();

        $this->actingAsAdmin()->get(route('admin.orders.show', $order))->assertOk()->assertSee('netflix@example.com');
    }

    public function test_resellers_cannot_view_or_deliver_waiting_orders(): void
    {
        Queue::fake([SendAccountDeliveryJob::class]);
        Account::factory()->create();
        $order = Order::factory()->create();
        $this->actingAs($this->createUser('reseller'));

        $this->get(route('admin.orders.not-delivered'))->assertForbidden();
        $this->post(route('admin.orders.deliver', $order))->assertForbidden();

        Queue::assertNotPushed(SendAccountDeliveryJob::class);
    }

    private function claimCoupon(string $email = 'customer@example.com'): TestResponse
    {
        return $this->postJson(route('order.claim'), [
            'code' => Coupon::factory()->create()->code,
            'name' => 'Test Customer',
            'phone' => '01712345678',
            'email' => $email,
        ]);
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs($this->createUser('admin'));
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

    private function expiryInput(): string
    {
        return now()->addMonth()->format('Y-m-d\TH:i');
    }
}
