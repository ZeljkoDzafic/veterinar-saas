<?php

namespace App\Filament\Practice\Support;

use App\Domain\Clinical\Ai\AiDisabledException;
use App\Domain\Clinical\Ai\AiGatewayException;
use App\Domain\Clinical\Ai\AiRateLimitedException;
use App\Domain\Clinical\Ai\NoteDraft;
use App\Domain\Clinical\Ai\NoteDraftService;
use App\Models\Animal;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use InvalidArgumentException;

/**
 * Minimalni UI za AI nacrt bilješke u kartonu (ADR-0017). Sekcija se UOPŠTE ne prikazuje dok je
 * `AI_NOTE_DRAFT_ENABLED` isključen, nema provajdera, plan ambulante nema entitlement `ai_note_draft` (D-01) ili ambulanta
 * nije izričito uključila funkciju (stranica "Plan i potrošnja", prekidač po ambulanti). Tok je u dva izričita koraka veterinara:
 * (1) "Generiši nacrt" stavlja tekst u polje NACRTA koje nije dio kartona (`dehydrated(false)`),
 * (2) "Potvrdi i umetni" tek nakon pregleda/izmjene kopira ČOVJEKOV tekst u izabrano polje forme.
 * Ni jedan korak ne snima zapis: veterinar ga i dalje sam snima kao nacrt zapisa i potpisuje.
 * Dijagnoza (procjena, "A") nije ponuđena kao cilj.
 */
final class AiNoteDraftSection
{
    public static function make(): Section
    {
        $t = fn (string $k) => __('ai.draft.'.$k);

        return Section::make($t('title'))
            ->key('aiNoteDraft')
            ->description($t('warning'))
            ->icon('heroicon-o-sparkles')
            ->collapsed()
            ->visible(fn () => app(NoteDraftService::class)->enabledFor(self::orgId()))
            ->schema([
                Textarea::make('ai_dictation')->label($t('dictation'))->helperText($t('dictation_help'))
                    ->rows(4)->maxLength(4000)->dehydrated(false),
                Select::make('ai_target')->label($t('target'))->options([
                    'subjective' => $t('target_subjective'),
                    'objective' => $t('target_objective'),
                    'plan' => $t('target_plan'),
                ])->default('subjective')->native(false)->dehydrated(false),
                Hidden::make('ai_draft_meta')->dehydrated(false),
                Textarea::make('ai_draft')->label($t('draft'))->helperText($t('draft_help'))
                    ->rows(6)->dehydrated(false)
                    ->visible(fn (Get $get) => filled($get('ai_draft_meta'))),
            ])
            ->footerActions([
                Action::make('aiGenerate')->label($t('generate'))->icon('heroicon-o-sparkles')
                    ->action(function (Get $get, Set $set) {
                        self::generate($get, $set);
                    }),
                Action::make('aiAccept')->label($t('accept'))->color('success')
                    ->visible(fn (Get $get) => filled($get('ai_draft_meta')))
                    ->requiresConfirmation()->modalDescription($t('accept_confirm'))
                    ->action(function (Get $get, Set $set) {
                        self::accept($get, $set);
                    }),
                Action::make('aiDiscard')->label($t('discard'))->color('gray')
                    ->visible(fn (Get $get) => filled($get('ai_draft_meta')))
                    ->action(function (Get $get, Set $set) {
                        self::discard($get, $set);
                    }),
            ]);
    }

    private static function generate(Get $get, Set $set): void
    {
        $service = app(NoteDraftService::class);
        $animalId = $get('animal_id');
        $animal = filled($animalId) ? Animal::query()->with('owner')->find($animalId) : null;
        $names = array_filter([$animal?->owner?->getFullName()], static fn (mixed $v): bool => (bool) $v);

        try {
            $draft = $service->draft(
                (string) $get('ai_dictation'),
                self::userId(),
                self::orgId(),
                $animal !== null ? (string) $animal->id : null,
                $names,
            );
        } catch (AiDisabledException) {
            self::warn(__('ai.draft.disabled'));

            return;
        } catch (AiRateLimitedException $e) {
            // Poruka nosi samo razlog (minutni ili dnevni limit), nikad sadržaj.
            self::warn($e->getMessage());

            return;
        } catch (AiGatewayException $e) {
            // Poruka nosi samo razlog (kod/status), nikad sadržaj.
            self::warn(__('ai.draft.failed'));

            return;
        } catch (InvalidArgumentException) {
            self::warn(__('ai.draft.invalid_input'));

            return;
        }

        $set('ai_draft', $draft->text);
        $set('ai_draft_meta', [
            'provider' => $draft->provider, 'model' => $draft->model, 'prompt_version' => $draft->promptVersion,
            'generated_at' => $draft->generatedAt->toIso8601String(), 'redactions' => $draft->redactions, 'original' => $draft->text,
        ]);
    }

    private static function accept(Get $get, Set $set): void
    {
        $meta = $get('ai_draft_meta');
        $target = $get('ai_target');
        if (! is_array($meta) || ! in_array($target, ['subjective', 'objective', 'plan'], true)) {
            return;
        }

        $draft = new NoteDraft(
            (string) ($meta['original'] ?? ''), (string) ($meta['provider'] ?? ''), (string) ($meta['model'] ?? ''),
            (string) ($meta['prompt_version'] ?? ''), CarbonImmutable::parse((string) ($meta['generated_at'] ?? 'now')), (int) ($meta['redactions'] ?? 0),
        );

        try {
            $final = app(NoteDraftService::class)->accept($draft, (string) $get('ai_draft'), self::userId(), self::orgId(), self::animalId($get));
        } catch (InvalidArgumentException) {
            self::warn(__('ai.draft.invalid_input'));

            return;
        }

        $existing = trim((string) $get($target));
        $set($target, $existing === '' ? $final : $existing."\n\n".$final);
        $set('ai_draft', null);
        $set('ai_draft_meta', null);
        $set('ai_dictation', null);
    }

    private static function discard(Get $get, Set $set): void
    {
        $meta = $get('ai_draft_meta');
        if (is_array($meta)) {
            app(NoteDraftService::class)->discard(
                new NoteDraft((string) ($meta['original'] ?? ''), (string) ($meta['provider'] ?? ''), (string) ($meta['model'] ?? ''), (string) ($meta['prompt_version'] ?? ''), CarbonImmutable::now(), 0),
                self::userId(), self::orgId(), self::animalId($get),
            );
        }
        $set('ai_draft', null);
        $set('ai_draft_meta', null);
    }

    private static function animalId(Get $get): ?string
    {
        $id = $get('animal_id');

        return filled($id) ? (string) $id : null;
    }

    private static function userId(): ?string
    {
        $id = auth()->id();

        return $id === null ? null : (string) $id;
    }

    private static function orgId(): ?string
    {
        $id = app(TenantContext::class)->getTenantId();

        return $id ?? null;
    }

    private static function warn(string $message): void
    {
        Notification::make()->warning()->title($message)->send();
    }
}
