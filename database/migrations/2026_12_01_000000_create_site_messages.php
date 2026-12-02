<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('site_messages', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->string('title');
            $table->text('body');
            $table->string('image')->nullable();
            $table->json('buttons')->nullable();
            $table->boolean('enabled')->default(true);
            $table->string('audience')->default('all');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->json('weekdays')->nullable();
            $table->time('daily_start')->nullable();
            $table->time('daily_end')->nullable();
            $table->string('frequency')->default('session');
            $table->unsignedInteger('max_views')->default(1);
            $table->unsignedInteger('delay_seconds')->default(5);
            $table->unsignedInteger('interval_seconds')->default(60);
            $table->timestamps();
        });
        Schema::create('site_message_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_message_id')->constrained()->cascadeOnDelete();
            $table->string('viewer', 64);
            $table->unsignedInteger('views')->default(0);
            $table->dateTime('last_seen_at')->nullable();
            $table->string('visit', 64)->nullable();
            $table->unique(['site_message_id', 'viewer']);
        });
        DB::table('site_messages')->insert([
            'kind' => 'announcement', 'title' => '¡Haga crecer su negocio local!',
            'body' => 'Únete a NexoEco, publica sus productos y conecta con clientes de su comunidad.',
            'buttons' => json_encode([['label' => 'Vende con nosotros', 'url' => '/vender']]),
            'audience' => 'guests', 'frequency' => 'session', 'enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_message_views');
        Schema::dropIfExists('site_messages');
    }
};
