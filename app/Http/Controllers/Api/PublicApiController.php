<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CitizenReport;
use App\Models\PublicProject;
use Illuminate\Http\JsonResponse;

class PublicApiController extends Controller
{
    public function projects(): JsonResponse
    {
        $projects = PublicProject::query()
            ->orderByDesc('budget_allocated')
            ->get()
            ->map(fn (PublicProject $project) => $this->projectPayload($project))
            ->values();

        return response()->json(['data' => $projects]);
    }

    public function project(string $slug): JsonResponse
    {
        $project = PublicProject::query()
            ->with('milestones')
            ->where('slug', $slug)
            ->firstOrFail();

        $payload = $this->projectPayload($project);
        $payload['milestones'] = $project->milestones->map(fn ($milestone) => [
            'stage_number' => $milestone->stage_number,
            'title' => $milestone->title,
            'status' => $milestone->status,
            'status_label' => $milestone->statusLabel(),
            'target_percentage' => $milestone->target_percentage,
            'actual_percentage' => $milestone->actual_percentage,
            'completed_at' => $milestone->completed_at?->toIso8601String(),
        ])->values();

        return response()->json(['data' => $payload]);
    }

    public function reports(): JsonResponse
    {
        $reports = CitizenReport::query()
            ->with(['project', 'user'])
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (CitizenReport $report) => [
                'ticket_code' => $report->ticket_code,
                'title' => $report->title,
                'category' => $report->category,
                'priority' => $report->priority,
                'priority_label' => $report->priorityLabel(),
                'location' => $report->location,
                'description' => $report->description,
                'status' => $report->status,
                'status_label' => $report->statusLabel(),
                'sla_hours' => $report->sla_hours,
                'sla_deadline' => $report->sla_deadline->toIso8601String(),
                'sla_state' => $report->slaState(),
                'upvotes_count' => $report->upvotes_count,
                'is_anonymous' => $report->is_anonymous,
                'reporter' => $report->reporterDisplayName(),
                'project' => $report->project ? [
                    'code' => $report->project->project_code,
                    'title' => $report->project->title,
                    'slug' => $report->project->slug,
                ] : null,
                'resolved_at' => $report->resolved_at?->toIso8601String(),
                'closed_at' => $report->closed_at?->toIso8601String(),
                'created_at' => $report->created_at?->toIso8601String(),
                'updated_at' => $report->updated_at?->toIso8601String(),
            ])
            ->values();

        return response()->json(['data' => $reports]);
    }

    /**
     * @return array<string, mixed>
     */
    private function projectPayload(PublicProject $project): array
    {
        return [
            'code' => $project->project_code,
            'title' => $project->title,
            'slug' => $project->slug,
            'category' => $project->category,
            'location' => $project->location,
            'latitude' => $project->latitude,
            'longitude' => $project->longitude,
            'responsible_agency' => $project->responsible_agency,
            'contractor_name' => $project->contractor_name,
            'fiscal_year' => $project->fiscal_year,
            'budget_allocated' => $project->budget_allocated,
            'budget_realized' => $project->budget_realized,
            'physical_progress' => $project->physical_progress,
            'financial_progress' => $project->financial_progress,
            'budget_variance_gap' => $project->budgetVarianceGap(),
            'has_anomaly' => $project->hasBudgetAnomaly(),
            'status' => $project->status,
            'status_label' => $project->statusLabel(),
            'risk_level' => $project->risk_level,
            'risk_label' => $project->riskLabel(),
            'start_date' => $project->start_date->toDateString(),
            'target_end_date' => $project->target_end_date->toDateString(),
            'description' => $project->description,
            'verified_at' => $project->verified_at?->toIso8601String(),
            'updated_at' => $project->updated_at?->toIso8601String(),
        ];
    }
}
