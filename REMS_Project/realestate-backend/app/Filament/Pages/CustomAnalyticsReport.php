<?php

namespace App\Filament\Pages;

use App\Services\CustomAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomAnalyticsReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static ?string $navigationLabel = 'Custom Analytics & PDF';
    protected static ?string $title = 'Custom Analytics & Investor PDF Report';
    protected static string $view = 'filament.pages.custom-analytics-report';

    public ?array $data = [];
    public array $report = [];

    public function mount(): void
    {
        $this->form->fill([
            'dataset' => 'payments',
            'metric' => 'count',
            'property_id' => 'all',
            'status' => 'all',
            'interval' => 'day',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfDay()->toDateString(),
        ]);

        $this->generate();
    }

    public function form(Form $form): Form
    {
        $service = app(CustomAnalyticsService::class);
        $currentDataset = $this->data['dataset'] ?? 'payments';

        return $form
            ->schema([
                Select::make('dataset')
                    ->label('Dataset')
                    ->options(collect(CustomAnalyticsService::DATASETS)->mapWithKeys(fn ($v, $k) => [$k => $v['label']]))
                    ->live()
                    ->afterStateUpdated(function ($set, $state) use ($service): void {
                        $metrics = array_keys($service->getAllowedMetrics((string) $state));
                        $set('metric', $metrics[0] ?? 'count');
                        $set('status', 'all');
                    })
                    ->required(),
                Select::make('metric')
                    ->label('Metric')
                    ->options(fn () => $service->getAllowedMetrics($this->data['dataset'] ?? $currentDataset))
                    ->required(),
                Select::make('property_id')
                    ->label('Property')
                    ->options(fn () => $service->getPropertyOptions($this->data['dataset'] ?? $currentDataset))
                    ->searchable()
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options(fn () => $service->getStatusOptions($this->data['dataset'] ?? $currentDataset))
                    ->required(),
                Select::make('interval')
                    ->label('Time Grouping')
                    ->options([
                        'day' => 'Daily',
                        'month' => 'Monthly',
                    ])
                    ->required(),
                DatePicker::make('start_date')
                    ->label('Start Date')
                    ->required(),
                DatePicker::make('end_date')
                    ->label('End Date')
                    ->required(),
            ])
            ->columns(3)
            ->statePath('data');
    }

    public function generate(): void
    {
        $state = $this->form->getState();
        $this->report = app(CustomAnalyticsService::class)->runReport($state);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadPdf')
                ->label('Export Investor PDF (B&W)')
                ->icon('heroicon-o-printer')
                ->action(function (): StreamedResponse {
                    $state = $this->form->getState();
                    $report = app(CustomAnalyticsService::class)->runReport($state);

                    $pdf = Pdf::loadView('reports.custom-analytics-pdf', ['report' => $report])
                        ->setPaper('a4', 'portrait');

                    return response()->streamDownload(function () use ($pdf) {
                        echo $pdf->output();
                    }, 'rems-investor-report-' . now()->format('Y-m-d') . '.pdf');
                }),
        ];
    }
}