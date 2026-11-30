<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\SupportConversation;
use App\Support\AdminPermissions;
use App\Support\ApiAbilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\Concerns\BuildsCheckoutData;
use Tests\Concerns\FakesAnthropic;
use Tests\Concerns\PassesAdminTwoFactor;
use Tests\TestCase;

/**
 * Marcar como resuelto un caso escalado: solo con support.resolve, solo
 * desde 'escalated' y una vez, auditado; la lista separa pendientes y
 * resueltos; la conversación sigue cerrada para el asistente; la purga la
 * trata como escalada.
 */
class AdminSupportResolveTest extends TestCase
{
    use BuildsCheckoutData;
    use FakesAnthropic;
    use PassesAdminTwoFactor;
    use RefreshDatabase;

    protected function escalated(array $attributes = []): SupportConversation
    {
        $conversation = SupportConversation::create($attributes + [
            'user_id' => $this->makeCustomer()->id,
            'channel' => 'web',
            'status' => SupportConversation::ESCALATED,
            'escalated_at' => now(),
            'escalation_reason' => 'order_problem',
            'messages_count' => 1,
        ]);
        $conversation->messages()->create(['role' => 'user', 'content' => 'Mi pedido no llegó']);

        return $conversation;
    }

    public function test_support_marks_a_case_as_resolved_and_it_is_audited(): void
    {
        $admin = Admin::factory()->role('soporte')->create();
        $conversation = $this->escalated();

        $this->actingAsAdmin($admin)->post("/admin/support/{$conversation->id}/resolve")
            ->assertRedirect(route('admin.support.show', $conversation->id))
            ->assertSessionHas('success');

        $conversation->refresh();
        $this->assertSame(SupportConversation::RESOLVED, $conversation->status);
        $this->assertSame($admin->id, $conversation->resolved_by);
        $this->assertNotNull($conversation->resolved_at);

        $log = AdminAuditLog::where('action', 'support.resolved')->sole();
        $this->assertSame($admin->id, $log->admin_id);
        $this->assertSame($conversation->id, (int) $log->subject_id);
        $this->assertSame(['reason' => 'order_problem'], $log->meta);

        $this->actingAsAdmin($admin)->get("/admin/support/{$conversation->id}")->assertOk()
            ->assertSee($admin->name)
            ->assertDontSee(route('admin.support.resolve', $conversation->id), false);
    }

    public function test_resolving_twice_changes_nothing_the_second_time(): void
    {
        $first = Admin::factory()->role('soporte')->create();
        $second = Admin::factory()->role('super-admin')->create();
        $conversation = $this->escalated();

        $this->actingAsAdmin($first)->post("/admin/support/{$conversation->id}/resolve")->assertSessionHas('success');
        $this->actingAsAdmin($second)->post("/admin/support/{$conversation->id}/resolve")
            ->assertSessionHas('warning', 'Este caso ya estaba marcado como resuelto.');

        $this->assertSame($first->id, $conversation->fresh()->resolved_by);
        $this->assertSame(1, AdminAuditLog::where('action', 'support.resolved')->count());
    }

    public function test_only_accounts_with_support_resolve_can_resolve(): void
    {
        $conversation = $this->escalated();

        foreach (['finanzas', 'operaciones'] as $role) {
            $this->actingAsAdmin(Admin::factory()->role($role)->create())
                ->post("/admin/support/{$conversation->id}/resolve")->assertForbidden();
        }

        // Una cuenta que ve los casos pero no los resuelve: 403 y sin botón.
        Role::findOrCreate('lectura-soporte', AdminPermissions::GUARD)->syncPermissions(['support.view']);
        $reader = Admin::factory()->role('lectura-soporte')->create();
        $this->actingAsAdmin($reader)->post("/admin/support/{$conversation->id}/resolve")->assertForbidden();
        $this->actingAsAdmin($reader)->get("/admin/support/{$conversation->id}")->assertOk()
            ->assertDontSee(route('admin.support.resolve', $conversation->id), false)
            ->assertSee(__('Solo lectura'));

        $this->app['auth']->forgetGuards();
        $this->flushSession()->post("/admin/support/{$conversation->id}/resolve")->assertRedirect(route('admin.login'));

        $this->assertSame(SupportConversation::ESCALATED, $conversation->fresh()->status);
        $this->assertSame(0, AdminAuditLog::where('action', 'support.resolved')->count());
    }

    public function test_a_conversation_that_was_never_escalated_cannot_be_resolved(): void
    {
        $open = SupportConversation::create(['user_id' => $this->makeCustomer()->id, 'channel' => 'api', 'status' => 'open']);

        $this->actingAsAdmin(Admin::factory()->role('soporte')->create())
            ->post("/admin/support/{$open->id}/resolve")->assertNotFound();

        $this->assertSame('open', $open->fresh()->status);
    }

    public function test_the_list_separates_pending_and_resolved_cases(): void
    {
        $pending = $this->escalated();
        $resolved = $this->escalated(['status' => SupportConversation::RESOLVED, 'resolved_at' => now()]);
        $admin = Admin::factory()->role('soporte')->create();

        $this->actingAsAdmin($admin)->get('/admin/support')->assertOk()
            ->assertSee(route('admin.support.show', $pending->id), false)
            ->assertDontSee(route('admin.support.show', $resolved->id), false);

        $this->actingAsAdmin($admin)->get('/admin/support?status=resolved')->assertOk()
            ->assertSee(route('admin.support.show', $resolved->id), false)
            ->assertDontSee(route('admin.support.show', $pending->id), false);

        $this->actingAsAdmin($admin)->get('/admin/support?status=all')->assertOk()
            ->assertSee(route('admin.support.show', $pending->id), false)
            ->assertSee(route('admin.support.show', $resolved->id), false);

        $this->actingAsAdmin($admin)->get("/admin/support/{$resolved->id}")->assertOk();
    }

    public function test_a_resolved_conversation_stays_closed_for_the_assistant(): void
    {
        $this->enableAssistant();
        $buyer = $this->makeCustomer();
        $resolved = $this->escalated(['user_id' => $buyer->id, 'status' => SupportConversation::RESOLVED, 'resolved_at' => now()]);
        $token = $buyer->createToken('test', ApiAbilities::for($buyer), now()->addDay())->plainTextToken;

        $this->withToken($token)->withHeader('Accept-Language', 'es')
            ->postJson('/api/v1/support/messages', ['message' => 'Hola', 'conversation_id' => $resolved->id])
            ->assertStatus(422)
            ->assertJsonPath('code', 'business_rule')
            ->assertJsonPath('message', 'El equipo de soporte ya atendió esta conversación. Si tienes otra consulta, empieza una nueva.');

        Http::assertNothingSent();
    }

    public function test_resolved_cases_are_purged_with_the_escalated_period(): void
    {
        config(['assistant.retention_days' => 90, 'assistant.escalated_retention_days' => 365]);
        $old = $this->escalated(['status' => SupportConversation::RESOLVED, 'escalated_at' => now()->subDays(400), 'resolved_at' => now()->subDays(390)]);
        // Resuelta hace poco pero escalada hace más de un año: el plazo cuenta desde el escalamiento.
        $lateResolved = $this->escalated(['status' => SupportConversation::RESOLVED, 'escalated_at' => now()->subDays(370), 'resolved_at' => now()->subDay()]);
        $recent = $this->escalated(['status' => SupportConversation::RESOLVED, 'escalated_at' => now()->subDays(100), 'resolved_at' => now()->subDays(99)]);

        $this->artisan('model:prune', ['--model' => [SupportConversation::class]])->assertSuccessful();

        $this->assertSame([$recent->id], SupportConversation::pluck('id')->all());
        $this->assertFalse(SupportConversation::whereKey([$old->id, $lateResolved->id])->exists());
    }
}
