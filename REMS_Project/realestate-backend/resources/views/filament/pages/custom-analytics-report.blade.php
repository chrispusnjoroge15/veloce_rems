<x-filament-panels::page>
    <style>
        .rems-flowing-shell {
            background:
                radial-gradient(circle at 12% 18%, rgba(245, 158, 11, 0.16), transparent 45%),
                radial-gradient(circle at 88% 12%, rgba(14, 165, 233, 0.14), transparent 48%),
                linear-gradient(135deg, rgba(255, 251, 235, 0.85) 0%, rgba(240, 249, 255, 0.85) 55%, rgba(248, 250, 252, 0.92) 100%);
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 1rem;
            padding: 1.5rem;
        }
        .dark .rems-flowing-shell {
            background:
                radial-gradient(circle at 15% 15%, rgba(245, 158, 11, 0.14), transparent 45%),
                radial-gradient(circle at 85% 20%, rgba(56, 189, 248, 0.12), transparent 50%),
                linear-gradient(135deg, rgba(15, 23, 42, 0.92) 0%, rgba(17, 24, 39, 0.95) 100%);
            border-color: rgba(148, 163, 184, 0.18);
        }
        .rems-flowing-card {
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(203, 213, 225, 0.7);
            border-radius: 0.875rem;
            padding: 1.25rem;
        }
        .dark .rems-flowing-card {
            background: rgba(30, 41, 59, 0.75);
            border-color: rgba(71, 85, 105, 0.5);
        }
        @media print {
            .rems-flowing-shell, .rems-flowing-card {
                background: #ffffff !important;
                border-color: #000000 !important;
                backdrop-filter: none !important;
                color: #000000 !important;
            }
        }
    </style>

    <div class="rems-flowing-shell space-y-6">
        <div class="rems-flowing-card">
            <form wire:submit="generate" class="space-y-4">
                {{ $this->form }}

                <div class="flex items-center justify-between pt-2">
                    <x-filament::button type="submit">
                        Generate Custom Analytics
                    </x-filament::button>
                </div>
            </form>
        </div>

        @if(!empty($report))
            <div class="rems-flowing-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-700 pb-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                            {{ $report['dataset_label'] }} — {{ $report['metric_label'] }}
                        </h2>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            Property: <strong>{{ $report['property_label'] }}</strong> |
                            Status: <strong>{{ $report['status_label'] }}</strong> |
                            Window: <strong>{{ $report['start_date'] }}</strong> to <strong>{{ $report['end_date'] }}</strong> ({{ strtoupper($report['interval']) }})
                        </p>
                    </div>
                    <div class="text-right">
                        <div class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">Aggregate Total</div>
                        <div class="text-xl font-bold text-slate-900 dark:text-white">{{ number_format($report['total_value'], 2) }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">Records: {{ number_format($report['record_count']) }}</div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-300 dark:border-slate-700">
                                <th class="py-2 px-3 font-semibold">Period</th>
                                <th class="py-2 px-3 font-semibold text-right">{{ $report['metric_label'] }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report['series'] as $row)
                                <tr class="border-b border-slate-200/70 dark:border-slate-800">
                                    <td class="py-2 px-3">{{ $row['date'] }}</td>
                                    <td class="py-2 px-3 text-right font-mono">{{ number_format($row['value'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="py-4 px-3 text-center text-slate-500">No records matched the selected filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>