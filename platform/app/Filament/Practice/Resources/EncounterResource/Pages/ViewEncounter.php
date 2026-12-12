<?php

namespace App\Filament\Practice\Resources\EncounterResource\Pages;

use Filament\Actions\EditAction;
use Filament\Actions\Action;
use App\Domain\Reporting\Pdf\EncounterReport;
use App\Filament\Practice\Resources\ClinicalRecordResource;
use App\Filament\Practice\Resources\EncounterResource;
use App\Models\Encounter;
use App\Support\Audit\AuditLogger;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;

class ViewEncounter extends ViewRecord
{
    protected static string $resource = EncounterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('start')
                ->label('Započni')
                ->icon('heroicon-o-play-circle')
                ->color('success')
                ->visible(fn (Encounter $record) => $record->status === 'planned')
                ->action(fn (Encounter $record) => $record->update(['status' => 'in_progress', 'started_at' => now()])),
            Action::make('complete')
                ->label('Završi')
                ->icon('heroicon-o-check-circle')
                ->color('primary')
                ->visible(fn (Encounter $record) => $record->status === 'in_progress')
                ->action(fn (Encounter $record) => $record->update(['status' => 'completed', 'ended_at' => now()])),
            Action::make('pdf')
                ->label(__('reports.encounter.download'))
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (Encounter $record) => Gate::allows('encounter.export', $record))
                ->action(function (Encounter $record) {
                    abort_unless(Gate::allows('encounter.export', $record), 403);

                    $report = app(EncounterReport::class);
                    $content = $report->render($record);
                    app(AuditLogger::class)->record('encounter.pdf_exported', $record, ['format' => 'pdf']);

                    return response()->streamDownload(fn () => print ($content), $report->filename($record), ['Content-Type' => 'application/pdf']);
                }),
            Action::make('new_soap')
                ->label('SOAP zapis')
                ->icon('heroicon-o-document-text')
                ->url(fn () => ClinicalRecordResource::getUrl('create', [
                    'encounter' => $this->record->id,
                    'type' => 'soap',
                ])),
            Action::make('new_anesthesia')
                ->label('Anestezija')
                ->icon('heroicon-o-beaker')
                ->url(fn () => ClinicalRecordResource::getUrl('create', [
                    'encounter' => $this->record->id,
                    'type' => 'anesthesia',
                ]))
                ->visible(fn (Encounter $record) => in_array($record->type, ['surgery', 'emergency'])),
            Action::make('new_surgery')
                ->label('Kirurgija')
                ->icon('heroicon-o-scissors')
                ->url(fn () => ClinicalRecordResource::getUrl('create', [
                    'encounter' => $this->record->id,
                    'type' => 'surgery',
                ]))
                ->visible(fn (Encounter $record) => $record->type === 'surgery'),
        ];
    }
}
