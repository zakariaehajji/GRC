<?php

declare(strict_types=1);

$modelsDir = __DIR__.'/../backend/app/Models';
$migrationsDir = __DIR__.'/../backend/database/migrations';

$map = [
    'User' => 'users',
    'Client' => 'clients',
    'ClientContact' => 'client_contacts',
    'Department' => 'departments',
    'Location' => 'locations',
    'Engagement' => 'engagements',
    'EngagementStakeholder' => 'engagement_stakeholders',
    'EngagementMilestone' => 'engagement_milestones',
    'BusinessProcess' => 'business_processes',
    'ClientStakeholder' => 'client_stakeholders',
    'DiscoveryRecord' => 'discovery_records',
    'Questionnaire' => 'questionnaires',
    'Assessment' => 'assessments',
    'Response' => 'responses',
    'Interview' => 'interviews',
    'InterviewNote' => 'interview_notes',
    'Asset' => 'assets',
    'Document' => 'documents',
    'Evidence' => 'evidence',
    'Framework' => 'frameworks',
    'Control' => 'controls',
    'ControlAssessment' => 'control_assessments',
    'Threat' => 'threats',
    'Vulnerability' => 'vulnerabilities',
    'Risk' => 'risks',
    'RiskTreatment' => 'risk_treatments',
    'RiskAcceptance' => 'risk_acceptances',
    'Policy' => 'policies',
    'Audit' => 'audits',
    'Finding' => 'findings',
    'ActionItem' => 'actions',
    'Report' => 'reports',
    'AiSuggestion' => 'ai_suggestions',
    'MaturityAssessment' => 'maturity_assessments',
    'Question' => 'questions',
];

$migrationText = '';
foreach (glob($migrationsDir.'/*.php') as $file) {
    $migrationText .= file_get_contents($file)."\n";
}

foreach (glob($modelsDir.'/*.php') as $file) {
    $code = file_get_contents($file);
    $class = basename($file, '.php');
    $hasSoft = str_contains($code, 'SoftDeletes');
    $table = $map[$class] ?? null;
    if (! $table) {
        if ($hasSoft) {
            echo "CHECK  {$class}: SoftDeletes present, table mapping unknown\n";
        }
        continue;
    }

    // crude: does Schema::create('table' ... include softDeletes before next Schema::create
    if (! preg_match("/Schema::create\('".preg_quote($table, '/')."'(.*?)Schema::create\(/s", $migrationText."Schema::create('__END__'", $m)) {
        if (! preg_match("/Schema::create\('".preg_quote($table, '/')."'(.*)$/s", $migrationText, $m)) {
            echo "MISSING migration block for {$table}\n";
            continue;
        }
    }
    $block = $m[1];
    $hasCol = str_contains($block, 'softDeletes(') || str_contains($block, "deleted_at");
    if ($hasSoft && ! $hasCol) {
        echo "MISMATCH {$class} => {$table}: SoftDeletes on model, no deleted_at in migration\n";
    } elseif (! $hasSoft && $hasCol) {
        echo "OPTIONAL {$class} => {$table}: deleted_at in migration, no SoftDeletes on model\n";
    } else {
        echo "OK       {$class} => {$table}\n";
    }
}
