<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('seller_automations', function (Blueprint $table) {
        $table->boolean('moderation_blocked')->default(false);
    }); }
    public function down(): void { Schema::table('seller_automations', fn (Blueprint $table) => $table->dropColumn('moderation_blocked')); }
};
