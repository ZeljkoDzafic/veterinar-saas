<?php

namespace App\Filament\Platform\Resources\Organizations\Pages;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Groups\GroupRuleViolation;
use App\Domain\Groups\OrganizationGroupService;
use App\Filament\Platform\Resources\Organizations\OrganizationResource;
use App\Models\Organization;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateOrganization extends CreateRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $type = (string) ($data['organization_type'] ?? Organization::TYPE_STANDALONE);
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $planCode = filled($data['plan_code'] ?? null) ? (string) $data['plan_code'] : null;
        unset($data['organization_type'], $data['parent_id'], $data['plan_code']);

        try {
            return DB::transaction(function () use ($data, $type, $parentId, $planCode): Model {
                $organization = new Organization($data);

                $saved = app(OrganizationGroupService::class)->assign($organization, $type, $parentId);
                app(EntitlementService::class)->assignPlan($saved, $planCode, auth()->id());

                return $saved;
            });
        } catch (GroupRuleViolation $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $this->halt();
        }
    }
}
