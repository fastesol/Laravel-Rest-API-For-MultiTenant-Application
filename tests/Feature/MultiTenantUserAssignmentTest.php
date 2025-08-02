<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MultiTenantUserAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $owner;
    protected $manager;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a tenant
        $this->tenant = Tenant::create(['name' => 'Test Organization']);
        
        // Create an owner user
        $this->owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@example.com',
            'password' => bcrypt('password'),
        ]);
        
        // Create owner role
        $ownerRole = Role::create([
            'name' => 'Owner',
            'tenant_id' => $this->tenant->id,
            'guard_name' => 'web',
            'is_owner' => true,
        ]);
        
        // Attach owner to tenant and assign role
        $this->tenant->users()->attach($this->owner->id);
        $this->owner->assignRole($ownerRole);
        
        // Create a manager role
        $this->manager = Role::create([
            'name' => 'Manager',
            'tenant_id' => $this->tenant->id,
            'guard_name' => 'web',
        ]);

        // Create permissions and assign to owner role
        $permissions = [
            'view_user',
            'create_user',
            'update_user',
            'delete_user',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // Assign all permissions to owner role
        $ownerRole->givePermissionTo($permissions);
    }

    public function test_check_user_by_email_returns_true_for_existing_user()
    {
        $existingUser = User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/check-email', [
                'email' => 'existing@example.com'
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'exists' => true,
                    'user' => [
                        'id' => $existingUser->id,
                        'name' => 'Existing User',
                        'email' => 'existing@example.com',
                    ]
                ]
            ]);
    }

    public function test_check_user_by_email_returns_false_for_non_existing_user()
    {
        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/check-email', [
                'email' => 'nonexistent@example.com'
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'exists' => false,
                    'user' => null
                ]
            ]);
    }

    public function test_add_existing_user_to_tenant_successfully()
    {
        Notification::fake();

        $existingUser = User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/add-existing', [
                'email' => 'existing@example.com',
                'roles' => ['Manager']
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'User added to tenant successfully. A password reset email has been sent to the user.'
            ]);

        // Check that user is attached to tenant
        $this->assertTrue($this->tenant->users()->where('users.id', $existingUser->id)->exists());
        
        // Check that role is assigned
        $this->assertTrue($existingUser->hasRole('Manager'));
    }

    public function test_add_existing_user_to_tenant_fails_if_already_member()
    {
        $existingUser = User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'password' => bcrypt('password'),
        ]);

        // Add user to tenant first
        $this->tenant->users()->attach($existingUser->id);

        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/add-existing', [
                'email' => 'existing@example.com',
                'roles' => ['Manager']
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'User is already a member of this tenant.'
            ]);
    }

    public function test_create_new_user_for_tenant_successfully()
    {
        Notification::fake();

        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/create-for-tenant', [
                'name' => 'New User',
                'email' => 'newuser@example.com',
                'roles' => ['Manager']
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'User created and added to tenant successfully. A password reset email has been sent to the user.'
            ]);

        // Check that user was created
        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('New User', $user->name);

        // Check that user is attached to tenant
        $this->assertTrue($this->tenant->users()->where('users.id', $user->id)->exists());
        
        // Check that role is assigned
        $this->assertTrue($user->hasRole('Manager'));
    }

    public function test_cannot_assign_owner_role_when_owner_exists()
    {
        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/add-existing', [
                'email' => 'another@example.com',
                'roles' => ['Owner']
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Cannot assign owner role. An owner already exists for this tenant.'
            ]);
    }

    public function test_unauthorized_user_cannot_access_endpoints()
    {
        $regularUser = User::create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->tenant->users()->attach($regularUser->id);

        $response = $this->actingAs($regularUser)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/check-email', [
                'email' => 'test@example.com'
            ]);

        $response->assertStatus(403);
    }

    public function test_validation_errors_for_invalid_data()
    {
        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/check-email', [
                'email' => 'invalid-email'
            ]);

        $response->assertStatus(422);

        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/add-existing', [
                'email' => 'nonexistent@example.com',
                'roles' => ['Manager']
            ]);

        $response->assertStatus(422);

        $response = $this->actingAs($this->owner)
            ->withHeaders(['X-Tenant-ID' => $this->tenant->id])
            ->postJson('/api/users/create-for-tenant', [
                'name' => '',
                'email' => 'invalid-email',
                'roles' => ['NonExistentRole']
            ]);

        $response->assertStatus(422);
    }
} 