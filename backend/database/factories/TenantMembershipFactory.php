<?php
namespace Database\Factories;
use App\Models\TenantMembership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class TenantMembershipFactory extends Factory {
    protected $model = TenantMembership::class;
    public function definition(): array { return ['tenant_id' => Tenant::factory(), 'user_id' => User::factory(), 'role' => 'viewer', 'status' => 'active', 'joined_at' => now()]; }
}
