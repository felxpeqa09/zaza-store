<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('document_type', ['terms', 'privacy']);
            $table->string('document_version', 64);
            $table->date('accepted_date');
            $table->time('accepted_time');
            $table->ipAddress('ip_address');
            $table->string('status', 32);
            $table->string('acceptance_method', 32);
            $table->unique(['user_id', 'document_type', 'document_version']);
        });

        DB::statement('ALTER TABLE public.user_consents ENABLE ROW LEVEL SECURITY');
    }

    public function down(): void
    {
        Schema::dropIfExists('user_consents');
    }
};
