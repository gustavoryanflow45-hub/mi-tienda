<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Escalamiento de una conversación del asistente a una persona del equipo
 * de soporte (status = 'escalated'): cuándo, por qué motivo y el resumen que
 * escribió el modelo para quien la atienda. Todo nullable: las conversaciones
 * que no se escalan quedan igual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_conversations', function (Blueprint $table) {
            $table->timestamp('escalated_at')->nullable()->after('last_message_at');
            $table->string('escalation_reason', 30)->nullable()->after('escalated_at');
            $table->string('escalation_summary', 500)->nullable()->after('escalation_reason');

            $table->index(['status', 'escalated_at']);
        });
    }

    public function down(): void
    {
        Schema::table('support_conversations', function (Blueprint $table) {
            $table->dropIndex(['status', 'escalated_at']);
            $table->dropColumn(['escalated_at', 'escalation_reason', 'escalation_summary']);
        });
    }
};
