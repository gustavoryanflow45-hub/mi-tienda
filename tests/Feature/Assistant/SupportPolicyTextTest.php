<?php

namespace Tests\Feature\Assistant;

use App\Services\Assistant\Tools\GetStorePolicyTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\Concerns\BuildsCheckoutData;
use Tests\TestCase;

/**
 * El texto que el asistente puede leer (políticas y system prompt) es solo
 * información pública: sin claves, configuración, correos internos ni rutas
 * del panel. Y la herramienta de políticas no toca la base de datos.
 */
class SupportPolicyTextTest extends TestCase
{
    use BuildsCheckoutData;
    use RefreshDatabase;

    /** El único correo publicado en las páginas de políticas del sitio. */
    private const PUBLIC_EMAIL = 'soporte@gustore.com';

    /** @return array<string, string> nombre → texto */
    protected function assistantTexts(): array
    {
        return [
            'policies.es' => file_get_contents(config('assistant.policies.es')),
            'policies.en' => file_get_contents(config('assistant.policies.en')),
            'system_prompt' => file_get_contents(config('assistant.system_prompt')),
        ];
    }

    public function test_both_languages_cover_exactly_the_tool_topics(): void
    {
        $tool = new GetStorePolicyTool;

        $this->assertSame(GetStorePolicyTool::TOPICS, array_keys($tool->sections('es')));
        $this->assertSame(GetStorePolicyTool::TOPICS, array_keys($tool->sections('en')));

        foreach (['es', 'en'] as $locale) {
            foreach ($tool->sections($locale) as $topic => $text) {
                $this->assertGreaterThan(100, mb_strlen($text), "{$locale}.{$topic} está casi vacía");
            }
        }
    }

    public function test_the_texts_carry_no_internal_data(): void
    {
        $forbidden = [
            'sk-ant', 'sk_live', 'sk_test', 'pk_live', 'pk_test', 'whsec_', 'Bearer ',
            'ANTHROPIC_', 'STRIPE_', 'PAYPHONE_', 'FCM_', 'APP_KEY', 'ADMIN_', '.env',
            '/admin', '127.0.0.1', 'localhost', 'storage/app', 'php artisan',
            'password_hash', 'personal_access_tokens', 'user_id',
        ];

        // Valores reales de la configuración, si los hay en este entorno.
        foreach (['app.key', 'assistant.api_key', 'services.stripe.secret', 'services.stripe.key', 'services.payphone.token', 'services.payphone.store_id'] as $key) {
            if (filled(config($key))) {
                $forbidden[] = (string) config($key);
            }
        }

        $panel = trim((string) config('admin.path'), '/');
        if ($panel !== '' && $panel !== 'admin') {
            $forbidden[] = '/'.$panel;
        }
        if (filled(config('admin.domain'))) {
            $forbidden[] = (string) config('admin.domain');
        }

        foreach ($this->assistantTexts() as $name => $text) {
            foreach ($forbidden as $needle) {
                $this->assertStringNotContainsStringIgnoringCase($needle, $text, "{$name} contiene «{$needle}»");
            }

            preg_match_all('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $text, $emails);
            $this->assertSame([], array_values(array_diff(array_unique($emails[0]), [self::PUBLIC_EMAIL])), "{$name} tiene correos no públicos");

            // Sin números de comisión ni de configuración que cambian por entorno.
            $this->assertDoesNotMatchRegularExpression('/\b\d+(\.\d+)?\s?%/', $text, "{$name} cita un porcentaje");
        }
    }

    public function test_the_public_email_is_the_one_on_the_policy_pages(): void
    {
        $this->assertStringContainsString(self::PUBLIC_EMAIL, file_get_contents(resource_path('views/pages/policy.blade.php')));
    }

    public function test_the_tool_answers_in_the_request_locale_with_spanish_as_fallback(): void
    {
        $tool = new GetStorePolicyTool;
        $user = $this->makeCustomer();

        app()->setLocale('en');
        $this->assertStringContainsString('30 calendar days', $tool->handle($user, ['topic' => 'returns']));

        app()->setLocale('pt');
        $this->assertStringContainsString('30 días calendario', $tool->handle($user, ['topic' => 'returns']));
    }

    public function test_the_tool_rejects_unknown_topics_and_never_touches_the_database(): void
    {
        $tool = new GetStorePolicyTool;
        $user = $this->makeCustomer();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $text = $tool->handle($user, ['topic' => 'payments']);
        $this->assertSame([], DB::getQueryLog());
        $this->assertStringStartsWith('<store_policy topic="payments">', $text);

        $this->expectException(InvalidArgumentException::class);
        $tool->handle($user, ['topic' => 'secrets']);
    }

    public function test_the_tool_definition_is_strict_and_matches_the_topics(): void
    {
        $definition = (new GetStorePolicyTool)->definition();

        $this->assertSame('get_store_policy', $definition['name']);
        $this->assertTrue($definition['strict']);
        $this->assertFalse($definition['input_schema']['additionalProperties']);
        $this->assertSame(['topic'], $definition['input_schema']['required']);
        $this->assertSame(GetStorePolicyTool::TOPICS, $definition['input_schema']['properties']['topic']['enum']);
    }
}
