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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->string('summary', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->string('event_type', 20);
            $table->string('venue_name', 150)->nullable();
            $table->string('venue_address', 255)->nullable();
            $table->text('online_url')->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->string('timezone', 64)->nullable();
            $table->timestampTz('registration_opens_at')->nullable();
            $table->timestampTz('registration_closes_at')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index(['category_id', 'starts_at']);
            $table->index(['organizer_profile_id', 'starts_at']);
        });

        DB::statement(
            'ALTER TABLE events ADD CONSTRAINT events_schedule_window_check
             CHECK (starts_at IS NULL OR ends_at IS NULL OR ends_at > starts_at)'
        );

        DB::statement(
            'ALTER TABLE events ADD CONSTRAINT events_registration_window_check
             CHECK (registration_opens_at IS NULL OR registration_closes_at IS NULL OR registration_closes_at >= registration_opens_at)'
        );

        DB::statement(
            'ALTER TABLE events ADD CONSTRAINT events_capacity_check
             CHECK (capacity IS NULL OR capacity > 0)'
        );

        DB::statement(
            "ALTER TABLE events ADD CONSTRAINT events_status_check
             CHECK (status IN ('draft', 'published', 'cancelled', 'completed'))"
        );

        DB::statement(
            "ALTER TABLE events ADD CONSTRAINT events_event_type_check
             CHECK (event_type IN ('in_person', 'online'))"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
