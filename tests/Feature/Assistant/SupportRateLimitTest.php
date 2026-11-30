<?php

namespace Tests\Feature\Assistant;

use App\Models\User;
use App\Support\ApiAbilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsCheckoutData;
use Tests\Concerns\FakesAnthropic;
use Tests\TestCase;

/**
 * Límite 'support': 10 mensajes por minuto por usuario, con el mismo
 * contador para el widget web y la API.
 */
class SupportRateLimitTest extends TestCase
{
    use BuildsCheckoutData;
    use FakesAnthropic;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableAssistant();
        $this->fakeAnthropicAlways($this->anthropicText('Ok.'));
    }

    protected function token(User $user): string
    {
        return $user->createToken('test', ApiAbilities::for($user), now()->addDay())->plainTextToken;
    }

    public function test_the_api_allows_ten_messages_a_minute(): void
    {
        $token = $this->token($this->makeCustomer());

        for ($i = 0; $i < 10; $i++) {
            $this->withToken($token)->postJson('/api/v1/support/messages', ['message' => "Hola {$i}"])->assertOk();
        }

        $this->withToken($token)->postJson('/api/v1/support/messages', ['message' => 'Uno más'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'too_many_requests')
            ->assertHeader('Retry-After');

        Http::assertSentCount(10);
    }

    public function test_the_web_answers_429_as_json_for_the_widget(): void
    {
        $user = $this->makeCustomer();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->postJson('/support/messages', ['message' => "Hola {$i}"])->assertOk();
        }

        $this->actingAs($user)->postJson('/support/messages', ['message' => 'Uno más'])
            ->assertStatus(429)
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['message']);
    }

    public function test_web_and_api_share_the_counter(): void
    {
        $user = $this->makeCustomer();
        $token = $this->token($user);

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($user)->postJson('/support/messages', ['message' => "Web {$i}"])->assertOk();
        }

        $this->app['auth']->forgetGuards();

        for ($i = 0; $i < 4; $i++) {
            $this->withToken($token)->postJson('/api/v1/support/messages', ['message' => "App {$i}"])->assertOk();
        }

        $this->withToken($token)->postJson('/api/v1/support/messages', ['message' => 'Uno más'])->assertStatus(429);
    }

    public function test_each_user_has_their_own_counter(): void
    {
        $first = $this->makeCustomer();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($first)->postJson('/support/messages', ['message' => "Hola {$i}"])->assertOk();
        }

        $this->actingAs($this->makeCustomer())->postJson('/support/messages', ['message' => 'Hola'])->assertOk();
    }
}
