<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Department;
use App\Models\Engagement;
use App\Models\EngagementMilestone;
use App\Models\EngagementStakeholder;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $consultantRole = Role::query()->where('name', 'consultant')->firstOrFail();
        $viewerRole = Role::query()->where('name', 'viewer')->firstOrFail();

        $adminPassword = (string) env('DEMO_ADMIN_PASSWORD', 'ChangeMe!Admin123');
        $consultantPassword = (string) env('DEMO_CONSULTANT_PASSWORD', 'ChangeMe!Consult123');
        $viewerPassword = (string) env('DEMO_VIEWER_PASSWORD', 'ChangeMe!Viewer123');

        if (app()->environment('production') && (
            $adminPassword === 'ChangeMe!Admin123'
            || $consultantPassword === 'ChangeMe!Consult123'
            || $viewerPassword === 'ChangeMe!Viewer123'
        )) {
            $this->command?->warn('Production seed detected with default demo passwords. Set DEMO_*_PASSWORD env vars before real use.');
        }

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@grc.local'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make($adminPassword),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $admin->roles()->sync([$adminRole->id]);

        $consultant = User::query()->updateOrCreate(
            ['email' => 'consultant@grc.local'],
            [
                'name' => 'Zakaria Consultant',
                'password' => Hash::make($consultantPassword),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $consultant->roles()->sync([$consultantRole->id]);

        $viewer = User::query()->updateOrCreate(
            ['email' => 'viewer@grc.local'],
            [
                'name' => 'Read Only Viewer',
                'password' => Hash::make($viewerPassword),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $viewer->roles()->sync([$viewerRole->id]);

        $this->command?->info('Demo users seeded. Override passwords via DEMO_ADMIN_PASSWORD / DEMO_CONSULTANT_PASSWORD / DEMO_VIEWER_PASSWORD.');

        $atlas = Client::query()->updateOrCreate(
            ['company_name' => 'Atlas Manufacturing SA'],
            [
                'legal_name' => 'Atlas Manufacturing Société Anonyme',
                'industry' => 'Manufacturing',
                'country' => 'Morocco',
                'city' => 'Casablanca',
                'address' => 'Zone Industrielle Ain Sebaa',
                'website' => 'https://example-atlas.local',
                'company_size' => '500-1000',
                'employee_count' => 780,
                'main_contact_name' => 'Fatima El Amrani',
                'email' => 'security@atlas-example.local',
                'telephone' => '+212520000001',
                'description' => 'Industrial manufacturer seeking ISO 27001 readiness support.',
                'business_activities' => 'Metal fabrication, logistics, B2B distribution.',
                'status' => 'active',
                'created_by' => $consultant->id,
            ]
        );

        ClientContact::query()->updateOrCreate(
            ['client_id' => $atlas->id, 'email' => 'fatima@atlas-example.local'],
            [
                'name' => 'Fatima El Amrani',
                'title' => 'CISO',
                'telephone' => '+212520000002',
                'department' => 'Information Security',
                'is_primary' => true,
            ]
        );

        Department::query()->updateOrCreate(
            ['client_id' => $atlas->id, 'name' => 'Information Technology'],
            ['code' => 'IT', 'manager_name' => 'Youssef Benali']
        );

        Location::query()->updateOrCreate(
            ['client_id' => $atlas->id, 'name' => 'Casablanca HQ'],
            [
                'type' => 'headquarters',
                'country' => 'Morocco',
                'city' => 'Casablanca',
                'address' => 'Zone Industrielle Ain Sebaa',
                'is_primary' => true,
            ]
        );

        $nord = Client::query()->updateOrCreate(
            ['company_name' => 'Nord Digital Services'],
            [
                'legal_name' => 'Nord Digital Services SARL',
                'industry' => 'Information Technology',
                'country' => 'Morocco',
                'city' => 'Rabat',
                'address' => 'Agdal Tech Park',
                'website' => 'https://example-nord.local',
                'company_size' => '50-200',
                'employee_count' => 120,
                'main_contact_name' => 'Amine Chraibi',
                'email' => 'cto@nord-example.local',
                'telephone' => '+212537000001',
                'description' => 'Managed IT and cloud services provider.',
                'business_activities' => 'Cloud hosting, managed SOC, software development.',
                'status' => 'active',
                'created_by' => $consultant->id,
            ]
        );

        $eng1 = Engagement::query()->updateOrCreate(
            ['reference' => 'ENG-2026-0001'],
            [
                'client_id' => $atlas->id,
                'title' => 'ISO 27001 Readiness Assessment',
                'engagement_type' => 'ISO 27001 readiness assessment',
                'description' => 'Assess current ISMS readiness and identify control gaps.',
                'objectives' => 'Establish baseline, map Annex A applicability, produce gap report.',
                'scope' => 'Corporate HQ, production OT boundary interfaces, corporate IT.',
                'exclusions' => 'Third-party plant sites outside Casablanca.',
                'start_date' => now()->subWeeks(2)->toDateString(),
                'expected_end_date' => now()->addWeeks(6)->toDateString(),
                'consultant_id' => $consultant->id,
                'methodology' => 'Interview-led discovery, evidence review, control assessment.',
                'selected_frameworks' => ['ISO/IEC 27001:2022', 'NIST CSF 2.0'],
                'status' => 'in_progress',
                'created_by' => $consultant->id,
            ]
        );

        EngagementStakeholder::query()->updateOrCreate(
            ['engagement_id' => $eng1->id, 'email' => 'fatima@atlas-example.local'],
            [
                'client_id' => $atlas->id,
                'name' => 'Fatima El Amrani',
                'role' => 'Client sponsor / CISO',
                'organization' => 'Atlas Manufacturing SA',
            ]
        );

        EngagementMilestone::query()->updateOrCreate(
            ['engagement_id' => $eng1->id, 'title' => 'Kickoff & scope confirmation'],
            [
                'client_id' => $atlas->id,
                'description' => 'Confirm scope, stakeholders and document request list.',
                'due_date' => now()->subWeek()->toDateString(),
                'completed_at' => now()->subWeek()->toDateString(),
                'status' => 'completed',
                'sort_order' => 1,
            ]
        );

        EngagementMilestone::query()->updateOrCreate(
            ['engagement_id' => $eng1->id, 'title' => 'Enterprise discovery workshops'],
            [
                'client_id' => $atlas->id,
                'description' => 'Department interviews and process mapping.',
                'due_date' => now()->addWeek()->toDateString(),
                'status' => 'in_progress',
                'sort_order' => 2,
            ]
        );

        Engagement::query()->updateOrCreate(
            ['reference' => 'ENG-2026-0002'],
            [
                'client_id' => $nord->id,
                'title' => 'Cybersecurity Risk Assessment',
                'engagement_type' => 'Risk assessment',
                'description' => 'Identify and prioritize information security risks.',
                'objectives' => 'Produce risk register and treatment roadmap.',
                'scope' => 'Cloud workloads, identity systems, customer support operations.',
                'exclusions' => 'Physical data center facilities managed by hyperscaler.',
                'start_date' => now()->toDateString(),
                'expected_end_date' => now()->addWeeks(4)->toDateString(),
                'consultant_id' => $consultant->id,
                'methodology' => 'ISO 27005-aligned risk assessment.',
                'selected_frameworks' => ['ISO/IEC 27005', 'NIST CSF 2.0'],
                'status' => 'planning',
                'created_by' => $consultant->id,
            ]
        );
    }
}
