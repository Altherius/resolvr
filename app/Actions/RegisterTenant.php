<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterTenant
{
    /**
     * @param  array{organization_name: string, name: string, email: string, password: string}  $input
     */
    public function handle(array $input): User
    {
        return DB::transaction(function () use ($input): User {
            $tenant = Tenant::create([
                'name' => $input['organization_name'],
                'slug' => $this->uniqueSlug($input['organization_name']),
            ]);

            return User::create([
                'tenant_id' => $tenant->id,
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'role' => UserRole::Admin,
            ]);
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tenant';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (Tenant::where('slug', $slug)->exists());

        return $slug;
    }
}
