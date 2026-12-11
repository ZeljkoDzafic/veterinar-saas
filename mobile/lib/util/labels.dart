import '../l10n/app_localizations.dart';

/// Prevod serverskih šifara u tekst. Nepoznata šifra se prikazuje kakva jeste (nikad ne puca).
String sampleStatusLabel(AppLocalizations l, String status) => switch (status) {
      'received' => l.sampleStatusReceived,
      'in_progress' => l.sampleStatusInProgress,
      'sent_to_lab' => l.sampleStatusSentToLab,
      'completed' => l.sampleStatusCompleted,
      'cancelled' => l.sampleStatusCancelled,
      _ => status,
    };

String flagLabel(AppLocalizations l, String? flag) => switch (flag) {
      'N' => l.flagNormal,
      'H' => l.flagHigh,
      'L' => l.flagLow,
      'HH' => l.flagCriticalHigh,
      'LL' => l.flagCriticalLow,
      'A' => l.flagAbnormal,
      'P' => l.flagPositive,
      _ => flag ?? '',
    };

String reminderKindLabel(AppLocalizations l, String kind) => switch (kind) {
      'pet_vaccination' => l.reminderPetVaccination,
      'pet_deworming' => l.reminderPetDeworming,
      'herd_vaccination' => l.reminderHerdVaccination,
      'herd_treatment' => l.reminderHerdTreatment,
      'herd_deworming' => l.reminderHerdDeworming,
      'herd_inspection' => l.reminderHerdInspection,
      'expected_calving' => l.reminderExpectedCalving,
      _ => l.reminderOther,
    };

String healthEventLabel(AppLocalizations l, String type) => switch (type) {
      'vaccination' => l.eventVaccination,
      'treatment' => l.eventTreatment,
      'deworming' => l.eventDeworming,
      'inspection' => l.eventInspection,
      _ => type,
    };

String reproEventLabel(AppLocalizations l, String type) => switch (type) {
      'insemination' => l.repInsemination,
      'pregnancy_check' => l.repPregnancyCheck,
      'calving' => l.repCalving,
      'abortion' => l.repAbortion,
      _ => type,
    };

String appointmentStatusLabel(AppLocalizations l, String status) => switch (status) {
      'requested' => l.statusRequested,
      'held' => l.statusHeld,
      'confirmed' => l.statusConfirmed,
      'checked_in' => l.statusCheckedIn,
      'in_progress' => l.statusInProgress,
      'completed' => l.statusCompleted,
      'cancelled' => l.statusCancelled,
      'no_show' => l.statusNoShow,
      _ => status,
    };

String sexLabel(AppLocalizations l, String? sex) => switch (sex) {
      'male' || 'M' || 'neutered_male' => l.sexMale,
      'female' || 'F' || 'spayed_female' => l.sexFemale,
      _ => sex ?? '',
    };
