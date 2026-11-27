<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Resmi Audit Transparansi & SLA — LOKAPANTAU</title>
    @vite(['resources/css/app.css'])
    <style>
        body {
            background: #f8fafc !important;
            background-image: none !important;
            color: #0f172a !important;
        }
        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .print-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-900 bg-slate-100 py-8 px-4">
    <div class="max-w-5xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('audit.index') }}" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700">
            &larr; Kembali ke Ledger Audit
        </a>
        <button onclick="window.print()" class="px-5 py-2.5 rounded-lg bg-cyan-600 text-white text-xs font-bold hover:bg-cyan-700 cursor-pointer shadow">
            Cetak / Simpan sebagai PDF
        </button>
    </div>

    <div class="print-sheet max-w-5xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-lg p-8 sm:p-10 space-y-8">
        <!-- Formal Header -->
        <div class="border-b-2 border-slate-900 pb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs font-mono uppercase tracking-widest text-cyan-700 font-bold">LOKAPANTAU • Smart Governance & Public Service</div>
                <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Laporan Audit Transparansi Anggaran, SLA &amp; Integritas Data</h1>
                <p class="text-xs text-slate-600 mt-1">Ringkasan pengawasan publik berbasis SDG 16 — Dicetak pada {{ now('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
            </div>
            <div class="px-4 py-2.5 rounded-xl border {{ $verification['is_valid'] ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-rose-50 border-rose-300 text-rose-800' }} text-xs">
                <div class="font-bold">{{ $verification['is_valid'] ? 'SHA-256 LEDGER UTUH' : 'ANOMALI LEDGER TERDETEKSI' }}</div>
                <div class="font-mono mt-0.5">{{ $verification['verified_blocks'] }}/{{ $verification['total_blocks'] }} Blok Terverifikasi</div>
            </div>
        </div>

        <!-- Executive Summary Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Total Pagu Proyek</div>
                <div class="font-bold text-slate-900 text-sm mt-1">{{ $summary['total_allocated'] }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Total Realisasi ({{ $summary['absorption_percent'] }}%)</div>
                <div class="font-bold text-amber-700 text-sm mt-1">{{ $summary['total_realized'] }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Proyek Anomali (&ge;15%)</div>
                <div class="font-bold text-rose-700 text-sm mt-1">{{ $summary['anomaly_count'] }} Proyek</div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Kepatuhan SLA Tiket</div>
                <div class="font-bold text-emerald-700 text-sm mt-1">{{ $summary['sla_on_track'] }} On-Track / {{ $summary['sla_overdue'] }} Overdue</div>
            </div>
        </div>

        <!-- Table 1: Projects -->
        <div class="space-y-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">1. Rekapitulasi Proyek Publik &amp; Deviasi Serapan</h2>
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 border-b border-slate-200">
                        <tr>
                            <th class="p-3 font-semibold">Kode</th>
                            <th class="p-3 font-semibold">Nama Proyek</th>
                            <th class="p-3 font-semibold">Pagu (IDR)</th>
                            <th class="p-3 font-semibold">Keuangan</th>
                            <th class="p-3 font-semibold">Fisik</th>
                            <th class="p-3 font-semibold">Status Risiko</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($projects as $p)
                            <tr>
                                <td class="p-3 font-mono font-semibold text-slate-800">{{ $p->project_code }}</td>
                                <td class="p-3">
                                    <div class="font-semibold text-slate-900">{{ $p->title }}</div>
                                    <div class="text-slate-500">{{ $p->responsible_agency }}</div>
                                </td>
                                <td class="p-3 font-mono">{{ \App\Models\PublicProject::formatCompactRupiah($p->budget_allocated) }}</td>
                                <td class="p-3 font-mono font-semibold">{{ $p->financial_progress }}%</td>
                                <td class="p-3 font-mono font-semibold">{{ $p->physical_progress }}%</td>
                                <td class="p-3">
                                    @if ($p->hasBudgetAnomaly())
                                        <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-semibold">Anomali +{{ $p->budgetVarianceGap() }}%</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">{{ $p->riskLabel() }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Table 2: Recent Audit Chain -->
        <div class="space-y-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">2. Segel Kriptografis Rantai Audit SHA-256 (15 Blok Terakhir)</h2>
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-700 border-b border-slate-200">
                        <tr>
                            <th class="p-2.5 font-semibold">Blok</th>
                            <th class="p-2.5 font-semibold">Waktu (WIB)</th>
                            <th class="p-2.5 font-semibold">Entitas</th>
                            <th class="p-2.5 font-semibold">Ringkasan Aksi</th>
                            <th class="p-2.5 font-semibold">SHA-256 Hash</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="p-2.5 font-mono font-bold">#{{ $log->sequence_number }}</td>
                                <td class="p-2.5 font-mono text-slate-600">{{ $log->recorded_at->format('d/m/Y H:i') }}</td>
                                <td class="p-2.5 font-mono">{{ $log->entity_code }}</td>
                                <td class="p-2.5 text-slate-800">{{ $log->summary }}</td>
                                <td class="p-2.5 font-mono text-[10px] text-slate-600">{{ substr($log->current_hash, 0, 20) }}…</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Cryptographic Footer -->
        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[11px] text-slate-500">
            <div>
                Head Hash Terkini: <span class="font-mono text-slate-800">{{ $verification['last_hash'] }}</span>
            </div>
            <div>LOKAPANTAU • TECHCOMFEST 2027</div>
        </div>
    </div>
</body>
</html>
