<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migration.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_double_opt_in')->default(false)->after('email_footer');
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->json('tags')->nullable()->after('source');
            $table->string('status', 20)->default('confirmed')->after('tags');
            $table->timestamp('confirmed_at')->nullable()->after('status');
            $table->string('confirmation_token', 64)->nullable()->unique()->after('confirmed_at');
            $table->unsignedTinyInteger('delivery_failures')->default(0)->after('confirmation_token');
            $table->timestamp('bounced_at')->nullable()->after('delivery_failures');
            $table->string('bounce_reason', 255)->nullable()->after('bounced_at');

            $table->index(['profile_id', 'status']);
        });

        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->json('segment_tags')->nullable()->after('audience_source');
        });

        Schema::create('email_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('email_sequence_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_sequence_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('delay_hours')->default(0);
            $table->string('subject', 150);
            $table->text('body');
            $table->timestamps();

            $table->index(['email_sequence_id', 'position']);
        });

        Schema::create('email_sequence_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_sequence_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('current_step')->default(0);
            $table->timestamp('next_send_at')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['email_sequence_id', 'subscriber_id'], 'email_sequence_enrollment_unique');
            $table->index(['status', 'next_send_at']);
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_sequence_enrollments');
        Schema::dropIfExists('email_sequence_steps');
        Schema::dropIfExists('email_sequences');

        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->dropColumn('segment_tags');
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropIndex(['profile_id', 'status']);
            $table->dropColumn([
                'tags', 'status', 'confirmed_at', 'confirmation_token',
                'delivery_failures', 'bounced_at', 'bounce_reason',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_double_opt_in');
        });
    }
};
