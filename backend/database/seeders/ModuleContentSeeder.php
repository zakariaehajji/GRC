<?php

namespace Database\Seeders;

use App\Models\Control;
use App\Models\Framework;
use App\Models\FrameworkDomain;
use App\Models\FrameworkVersion;
use App\Models\MaturityDomain;
use App\Models\MaturityModel;
use App\Models\Question;
use App\Models\Questionnaire;
use App\Models\QuestionnaireVersion;
use App\Models\QuestionSection;
use App\Models\ReportTemplate;
use App\Models\Threat;
use App\Models\Vulnerability;
use Illuminate\Database\Seeder;

class ModuleContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedQuestionnaires();
        $this->seedFrameworks();
        $this->seedMaturity();
        $this->seedReports();
        $this->seedThreats();
    }

    private function seedQuestionnaires(): void
    {
        $templates = [
            ['code' => 'QD-ENT', 'name' => 'Enterprise Discovery', 'category' => 'enterprise_discovery'],
            ['code' => 'QD-GOV', 'name' => 'Governance', 'category' => 'governance'],
            ['code' => 'QD-AST', 'name' => 'Asset Management', 'category' => 'asset_management'],
            ['code' => 'QD-ACC', 'name' => 'Access Control', 'category' => 'access_control'],
            ['code' => 'QD-NET', 'name' => 'Network Security', 'category' => 'network_security'],
            ['code' => 'QD-END', 'name' => 'Endpoint Security', 'category' => 'endpoint_security'],
            ['code' => 'QD-CLD', 'name' => 'Cloud Security', 'category' => 'cloud_security'],
            ['code' => 'QD-DAT', 'name' => 'Data Protection', 'category' => 'data_protection'],
            ['code' => 'QD-BKP', 'name' => 'Backup and Recovery', 'category' => 'backup_recovery'],
            ['code' => 'QD-INC', 'name' => 'Incident Response', 'category' => 'incident_response'],
            ['code' => 'QD-BCM', 'name' => 'Business Continuity', 'category' => 'business_continuity'],
            ['code' => 'QD-HR', 'name' => 'Human Resources Security', 'category' => 'hr_security'],
            ['code' => 'QD-PHY', 'name' => 'Physical Security', 'category' => 'physical_security'],
            ['code' => 'QD-SUP', 'name' => 'Supplier Security', 'category' => 'supplier_security'],
        ];

        foreach ($templates as $template) {
            $questionnaire = Questionnaire::query()->updateOrCreate(
                ['code' => $template['code']],
                [
                    'name' => $template['name'],
                    'category' => $template['category'],
                    'description' => $template['name'].' questionnaire template for consulting assessments.',
                    'is_template' => true,
                ]
            );

            $version = QuestionnaireVersion::query()->updateOrCreate(
                ['questionnaire_id' => $questionnaire->id, 'version' => '1.0'],
                ['is_active' => true]
            );

            $section = QuestionSection::query()->updateOrCreate(
                ['questionnaire_version_id' => $version->id, 'title' => 'Core questions'],
                ['description' => 'Primary assessment questions', 'sort_order' => 1]
            );

            $questions = [
                "Are {$template['name']} responsibilities formally assigned?",
                "Is there documented guidance covering {$template['name']}?",
                "Are related controls monitored and reviewed periodically?",
                "Is supporting evidence available for key {$template['name']} practices?",
            ];

            foreach ($questions as $index => $prompt) {
                Question::query()->updateOrCreate(
                    [
                        'question_section_id' => $section->id,
                        'code' => $template['code'].'-Q'.($index + 1),
                    ],
                    [
                        'prompt' => $prompt,
                        'answer_type' => 'yes_no_partial',
                        'is_mandatory' => true,
                        'weight' => 1,
                        'risk_relevant' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }

    private function seedFrameworks(): void
    {
        // Demo control libraries use consultant-authored placeholder references.
        // Official copyrighted control texts are NOT reproduced.
        $frameworks = [
            ['code' => 'ISO27001-DEMO', 'name' => '[DEMO — NOT OFFICIAL] ISO/IEC 27001 readiness map', 'publisher' => 'GRC Consultant OS Demo (unlicensed)'],
            ['code' => 'ISO27005-DEMO', 'name' => '[DEMO — NOT OFFICIAL] ISO/IEC 27005 risk process map', 'publisher' => 'GRC Consultant OS Demo (unlicensed)'],
            ['code' => 'NIST-CSF-DEMO', 'name' => '[DEMO — NOT OFFICIAL] NIST CSF aligned domains', 'publisher' => 'GRC Consultant OS Demo (unlicensed)'],
            ['code' => 'CIS-DEMO', 'name' => '[DEMO — NOT OFFICIAL] CIS Controls aligned domains', 'publisher' => 'GRC Consultant OS Demo (unlicensed)'],
            ['code' => 'GDPR-DEMO', 'name' => '[DEMO — NOT OFFICIAL] GDPR themes map', 'publisher' => 'GRC Consultant OS Demo (unlicensed)'],
            ['code' => 'MA-0908-DEMO', 'name' => '[DEMO — NOT OFFICIAL] Moroccan Law 09-08 themes map', 'publisher' => 'GRC Consultant OS Demo (unlicensed)'],
        ];

        foreach ($frameworks as $frameworkData) {
            $framework = Framework::query()->updateOrCreate(
                ['code' => $frameworkData['code']],
                [
                    'name' => $frameworkData['name'],
                    'description' => 'DEMO PLACEHOLDER ONLY — not official ISO/NIST/CIS/GDPR text. Do not present to clients as licensed controls. Import authorized content before production use.',
                    'publisher' => $frameworkData['publisher'],
                    'is_licensed_content' => false,
                ]
            );

            $version = FrameworkVersion::query()->updateOrCreate(
                ['framework_id' => $framework->id, 'version' => '1.0-demo'],
                ['is_active' => true, 'published_at' => now()->toDateString()]
            );

            $domains = [
                ['code' => 'GOV', 'name' => 'Governance'],
                ['code' => 'ID', 'name' => 'Identify'],
                ['code' => 'PR', 'name' => 'Protect'],
                ['code' => 'DE', 'name' => 'Detect'],
                ['code' => 'RS', 'name' => 'Respond'],
                ['code' => 'RC', 'name' => 'Recover'],
            ];

            foreach ($domains as $i => $domainData) {
                $domain = FrameworkDomain::query()->updateOrCreate(
                    ['framework_version_id' => $version->id, 'code' => $domainData['code']],
                    ['name' => $domainData['name'], 'sort_order' => $i + 1]
                );

                for ($n = 1; $n <= 3; $n++) {
                    Control::query()->updateOrCreate(
                        [
                            'framework_version_id' => $version->id,
                            'reference' => $domainData['code'].'.DEMO.'.$n,
                        ],
                        [
                            'framework_domain_id' => $domain->id,
                            'title' => '[DEMO] '.$domainData['name']." control {$n}",
                            'description' => 'DEMO PLACEHOLDER — not official control wording. Replace with licensed framework content before production use.',
                            'control_type' => 'organizational',
                            'assessment_guidance' => 'Evaluate implementation with evidence. Do not invent proof. This is not an official control statement.',
                            'source_reference' => 'demo-placeholder-not-official',
                        ]
                    );
                }
            }
        }
    }

    private function seedMaturity(): void
    {
        $model = MaturityModel::query()->updateOrCreate(
            ['code' => 'grc-5level'],
            [
                'name' => 'GRC Five-Level Maturity Model',
                'description' => 'Levels 0-5: Non-existent to Optimized.',
            ]
        );

        $domains = [
            'Governance',
            'Risk management',
            'Asset management',
            'Identity and access',
            'Infrastructure security',
            'Data protection',
            'Security operations',
            'Incident response',
            'Business continuity',
            'Third-party security',
        ];

        foreach ($domains as $i => $name) {
            MaturityDomain::query()->updateOrCreate(
                ['maturity_model_id' => $model->id, 'name' => $name],
                ['code' => str($name)->slug('_')->toString(), 'sort_order' => $i + 1]
            );
        }
    }

    private function seedReports(): void
    {
        $templates = [
            ['code' => 'technical_assessment', 'name' => 'Technical Cybersecurity Assessment'],
            ['code' => 'executive_report', 'name' => 'Executive Management Report'],
            ['code' => 'risk_register', 'name' => 'Risk Assessment Register'],
            ['code' => 'corrective_action_plan', 'name' => 'Corrective Action Plan'],
            ['code' => 'iso_gap_analysis', 'name' => 'ISO 27001 Gap Analysis'],
            ['code' => 'security_policies', 'name' => 'Security Policies and Procedures'],
        ];

        foreach ($templates as $template) {
            ReportTemplate::query()->updateOrCreate(
                ['code' => $template['code']],
                [
                    'name' => $template['name'],
                    'output_formats' => 'pdf,docx,xlsx',
                    'description' => $template['name'].' consulting deliverable template.',
                ]
            );
        }
    }

    private function seedThreats(): void
    {
        foreach (['Ransomware', 'Insider misuse', 'Credential theft', 'Service outage', 'Data leakage'] as $name) {
            Threat::query()->updateOrCreate(['name' => $name], ['category' => 'cyber', 'description' => $name]);
        }
        foreach (['Missing MFA', 'Unpatched systems', 'Weak backup testing', 'Excessive privileges', 'No logging'] as $name) {
            Vulnerability::query()->updateOrCreate(['name' => $name], ['category' => 'control_gap', 'description' => $name]);
        }
    }
}
