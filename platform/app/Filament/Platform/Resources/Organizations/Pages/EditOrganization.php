<?php

namespace App\Filament\Platform\Resources\Organizations\Pages;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Groups\GroupRuleViolation;
use App\Domain\Groups\OrganizationGroupService;
use App\Filament\Platform\Resources\Organizations\OrganizationResource;
use App\Models\Organization;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditOrganization extends EditRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $type = (string) ($data['organization_type'] ?? $record->organization_type);
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $planCode = filled($data['plan_code'] ?? null) ? (string) $data['plan_code'] : null;
        unset($data['organization_type'], $data['parent_id'], $data['plan_code']);

        try {
            return DB::transaction(function () use ($record, $data, $type, $parentId, $planCode): Model {
                $record->fill($data);

                /** @var Organization $record */
                $saved = app(OrganizationGroupService::class)->assign($record, $type, $parentId);
                // D-01: dodjela plana ide kroz EntitlementService (validacija koda + audit starog i novog koda).
                app(EntitlementService::class)->assignPlan($saved, $planCode, auth()->id());

                return $saved;
            });
        } catch (GroupRuleViolation $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $this->halt();
        }
    }
}
