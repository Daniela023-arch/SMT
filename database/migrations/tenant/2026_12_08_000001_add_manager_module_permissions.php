<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('users', function (Blueprint $table): void { foreach (['compras', 'reportes', 'personal', 'cortes'] as $modulo) $table->boolean('puede_ver_'.$modulo)->default(true); }); }
    public function down(): void { Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['puede_ver_compras', 'puede_ver_reportes', 'puede_ver_personal', 'puede_ver_cortes'])); }
};
