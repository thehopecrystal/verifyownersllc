<?php

namespace Tests\Feature;

use App\Models\NotificationPreference;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\KycStatusChanged;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    use RefreshDatabase;

    private function configureTermii(): void
    {
        Setting::set('sms_provider', 'termii', 'sms');
        Setting::set('termii_sender_id', 'VerifyOwners', 'sms');
        Setting::setEncrypted('termii_api_key', 'TL-test-key-123', 'sms');
    }

    public function test_send_delivers_message_to_termii_when_configured(): void
    {
        $this->configureTermii();
        Http::fake(['api.termii.com/*' => Http::response(['ok' => true], 200)]);

        $result = app(SmsService::class)->send('+2348012345678', 'VerifyOwners: test message');

        $this->assertTrue($result);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.termii.com/api/sms/send'
                && $request['to'] === '+2348012345678'
                && $request['sms'] === 'VerifyOwners: test message'
                && $request['api_key'] === 'TL-test-key-123'
                && $request['from'] === 'VerifyOwners';
        });
    }

    public function test_send_is_a_noop_when_not_configured(): void
    {
        Http::fake();

        $result = app(SmsService::class)->send('+2348012345678', 'hello');

        $this->assertFalse($result);
        Http::assertNothingSent();
    }

    public function test_send_returns_false_when_the_provider_fails(): void
    {
        $this->configureTermii();
        Http::fake(['api.termii.com/*' => Http::response(['message' => 'error'], 500)]);

        $this->assertFalse(app(SmsService::class)->send('+2348012345678', 'hello'));
    }

    public function test_notification_channel_sends_sms_for_opted_in_users(): void
    {
        $this->configureTermii();
        Http::fake(['api.termii.com/*' => Http::response(['ok' => true], 200)]);

        $user = User::factory()->create(['phone' => '+2348012345678']);
        NotificationPreference::getForUser($user->id, 'kyc')->update(['sms_enabled' => true]);

        $user->notify(new KycStatusChanged('verified'));

        Http::assertSent(fn ($request) => str_contains($request['sms'] ?? '', 'KYC verification was approved'));
    }

    public function test_notification_channel_skips_users_without_sms_opt_in(): void
    {
        $this->configureTermii();
        Http::fake();

        $user = User::factory()->create(['phone' => '+2348012345678']);
        // Default preference: sms_enabled = false

        $user->notify(new KycStatusChanged('verified'));

        Http::assertNothingSent();
    }

    public function test_notification_channel_skips_users_without_a_phone(): void
    {
        $this->configureTermii();
        Http::fake();

        $user = User::factory()->create(['phone' => null]);
        NotificationPreference::getForUser($user->id, 'kyc')->update(['sms_enabled' => true]);

        $user->notify(new KycStatusChanged('verified'));

        Http::assertNothingSent();
    }

    public function test_via_includes_sms_only_for_opted_in_users(): void
    {
        $user = User::factory()->create(['phone' => '+2348012345678']);
        $notification = new KycStatusChanged('verified');

        $this->assertSame(['database', 'mail'], $notification->via($user));

        NotificationPreference::getForUser($user->id, 'kyc')->update(['sms_enabled' => true]);
        $this->assertSame(['database', 'mail', 'sms'], $notification->via($user));
    }
}
