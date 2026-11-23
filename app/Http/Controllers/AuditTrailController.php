<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\AuditChainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditTrailController extends Controller
{
    public function index(Request $request, AuditChainService $auditService): View
    {
        $verification = $auditService->verifyChain();

        $query = AuditLog::query()->with('actor');

        if ($actionType = $request->query('action_type')) {
            $query->where('action_type', $actionType);
        }

        if ($entityType = $request->query('entity_type')) {
            $query->where('entity_type', $entityType);
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('entity_code', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('current_hash', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%");
            });
        }

        $logs = $query->orderByDesc('sequence_number')->get();

        return view('audit.index', [
            'logs' => $logs,
            'verification' => $verification,
            'actionTypes' => AuditLog::query()->select('action_type')->distinct()->pluck('action_type'),
        ]);
    }

    public function verify(AuditChainService $auditService): RedirectResponse
    {
        $verification = $auditService->verifyChain();

        if ($verification['is_valid']) {
            return redirect()
                ->route('audit.index')
                ->with('success', "Verifikasi Kriptografis Sukses: {$verification['verified_blocks']} dari {$verification['total_blocks']} blok SHA-256 utuh tanpa modifikasi.");
        }

        return redirect()
            ->route('audit.index')
            ->with('error', 'PERINGATAN INTEGRITAS: Ditemukan ketidaksesuaian hash pada ' . count($verification['anomalies']) . ' blok audit!');
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'lokapantau-audit-trail-' . now('Asia/Jakarta')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Blok #',
                'Waktu (WIB)',
                'Aktor',
                'Peran',
                'Jenis Aksi',
                'Entitas',
                'Kode Entitas',
                'Ringkasan',
                'Prev Hash',
                'Current SHA-256 Hash',
            ]);

            AuditLog::query()->orderBy('sequence_number')->chunk(100, function ($rows) use ($handle) {
                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row->sequence_number,
                        $row->recorded_at?->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                        $row->actor_name,
                        $row->actor_role,
                        $row->action_type,
                        $row->entity_type,
                        $row->entity_code,
                        $row->summary,
                        $row->prev_hash,
                        $row->current_hash,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
