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
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendee_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('confirmed');
            $table->timestampTz('registered_at');
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'attendee_id']);
            $table->index(['event_id', 'status']);
            $table->index(['attendee_id', 'created_at']);
        });

        DB::statement(
            "ALTER TABLE registrations ADD CONSTRAINT registrations_status_check
             CHECK (status IN ('confirmed', 'cancelled'))"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
