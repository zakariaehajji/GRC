<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Engagement;
use App\Models\Evidence;
use App\Models\FieldTask;
use App\Models\FieldTaskProof;
use App\Models\Finding;
use App\Models\Policy;
use App\Models\Report;
use App\Models\ReportSnapshot;
use App\Models\ReportTemplate;
use App\Models\Risk;
use App\Support\FieldPlaybookI18n;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StageReportService
{
    public function __construct(private readonly FieldWorkService $fieldWork)
    {
    }

    public static function stageMeta(int $day, string $lang = 'fr'): array
    {
        $stages = [
            1 => [
                'fr' => ['code' => 'stage_d1_kickoff', 'title' => 'Rapport d’étape — Lancement & découverte', 'subtitle' => 'Kickoff, contexte école, premiers constats'],
                'ar' => ['code' => 'stage_d1_kickoff', 'title' => 'تقرير مرحلي — الانطلاق والاكتشاف', 'subtitle' => 'الاجتماع الافتتاحي وسياق المدرسة وأولى الملاحظات'],
            ],
            2 => [
                'fr' => ['code' => 'stage_d2_assets', 'title' => 'Rapport d’étape — Actifs & accès', 'subtitle' => 'Inventaire réseau/apps et revue des accès'],
                'ar' => ['code' => 'stage_d2_assets', 'title' => 'تقرير مرحلي — الأصول والوصول', 'subtitle' => 'جرد الشبكة/التطبيقات ومراجعة الصلاحيات'],
            ],
            3 => [
                'fr' => ['code' => 'stage_d3_controls', 'title' => 'Rapport d’étape — Contrôles & sauvegardes', 'subtitle' => 'Preuves de contrôles, labs, traitements risques'],
                'ar' => ['code' => 'stage_d3_controls', 'title' => 'تقرير مرحلي — الضوابط والنسخ الاحتياطي', 'subtitle' => 'أدلة الضوابط والمختبرات ومعالجة المخاطر'],
            ],
            4 => [
                'fr' => ['code' => 'stage_d4_findings', 'title' => 'Rapport d’étape — Findings & registre', 'subtitle' => 'Findings, actions, registre des risques v1'],
                'ar' => ['code' => 'stage_d4_findings', 'title' => 'تقرير مرحلي — النتائج وسجل المخاطر', 'subtitle' => 'النتائج والإجراءات وسجل المخاطر الإصدار 1'],
            ],
            5 => [
                'fr' => ['code' => 'stage_d5_review', 'title' => 'Rapport d’étape — Revue management', 'subtitle' => 'Pack direction, maturité narrative, draft rapport'],
                'ar' => ['code' => 'stage_d5_review', 'title' => 'تقرير مرحلي — مراجعة الإدارة', 'subtitle' => 'حزمة الإدارة والمسودة السردية'],
            ],
            6 => [
                'fr' => ['code' => 'stage_d6_validation', 'title' => 'Rapport d’étape — Validation client', 'subtitle' => 'Feedback ESIAI, handoffs, roadmap 90 jours'],
                'ar' => ['code' => 'stage_d6_validation', 'title' => 'تقرير مرحلي — تحقق العميل', 'subtitle' => 'ملاحظات ESIAI والتسليم وخارطة 90 يوماً'],
            ],
            7 => [
                'fr' => ['code' => 'stage_d7_closeout', 'title' => 'Rapport de clôture — Livrables & reste à faire', 'subtitle' => 'Snapshot final, backlog système, transfert'],
                'ar' => ['code' => 'stage_d7_closeout', 'title' => 'تقرير الإغلاق — المخرجات والمتبقي', 'subtitle' => 'اللقطة النهائية والمتبقي والتسليم'],
            ],
        ];

        $lang = in_array($lang, ['fr', 'ar'], true) ? $lang : 'fr';
        $day = max(1, min(7, $day));

        return $stages[$day][$lang];
    }

    public function build(Engagement $engagement, int $day, string $lang = 'fr'): array
    {
        $lang = in_array($lang, ['fr', 'ar'], true) ? $lang : 'fr';
        $day = max(1, min(7, $day));
        $this->fieldWork->ensureState($engagement);
        $this->fieldWork->generateDay($engagement, $day);

        $meta = self::stageMeta($day, $lang);
        $engagement->load('client');

        $tasks = FieldTask::query()
            ->with(['assignee:id,name,email', 'proofs'])
            ->where('engagement_id', $engagement->id)
            ->where('day_number', $day)
            ->orderBy('field_role')
            ->get()
            ->map(function (FieldTask $task) use ($lang) {
                $row = FieldPlaybookI18n::localize($task->toArray(), $lang);
                $row['proofs_count'] = $task->proofs->count();
                $row['assignee_name'] = $task->assignee?->name;
                $row['role_label'] = FieldPlaybookI18n::roleLabel($task->field_role, $lang);

                return $row;
            })
            ->values()
            ->all();

        $proofs = FieldTaskProof::query()
            ->where('engagement_id', $engagement->id)
            ->whereIn('field_task_id', collect($tasks)->pluck('id'))
            ->latest()
            ->get(['id', 'label', 'original_filename', 'created_at', 'field_task_id']);

        $summary = [
            'total' => count($tasks),
            'done' => collect($tasks)->where('status', 'done')->count(),
            'in_progress' => collect($tasks)->where('status', 'in_progress')->count(),
            'todo' => collect($tasks)->where('status', 'todo')->count(),
            'blocked' => collect($tasks)->where('status', 'blocked')->count(),
            'proofs' => $proofs->count(),
        ];

        $byRole = collect($tasks)->groupBy('field_role')->map(function ($items, $role) use ($lang) {
            return [
                'role' => $role,
                'role_label' => FieldPlaybookI18n::roleLabel((string) $role, $lang),
                'total' => $items->count(),
                'done' => $items->where('status', 'done')->count(),
                'tasks' => $items->values()->all(),
            ];
        })->values()->all();

        $metrics = [
            'assets' => Asset::query()->where('engagement_id', $engagement->id)->count(),
            'evidence' => Evidence::query()->where('engagement_id', $engagement->id)->count(),
            'risks' => Risk::query()->where('engagement_id', $engagement->id)->count(),
            'findings' => Finding::query()->where('engagement_id', $engagement->id)->count(),
            'policies' => Policy::query()->where('engagement_id', $engagement->id)->count(),
        ];

        $remaining = $this->fieldWork->remainingWork($engagement);
        $copy = $this->copy($lang);

        return [
            'lang' => $lang,
            'day' => $day,
            'meta' => $meta,
            'generated_at' => now()->toIso8601String(),
            'classification' => $copy['classification'],
            'client' => [
                'name' => $engagement->client?->company_name,
                'legal_name' => $engagement->client?->legal_name,
                'city' => $engagement->client?->city,
                'country' => $engagement->client?->country,
            ],
            'engagement' => [
                'id' => $engagement->id,
                'reference' => $engagement->reference,
                'title' => $engagement->title,
                'type' => $engagement->engagement_type,
                'scope' => $engagement->scope,
                'exclusions' => $engagement->exclusions,
            ],
            'summary' => $summary,
            'by_role' => $byRole,
            'tasks' => $tasks,
            'proofs' => $proofs,
            'metrics' => $metrics,
            'remaining' => $remaining,
            'executive_summary' => $this->executiveSummary($summary, $metrics, $day, $lang),
            'recommendations' => $this->recommendations($day, $lang, $summary, $metrics),
            'disclaimers' => $copy['disclaimers'],
            'labels' => $copy['labels'],
        ];
    }

    public function renderHtml(array $payload): string
    {
        $l = $payload['labels'];
        $rtl = ($payload['lang'] ?? 'fr') === 'ar';
        $dir = $rtl ? 'rtl' : 'ltr';
        $metaAlign = $rtl ? 'left' : 'right';
        $font = $rtl
            ? "'Noto Naskh Arabic','Segoe UI',Tahoma,sans-serif"
            : "'Segoe UI','Helvetica Neue',Arial,sans-serif";
        $langAttr = e((string) ($payload['lang'] ?? 'fr'));

        $rows = '';
        foreach ($payload['by_role'] as $group) {
            $taskLis = '';
            foreach ($group['tasks'] as $task) {
                $status = e($task['status']);
                $title = e($task['title']);
                $proofs = (int) ($task['proofs_count'] ?? 0);
                $taskLis .= "<li><strong>{$title}</strong> — <em>{$status}</em> · {$proofs} {$l['proofs']}</li>";
            }
            $role = e($group['role_label']);
            $rows .= "<section class='block'><h3>{$role} ({$group['done']}/{$group['total']})</h3><ul>{$taskLis}</ul></section>";
        }

        $metrics = $payload['metrics'];
        $recs = collect($payload['recommendations'])->map(fn ($r) => '<li>'.e($r).'</li>')->implode('');
        $disclaimers = collect($payload['disclaimers'])->map(fn ($r) => '<li>'.e($r).'</li>')->implode('');
        $exec = e($payload['executive_summary']);
        $client = e($payload['client']['name'] ?? '');
        $ref = e($payload['engagement']['reference'] ?? '');
        $title = e($payload['meta']['title']);
        $subtitle = e($payload['meta']['subtitle']);
        $generated = e($payload['generated_at']);
        $classif = e($payload['classification']);
        $scope = e($payload['engagement']['scope'] ?? '—');
        $excl = e($payload['engagement']['exclusions'] ?? '—');
        $dayNum = (int) $payload['day'];
        $sumDone = (int) $payload['summary']['done'];
        $sumTotal = (int) $payload['summary']['total'];
        $sumProofs = (int) $payload['summary']['proofs'];
        $mAssets = (int) $metrics['assets'];
        $mRisks = (int) $metrics['risks'];
        $mEvidence = (int) $metrics['evidence'];
        $mFindings = (int) $metrics['findings'];
        $mPolicies = (int) $metrics['policies'];
        $openCount = (int) ($payload['remaining']['open_count'] ?? 0);

        return <<<HTML
<!DOCTYPE html>
<html lang="{$langAttr}" dir="{$dir}">
<head>
  <meta charset="utf-8" />
  <title>{$title}</title>
  <style>
    @page { margin: 18mm; }
    body { font-family: {$font}; color:#0f172a; margin:0; background:#f8fafc; }
    .page { max-width: 920px; margin: 0 auto; background:#fff; padding: 32px 36px; box-shadow: 0 10px 40px rgba(15,23,42,.08); }
    .banner { display:flex; justify-content:space-between; gap:16px; border-bottom:3px solid #14213d; padding-bottom:16px; margin-bottom:22px; }
    .brand { font-size:13px; letter-spacing:.12em; text-transform:uppercase; color:#64748b; }
    h1 { margin:6px 0 4px; font-size:26px; color:#14213d; line-height:1.25; }
    .subtitle { color:#475569; margin:0; }
    .meta { text-align: {$metaAlign}; font-size:12px; color:#64748b; }
    .pill { display:inline-block; background:#14213d; color:#fff; padding:4px 10px; border-radius:999px; font-size:11px; margin-top:8px; }
    .grid { display:grid; grid-template-columns: repeat(4,1fr); gap:10px; margin:18px 0; }
    .kpi { background:#f1f5f9; border:1px solid #e2e8f0; border-radius:12px; padding:12px; }
    .kpi b { display:block; font-size:22px; color:#14213d; }
    .kpi span { font-size:11px; color:#64748b; text-transform:uppercase; letter-spacing:.04em; }
    h2 { font-size:15px; text-transform:uppercase; letter-spacing:.08em; color:#1f3a5f; border-bottom:1px solid #e2e8f0; padding-bottom:6px; margin-top:26px; }
    h3 { font-size:14px; color:#0f172a; margin-bottom:6px; }
    .block { background:#fcfdff; border:1px solid #e2e8f0; border-radius:12px; padding:12px 14px; margin:10px 0; }
    ul { margin:8px 0 0 18px; padding:0; }
    li { margin:4px 0; line-height:1.45; }
    .footer { margin-top:28px; font-size:11px; color:#64748b; border-top:1px solid #e2e8f0; padding-top:12px; }
    .disclaimer { background:#fff7ed; border:1px solid #fed7aa; border-radius:12px; padding:12px; }
    @media print { body{background:#fff;} .page{box-shadow:none; padding:0;} .no-print{display:none!important;} }
  </style>
</head>
<body>
  <div class="page">
    <div class="banner">
      <div>
        <div class="brand">GRC Consultant OS</div>
        <h1>{$title}</h1>
        <p class="subtitle">{$subtitle}</p>
        <span class="pill">{$classif}</span>
      </div>
      <div class="meta">
        <div><strong>{$l['client']}</strong><br>{$client}</div>
        <div style="margin-top:8px"><strong>{$l['engagement']}</strong><br>{$ref}</div>
        <div style="margin-top:8px"><strong>{$l['day']}</strong> {$dayNum}</div>
        <div style="margin-top:8px">{$generated}</div>
      </div>
    </div>

    <h2>{$l['executive']}</h2>
    <p>{$exec}</p>

    <div class="grid">
      <div class="kpi"><b>{$sumDone}/{$sumTotal}</b><span>{$l['tasks_done']}</span></div>
      <div class="kpi"><b>{$sumProofs}</b><span>{$l['proofs']}</span></div>
      <div class="kpi"><b>{$mAssets}</b><span>{$l['assets']}</span></div>
      <div class="kpi"><b>{$mRisks}</b><span>{$l['risks']}</span></div>
    </div>

    <h2>{$l['scope']}</h2>
    <div class="block"><strong>{$l['in_scope']}:</strong> {$scope}<br><br><strong>{$l['exclusions']}:</strong> {$excl}</div>

    <h2>{$l['progress_by_role']}</h2>
    {$rows}

    <h2>{$l['system_metrics']}</h2>
    <div class="grid">
      <div class="kpi"><b>{$mEvidence}</b><span>{$l['evidence']}</span></div>
      <div class="kpi"><b>{$mFindings}</b><span>{$l['findings']}</span></div>
      <div class="kpi"><b>{$mPolicies}</b><span>{$l['policies']}</span></div>
      <div class="kpi"><b>{$openCount}</b><span>{$l['still_open']}</span></div>
    </div>

    <h2>{$l['recommendations']}</h2>
    <ul>{$recs}</ul>

    <h2>{$l['disclaimers']}</h2>
    <div class="disclaimer"><ul>{$disclaimers}</ul></div>

    <div class="footer">
      {$l['footer']} · GRC Consultant OS · {$ref}
    </div>
  </div>
</body>
</html>
HTML;
    }

    public function persist(Engagement $engagement, int $day, string $lang, $authorId): Report
    {
        $payload = $this->build($engagement, $day, $lang);
        $meta = $payload['meta'];

        $template = ReportTemplate::query()->updateOrCreate(
            ['code' => $meta['code']],
            [
                'name' => $meta['title'],
                'description' => $meta['subtitle'],
                'output_formats' => 'pdf,html,json',
            ]
        );

        $report = Report::query()->create([
            'client_id' => $engagement->client_id,
            'engagement_id' => $engagement->id,
            'report_template_id' => $template->id,
            'reference' => 'RPT-D'.$day.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(3)),
            'title' => $meta['title'],
            'format' => 'html',
            'classification' => 'confidential',
            'version' => '1.0',
            'status' => 'generated',
            'author_id' => $authorId,
            'issue_date' => now()->toDateString(),
            'metadata' => [
                'stage_day' => $day,
                'lang' => $lang,
                'template_code' => $meta['code'],
            ],
        ]);

        $html = $this->renderHtml($payload);
        $path = "reports/{$engagement->id}/{$report->id}.html";
        Storage::disk('local')->put($path, $html);
        $report->update(['storage_path' => $path]);

        ReportSnapshot::query()->create([
            'report_id' => $report->id,
            'payload' => $payload,
            'checksum' => hash('sha256', json_encode($payload)),
            'is_immutable' => true,
        ]);

        return $report->fresh('template');
    }

    private function executiveSummary(array $summary, array $metrics, int $day, string $lang): string
    {
        if ($lang === 'ar') {
            return "اليوم {$day}: أُنجز {$summary['done']} من {$summary['total']} مهام ميدانية مع {$summary['proofs']} إثباتاً. الحالة الحالية في النظام: {$metrics['assets']} أصلاً، {$metrics['evidence']} دليلاً، {$metrics['risks']} مخاطرة، {$metrics['findings']} نتيجة. هذا تقرير مرحلي مهني وليس شهادة امتثال.";
        }

        return "Jour {$day} : {$summary['done']}/{$summary['total']} tâches terrain terminées, {$summary['proofs']} preuves collectées. État système : {$metrics['assets']} actifs, {$metrics['evidence']} preuves, {$metrics['risks']} risques, {$metrics['findings']} findings. Rapport d’étape professionnel — pas une déclaration de certification.";
    }

    private function recommendations(int $day, string $lang, array $summary, array $metrics): array
    {
        $open = max(0, $summary['total'] - $summary['done']);
        if ($lang === 'ar') {
            $recs = [
                $open > 0 ? "إغلاق {$open} مهام متبقية لليوم {$day} قبل التقدم." : "اليوم {$day} مكتمل — يمكن الانتقال لليوم التالي.",
                'الحفاظ على جودة الإثباتات (بدون بيانات دخول ظاهرة).',
                'تحديث وحدات GRC المذكورة في كل مهمة (أصول، أدلة، مخاطر، سياسات).',
            ];
            if ($metrics['risks'] === 0 && $day >= 2) {
                $recs[] = 'إدخال المخاطر ذات الأولوية في سجل المخاطر.';
            }
            if ($day >= 4 && $metrics['findings'] === 0) {
                $recs[] = 'تحويل ملاحظات التدقيق إلى نتائج وإجراءات.';
            }

            return $recs;
        }

        $recs = [
            $open > 0 ? "Clôturer les {$open} tâches restantes du jour {$day} avant d’avancer." : "Jour {$day} complet — possible de passer au jour suivant.",
            'Maintenir la qualité des preuves (aucun secret visible).',
            'Mettre à jour les modules GRC cités dans chaque tâche (actifs, preuves, risques, politiques).',
        ];
        if ($metrics['risks'] === 0 && $day >= 2) {
            $recs[] = 'Saisir les risques prioritaires dans le registre.';
        }
        if ($day >= 4 && $metrics['findings'] === 0) {
            $recs[] = 'Transformer les observations d’audit en findings et actions.';
        }

        return $recs;
    }

    private function copy(string $lang): array
    {
        if ($lang === 'ar') {
            return [
                'classification' => 'سري — استخدام استشاري',
                'disclaimers' => [
                    'يعكس هذا التقرير حالة التقييم وقت إنشائه فقط.',
                    'نسب التنفيذ ليست شهادة ISO ولا إقراراً قانونياً بالامتثال.',
                    'محتوى الأطر التجريبية ليس نصاً رسمياً مرخّصاً.',
                ],
                'labels' => [
                    'client' => 'العميل',
                    'engagement' => 'المهمة',
                    'day' => 'اليوم',
                    'executive' => 'الملخص التنفيذي',
                    'tasks_done' => 'المهام المكتملة',
                    'proofs' => 'إثباتات',
                    'assets' => 'أصول',
                    'risks' => 'مخاطر',
                    'scope' => 'النطاق',
                    'in_scope' => 'ضمن النطاق',
                    'exclusions' => 'الاستثناءات',
                    'progress_by_role' => 'التقدم حسب الدور',
                    'system_metrics' => 'مؤشرات النظام',
                    'evidence' => 'أدلة',
                    'findings' => 'نتائج',
                    'policies' => 'سياسات',
                    'still_open' => 'ما زال مفتوحاً',
                    'recommendations' => 'التوصيات',
                    'disclaimers' => 'إخلاء المسؤولية',
                    'footer' => 'مخرج استشاري مهني',
                ],
            ];
        }

        return [
            'classification' => 'Confidentiel — usage consulting',
            'disclaimers' => [
                'Ce rapport reflète l’état d’évaluation au moment de la génération.',
                'Les métriques d’implémentation ne constituent ni une certification ISO ni une déclaration légale de conformité.',
                'Le contenu framework démo n’est pas un texte officiel licencié.',
            ],
            'labels' => [
                'client' => 'Client',
                'engagement' => 'Engagement',
                'day' => 'Jour',
                'executive' => 'Synthèse exécutive',
                'tasks_done' => 'Tâches terminées',
                'proofs' => 'Preuves',
                'assets' => 'Actifs',
                'risks' => 'Risques',
                'scope' => 'Périmètre',
                'in_scope' => 'Dans le périmètre',
                'exclusions' => 'Exclusions',
                'progress_by_role' => 'Avancement par rôle',
                'system_metrics' => 'Indicateurs système',
                'evidence' => 'Preuves dépôt',
                'findings' => 'Findings',
                'policies' => 'Politiques',
                'still_open' => 'Encore ouvert',
                'recommendations' => 'Recommandations',
                'disclaimers' => 'Avertissements',
                'footer' => 'Livrable consulting professionnel',
            ],
        ];
    }
}
