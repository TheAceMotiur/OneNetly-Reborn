<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migration.
     *
     * The contact form now lives in the block list, so pages that had the old
     * toggle switched on keep their form by getting a contact block.
     */
    public function up(): void
    {
        DB::table('profiles')
            ->where('show_contact_form', true)
            ->select('id')
            ->orderBy('id')
            ->chunk(200, function ($profiles): void {
                foreach ($profiles as $profile) {
                    $hasBlock = DB::table('profile_blocks')
                        ->where('profile_id', $profile->id)
                        ->where('type', 'contact')
                        ->exists();

                    if ($hasBlock) {
                        continue;
                    }

                    $position = DB::table('profile_blocks')
                        ->where('profile_id', $profile->id)
                        ->max('position');

                    DB::table('profile_blocks')->insert([
                        'profile_id' => $profile->id,
                        'type' => 'contact',
                        'content' => null,
                        'media_url' => null,
                        'position' => $position === null ? 0 : $position + 1,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        // Blocks are page content now, so removing them would delete user work.
    }
};
