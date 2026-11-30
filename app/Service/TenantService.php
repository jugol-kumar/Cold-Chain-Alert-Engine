<?php

namespace App\Service;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantService
{
    public function getTenants(int $tenantId, int $perPage): CursorPaginator
    {
        return Tenant::query()
            ->whereKey($tenantId)
            ->with('owner')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Tenant
    {
        $apiKey = 'sk_'.Str::random(48);
        $tenant = DB::transaction(function () use ($data, $apiKey) {
            $tenant = new Tenant(['name' => $data['company_name']]);
            $tenant->sensor_api_key = hash('sha256', $apiKey);
            $tenant->save();

            $owner = new User([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => $data['owner_password'],
            ]);
            $owner->tenant_id = $tenant->id;
            $owner->role = 'owner';
            $owner->save();

            return $tenant;
        });
        $tenant->sensor_api_key_response = $apiKey;
        return $tenant->load('owner');
    }

    public function update(Tenant $tenant, array $data): Tenant
    {
        $tenant->update(['name' => $data['company_name']]);
        return $tenant->load('owner');
    }

    public function delete(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant) {
            $hasData = $tenant->sensors()->exists()
                || DB::table('webhook_endpoints')->where('tenant_id', $tenant->id)->exists()
                || DB::table('webhook_events')->where('tenant_id', $tenant->id)->exists();

            abort_if($hasData, 409);
            foreach ($tenant->users()->get() as $user) {
                $user->tokens()->delete();
                $user->delete();
            }

            $tenant->delete();
        });
    }
}
