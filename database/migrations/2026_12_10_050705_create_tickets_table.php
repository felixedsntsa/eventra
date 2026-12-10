<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('public_reference', 32)->unique();
            $table->string('qr_token_hash', 64)->unique();
            $table->string('status', 20)->default('valid');
            $table->timestampTz('issued_at');
            $table->timestampTz('checked_in_at')->nullable();
            $table->timestamps();
        });

        DB::statement(
            "ALTER TABLE tickets ADD CONSTRAINT tickets_status_check
             CHECK (status IN ('valid', 'checked_in', 'revoked'))"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
