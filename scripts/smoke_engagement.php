<?php

declare(strict_types=1);

function req(string $method, string $url, ?string $token = null, ?array $json = null, ?string $filePath = null): array
{
    $headers = ["Accept: application/json"];
    if ($token) {
        $headers[] = "Authorization: Bearer {$token}";
    }

    if ($filePath) {
        $boundary = '----grc'.bin2hex(random_bytes(8));
        $headers[] = "Content-Type: multipart/form-data; boundary={$boundary}";
        $body = '';
        foreach ($json ?? [] as $k => $v) {
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$k}\"\r\n\r\n{$v}\r\n";
        }
        $filename = basename($filePath);
        $contents = file_get_contents($filePath);
        $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"file\"; filename=\"{$filename}\"\r\nContent-Type: text/plain\r\n\r\n{$contents}\r\n";
        $body .= "--{$boundary}--\r\n";
    } else {
        $headers[] = 'Content-Type: application/json';
        $body = $json !== null ? json_encode($json) : null;
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers)."\r\n",
            'content' => $body,
            'ignore_errors' => true,
        ],
    ]);

    $raw = (string) file_get_contents($url, false, $ctx);
    $status = 0;
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $h, $m)) {
            $status = (int) $m[1];
        }
    }

    return ['status' => $status, 'body' => json_decode($raw, true), 'raw' => $raw];
}

$base = 'http://127.0.0.1:8001/api/v1';
$fail = 0;

function step(string $label, array $res, int $expect = 200): array
{
    global $fail;
    $ok = $res['status'] === $expect || ($expect === 200 && $res['status'] === 201);
    if (! $ok) {
        $fail++;
        echo "[FAIL] {$label} => HTTP {$res['status']}\n";
        echo substr($res['raw'], 0, 400)."\n\n";
    } else {
        echo "[OK]   {$label} => HTTP {$res['status']}\n";
    }

    return $res['body'] ?? [];
}

$login = step('login', req('POST', "$base/auth/login", null, [
    'email' => 'consultant@grc.local',
    'password' => 'ChangeMe!Consult123',
    'device_name' => 'smoke',
]));
$token = $login['token'] ?? '';

$dash = step('dashboard', req('GET', "$base/dashboard/overview", $token));
$clients = step('clients', req('GET', "$base/clients", $token));
$atlas = null;
foreach (($clients['data'] ?? []) as $c) {
    if (($c['company_name'] ?? '') === 'Atlas Manufacturing SA') {
        $atlas = $c;
        break;
    }
}
if (! $atlas) {
    echo "[FAIL] Atlas client missing\n";
    exit(1);
}

$engList = step('engagements', req('GET', "$base/engagements?client_id={$atlas['id']}", $token));
$eng = $engList['data'][0] ?? null;
if (! $eng) {
    echo "[FAIL] No engagement for Atlas\n";
    exit(1);
}
$eid = $eng['id'];
echo "Using engagement {$eng['reference']} ({$eid})\n";

step('discovery', req('GET', "$base/engagements/{$eid}/discovery", $token));
step('add department', req('POST', "$base/engagements/{$eid}/discovery/departments", $token, [
    'name' => 'Security Operations',
    'manager_name' => 'Smoke Test',
]), 201);
step('add process', req('POST', "$base/engagements/{$eid}/discovery/processes", $token, [
    'name' => 'Order-to-Cash',
    'criticality' => 'high',
]), 201);

$templates = step('questionnaires', req('GET', "$base/questionnaires", $token));
$qid = $templates['data'][0]['id'] ?? null;
$assessment = step('start assessment', req('POST', "$base/engagements/{$eid}/assessments", $token, [
    'questionnaire_id' => $qid,
]), 201);
$aid = $assessment['data']['id'] ?? $assessment['id'] ?? null;
$detail = step('show assessment', req('GET', "$base/engagements/{$eid}/assessments/{$aid}", $token));
$questionId = $detail['data']['questionnaire_version']['sections'][0]['questions'][0]['id']
    ?? $detail['questionnaire_version']['sections'][0]['questions'][0]['id']
    ?? null;
if ($questionId) {
    step('save response', req('POST', "$base/engagements/{$eid}/assessments/{$aid}/responses", $token, [
        'question_id' => $questionId,
        'answer_status' => 'partially',
        'explanation' => 'Smoke test answer — evidence still required.',
    ]));
}

$interview = step('interview', req('POST', "$base/engagements/{$eid}/interviews", $token, [
    'title' => 'CISO kickoff interview',
    'mode' => 'on_site',
    'interviewee_name' => 'Fatima El Amrani',
]), 201);
$iid = $interview['data']['id'] ?? $interview['id'] ?? null;
step('interview note', req('POST', "$base/engagements/{$eid}/interviews/{$iid}/notes", $token, [
    'content' => 'Access reviews are informal; no quarterly attestation.',
]), 201);

step('create asset', req('POST', "$base/engagements/{$eid}/assets", $token, [
    'name' => 'ERP Application Server',
    'category' => 'hardware',
    'criticality' => 'high',
    'owner_name' => 'IT Ops',
]), 201);

$tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'grc-smoke-evidence.txt';
file_put_contents($tmp, "Smoke evidence for Atlas engagement.\nNo confidential production data.\n");
step('upload evidence', req('POST', "$base/engagements/{$eid}/evidence", $token, [
    'title' => 'Smoke evidence note',
    'summary' => 'Synthetic evidence for pipeline validation',
], $tmp), 201);

$fw = step('frameworks', req('GET', "$base/frameworks", $token));
$versionId = $fw['data'][0]['versions'][0]['id'] ?? null;
step('init compliance', req('POST', "$base/engagements/{$eid}/compliance/initialize", $token, [
    'framework_version_id' => $versionId,
]));
$comp = step('compliance list', req('GET', "$base/engagements/{$eid}/compliance", $token));
$ca = $comp['data']['assessments'][0]['id'] ?? null;
if ($ca) {
    step('update control', req('PUT', "$base/engagements/{$eid}/compliance/{$ca}", $token, [
        'implementation_status' => 'partially_implemented',
        'implementation_percentage' => 40,
        'gap_description' => 'Documented process incomplete',
        'assessment_notes' => 'Smoke assessment',
    ]));
}

step('create risk', req('POST', "$base/engagements/{$eid}/risks", $token, [
    'title' => 'Ransomware against ERP',
    'description' => 'Unpatched edge services increase ransomware likelihood.',
    'likelihood' => 4,
    'impact' => 5,
    'treatment_strategy' => 'mitigate',
]), 201);

step('create policy', req('POST', "$base/engagements/{$eid}/policies", $token, [
    'title' => 'Access Control Policy',
    'category' => 'Access Control Policy',
    'content' => 'Draft policy for smoke test. Requires consultant and client approval.',
]), 201);

step('create audit', req('POST', "$base/engagements/{$eid}/audits", $token, [
    'title' => 'Access control internal audit',
    'objectives' => 'Validate joiner-mover-leaver controls',
]), 201);

$finding = step('create finding', req('POST', "$base/engagements/{$eid}/findings", $token, [
    'title' => 'No formal access review cadence',
    'finding_type' => 'non_conformity',
    'severity' => 'high',
    'description' => 'Access rights are reviewed ad hoc.',
    'recommendation' => 'Implement quarterly access reviews with evidence.',
]), 201);
$fid = $finding['data']['id'] ?? $finding['id'] ?? null;

$action = step('create action', req('POST', "$base/engagements/{$eid}/actions", $token, [
    'title' => 'Establish quarterly access review',
    'finding_id' => $fid,
    'priority' => 'high',
    'responsible_person' => 'CISO',
]), 201);
$acid = $action['data']['id'] ?? $action['id'] ?? null;
step('action pending validation', req('PUT', "$base/engagements/{$eid}/actions/{$acid}", $token, [
    'status' => 'completed',
    'progress_percentage' => 100,
]));

$maturity = step('maturity', req('GET', "$base/engagements/{$eid}/maturity", $token));
$domainId = $maturity['data']['domains'][0]['domain_id'] ?? null;
step('upsert maturity', req('POST', "$base/engagements/{$eid}/maturity", $token, [
    'maturity_domain_id' => $domainId,
    'current_level' => 2,
    'target_level' => 4,
]));

step('ai suggestion', req('POST', "$base/ai/suggestions", $token, [
    'engagement_id' => $eid,
    'job_type' => 'gap_identification',
    'input' => ['topic' => 'Access reviews for ERP'],
]), 201);

$templatesR = step('report templates', req('GET', "$base/report-templates", $token));
$tid = $templatesR['data'][0]['id'] ?? null;
$report = step('generate report', req('POST', "$base/engagements/{$eid}/reports", $token, [
    'report_template_id' => $tid,
    'format' => 'pdf',
    'title' => 'Atlas Smoke Technical Assessment',
]), 201);
$rid = $report['data']['id'] ?? null;
if ($rid) {
    step('approve report', req('POST', "$base/engagements/{$eid}/reports/{$rid}/approve", $token));
}

step('dashboard after work', req('GET', "$base/dashboard/overview", $token));

echo $fail === 0 ? "\nSMOKE PASSED\n" : "\nSMOKE FAILED ({$fail})\n";
exit($fail === 0 ? 0 : 1);
