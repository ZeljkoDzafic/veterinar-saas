<?php

namespace App\Filament\Practice\Resources\ClinicalRecords\Pages;

use App\Filament\Practice\Resources\AnesthesiaRecords\AnesthesiaRecordResource;
use App\Filament\Practice\Resources\ClinicalRecords\ClinicalRecordResource;
use App\Filament\Practice\Resources\HospitalizationRecords\HospitalizationRecordResource;
use App\Filament\Practice\Resources\SurgeryRecords\SurgeryRecordResource;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewClinicalRecord extends ViewRecord
{
    protected static string $resource = ClinicalRecordResource::class;

    protected function getHeaderActions(): array
    {
        $record = $this->record;
        $actions = [
            EditAction::make()
                ->visible(fn () => $record->status === 'draft'),
            Action::make('sign')
                ->label('Potpiši')
                ->icon('heroicon-o-pencil')
                ->color('success')
                ->visible(fn () => $record->status === 'draft' && $record->author_id === auth()->id())
                ->requiresConfirmation()
                ->action(fn () => $record->sign(auth()->user())),
            Action::make('correct')
                ->label('Ispravi')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn () => $record->status === 'signed' && $record->author_id === auth()->id())
                ->schema([
                    Textarea::make('correction_reason')
                        ->label('Razlog ispravke')
                        ->required()
                        ->rows(3),
                    Textarea::make('subjective')
                        ->label('Subjektivno (S)'),
                    Textarea::make('objective')
                        ->label('Objektivno (O)'),
                    Textarea::make('assessment')
                        ->label('Procjena (A)'),
                    Textarea::make('plan')
                        ->label('Plan (P)'),
                ])
                ->action(fn (array $data) => $record->correct($data, $data['correction_reason'], auth()->user())),
            Action::make('verify_signature')
                ->label('Provjeri potpis')
                ->icon('heroicon-o-shield-check')
                ->color('info')
                ->visible(fn () => $record->isSigned())
                ->action(fn () => Notification::make()
                    ->title($record->verifySignature() ? 'Potpis je validan' : 'Potpis NIJE validan!')
                    ->success($record->verifySignature())
                    ->send()),
        ];

        // Add sub-record creation actions based on type
        if ($record->record_type === 'anesthesia' && ! $record->anesthesiaRecord) {
            $actions[] = Action::make('create_anesthesia')
                ->label('Dodaj anestezijski zapis')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => AnesthesiaRecordResource::getUrl('create', ['clinical_record' => $record->id]));
        }
        if ($record->record_type === 'surgery' && ! $record->surgeryRecord) {
            $actions[] = Action::make('create_surgery')
                ->label('Dodaj kirurški zapis')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => SurgeryRecordResource::getUrl('create', ['clinical_record' => $record->id]));
        }
        if ($record->record_type === 'hospitalization' && ! $record->hospitalizationRecord) {
            $actions[] = Action::make('create_hospitalization')
                ->label('Dodaj hospitalizacijski zapis')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => HospitalizationRecordResource::getUrl('create', ['clinical_record' => $record->id]));
        }

        return $actions;
    }
}
