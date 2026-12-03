<?php

use App\Models\User;
use App\Support\Installer\Installer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

it('signs an administrator in to the updater before the soft delete migration has run', function (): void {
    $admin = User::factory()->create([
        'email' => 'owner@example.com',
        'password' => 'secret-password-1A',
        'is_admin' => true,
    ]);

    $member = User::factory()->create([
        'email' => 'member@example.com',
        'password' => 'secret-password-1A',
        'is_admin' => false,
    ]);

    // Simulates an upload that adds soft deletes while the server database has
    // not run the migration yet: update mode has to let the admin in anyway.
    Schema::table('users', function (Blueprint $table): void {
        $table->dropSoftDeletes();
    });

    $installer = Installer::make();

    expect($installer->verifyAdmin($admin->email, 'secret-password-1A'))->toBeTrue()
        ->and($installer->verifyAdmin($member->email, 'secret-password-1A'))->toBeFalse()
        ->and($installer->verifyAdmin($admin->email, 'wrong-password'))->toBeFalse()
        ->and($installer->verifyAdmin('nobody@example.com', 'secret-password-1A'))->toBeFalse();
});
