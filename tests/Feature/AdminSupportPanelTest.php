<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\SupportConversation;
use App\Notifications\SupportEscalatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCheckoutData;
use Tests\Concerns\PassesAdminTwoFactor;
use Tests\TestCase;

/**
 * /admin/support: solo super-admin y soporte (support.view), detrás del
 * guard del panel y el 2FA; solo conversaciones escaladas; abrir una queda
 * auditado; el texto se muestra escapado; contador en la barra.
 */
class AdminSupportPanelTest extends TestCase
{
    use BuildsCheckoutData;
    use PassesAdminTwoFactor;
    use RefreshDatabase;

    protected function as(string $role): static
    {
        return $this->actingAsAdmin(Admin::factory()->role($role)->create());
    }

    protected function escalated(array $attributes = []): SupportConversation
    {
        $conversation = SupportConversation::create($attributes + [
            'user_id' => $this->makeCustomer()->id,
            'channel' => 'web',
            'status' => SupportConversation::ESCALATED,
            'escalated_at' => now(),
            'escalation_reason' => 'payment_issue',
            'escalation_summary' => 'Cobro duplicado del pedido ORD-1.',
            'messages_count' => 1,
        ]);
        $conversation->messages()->create(['role' => 'user', 'content' => 'Me cobraron dos veces']);
        $conversation->messages()->create(['role' => 'assistant', 'content' => 'Tu caso pasó a una persona.']);

        return $conversation;
    }

    public function test_only_super_admin_and_support_open_the_section(): void
    {
        $conversation = $this->escalated();

        foreach (['super-admin', 'soporte'] as $role) {
            $this->as($role)->get('/admin/support')->assertOk()->assertSee('#'.$conversation->id);
            $this->as($role)->get("/admin/support/{$conversation->id}")->assertOk()->assertSee('Me cobraron dos veces');
        }

        foreach (['finanzas', 'operaciones'] as $role) {
            $this->as($role)->get('/admin/support')->assertForbidden();
            $this->as($role)->get("/admin/support/{$conversation->id}")->assertForbidden();
        }
    }

    public function test_guests_storefront_users_and_admins_without_2fa_are_kept_out(): void
    {
        $conversation = $this->escalated();

        $this->get('/admin/support')->assertRedirect(route('admin.login'));
        $this->actingAs($this->makeCustomer())->get("/admin/support/{$conversation->id}")->assertRedirect(route('admin.login'));

        $this->app['auth']->forgetGuards();
        $this->actingAs(Admin::factory()->role('soporte')->create(), 'admin')
            ->get('/admin/support')->assertRedirect(route('admin.two-factor.challenge'));
    }

    public function test_only_escalated_conversations_are_listed_or_shown(): void
    {
        $escalated = $this->escalated();
        $open = SupportConversation::create(['user_id' => $this->makeCustomer()->id, 'channel' => 'api', 'status' => 'open']);

        $this->as('soporte')->get('/admin/support')->assertOk()
            ->assertSee(route('admin.support.show', $escalated->id), false)
            ->assertDontSee(route('admin.support.show', $open->id), false);

        $this->as('soporte')->get("/admin/support/{$open->id}")->assertNotFound();
    }

    public function test_the_list_filters_by_reason(): void
    {
        $payment = $this->escalated();
        $account = $this->escalated(['escalation_reason' => 'account_access']);

        $this->as('soporte')->get('/admin/support?reason=account_access')->assertOk()
            ->assertSee(route('admin.support.show', $account->id), false)
            ->assertDontSee(route('admin.support.show', $payment->id), false);
    }

    public function test_opening_a_conversation_is_audited(): void
    {
        $conversation = $this->escalated();
        $admin = Admin::factory()->role('soporte')->create();

        $this->actingAsAdmin($admin)->get("/admin/support/{$conversation->id}")->assertOk();

        $log = AdminAuditLog::where('action', 'support.conversation_viewed')->sole();
        $this->assertSame($admin->id, $log->admin_id);
        $this->assertSame($conversation->id, (int) $log->subject_id);
        $this->assertStringNotContainsString('Me cobraron', json_encode($log->toArray()));
    }

    public function test_conversation_text_is_shown_escaped(): void
    {
        $conversation = $this->escalated();
        $conversation->messages()->create(['role' => 'user', 'content' => '<script>alert("x")</script>']);

        $this->as('soporte')->get("/admin/support/{$conversation->id}")->assertOk()
            ->assertDontSee('<script>alert("x")</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_the_nav_shows_the_section_and_its_counter_only_to_whom_can_see_it(): void
    {
        $support = Admin::factory()->role('soporte')->create();
        $conversation = $this->escalated();
        $support->notify(new SupportEscalatedNotification($conversation));

        $this->actingAsAdmin($support)->get('/admin/shops')->assertOk()
            ->assertSee(route('admin.support.index'), false)
            ->assertSee(__('Conversaciones escaladas sin revisar'));

        // Abrir la lista marca los avisos: el contador desaparece.
        $this->actingAsAdmin($support)->get('/admin/support')->assertOk();
        $this->assertSame(0, $support->unreadNotifications()->count());
        $this->actingAsAdmin($support)->get('/admin/shops')->assertOk()
            ->assertDontSee(__('Conversaciones escaladas sin revisar'));

        $this->as('finanzas')->get('/admin/settlements')->assertOk()
            ->assertDontSee(route('admin.support.index'), false);
    }
}
