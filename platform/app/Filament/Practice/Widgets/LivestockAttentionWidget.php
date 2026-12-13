<?php

namespace App\Filament\Practice\Widgets;

use App\Domain\Livestock\StaffLivestockOverview;
use App\Filament\Practice\Resources\LabSamples\LabSampleResource;
use App\Support\Authorization\PanelAccess;
use Filament\Widgets\Widget;

/** OP-13: karence koje ističu uskoro i uzorci koji čekaju, na početnoj stranici ordinacije (samo ako ima čega da se prikaže). */
class LivestockAttentionWidget extends Widget
{
    protected string $view = 'filament.practice.widgets.livestock-attention';

    protected static bool $isLazy = false;

    protected static ?int $sort = -5;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelAccess::isMember();
    }

    /** @return array{withdrawals: list<array<string, mixed>>, samples: array<string, list<array<string, mixed>>>, url: string} */
    public function getData(): array
    {
        $overview = app(StaffLivestockOverview::class);

        return [
            'withdrawals' => $overview->withdrawalsEndingSoon(),
            'samples' => $overview->samples(),
            'url' => LabSampleResource::getUrl('index'),
        ];
    }
}
