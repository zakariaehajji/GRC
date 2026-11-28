<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Engagement;
use App\Models\EngagementFieldMember;
use App\Models\Role;
use App\Models\User;
use App\Services\FieldWorkService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FieldTeamSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(FieldPlaybookSeeder::class);

        $consultantRole = Role::query()->where('name', 'consultant')->firstOrFail();
        $password = (string) env('DEMO_FIELD_PASSWORD', 'ChangeMe!Field123');

        $team = [
            [
                'email' => 'field.pm@grc.local',
                'name' => 'Member 1 — GRC Project Manager',
                'role' => 'project_manager',
            ],
            [
                'email' => 'field.assets@grc.local',
                'name' => 'Member 2 — IT Asset Manager',
                'role' => 'asset_manager',
            ],
            [
                'email' => 'field.auditor@grc.local',
                'name' => 'Member 3 — Security Auditor',
                'role' => 'security_auditor',
            ],
            [
                'email' => 'field.risk@grc.local',
                'name' => 'Member 4 — Risk Manager',
                'role' => 'risk_manager',
            ],
            [
                'email' => 'field.compliance@grc.local',
                'name' => 'Member 5 — Compliance Officer',
                'role' => 'compliance_officer',
            ],
        ];

        $users = [];
        foreach ($team as $member) {
            $user = User::query()->updateOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'password' => Hash::make($password),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
            $user->roles()->sync([$consultantRole->id]);
            $users[$member['role']] = $user;
        }

        $client = Client::query()->updateOrCreate(
            ['company_name' => 'CES ESIAI'],
            [
                'legal_name' => 'École Supérieure d’Ingénierie Appliquée et Innovation Privée',
                'industry' => 'Higher education',
                'country' => 'Morocco',
                'city' => 'Oujda',
                'address' => 'Lotissement Kadda Benyoussef, Route Bouknadel 1 et 2, 60000 Oujda',
                'website' => 'https://www.esiai.ma/',
                'company_size' => '50-200',
                'employee_count' => 80,
                'main_contact_name' => 'Direction ESIAI',
                'email' => 'esiai.oujda@gmail.com',
                'telephone' => null,
                'description' => 'Private engineering school (civil, IT/AI, cybersecurity). State-recognized. Field engagement client.',
                'business_activities' => 'Engineering education: preparatory cycle, civil engineering, computer science & AI, cybersecurity.',
                'status' => 'active',
                'created_by' => $users['project_manager']->id,
            ]
        );

        ClientContact::query()->updateOrCreate(
            ['client_id' => $client->id, 'email' => 'esiai.oujda@gmail.com'],
            [
                'name' => 'Direction / Accueil ESIAI',
                'title' => 'School contact',
                'telephone' => null,
                'department' => 'Direction',
                'is_primary' => true,
                'notes' => 'Primary public contact email from school website.',
            ]
        );

        $year = now()->year;
        $engagement = Engagement::query()->updateOrCreate(
            ['reference' => "ENG-{$year}-ESIAI"],
            [
                'client_id' => $client->id,
                'title' => 'ESIAI — Cybersecurity baseline & GRC field engagement',
                'engagement_type' => 'Cybersecurity assessment',
                'description' => '5-person field team playbook: discovery, assets, audit evidence, risks, compliance documentation.',
                'objectives' => 'Produce asset inventory, evidence pack, risk register, draft policies, findings/actions, and a baseline report without certification claims.',
                'scope' => 'Oujda campus; scolarité; LMS; email; wifi; labs; website/admissions; backups; identity/access; key vendors processing personal data.',
                'exclusions' => 'No penetration test unless separately contracted. No claim of ISO certification. Demo framework content is not official ISO/NIST text.',
                'start_date' => now()->toDateString(),
                'expected_end_date' => now()->addDays(21)->toDateString(),
                'consultant_id' => $users['project_manager']->id,
                'methodology' => 'Field playbook (7 days) with role-based daily tasks, mobile proofs, and GRC Consultant OS modules.',
                'selected_frameworks' => ['ISO27001-DEMO', 'MA-0908-DEMO'],
                'status' => 'in_progress',
                'created_by' => $users['project_manager']->id,
            ]
        );

        foreach ($team as $member) {
            EngagementFieldMember::query()->updateOrCreate(
                [
                    'engagement_id' => $engagement->id,
                    'user_id' => $users[$member['role']]->id,
                ],
                [
                    'field_role' => $member['role'],
                    'display_name' => $member['name'],
                    'is_active' => true,
                ]
            );
        }

        $service = app(FieldWorkService::class);
        $state = $service->ensureState($engagement);
        $state->update([
            'current_day' => 1,
            'day_started_on' => now()->toDateString(),
            'status' => 'active',
            'notes' => 'ESIAI field engagement seeded. Open /field on phone.',
        ]);
        $service->generateDay($engagement, 1);

        $this->command?->info('ESIAI field team ready. Password: '.$password);
        $this->command?->info('Mobile entry: /field  |  Users: field.pm@grc.local … field.compliance@grc.local');
    }
}
