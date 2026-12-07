<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $northwind = $this->workspace('Northwind Trading', 'northwind', [
            ['Amira Saleh', 'amira@northwind.example', 'admin'],
            ['Youssef Hany', 'youssef@northwind.example', 'member'],
        ]);

        $delta = $this->workspace('Delta Interiors', 'delta', [
            ['Omar Fathy', 'omar@delta.example', 'admin'],
            ['Hala Nabil', 'hala@delta.example', 'member'],
        ]);

        $this->leads($northwind, [
            ['Layla Mansour', 'Mansour Textiles', 'layla.mansour@example.com', 'New', 240000, 1, 'referral'],
            ['Tarek Zaki', 'Zaki Foods', 'tarek.zaki@example.com', 'New', 90000, 1, 'website'],
            ['Nour El Din', 'Nile Logistics', 'nour.eldin@example.com', 'Qualified', 480000, 0, 'cold call'],
            ['Sara Adham', 'Adham Pharmacies', 'sara.adham@example.com', 'Qualified', 150000, 1, 'website'],
            ['Mona Fouad', 'Fouad Furniture', 'mona.fouad@example.com', 'Proposal', 720000, 0, 'referral'],
            ['Hassan Ragab', 'Ragab Cement', 'hassan.ragab@example.com', 'Proposal', 310000, 1, 'cold call'],
            ['Dina Sabry', 'Sabry Clinics', 'dina.sabry@example.com', 'Won', 260000, 0, 'referral'],
        ]);

        $this->leads($delta, [
            ['Khaled Amin', 'Amin Contracting', 'khaled.amin@example.com', 'New', 180000, 0, 'website'],
            ['Rana Hilal', 'Hilal Interiors', 'rana.hilal@example.com', 'Qualified', 420000, 1, 'referral'],
            ['Adel Sherif', 'Sherif Hotels', 'adel.sherif@example.com', 'Proposal', 950000, 0, 'cold call'],
            ['Salma Nabil', 'Nabil Offices', 'salma.nabil@example.com', 'Lost', 130000, 1, 'website'],
        ]);
    }

    /** @return array{tenant: Tenant, users: \Illuminate\Support\Collection<int, User>, stages: \Illuminate\Support\Collection<string, PipelineStage>} */
    private function workspace(string $name, string $slug, array $users): array
    {
        $tenant = Tenant::query()->updateOrCreate(['slug' => $slug], ['name' => $name]);

        $created = collect($users)->map(fn (array $row) => User::query()->updateOrCreate(
            ['email' => $row[1]],
            ['name' => $row[0], 'password' => 'password', 'role' => $row[2], 'tenant_id' => $tenant->id],
        ));

        $stages = collect([
            ['New', 1, 'open'],
            ['Qualified', 2, 'open'],
            ['Proposal', 3, 'open'],
            ['Won', 4, 'won'],
            ['Lost', 5, 'lost'],
        ])->mapWithKeys(function (array $row) use ($tenant) {
            $stage = PipelineStage::withoutTenantScope()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'position' => $row[1]],
                ['name' => $row[0], 'kind' => $row[2]],
            );

            return [$row[0] => $stage];
        });

        return ['tenant' => $tenant, 'users' => $created, 'stages' => $stages];
    }

    private function leads(array $workspace, array $rows): void
    {
        Lead::withoutTenantScope()->where('tenant_id', $workspace['tenant']->id)->delete();

        foreach ($rows as $index => [$person, $company, $email, $stageName, $value, $ownerIndex, $source]) {
            $lead = Lead::withoutTenantScope()->create([
                'tenant_id' => $workspace['tenant']->id,
                'pipeline_stage_id' => $workspace['stages'][$stageName]->id,
                'owner_id' => $workspace['users'][$ownerIndex]->id,
                'name' => $person,
                'company' => $company,
                'email' => $email,
                'phone' => '+20 100 000 '.str_pad((string) (1000 + $index), 4, '0', STR_PAD_LEFT),
                'source' => $source,
                'value_cents' => $value * 100,
                'last_activity_at' => now()->subHours(6 + $index * 5),
            ]);

            $owner = $workspace['users'][$ownerIndex];

            foreach ([
                [
                    'tenant_id' => $workspace['tenant']->id,
                    'lead_id' => $lead->id,
                    'user_id' => $owner->id,
                    'type' => 'note',
                    'body' => 'Lead created in '.$stageName.'.',
                    'happened_at' => now()->subDays(9 - $index),
                ],
                [
                    'tenant_id' => $workspace['tenant']->id,
                    'lead_id' => $lead->id,
                    'user_id' => $owner->id,
                    'type' => 'call',
                    'body' => 'Intro call with '.Str::before($person, ' ').', budget and timeline confirmed.',
                    'happened_at' => now()->subHours(6 + $index * 5),
                ],
            ] as $activity) {
                Activity::withoutTenantScope()->create($activity);
            }
        }
    }
}
