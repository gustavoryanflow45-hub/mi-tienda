<?php

namespace Tests\Feature\Assistant;

use App\Models\SupportConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsCheckoutData;
use Tests\Concerns\FakesAnthropic;
use Tests\TestCase;

/**
 * Widget del storefront: POST /support/messages con la sesión web y el
 * botón en el layout, solo con sesión y con el asistente configurado.
 */
class SupportWebTest extends TestCase
{
    use BuildsCheckoutData;
    use FakesAnthropic;
    use RefreshDatabase;

    private const URL = '/support/messages';

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableAssistant();
    }

    public function test_a_guest_is_sent_to_login(): void
    {
        $this->post(self::URL, ['message' => 'Hola'])->assertRedirect('/login');
        $this->postJson(self::URL, ['message' => 'Hola'])->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_a_logged_in_customer_gets_an_answer(): void
    {
        $this->fakeAnthropic($this->anthropicText('Puedes verlo en Mis pedidos.'));
        $user = $this->makeCustomer();

        $response = $this->actingAs($user)->postJson(self::URL, ['message' => '¿Dónde veo mi pedido?'])
            ->assertOk()
            ->assertJson(['status' => 'success', 'reply' => 'Puedes verlo en Mis pedidos.', 'remaining_messages' => 29]);

        $conversation = SupportConversation::findOrFail($response->json('conversation_id'));
        $this->assertSame('web', $conversation->channel);
        $this->assertSame($user->id, $conversation->user_id);
    }

    public function test_another_users_conversation_is_404(): void
    {
        $other = SupportConversation::create(['user_id' => $this->makeCustomer()->id, 'channel' => 'web']);

        $this->actingAs($this->makeCustomer())
            ->postJson(self::URL, ['message' => 'Hola', 'conversation_id' => $other->id])
            ->assertNotFound()
            ->assertJsonPath('status', 'error');

        Http::assertNothingSent();
    }

    public function test_a_full_conversation_is_422_with_a_message(): void
    {
        config(['assistant.max_messages' => 1]);
        $user = $this->makeCustomer();
        $full = SupportConversation::create(['user_id' => $user->id, 'channel' => 'web', 'messages_count' => 1]);

        $this->actingAs($user)->postJson(self::URL, ['message' => 'Hola', 'conversation_id' => $full->id])
            ->assertStatus(422)
            ->assertJson(['status' => 'error', 'message' => 'Esta conversación llegó al límite de mensajes. Empieza una nueva.']);
    }

    public function test_an_unavailable_assistant_is_503_with_a_message(): void
    {
        config(['assistant.api_key' => null]);

        $this->actingAs($this->makeCustomer())->postJson(self::URL, ['message' => 'Hola'])
            ->assertStatus(503)
            ->assertJsonPath('status', 'error');
    }

    public function test_the_widget_shows_only_to_logged_in_users_with_the_assistant_configured(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="sw-toggle"', false);

        $user = $this->makeCustomer();
        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('id="sw-toggle"', false)
            ->assertSee(json_encode(route('support.messages.store')), false);

        config(['assistant.api_key' => null]);
        $this->actingAs($user)->get('/')->assertOk()->assertDontSee('id="sw-toggle"', false);
    }

    public function test_the_widget_follows_the_locale(): void
    {
        $this->actingAs($this->makeCustomer())
            ->withSession(['locale' => 'en'])
            ->get('/')
            ->assertOk()
            ->assertSee('Help assistant')
            ->assertDontSee('Asistente de ayuda');
    }
}
