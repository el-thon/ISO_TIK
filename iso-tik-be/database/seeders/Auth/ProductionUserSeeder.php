<?php

namespace Database\Seeders\Auth;

use App\Models\Auth\Role;
use App\Models\Auth\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

class ProductionUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [];

        $definitions = [
            'ADMIN' => ['admin', 'crossroadmarketteam@gmail.com'],
            'PRODUCT_OWNER' => ['product_owner', 'product-owner@iso-tik.test'],
        ];

        foreach ($definitions as $key => [$role, $email]) {
            if (! env('SEED_PRODUCTION_'.$key, false)) {
                continue;
            }

            $prefix = 'PRODUCTION_'.$key.'_';
            $account = [
                'name' => trim((string) env($prefix.'NAME', $role === 'admin' ? 'System Administrator' : 'Product Owner')),
                'email' => strtolower(trim($email)),
                'password' => (string) env($prefix.'PASSWORD', ''),
                'role' => $role,
            ];

            $validator = Validator::make($account, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
            ]);

            if ($validator->fails() || strlen($account['password']) > 72) {
                throw new InvalidArgumentException('Check the seeded email, configured name and strong password for '.$role.'.');
            }

            if (isset($accounts[$account['email']])) {
                throw new InvalidArgumentException('The seeded administrator and product owner must use different email addresses.');
            }

            $accounts[$account['email']] = $account;
        }

        if ($accounts === []) {
            return;
        }

        DB::transaction(function () use ($accounts): void {
            foreach ($accounts as $account) {
                $role = Role::query()->where('name', $account['role'])->firstOrFail();
                $user = User::withTrashed()->whereRaw('LOWER(email) = ?', [$account['email']])->first();

                if ($user === null) {
                    $user = User::withTrashed()->firstOrCreate(['email' => $account['email']], [
                        'name' => $account['name'],
                        'password_hash' => Hash::make($account['password']),
                        'status' => 'active',
                    ]);
                }

                if ($user->trashed() || $user->status !== 'active' || $user->account_locked_at !== null) {
                    throw new InvalidArgumentException('The account configured for '.$account['role'].' must be active and unlocked.');
                }

                UserRole::query()->active()->firstOrCreate([
                    'user_id' => $user->id,
                    'role_id' => $role->id,
                ]);
            }
        });
    }
}
