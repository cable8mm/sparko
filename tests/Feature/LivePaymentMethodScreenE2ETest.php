<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cable8mm\LaravelPortone\Models\BillingKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;
use Workbench\App\Models\User;

class LivePaymentMethodScreenE2ETest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'Authorization' => 'PortOne '.(string) config('portone.api_secret'),
            'Accept' => 'application/json',
        ];
    }

    private function issue(string $customerId): string
    {
        $response = Http::withHeaders($this->headers())->post('https://api.portone.io/billing-keys', [
            'channelKey' => config('sparko.e2e_channel_key'),
            'customer' => [
                'id' => $customerId,
                'name' => ['full' => '포트원'],
                'phoneNumber' => '010-0000-1234',
                'email' => 'test@portone.io',
            ],
            'method' => ['card' => ['credential' => [
                'number' => '4673090000000032',
                'expiryYear' => '30',
                'expiryMonth' => '12',
                'birthOrBusinessRegistrationNumber' => '900101',
                'passwordTwoDigits' => '00',
            ]]],
        ])->throw();

        return (string) $response->json('billingKeyInfo.billingKey');
    }

    #[Group('live')]
    public function test_the_screen_completion_path_confirms_a_live_issued_key(): void
    {
        if (config('sparko.live_billing_key_e2e') !== '1' || blank(config('portone.api_secret')) || blank(config('sparko.e2e_channel_key'))) {
            $this->markTestSkipped('Set SPARKO_LIVE_BILLING_KEY_E2E=1, PORTONE_API_SECRET and PORTONE_E2E_CHANNEL_KEY to run the live payment-method screen test.');
        }

        $this->withoutVite();
        config()->set('portone.store_id', 'sparko-e2e-store');
        config()->set('portone.billing_channel_key', config('sparko.e2e_channel_key'));

        $user = User::factory()->create();

        $prepare = $this->actingAs($user)->postJson(route('sparko.payment-method.prepare', $user), ['purpose' => 'enroll']);
        $prepare->assertOk()->assertJsonPath('billingKeyMethod', 'CARD');

        $record = BillingKey::query()->where('issue_id', $prepare->json('issueId'))->firstOrFail();
        $plainKey = $this->issue($record->customer_id);

        try {
            $this->actingAs($user)
                ->get(route('sparko.payment-method.completed', [$user, $record->issue_id]).'?billingKey='.rawurlencode($plainKey))
                ->assertRedirect(route('sparko.portal', $user));

            $this->assertSame('ISSUED', $record->fresh()->status);

            $this->actingAs($user)->get(route('sparko.payment-method.show', $user))
                ->assertOk()
                ->assertSee('등록됨')
                ->assertSee('카드 교체');
        } finally {
            Http::withHeaders($this->headers())->delete('https://api.portone.io/billing-keys/'.rawurlencode($plainKey));
        }
    }
}
