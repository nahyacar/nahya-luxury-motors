<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\SaleThankYou;
use App\Services\SaleService;
use App\Services\Sms\SmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class SaleThankYouTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Sales Admin',
            'email' => 'thankyou.admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function car(array $overrides = []): Car
    {
        $brand = Brand::firstOrCreate(
            ['name' => 'ThankYouBrand'],
            ['slug' => 'thank-you-brand', 'country' => 'Germany']
        );

        return Car::create(array_merge([
            'brand_id' => $brand->id,
            'stock_no' => 'NLM-TY-'.uniqid(),
            'title' => 'Mercedes-Benz S 580',
            'year' => 2024,
            'price' => 950000,
            'mileage' => 1000,
            'transmission' => 'automatic',
            'fuel_type' => 'petrol',
            'body_type' => 'sedan',
            'color' => 'Black',
            'condition' => 'used',
            'status' => 'available',
        ], $overrides));
    }

    private function customer(array $overrides = []): Customer
    {
        return Customer::create(array_merge([
            'full_name' => 'Yossi Cohen',
            'email' => 'yossi@example.com',
            'phone' => '050-123-4567',
        ], $overrides));
    }

    private function payload(Customer $customer, Car $car): array
    {
        return [
            'car_id' => $car->id,
            'customer_id' => $customer->id,
            'sale_price' => 950000,
            'discount' => 50000,
            'payments' => [
                ['method' => 'cash', 'amount' => 900000],
            ],
        ];
    }

    private function sell(?Customer $customer = null, ?Car $car = null): Sale
    {
        return app(SaleService::class)->createSale(
            $this->payload($customer ?? $this->customer(), $car ?? $this->car()),
            $this->admin()->id
        );
    }

    public function test_thank_you_notification_is_sent_after_a_sale(): void
    {
        Notification::fake();

        $customer = $this->customer();
        $sale = $this->sell($customer);

        Notification::assertSentTo($customer, SaleThankYou::class, function (SaleThankYou $notification) use ($sale) {
            return $notification->sale->is($sale);
        });
    }

    public function test_no_notification_is_sent_when_the_feature_is_disabled(): void
    {
        Notification::fake();
        config()->set('showroom.sale_thank_you', false);

        $this->sell();

        Notification::assertNothingSent();
    }

    public function test_mail_and_sms_channels_follow_the_customer_details(): void
    {
        $customer = $this->customer();
        $sale = $this->sell($customer);

        $channels = (new SaleThankYou($sale))->via($customer);

        $this->assertContains('mail', $channels);
        $this->assertContains(SmsChannel::class, $channels);

        $withoutEmail = $this->customer(['email' => null, 'phone' => '052-111-2222']);
        $channels = (new SaleThankYou($sale))->via($withoutEmail);

        $this->assertNotContains('mail', $channels);
        $this->assertContains(SmsChannel::class, $channels);
    }

    public function test_sms_channel_sends_an_international_thank_you_text(): void
    {
        $customer = $this->customer();
        $sale = $this->sell($customer);

        $gateway = new class implements SmsGateway
        {
            /** @var array<int, array{to: string, message: string}> */
            public array $sent = [];

            public function send(string $to, string $message): void
            {
                $this->sent[] = ['to' => $to, 'message' => $message];
            }
        };

        $this->app->instance(SmsGateway::class, $gateway);

        $customer->notify(new SaleThankYou($sale, [SmsChannel::class]));

        $this->assertCount(1, $gateway->sent);
        $this->assertSame('+972501234567', $gateway->sent[0]['to']);
        $this->assertStringContainsString('Nahya Luxury Motors', $gateway->sent[0]['message']);
        $this->assertStringContainsString('Mercedes-Benz S 580', $gateway->sent[0]['message']);
        $this->assertStringContainsString('תודה שרכשת', $gateway->sent[0]['message']);
    }

    public function test_an_sms_failure_does_not_break_the_sale(): void
    {
        $gateway = new class implements SmsGateway
        {
            public function send(string $to, string $message): void
            {
                throw new RuntimeException('gateway down');
            }
        };

        $this->app->instance(SmsGateway::class, $gateway);

        $sale = $this->sell();

        $this->assertTrue($sale->exists);
    }

    public function test_admin_can_resend_the_thank_you_email_for_a_sale(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $sale = app(SaleService::class)->createSale(
            $this->payload($customer, $this->car()),
            $admin->id
        );

        Notification::fake();

        $this->actingAs($admin)
            ->post(route('admin.sales.thank-you', $sale))
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertSentToTimes($customer, SaleThankYou::class, 1);
        Notification::assertSentTo(
            $customer,
            SaleThankYou::class,
            fn (SaleThankYou $notification) => $notification->only === ['mail']
                && $notification->sale->is($sale)
        );
    }

    public function test_resending_requires_the_customer_email(): void
    {
        $admin = $this->admin();
        $customer = $this->customer(['email' => null]);
        $sale = app(SaleService::class)->createSale(
            $this->payload($customer, $this->car()),
            $admin->id
        );

        Notification::fake();

        $this->actingAs($admin)
            ->post(route('admin.sales.thank-you', $sale))
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.flash.thank_you_no_email'));

        Notification::assertNothingSent();
    }

    public function test_resending_reports_when_email_delivery_is_not_configured(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $sale = app(SaleService::class)->createSale(
            $this->payload($customer, $this->car()),
            $admin->id
        );

        Notification::fake();
        config()->set('mail.default', 'log');

        $this->actingAs($admin)
            ->post(route('admin.sales.thank-you', $sale))
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.flash.mail_not_configured'));

        Notification::assertNothingSent();
    }

    public function test_thank_you_email_contains_the_purchase_details(): void
    {
        $customer = $this->customer();
        $sale = $this->sell($customer);

        $html = view('emails.sale-thank-you', [
            'sale' => $sale,
            'customerName' => $customer->full_name,
        ])->render();

        $this->assertStringContainsString($customer->full_name, $html);
        $this->assertStringContainsString($sale->invoice_no, $html);
        $this->assertStringContainsString('Mercedes-Benz S 580', $html);
        $this->assertStringContainsString(money($sale->total_amount), $html);
        $this->assertStringContainsString('תודה שנתת בנו אמון', $html);
        $this->assertStringContainsString('החשבונית הרשמית מצורפת', $html);
        $this->assertStringContainsString(brand_asset_url('light'), $html);
        $this->assertStringContainsString('Nahya Luxury Motors', $html);
        $this->assertStringNotContainsString('شكرًا', $html);

        $text = view('emails.sale-thank-you-text', [
            'sale' => $sale,
            'customerName' => $customer->full_name,
        ])->render();

        $this->assertStringContainsString($customer->full_name, $text);
        $this->assertStringContainsString('Mercedes-Benz S 580', $text);
        $this->assertStringContainsString('תודה שנתת בנו אמון', $text);
        $this->assertStringNotContainsString('شكرًا', $text);
    }
}
