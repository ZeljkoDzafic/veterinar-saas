<?php

namespace App\Filament\Platform\Resources\OrganizationResource\Pages;

use App\Domain\Groups\GroupRuleViolation;
use App\Domain\Groups\OrganizationGroupService;
use App\Filament\Platform\Resources\OrganizationResource;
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
        unset($data['organization_type'], $data['parent_id']);

        try {
            return DB::transaction(function () use ($data, $type, $parentId): Model {
                $organization = new Organization($data);

                return app(OrganizationGroupService::class)->assign($organization, $type, $parentId);
            });
        } catch (GroupRuleViolation $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $this->halt();
        }
    }
}
