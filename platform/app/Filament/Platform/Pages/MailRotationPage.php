<?php

namespace App\Filament\Platform\Pages;

use App\Support\MailRotation\CircuitBreaker;
use App\Support\MailRotation\MessagePriority;
use App\Support\MailRotation\ProviderRegistry;
use App\Support\MailRotation\RotationStatus;
use App\Support\MailRotation\StatsReader;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

/**
 * Generic (no domain models): access = authenticated user holding config('mail_rotation.page.role') via
 * hasRole(), when that role is configured. Pošta: iskorištenost kvota po provajderu, stanje circuit breakera, ručno isključivanje i testna
 * poruka na vlastitu adresu. Optional part of the mail rotation port (needs Filament 4). Passwords
 * never reach the view (RotationStatus returns masked values only).
 */
class MailRotationPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'Naplata i usklađenost';

    protected string $view = 'filament.platform.pages.mail-rotation';

    protected static ?string $slug = 'mail-rotation';

    protected static ?string $title = 'Pošta';

    protected static ?string $navigationLabel = 'Pošta';

    public static function canAccess(): bool
    {
        $user = Auth::user();
        $role = config('mail_rotation.page.role');
        if ($user === null || ! is_string($role) || $role === '' || ! method_exists($user, 'hasRole')) {
            return false;
        }

        return (bool) $user->hasRole($role);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $status = app(RotationStatus::class);

        try {
            $history = app(StatsReader::class)->history(30);
        } catch (\Throwable) {
            $history = null; // stats table not migrated yet
        }

        return ['providers' => $status->providers(), 'summary' => $status->summary(), 'history' => $history];
    }

    public function toggleProvider(string $name): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(app(ProviderRegistry::class)->find($name) !== null, 404);

        $breaker = app(CircuitBreaker::class);
        $disable = ! $breaker->isManuallyDisabled($name);
        $breaker->setManuallyDisabled($name, $disable);

        Notification::make()->title($disable ? "Provajder {$name} isključen" : "Provajder {$name} uključen")->success()->send();
    }

    public function sendTest(): void
    {
        abort_unless(static::canAccess(), 403);
        $user = Auth::user();
        $address = is_object($user) && is_string($user->email ?? null) ? $user->email : '';
        if ($address === '') {
            Notification::make()->title('Nalog nema e-adresu')->danger()->send();

            return;
        }

        try {
            Mail::mailer('rotating')->raw('Testna poruka sa stranice Pošta. Nema potrebe za odgovorom.', function ($m) use ($address) {
                $m->to($address)->subject('Moj Veterinar: test rotacije pošte');
                $m->getSymfonyMessage()->getHeaders()->addTextHeader(MessagePriority::HEADER, MessagePriority::Critical->value);
            });
            Notification::make()->title('Testna poruka poslana na vašu adresu')->success()->send();
        } catch (\Throwable $e) {
            // Class name only: exception text may contain addresses.
            Notification::make()->title('Slanje nije uspjelo ('.class_basename($e).')')->danger()->send();
        }
    }
}
