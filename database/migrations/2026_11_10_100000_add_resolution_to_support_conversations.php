<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cierre de un caso escalado desde el panel (status = 'resolved'): cuándo y
 * qué cuenta del panel lo marcó. resolved_by queda en null si esa cuenta se
 * borra; el registro de auditoría conserva quién fue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_conversations', function (Blueprint $table) {
            $table->timestamp('resolved_at')->nullable()->after('escalation_summary');
            $table->foreignId('resolved_by')->nullable()->after('resolved_at')->constrained('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('support_conversations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropColumn('resolved_at');
        });
    }
};
