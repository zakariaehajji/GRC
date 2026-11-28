<?php

use App\Http\Controllers\Api\V1\AiController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientContactController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ComplianceController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DiscoveryController;
use App\Http\Controllers\Api\V1\EngagementController;
use App\Http\Controllers\Api\V1\EngagementMilestoneController;
use App\Http\Controllers\Api\V1\EngagementStakeholderController;
use App\Http\Controllers\Api\V1\EvidenceController;
use App\Http\Controllers\Api\V1\FrameworkController;
use App\Http\Controllers\Api\V1\GovernanceController;
use App\Http\Controllers\Api\V1\InterviewController;
use App\Http\Controllers\Api\V1\MaturityController;
use App\Http\Controllers\Api\V1\QuestionnaireController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RiskController;
use App\Http\Controllers\Api\V1\FieldWorkController;
use App\Http\Controllers\Api\V1\SearchController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => 'grc-consultant-os-api',
        'version' => '1.0.0',
    ]));

    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/dashboard/overview', [DashboardController::class, 'overview']);
        Route::get('/search', SearchController::class);

        Route::get('/field/me', [FieldWorkController::class, 'me']);
        Route::get('/field/today', [FieldWorkController::class, 'today']);
        Route::get('/field/progress', [FieldWorkController::class, 'progress']);
        Route::get('/field/remaining', [FieldWorkController::class, 'remaining']);
        Route::post('/field/advance-day', [FieldWorkController::class, 'advanceDay']);
        Route::get('/field/stage-report', [FieldWorkController::class, 'stageReport']);
        Route::get('/field/stage-report/html', [FieldWorkController::class, 'stageReportHtml']);
        Route::post('/field/stage-report/generate', [FieldWorkController::class, 'generateStageReport']);
        Route::get('/field/stage-reports/{reportId}/file', [FieldWorkController::class, 'downloadStageReportFile']);
        Route::get('/field/tasks/{task}', [FieldWorkController::class, 'showTask']);
        Route::post('/field/tasks/{task}/start', [FieldWorkController::class, 'startTask']);
        Route::put('/field/tasks/{task}/checklist', [FieldWorkController::class, 'updateChecklist']);
        Route::post('/field/tasks/{task}/complete', [FieldWorkController::class, 'completeTask']);
        Route::post('/field/tasks/{task}/proofs', [FieldWorkController::class, 'uploadProof']);

        Route::apiResource('clients', ClientController::class);
        Route::post('/clients/{client}/archive', [ClientController::class, 'archive']);
        Route::post('/clients/{client}/restore', [ClientController::class, 'restore']);
        Route::get('/clients/{client}/engagements', [ClientController::class, 'engagements']);
        Route::get('/clients/{client}/contacts', [ClientContactController::class, 'index']);
        Route::post('/clients/{client}/contacts', [ClientContactController::class, 'store']);
        Route::put('/clients/{client}/contacts/{contact}', [ClientContactController::class, 'update']);
        Route::delete('/clients/{client}/contacts/{contact}', [ClientContactController::class, 'destroy']);

        Route::get('/engagements', [EngagementController::class, 'index']);
        Route::post('/engagements', [EngagementController::class, 'store']);
        Route::get('/engagements/{engagement}', [EngagementController::class, 'show']);
        Route::put('/engagements/{engagement}', [EngagementController::class, 'update']);
        Route::patch('/engagements/{engagement}', [EngagementController::class, 'update']);
        Route::delete('/engagements/{engagement}', [EngagementController::class, 'destroy']);
        Route::get('/engagements/{engagement}/dashboard', [EngagementController::class, 'dashboard']);

        Route::get('/engagements/{engagement}/milestones', [EngagementMilestoneController::class, 'index']);
        Route::post('/engagements/{engagement}/milestones', [EngagementMilestoneController::class, 'store']);
        Route::put('/engagements/{engagement}/milestones/{milestone}', [EngagementMilestoneController::class, 'update']);
        Route::delete('/engagements/{engagement}/milestones/{milestone}', [EngagementMilestoneController::class, 'destroy']);

        Route::get('/engagements/{engagement}/stakeholders', [EngagementStakeholderController::class, 'index']);
        Route::post('/engagements/{engagement}/stakeholders', [EngagementStakeholderController::class, 'store']);
        Route::put('/engagements/{engagement}/stakeholders/{stakeholder}', [EngagementStakeholderController::class, 'update']);
        Route::delete('/engagements/{engagement}/stakeholders/{stakeholder}', [EngagementStakeholderController::class, 'destroy']);

        Route::get('/engagements/{engagement}/discovery', [DiscoveryController::class, 'show']);
        Route::put('/engagements/{engagement}/discovery/{record}', [DiscoveryController::class, 'updateRecord']);
        Route::post('/engagements/{engagement}/discovery/processes', [DiscoveryController::class, 'storeProcess']);
        Route::post('/engagements/{engagement}/discovery/departments', [DiscoveryController::class, 'storeDepartment']);
        Route::post('/engagements/{engagement}/discovery/locations', [DiscoveryController::class, 'storeLocation']);
        Route::post('/engagements/{engagement}/discovery/stakeholders', [DiscoveryController::class, 'storeStakeholder']);

        Route::get('/questionnaires', [QuestionnaireController::class, 'templates']);
        Route::get('/questionnaires/{questionnaire}', [QuestionnaireController::class, 'showTemplate']);
        Route::get('/engagements/{engagement}/assessments', [QuestionnaireController::class, 'assessments']);
        Route::post('/engagements/{engagement}/assessments', [QuestionnaireController::class, 'startAssessment']);
        Route::get('/engagements/{engagement}/assessments/{assessment}', [QuestionnaireController::class, 'showAssessment']);
        Route::post('/engagements/{engagement}/assessments/{assessment}/responses', [QuestionnaireController::class, 'saveResponse']);
        Route::post('/engagements/{engagement}/assessments/{assessment}/complete', [QuestionnaireController::class, 'completeAssessment']);

        Route::get('/engagements/{engagement}/interviews', [InterviewController::class, 'index']);
        Route::post('/engagements/{engagement}/interviews', [InterviewController::class, 'store']);
        Route::post('/engagements/{engagement}/interviews/{interview}/notes', [InterviewController::class, 'addNote']);

        Route::get('/engagements/{engagement}/assets', [AssetController::class, 'index']);
        Route::post('/engagements/{engagement}/assets', [AssetController::class, 'store']);
        Route::post('/engagements/{engagement}/assets/import', [AssetController::class, 'importCsv']);
        Route::get('/engagements/{engagement}/assets/{asset}', [AssetController::class, 'show']);
        Route::put('/engagements/{engagement}/assets/{asset}', [AssetController::class, 'update']);
        Route::delete('/engagements/{engagement}/assets/{asset}', [AssetController::class, 'destroy']);

        Route::get('/engagements/{engagement}/evidence', [EvidenceController::class, 'index']);
        Route::post('/engagements/{engagement}/evidence', [EvidenceController::class, 'store']);
        Route::get('/engagements/{engagement}/evidence/{evidence}/download', [EvidenceController::class, 'download']);
        Route::get('/engagements/{engagement}/evidence/{evidence}/file', [EvidenceController::class, 'stream']);

        Route::get('/frameworks', [FrameworkController::class, 'index']);
        Route::get('/frameworks/{framework}', [FrameworkController::class, 'show']);
        Route::get('/frameworks/{framework}/controls', [FrameworkController::class, 'controls']);

        Route::get('/engagements/{engagement}/compliance', [ComplianceController::class, 'index']);
        Route::post('/engagements/{engagement}/compliance/initialize', [ComplianceController::class, 'initialize']);
        Route::put('/engagements/{engagement}/compliance/{assessment}', [ComplianceController::class, 'update']);
        Route::get('/engagements/{engagement}/compliance/heatmap', [ComplianceController::class, 'heatmap']);

        Route::get('/engagements/{engagement}/risks', [RiskController::class, 'index']);
        Route::post('/engagements/{engagement}/risks', [RiskController::class, 'store']);
        Route::put('/engagements/{engagement}/risks/{risk}', [RiskController::class, 'update']);
        Route::post('/engagements/{engagement}/risks/{risk}/treatments', [RiskController::class, 'storeTreatment']);
        Route::post('/engagements/{engagement}/risks/{risk}/accept', [RiskController::class, 'accept']);

        Route::get('/engagements/{engagement}/policies', [GovernanceController::class, 'policies']);
        Route::post('/engagements/{engagement}/policies', [GovernanceController::class, 'storePolicy']);
        Route::get('/engagements/{engagement}/audits', [GovernanceController::class, 'audits']);
        Route::post('/engagements/{engagement}/audits', [GovernanceController::class, 'storeAudit']);
        Route::get('/engagements/{engagement}/findings', [GovernanceController::class, 'findings']);
        Route::post('/engagements/{engagement}/findings', [GovernanceController::class, 'storeFinding']);
        Route::get('/engagements/{engagement}/actions', [GovernanceController::class, 'actions']);
        Route::post('/engagements/{engagement}/actions', [GovernanceController::class, 'storeAction']);
        Route::put('/engagements/{engagement}/actions/{action}', [GovernanceController::class, 'updateAction']);

        Route::get('/engagements/{engagement}/maturity', [MaturityController::class, 'show']);
        Route::post('/engagements/{engagement}/maturity', [MaturityController::class, 'upsert']);

        Route::get('/report-templates', [ReportController::class, 'templates']);
        Route::get('/engagements/{engagement}/reports', [ReportController::class, 'index']);
        Route::post('/engagements/{engagement}/reports', [ReportController::class, 'generate']);
        Route::post('/engagements/{engagement}/reports/{report}/approve', [ReportController::class, 'approve']);

        Route::get('/ai/jobs', [AiController::class, 'jobs']);
        Route::get('/ai/suggestions', [AiController::class, 'suggestions']);
        Route::post('/ai/suggestions', [AiController::class, 'requestSuggestion']);
        Route::post('/ai/suggestions/{suggestion}/review', [AiController::class, 'review']);
    });
});
