<?php

namespace Tests\Feature\Assistant;

use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\SupportConversation;
use App\Models\User;
use App\Notifications\SupportEscalatedNotification;
use App\Services\Assistant\Tools\EscalateToHumanTool;
use App\Support\ApiAbilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCheckoutData;
use Tests\Concerns\FakesAnthropic;
use Tests\TestCase;

/**
 * Escalamiento a una persona: la conversación cambia de estado solo si la
 * respuesta se guarda, el cliente ve una confirmación fija, avisa solo a
 * quien tiene support.view, se audita sin texto, respeta el tope diario y
 * la conversación escalada ya no admite mensajes.
 */
class SupportEscalationTest extends TestCase
{
    use BuildsCheckoutData;
    use FakesAnthropic;
    use RefreshDatabase;

    private const URL = '/api/v1/support/messages';

    private const CONFIRMATION = 'Tu caso pasó a una persona del equipo de soporte, que te escribirá al correo de tu cuenta. Esta conversación queda cerrada.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableAssistant();
        Notification::fake();
    }

    protected function api(User $user): static
    {
        $token = $user->createToken('test', ApiAbilities::for($user), now()->addDay())->plainTextToken;

        return $this->withToken($token)->withHeader('Accept-Language', 'es');
    }

    protected function escalation(string $reason = 'payment_issue', string $summary = 'El cliente ve un cobro duplicado del pedido ORD-20261105-1A2B3C.'): array
    {
        return $this->anthropicMessage([
            ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'],
            ['type' => 'tool_use', 'id' => 'toolu_esc', 'name' => 'escalate_to_human', 'input' => ['reason' => $reason, 'summary' => $summary]],
        ], 'tool_use');
    }

    /** @return array<string, Admin> rol => admin */
    protected function admins(): array
    {
        $admins = [];
        foreach (['super-admin', 'soporte', 'finanzas', 'operaciones'] as $role) {
            $admins[$role] = Admin::factory()->role($role)->create();
        }

        return $admins;
    }

    public function test_escalating_closes_the_conversation_and_confirms_in_the_chat(): void
    {
        $admins = $this->admins();
        $buyer = $this->makeCustomer();
        $this->fakeAnthropic($this->escalation(), $this->anthropicText('Listo, lo paso al equipo.'));

        $response = $this->api($buyer)->postJson(self::URL, ['message' => 'Me cobraron dos veces texto-privado-del-cliente'])
            ->assertOk()
            ->assertJsonPath('data.status', 'escalated')
            ->assertJsonPath('data.remaining_messages', 0)
            ->assertJsonPath('data.reply', self::CONFIRMATION);

        $conversation = SupportConversation::findOrFail($response->json('data.conversation_id'));
        $this->assertSame(SupportConversation::ESCALATED, $conversation->status);
        $this->assertSame('payment_issue', $conversation->escalation_reason);
        $this->assertStringContainsString('cobro duplicado', $conversation->escalation_summary);
        $this->assertNotNull($conversation->escalated_at);
        $this->assertSame(self::CONFIRMATION, $conversation->messages->last()->content);

        // Solo quien atiende tickets: super-admin y soporte.
        Notification::assertSentTo([$admins['super-admin'], $admins['soporte']], SupportEscalatedNotification::class,
            fn ($n, array $channels) => $channels === ['database', 'mail'] && $n->conversation->is($conversation));
        Notification::assertNotSentTo([$admins['finanzas'], $admins['operaciones']], SupportEscalatedNotification::class);
        Notification::assertNotSentTo($buyer, SupportEscalatedNotification::class);

        $log = AdminAuditLog::where('action', 'support.escalated')->sole();
        $this->assertSame($buyer->id, $log->user_id);
        $this->assertNull($log->admin_id);
        $this->assertSame($conversation->id, (int) $log->subject_id);
        $this->assertSame(['reason' => 'payment_issue', 'channel' => 'api'], $log->meta);
        $this->assertStringNotContainsString('texto-privado-del-cliente', json_encode($log->toArray()));
        $this->assertStringNotContainsString('cobro duplicado', json_encode($log->toArray()));
    }

    public function test_an_escalated_conversation_accepts_no_more_messages(): void
    {
        $buyer = $this->makeCustomer();
        $escalated = SupportConversation::create([
            'user_id' => $buyer->id, 'channel' => 'api', 'status' => SupportConversation::ESCALATED,
            'escalated_at' => now(), 'escalation_reason' => 'other', 'messages_count' => 1,
        ]);

        $this->api($buyer)->postJson(self::URL, ['message' => 'Hola', 'conversation_id' => $escalated->id])
            ->assertStatus(422)
            ->assertJsonPath('code', 'business_rule');

        Http::assertNothingSent();
    }

    public function test_an_api_failure_after_the_tool_leaves_nothing_escalated(): void
    {
        $this->admins();
        $this->fakeAnthropic($this->escalation(), $this->anthropicError(500), $this->anthropicError(500));

        $this->api($this->makeCustomer())->postJson(self::URL, ['message' => 'Quiero hablar con una persona'])
            ->assertStatus(503);

        $this->assertSame(0, SupportConversation::count());
        $this->assertSame(0, AdminAuditLog::where('action', 'support.escalated')->count());
        Notification::assertNothingSent();
    }

    public function test_the_daily_limit_keeps_the_conversation_open(): void
    {
        config(['assistant.max_escalations_per_day' => 2]);
        $buyer = $this->makeCustomer();
        foreach ([now()->subHour(), now()->subMinutes(5), now()->subDay()] as $at) {
            SupportConversation::create(['user_id' => $buyer->id, 'channel' => 'web', 'status' => 'escalated', 'escalated_at' => $at]);
        }
        $this->fakeAnthropic($this->escalation(), $this->anthropicText('Escribe a soporte@gustore.com.'));

        $this->api($buyer)->postJson(self::URL, ['message' => 'Quiero hablar con una persona'])
            ->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.reply', 'Escribe a soporte@gustore.com.');

        $result = Http::recorded()[1][0]->data()['messages'][2]['content'][0];
        $this->assertTrue($result['is_error']);
        $this->assertSame(EscalateToHumanTool::LIMIT_REACHED, $result['content']);
        Notification::assertNothingSent();
    }

    public function test_yesterdays_escalations_do_not_count_toward_the_limit(): void
    {
        config(['assistant.max_escalations_per_day' => 1]);
        $buyer = $this->makeCustomer();
        SupportConversation::create(['user_id' => $buyer->id, 'channel' => 'web', 'status' => 'escalated', 'escalated_at' => now()->subDay()->endOfDay()->subMinute()]);
        $this->fakeAnthropic($this->escalation(), $this->anthropicText('Ok.'));

        $this->api($buyer)->postJson(self::URL, ['message' => 'Persona, por favor'])
            ->assertOk()
            ->assertJsonPath('data.status', 'escalated');
    }

    public function test_the_summary_is_capped_and_bad_input_goes_back_to_the_model(): void
    {
        $tool = new EscalateToHumanTool;
        $user = $this->makeCustomer();

        $tool->handle($user, ['reason' => 'other', 'summary' => str_repeat('a', 900)]);
        $this->assertLessThanOrEqual(500, mb_strlen($tool->requested()['summary']));

        foreach ([['reason' => 'refund_now', 'summary' => 'x'], ['reason' => 'other', 'summary' => '  ']] as $input) {
            try {
                (new EscalateToHumanTool)->handle($user, $input);
                $this->fail('Debía rechazarse: '.json_encode($input));
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_the_notification_carries_no_conversation_text_or_customer_data(): void
    {
        $admin = Admin::factory()->role('soporte')->create();
        $buyer = $this->makeCustomer();
        $conversation = SupportConversation::create([
            'user_id' => $buyer->id, 'channel' => 'web', 'status' => 'escalated', 'escalated_at' => now(),
            'escalation_reason' => 'order_problem', 'escalation_summary' => 'resumen-privado del caso',
        ]);
        $conversation->messages()->create(['role' => 'user', 'content' => 'mensaje-privado del cliente']);

        $notification = new SupportEscalatedNotification($conversation);
        $mail = $notification->toMail($admin);
        $text = json_encode([$notification->toArray($admin), $mail->subject, $mail->introLines, $mail->outroLines, $mail->actionUrl]);

        foreach (['resumen-privado', 'mensaje-privado', $buyer->email, $buyer->name] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
        $this->assertStringContainsString('Problema con un pedido', $text);
        $this->assertSame(route('admin.support.show', $conversation->id), $mail->actionUrl);
    }

    public function test_the_web_widget_gets_the_escalated_status(): void
    {
        $this->fakeAnthropic($this->escalation('order_problem'), $this->anthropicText('Ok.'));

        $this->actingAs($this->makeCustomer())
            ->postJson('/support/messages', ['message' => 'Mi pedido no llegó, quiero hablar con alguien'])
            ->assertOk()
            ->assertJson(['status' => 'success', 'conversation_status' => 'escalated', 'reply' => self::CONFIRMATION, 'remaining_messages' => 0]);
    }
}
