<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\Role;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class FcmApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('device_tokens');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('username')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('avatar')->nullable();
            $table->string('status')->default('active');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        });

        $migration = require database_path('migrations/2026_12_19_100000_create_device_tokens_table.php');
        $migration->up();
    }

    public function test_authenticated_user_can_register_list_and_remove_fcm_token(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        Sanctum::actingAs($user);

        $registerResponse = $this->postJson('/api/v1/fcm/token', [
            'token' => 'fcm_test_token_123456',
            'platform' => 'android',
            'device_name' => 'Pixel 8',
        ]);

        $registerResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'android');

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm_test_token_123456',
            'platform' => 'android',
            'device_name' => 'Pixel 8',
        ]);

        $devicesResponse = $this->getJson('/api/v1/fcm/devices');
        $devicesResponse->assertOk()
            ->assertJsonCount(1, 'data');

        $removeResponse = $this->deleteJson('/api/v1/fcm/token', [
            'token' => 'fcm_test_token_123456',
        ]);

        $removeResponse->assertOk()
            ->assertJsonPath('data.removed', true);

        $this->assertDatabaseMissing('device_tokens', [
            'token' => 'fcm_test_token_123456',
        ]);
    }

    public function test_admin_can_send_push_notification_via_fcm_endpoint(): void
    {
        $adminRole = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
        ]);

        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach($adminRole->id);

        $targetUser = User::factory()->create(['status' => 'active']);
        DeviceToken::create([
            'user_id' => $targetUser->id,
            'token' => 'target_device_token_abc',
            'platform' => 'android',
        ]);

        $mock = Mockery::mock(FcmService::class);
        $mock->shouldReceive('isConfigured')->once()->andReturn(true);
        $mock->shouldReceive('sendToUser')
            ->once()
            ->with($targetUser->id, 'New Task', 'Check site visit', ['task_id' => 42])
            ->andReturn(['success' => true, 'sent' => 1, 'failed' => 0, 'results' => []]);
        $this->app->instance(FcmService::class, $mock);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/fcm/send', [
            'user_id' => $targetUser->id,
            'title' => 'New Task',
            'body' => 'Check site visit',
            'data' => ['task_id' => 42],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sent', 1);
    }
}
