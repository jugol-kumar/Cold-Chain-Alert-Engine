<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $role = $this->command->choice('Chose Your User Type?',['owner', 'staff'],0);
        if ($role === 'owner') {
            $this->createOwner();
        } else {
            $this->createStaff();
        }
    }

    private function createOwner(): void
    {
        $tenantName = $this->command->ask('Tenant / Company name');
        $name = $this->command->ask('Owner name');
        $email = $this->command->ask('Owner email');
        $password = $this->command->secret('Owner password');
        $apiKey = 'sk_' . Str::random(40);

        $tenant = Tenant::create([
            'name' => $tenantName,
            'sensor_api_key' => hash('sha256', $apiKey),
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => strtolower($email),
            'password' => Hash::make($password),
            'role' => 'owner',
        ]);

        $this->command->info('Owner created successfully!');
        $this->command->info("Tenant ID: {$tenant->id}");
        $this->command->warn("Sensor API Key: {$apiKey}");
        $this->command->warn('Important: Save this API key securely. You will not be able to see it again.');
    }

    private function createStaff(): void
    {
        $tenantId = $this->command->ask('Enter existing Tenant ID');
        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            throw new RuntimeException('Tenant not found!');
        }

        $name = $this->command->ask('Staff name');
        $email = $this->command->ask('Staff email');
        $password = $this->command->secret('Staff password');

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => strtolower($email),
            'password' => Hash::make($password),
            'role' => 'staff',
        ]);

        $this->command->info('Staff created successfully!');
    }
}
