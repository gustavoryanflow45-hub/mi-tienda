<?php

namespace Tests\Feature\Assistant;

use App\Models\SupportConversation;
use App\Models\SupportMessage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCheckoutData;
use Tests\TestCase;

/**
 * Conservación de las conversaciones del asistente: `model:prune` borra las
 * abiertas sin mensajes desde hace assistant.retention_days y las escaladas
 * desde hace assistant.escalated_retention_days, con sus mensajes; 0
 * desactiva cada caso; --pretend no borra nada; está programado a diario.
 */
class SupportRetentionTest extends TestCase
{
    use BuildsCheckoutData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['assistant.retention_days' => 90, 'assistant.escalated_retention_days' => 365]);
    }

    protected function conversation(array $attributes): SupportConversation
    {
        $conversation = new SupportConversation(['user_id' => $this->makeCustomer()->id, 'channel' => 'web']);
        $conversation->timestamps = false;
        $conversation->forceFill($attributes + ['status' => 'open', 'created_at' => now(), 'updated_at' => now()])->save();

        $conversation->messages()->create(['role' => 'user', 'content' => 'Hola']);
        $conversation->messages()->create(['role' => 'assistant', 'content' => 'Hola, ¿en qué te ayudo?']);

        return $conversation;
    }

    protected function prune(bool $pretend = false): void
    {
        $this->artisan('model:prune', array_filter([
            '--model' => [SupportConversation::class],
            '--pretend' => $pretend,
        ]))->assertSuccessful();
    }

    public function test_old_conversations_go_with_their_messages_and_recent_ones_stay(): void
    {
        $oldOpen = $this->conversation(['last_message_at' => now()->subDays(91)]);
        $recentOpen = $this->conversation(['last_message_at' => now()->subDays(89)]);
        // Creada hace mucho pero con mensajes recientes: se conserva.
        $activeOpen = $this->conversation(['created_at' => now()->subYear(), 'last_message_at' => now()->subDay()]);
        // Sin last_message_at: cuenta la creación.
        $neverAnswered = $this->conversation(['created_at' => now()->subDays(100), 'last_message_at' => null]);
        $oldEscalated = $this->conversation(['status' => 'escalated', 'escalated_at' => now()->subDays(366), 'last_message_at' => now()->subDays(366)]);
        // Escalada hace 200 días: más que las abiertas, menos que su plazo.
        $escalated = $this->conversation(['status' => 'escalated', 'escalated_at' => now()->subDays(200), 'last_message_at' => now()->subDays(200)]);

        $this->prune();

        $this->assertEqualsCanonicalizing(
            [$recentOpen->id, $activeOpen->id, $escalated->id],
            SupportConversation::pluck('id')->all()
        );
        $this->assertSame(0, SupportMessage::whereIn('support_conversation_id', [$oldOpen->id, $neverAnswered->id, $oldEscalated->id])->count());
        $this->assertSame(6, SupportMessage::count());
    }

    public function test_zero_disables_each_kind(): void
    {
        $oldOpen = $this->conversation(['last_message_at' => now()->subYears(2)]);
        $oldEscalated = $this->conversation(['status' => 'escalated', 'escalated_at' => now()->subYears(2)]);

        config(['assistant.retention_days' => 0]);
        $this->prune();
        $this->assertTrue(SupportConversation::whereKey($oldOpen->id)->exists());
        $this->assertFalse(SupportConversation::whereKey($oldEscalated->id)->exists());

        $again = $this->conversation(['status' => 'escalated', 'escalated_at' => now()->subYears(2)]);
        config(['assistant.retention_days' => 0, 'assistant.escalated_retention_days' => 0]);
        $this->prune();
        $this->assertSame(2, SupportConversation::count());
        $this->assertTrue(SupportConversation::whereKey($again->id)->exists());
    }

    public function test_pretend_deletes_nothing(): void
    {
        $this->conversation(['last_message_at' => now()->subYear()]);

        $this->prune(pretend: true);

        $this->assertSame(1, SupportConversation::count());
        $this->assertSame(2, SupportMessage::count());
    }

    public function test_the_purge_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'model:prune') && str_contains($event->command, 'SupportConversation'));

        $this->assertNotNull($event, 'model:prune de SupportConversation no está programado');
        $this->assertSame('0 0 * * *', $event->expression);
    }
}
