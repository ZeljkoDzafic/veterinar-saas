<?php

namespace App\Filament\Practice\Resources\EncounterResource\Pages;

use App\Filament\Practice\Resources\EncounterResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEncounter extends ViewRecord
{
    protected static string $resource = EncounterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('start')
                ->label('Započni')
                ->icon('heroicon-o-play-circle')
                ->color('success')
                ->visible(fn (Encounter $record) => $record->status === 'planned')
                ->action(fn (Encounter $record) => $record->update(['status' => 'in_progress', 'started_at' => now()])),
            Actions\Action::make('complete')
                ->label('Završi')
                ->icon('heroicon-o-check-circle')
                ->color('primary')
                ->visible(fn (Encounter $record) => $record->status === 'in_progress')
                ->action(fn (Encounter $record) => $record->update(['status' => 'completed', 'ended_at' => now()])),
            Actions\Action::make('new_soap')
                ->label('SOAP zapis')
                ->icon('heroicon-o-document-text')
                ->url(fn () => ClinicalRecordResource::getUrl('create', [
                    'encounter' => $this->record->id,
                    'type' => 'soap',
                ])),
            Actions\Action::make('new_anesthesia')
                ->label('Anestezija')
                ->icon('heroicon-o-beaker')
                ->url(fn () => ClinicalRecordResource::getUrl('create', [
                    'encounter' => $this->record->id,
                    'type' => 'anesthesia',
                ]))
                ->visible(fn (Encounter $record) => in_array($record->type, ['surgery', 'emergency'])),
            Actions\Action::make('new_surgery')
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
