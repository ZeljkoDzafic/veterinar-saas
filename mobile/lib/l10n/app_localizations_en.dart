// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appTitle => 'Moj Veterinar';

  @override
  String get tabPractices => 'Practices';

  @override
  String get tabPortal => 'My Portal';

  @override
  String get tabEmergency => 'Emergency';

  @override
  String get searchPlaceholder => 'Search by city or animal type...';

  @override
  String get filterSpecies => 'Animal Type';

  @override
  String get filterService => 'Service';

  @override
  String get filterLanguage => 'Language';

  @override
  String get filterOpenNow => 'Open Now';

  @override
  String get filterEmergency => 'Emergency';

  @override
  String distanceKm(Object distance) {
    return '$distance km';
  }

  @override
  String nextAvailable(Object time) {
    return 'Next available: $time';
  }

  @override
  String get call => 'Call';

  @override
  String get directions => 'Directions';

  @override
  String get bookAppointment => 'Book Appointment';

  @override
  String get emergencyTitle => 'Emergency Veterinary Care';

  @override
  String get emergencyMessage =>
      'If your animal has an emergency, call the nearest emergency clinic immediately.';

  @override
  String get emergencyDisclaimer =>
      'This is an informational service. In emergencies, contact the nearest veterinary emergency service directly.';

  @override
  String get noEmergencyFound =>
      'No emergency clinic found nearby. Calling national emergency number.';

  @override
  String get nationalEmergencyNumbers => 'National Emergency Numbers';

  @override
  String get login => 'Log In';

  @override
  String get register => 'Register';

  @override
  String get email => 'Email';

  @override
  String get phone => 'Phone';

  @override
  String get otp => 'Verification Code';

  @override
  String get sendOtp => 'Send Code';

  @override
  String get verifyOtp => 'Verify';

  @override
  String get myAnimals => 'My Animals';

  @override
  String get myAppointments => 'My Appointments';

  @override
  String get myVaccinations => 'Vaccinations';

  @override
  String get myMedications => 'Medications';

  @override
  String get consents => 'Consents';

  @override
  String get settings => 'Settings';

  @override
  String get addAnimal => 'Add Animal';

  @override
  String get animalName => 'Name';

  @override
  String get animalSpecies => 'Species';

  @override
  String get animalBreed => 'Breed';

  @override
  String get animalSex => 'Sex';

  @override
  String get animalDob => 'Date of Birth';

  @override
  String get animalMicrochip => 'Microchip';

  @override
  String get animalWeight => 'Weight (kg)';

  @override
  String get animalBcs => 'Body Condition Score';

  @override
  String get save => 'Save';

  @override
  String get cancel => 'Cancel';

  @override
  String get delete => 'Delete';

  @override
  String get edit => 'Edit';

  @override
  String get viewCertificate => 'View Certificate';

  @override
  String get downloadCertificate => 'Download Certificate';

  @override
  String get shareCertificate => 'Share Certificate';

  @override
  String get requestRefill => 'Request Refill';

  @override
  String get refillRequested => 'Refill requested';

  @override
  String get noAppointments => 'No appointments';

  @override
  String get noAnimals => 'No animals added yet';

  @override
  String get noVaccinations => 'No vaccinations';

  @override
  String get noMedications => 'No active medications';

  @override
  String get upcoming => 'Upcoming';

  @override
  String get past => 'Past';

  @override
  String get cancelAppointment => 'Cancel Appointment';

  @override
  String get confirmCancel =>
      'Are you sure you want to cancel this appointment?';

  @override
  String get cancellationReason => 'Reason (optional)';

  @override
  String get appointmentCancelled => 'Appointment cancelled';

  @override
  String get grantConsent => 'Grant Consent';

  @override
  String get revokeConsent => 'Revoke Consent';

  @override
  String get consentDetails => 'Consent Details';

  @override
  String get whatData => 'What data';

  @override
  String get whichPractice => 'Which practice';

  @override
  String get untilWhen => 'Until when';

  @override
  String get exportData => 'Export My Data';

  @override
  String get exporting => 'Preparing export...';

  @override
  String get exportReady => 'Export ready';

  @override
  String get language => 'Language';

  @override
  String get notifications => 'Notifications';

  @override
  String get pushNotifications => 'Push Notifications';

  @override
  String get emailNotifications => 'Email Notifications';

  @override
  String get smsNotifications => 'SMS Notifications';

  @override
  String get whatsappNotifications => 'WhatsApp Notifications';

  @override
  String get theme => 'Theme';

  @override
  String get lightTheme => 'Light';

  @override
  String get darkTheme => 'Dark';

  @override
  String get systemTheme => 'System';

  @override
  String get logout => 'Log Out';

  @override
  String get confirmLogout => 'Are you sure you want to log out?';

  @override
  String get error => 'Error';

  @override
  String get retry => 'Retry';

  @override
  String get loading => 'Loading...';

  @override
  String get noInternet => 'No internet connection';

  @override
  String get offlineMode => 'Offline mode - some features may be limited';

  @override
  String get speciesCanine => 'Dog';

  @override
  String get speciesFeline => 'Cat';

  @override
  String get speciesEquine => 'Horse';

  @override
  String get speciesBovine => 'Cattle';

  @override
  String get speciesAvian => 'Bird';

  @override
  String get speciesReptile => 'Reptile';

  @override
  String get speciesSmallMammal => 'Small Mammal';

  @override
  String get speciesExotic => 'Exotic';

  @override
  String get speciesWildlife => 'Wildlife';

  @override
  String get serviceConsultation => 'Consultation';

  @override
  String get serviceVaccination => 'Vaccination';

  @override
  String get serviceSurgery => 'Surgery';

  @override
  String get serviceHospitalization => 'Hospitalization';

  @override
  String get serviceEmergency => 'Emergency';

  @override
  String get serviceImaging => 'Imaging';

  @override
  String get serviceDental => 'Dental';

  @override
  String get serviceLab => 'Laboratory';

  @override
  String get serviceTelemedicine => 'Telemedicine';

  @override
  String get serviceEuthanasia => 'Euthanasia';

  @override
  String get statusRequested => 'Pending';

  @override
  String get statusConfirmed => 'Confirmed';

  @override
  String get statusCheckedIn => 'Checked In';

  @override
  String get statusInProgress => 'In Progress';

  @override
  String get statusCompleted => 'Completed';

  @override
  String get statusCancelled => 'Cancelled';

  @override
  String get statusNoShow => 'No Show';

  @override
  String get vaccinationStatusUpcoming => 'Upcoming';

  @override
  String get vaccinationStatusDueSoon => 'Due Soon';

  @override
  String get vaccinationStatusOverdue => 'Overdue';

  @override
  String get vaccinationStatusCompleted => 'Completed';

  @override
  String get medicationStatusActive => 'Active';

  @override
  String get medicationStatusCompleted => 'Completed';

  @override
  String get medicationStatusStopped => 'Stopped';

  @override
  String get loginTitle => 'Owner sign-in';

  @override
  String get loginIntro =>
      'Enter the phone number your veterinary practice has on file. We will text you a one-time code.';

  @override
  String get phoneLabel => 'Phone number';

  @override
  String get practiceCodeLabel => 'Practice code (optional)';

  @override
  String get practiceCodeHelp =>
      'Fill in only if you are a client of several practices.';

  @override
  String get codeSentInfo =>
      'If an account exists for this number, a code has been sent.';

  @override
  String get enterCode => '6-digit code';

  @override
  String get changeNumber => 'Use a different number';

  @override
  String get invalidCode => 'Invalid or expired code.';

  @override
  String get tooManyAttempts => 'Too many attempts. Try again later.';

  @override
  String get loginFailed =>
      'Sign-in failed. Check your connection and try again.';

  @override
  String get sessionExpired =>
      'Your session has expired. Please sign in again.';

  @override
  String get loadFailed => 'Data could not be loaded.';

  @override
  String get portalPublicNote =>
      'Practices and emergency help work without signing in.';

  @override
  String greeting(Object name) {
    return 'Hello, $name';
  }

  @override
  String get emptyPortalTitle => 'Nothing here yet';

  @override
  String get emptyPortalMessage =>
      'Your practice will add your animals and farms. Records appear here once they do.';

  @override
  String get tabPets => 'Pets';

  @override
  String get tabFarms => 'Farms';

  @override
  String get tabWithdrawals => 'Withdrawal periods';

  @override
  String get tabSamples => 'Samples';

  @override
  String get tabReminders => 'Reminders';

  @override
  String get tabDocuments => 'Documents';

  @override
  String get tabAppointments => 'Appointments';

  @override
  String get petIdCard => 'Pet ID card';

  @override
  String get petMicrochip => 'Microchip';

  @override
  String get petPassport => 'Passport';

  @override
  String get petAge => 'Age';

  @override
  String get petWeight => 'Weight';

  @override
  String get petSterilized => 'Neutered / spayed';

  @override
  String get petAlerts => 'Medical alerts';

  @override
  String get petNoPets => 'No pets on record';

  @override
  String get petNoPetsMessage =>
      'Your practice adds your pets after the first visit.';

  @override
  String get sexMale => 'Male';

  @override
  String get sexFemale => 'Female';

  @override
  String get sectionVaccinations => 'Vaccinations';

  @override
  String get sectionDewormings => 'Deworming';

  @override
  String get sectionWeights => 'Weight history';

  @override
  String get sectionMedications => 'Active medications';

  @override
  String get noDewormings => 'No deworming records';

  @override
  String get noWeights => 'No weight records';

  @override
  String administeredOn(Object date) {
    return 'Given $date';
  }

  @override
  String nextDueOn(Object date) {
    return 'Next due $date';
  }

  @override
  String get overdueLabel => 'Overdue';

  @override
  String get dueSoonLabel => 'Due soon';

  @override
  String adverseReaction(Object text) {
    return 'Reaction: $text';
  }

  @override
  String weightKg(Object kg) {
    return '$kg kg';
  }

  @override
  String get appointmentsEmptyMessage =>
      'You have no appointments. Book one with your practice.';

  @override
  String get cannotCancelAppointment =>
      'This appointment can no longer be cancelled in the app. Please call the practice.';

  @override
  String get addToCalendar => 'Add to calendar';

  @override
  String get calendarFailed => 'The calendar file could not be opened.';

  @override
  String get keepAppointment => 'Keep appointment';

  @override
  String appointmentWith(Object name) {
    return 'With $name';
  }

  @override
  String get statusHeld => 'Held';

  @override
  String get noDocuments => 'No documents';

  @override
  String get noDocumentsMessage =>
      'Documents your veterinarian shares with you appear here.';

  @override
  String get openDocument => 'Open';

  @override
  String get documentOpenFailed => 'The document could not be opened.';

  @override
  String get noFarms => 'No farms on record';

  @override
  String get noFarmsMessage => 'Your veterinarian records your farm and herds.';

  @override
  String get herdsTitle => 'Herds';

  @override
  String headCountLabel(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count head',
      one: '$count head',
      zero: 'No head',
    );
    return '$_temp0';
  }

  @override
  String get herdAnimalsTitle => 'Animals (ear tags)';

  @override
  String get earTag => 'Ear tag';

  @override
  String get healthEventsTitle => 'Herd health';

  @override
  String get reproductionTitle => 'Reproduction';

  @override
  String get noHerdAnimals => 'No animals recorded';

  @override
  String get noHealthEvents => 'No health events';

  @override
  String get noReproEvents => 'No reproductive events';

  @override
  String get eventVaccination => 'Vaccination';

  @override
  String get eventTreatment => 'Treatment';

  @override
  String get eventDeworming => 'Deworming';

  @override
  String get eventInspection => 'Herd inspection';

  @override
  String get repInsemination => 'Insemination';

  @override
  String get repPregnancyCheck => 'Pregnancy check';

  @override
  String get repCalving => 'Calving';

  @override
  String get repAbortion => 'Abortion';

  @override
  String expectedCalving(Object date) {
    return 'Expected calving $date';
  }

  @override
  String performedBy(Object name) {
    return 'By $name';
  }

  @override
  String outcomeLabel(Object text) {
    return 'Outcome: $text';
  }

  @override
  String sireLabel(Object text) {
    return 'Sire: $text';
  }

  @override
  String get eventsAll => 'All';

  @override
  String withdrawalsActiveBanner(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count active withdrawal periods',
      one: '$count active withdrawal period',
    );
    return '$_temp0';
  }

  @override
  String get withdrawalsNoneActive => 'No active withdrawal periods';

  @override
  String get withdrawalsNoneActiveMessage =>
      'Products you recorded with your veterinarian have no running withdrawal period.';

  @override
  String get withdrawalDisclaimerFixed =>
      'Withdrawal periods are entered and confirmed by your veterinarian. This view is a help, not legal advice. Check with your veterinarian before selling milk, meat or eggs.';

  @override
  String get withdrawalMeat => 'Meat';

  @override
  String get withdrawalMilk => 'Milk';

  @override
  String get withdrawalEggs => 'Eggs';

  @override
  String withdrawalDaysLeft(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count days left',
      one: '$count day left',
      zero: 'Ended',
    );
    return '$_temp0';
  }

  @override
  String withdrawalUntil(Object date) {
    return 'until $date';
  }

  @override
  String withdrawalDoNotSell(Object date) {
    return 'Do not sell until $date';
  }

  @override
  String withdrawalProduct(Object name) {
    return 'Product: $name';
  }

  @override
  String get withdrawalHistory => 'Ended';

  @override
  String get withdrawalActiveTitle => 'Active';

  @override
  String get noSamples => 'No samples';

  @override
  String get noSamplesMessage =>
      'Samples appear here once your veterinarian releases them to you.';

  @override
  String get sampleCodeLabel => 'Sample code';

  @override
  String get sampleTypeLabel => 'Sample type';

  @override
  String get sampleSubject => 'Concerns';

  @override
  String get collectedAtLabel => 'Collected';

  @override
  String get collectedByLabel => 'Collected by';

  @override
  String get testsRequestedLabel => 'Tests';

  @override
  String get externalLabLabel => 'Laboratory';

  @override
  String get sentToLabLabel => 'Sent to lab';

  @override
  String get reportedAtLabel => 'Report issued';

  @override
  String get sampleStatusReceived => 'Received';

  @override
  String get sampleStatusInProgress => 'In progress';

  @override
  String get sampleStatusSentToLab => 'Sent to lab';

  @override
  String get sampleStatusCompleted => 'Completed';

  @override
  String get sampleStatusCancelled => 'Cancelled';

  @override
  String get resultsTitle => 'Results';

  @override
  String get resultsPending =>
      'Results will appear here when the report is ready.';

  @override
  String get resultParameter => 'Parameter';

  @override
  String get resultValue => 'Value';

  @override
  String get resultReference => 'Reference';

  @override
  String get flagNormal => 'Normal';

  @override
  String get flagHigh => 'High';

  @override
  String get flagLow => 'Low';

  @override
  String get flagCriticalHigh => 'Very high';

  @override
  String get flagCriticalLow => 'Very low';

  @override
  String get flagAbnormal => 'Abnormal';

  @override
  String get flagPositive => 'Positive';

  @override
  String abnormalSummary(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count results outside the reference range',
      one: '$count result outside the reference range',
    );
    return '$_temp0';
  }

  @override
  String get allResultsNormal => 'All results are within the reference range.';

  @override
  String get vetNoteTitle => 'Veterinarian note';

  @override
  String get resultsDisclaimerFixed =>
      'Results are informational and not a diagnosis; your veterinarian interprets them.';

  @override
  String get downloadPdfReport => 'Open PDF report';

  @override
  String get pdfOpenFailed => 'The PDF report could not be opened.';

  @override
  String get hasAbnormalBadge => 'Needs attention';

  @override
  String get noReminders => 'No reminders';

  @override
  String get noRemindersMessage =>
      'Vaccinations, deworming, herd deadlines and expected calvings show up here.';

  @override
  String get reminderPetVaccination => 'Vaccination';

  @override
  String get reminderPetDeworming => 'Deworming';

  @override
  String get reminderHerdVaccination => 'Herd vaccination';

  @override
  String get reminderHerdTreatment => 'Herd treatment';

  @override
  String get reminderHerdDeworming => 'Herd deworming';

  @override
  String get reminderHerdInspection => 'Herd inspection';

  @override
  String get reminderExpectedCalving => 'Expected calving';

  @override
  String get reminderOther => 'Reminder';

  @override
  String get dueTodayLabel => 'Today';

  @override
  String dueInDays(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'In $count days',
      one: 'In $count day',
    );
    return '$_temp0';
  }

  @override
  String overdueDays(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count days overdue',
      one: '$count day overdue',
    );
    return '$_temp0';
  }

  @override
  String get noNotifications => 'No notifications';

  @override
  String get noNotificationsMessage =>
      'You will see a notice here when a report is ready.';

  @override
  String unreadCount(Object count) {
    return '$count unread';
  }

  @override
  String get accountSection => 'Account';

  @override
  String signedInAs(Object name) {
    return 'Signed in as $name';
  }

  @override
  String get pushStatusDisabledInApp =>
      'Push notifications are not enabled in this build. Notices appear in the app.';

  @override
  String get pushStatusNoToken =>
      'Push is enabled but this device has no push token yet.';

  @override
  String get pushStatusServerOff =>
      'The server does not send push notifications yet.';

  @override
  String get pushStatusRegistered => 'This device receives push notifications.';

  @override
  String get consentsEmpty => 'No sharing consents';

  @override
  String get consentStatusActive => 'Active';

  @override
  String get consentStatusInactive => 'Inactive';

  @override
  String get consentRevokeConfirm => 'Revoke this consent?';

  @override
  String get consentRevoked => 'Consent revoked';

  @override
  String versionLabel(Object version) {
    return 'Version $version';
  }

  @override
  String get moreTitle => 'More';

  @override
  String get moreBookingHint => 'Pick a service and a free slot';

  @override
  String get moreFavoritesHint => 'Your practices and veterinarians';

  @override
  String get moreLostHint => 'Report a lost pet';

  @override
  String get bannerOpenLink => 'Learn more';

  @override
  String get favorites => 'Favorites';

  @override
  String get favoritePractices => 'Practices';

  @override
  String get favoritePractitioners => 'Veterinarians';

  @override
  String get addFavoritePractice => 'Add a practice';

  @override
  String get addFavoritePractitioner => 'Add a veterinarian';

  @override
  String get practiceSlugLabel => 'Practice handle';

  @override
  String get practiceSlugHint =>
      'The part of the practice address, e.g. vet-sarajevo';

  @override
  String get noFavorites => 'No favorites yet';

  @override
  String get noFavoritesMessage => 'Add a practice or veterinarian you trust.';

  @override
  String get noPractitioners => 'No veterinarians available.';

  @override
  String get favoriteAdded => 'Added to favorites';

  @override
  String get favoriteRemoved => 'Removed from favorites';

  @override
  String get favoriteNotFound => 'Practice or veterinarian not found.';

  @override
  String get removeFavorite => 'Remove from favorites';

  @override
  String get lostPets => 'Lost pets';

  @override
  String get reportLostPet => 'Report a lost pet';

  @override
  String get noLostReports => 'No reports';

  @override
  String get noLostReportsMessage =>
      'If your pet goes missing, report it here.';

  @override
  String get lostStatusActive => 'Active';

  @override
  String get lostStatusFound => 'Found';

  @override
  String get lostStatusClosed => 'Closed';

  @override
  String lostLastSeenArea(Object area) {
    return 'Area: $area';
  }

  @override
  String lostLastSeenAt(Object date) {
    return 'Last seen: $date';
  }

  @override
  String get markFound => 'Mark as found';

  @override
  String get closeReport => 'Close report';

  @override
  String get lostReported => 'Report submitted.';

  @override
  String get lostResolved => 'Report updated.';

  @override
  String get lostAlreadyActive => 'This pet already has an active report.';

  @override
  String get lostPrivacyNote =>
      'Do not enter a phone number or e-mail: they are removed from the text. No location is sent, only an area description.';

  @override
  String get lostWhichPet => 'Pet';

  @override
  String get lostAreaLabel => 'Area (e.g. neighbourhood, street)';

  @override
  String get lostPickDate => 'Pick the date it was last seen';

  @override
  String get lostDescriptionLabel =>
      'Description (colour, distinguishing marks)';

  @override
  String get lostShowName => 'Show the pet\'s name in the public report';

  @override
  String get lostSubmit => 'Submit report';

  @override
  String get qrProfile => 'QR profile';

  @override
  String qrProfileTitle(Object name) {
    return 'QR profile: $name';
  }

  @override
  String get qrOffTitle => 'The QR profile is off';

  @override
  String get qrExplain =>
      'When you turn it on, anyone scanning the QR code sees the pet\'s public page and can reach you via the practice. Owner details are never shown. You can change or revoke it at any time.';

  @override
  String get qrShowName => 'Pet name';

  @override
  String get qrShowMicrochip => 'Microchip number';

  @override
  String qrVisibleFields(Object chip, Object name) {
    return 'Visible: $name, $chip';
  }

  @override
  String get qrEnable => 'Turn on QR profile';

  @override
  String get qrRotate => 'New QR code';

  @override
  String get qrRotateConfirm =>
      'The old QR code stops working. If you already printed it, you must replace it.';

  @override
  String get qrRotated => 'New QR code is ready.';

  @override
  String get qrRevoke => 'Revoke QR profile';

  @override
  String get qrRevokeConfirm =>
      'The pet\'s public page will no longer be available.';

  @override
  String get qrRevoked => 'QR profile revoked.';

  @override
  String get noBookableServices => 'No services to book';

  @override
  String get noBookableServicesMessage =>
      'You can arrange an appointment by phone with your practice.';

  @override
  String minutesShort(Object n) {
    return '$n min';
  }

  @override
  String get bookingService => 'Service';

  @override
  String get bookingPractitioner => 'Veterinarian';

  @override
  String get bookingAnyPractitioner => 'Any veterinarian';

  @override
  String get bookingFreeSlots => 'Free appointments (next 14 days)';

  @override
  String get bookingPickService => 'Pick a service to see free appointments.';

  @override
  String get bookingPickAnimal => 'Pick a pet to book.';

  @override
  String get bookingNoSlots => 'No free appointments in the next 14 days.';

  @override
  String get bookingConfirmTitle => 'Book this appointment?';

  @override
  String get bookingDirectNote => 'The appointment is confirmed immediately.';

  @override
  String get bookingIndirectNote =>
      'The practice has to confirm the appointment.';

  @override
  String get bookingReason => 'Reason for the visit (optional)';

  @override
  String get bookingBook => 'Book';

  @override
  String get bookingConfirmed => 'Appointment booked.';

  @override
  String get bookingRequested =>
      'Appointment requested; the practice will confirm it.';

  @override
  String get bookingSlotTaken =>
      'That slot was just taken. Please pick another.';

  @override
  String get directoryBihTitle => 'Directory';

  @override
  String get directoryBihSearch => 'Search by name...';

  @override
  String get directoryBihEmpty => 'No results.';

  @override
  String get directoryBihMore => 'Show more';

  @override
  String get directoryPets => 'Pets';

  @override
  String get directoryLivestock => 'Livestock';

  @override
  String get directoryEmergency => 'Emergency';

  @override
  String get directoryWeekend => 'Weekends';

  @override
  String get directoryFieldVisits => 'Field visits';

  @override
  String get practiceRequiredError =>
      'Please specify your practice: pick it from the list or enter its code.';

  @override
  String get practiceCodeRequiredLabel => 'Practice code (required)';

  @override
  String get choosePractice => 'Choose a practice';

  @override
  String get practicePickerCity => 'Search by city...';

  @override
  String get codeNoChannelHint =>
      'Code not arriving? Your practice may not have a channel for sending codes turned on yet (SMS, Viber, WhatsApp or Telegram). Ask the practice to link a channel and try again.';

  @override
  String get depositsPackages => 'Deposits and packages';

  @override
  String get depositsPackagesHint =>
      'Deposits for appointments and prepaid packages';

  @override
  String get depositsSection => 'Deposits';

  @override
  String get packagesSection => 'Packages';

  @override
  String get noDeposits => 'No deposits';

  @override
  String get noPackages => 'No packages';

  @override
  String get depositsUnavailable =>
      'Deposits and packages are not available for your practice.';

  @override
  String get depositStatusPending => 'Waiting for payment';

  @override
  String get depositStatusPaid => 'Paid';

  @override
  String get depositStatusApplied => 'Applied to an invoice';

  @override
  String get depositStatusRefundPending => 'Refund pending';

  @override
  String get depositStatusRefunded => 'Refunded';

  @override
  String get depositStatusForfeited => 'Kept by the practice';

  @override
  String get depositStatusExpired => 'Expired';

  @override
  String get depositStatusCancelled => 'Cancelled';

  @override
  String get depositPayAtReception => 'Pay at the practice reception.';

  @override
  String depositPayUntil(Object when) {
    return 'Pay by $when';
  }

  @override
  String get packageStatusPendingPayment => 'Waiting for payment';

  @override
  String get packageStatusActive => 'Active';

  @override
  String get packageStatusExhausted => 'Used up';

  @override
  String get packageStatusExpired => 'Expired';

  @override
  String get packageStatusRefunded => 'Refunded';

  @override
  String get packageStatusCancelled => 'Cancelled';

  @override
  String packageSessions(int used, int total, int left) {
    return 'Used $used of $total, left $left';
  }

  @override
  String packageExpiresOn(Object when) {
    return 'Valid until $when';
  }

  @override
  String get deleteAccountTitle => 'Delete account or export data';

  @override
  String get deleteAccountHelp =>
      'Enter the e-mail address your practice has on file. If an owner account exists for it, we send a one-time link to confirm. The answer is the same for every address.';

  @override
  String get deleteAccountEmail => 'E-mail address';

  @override
  String get deleteAccountRequestDelete => 'Request account deletion';

  @override
  String get deleteAccountRequestExport => 'Request data export';

  @override
  String get deleteAccountSent =>
      'If an owner account exists for this address, we sent a link to confirm the request.';

  @override
  String get deleteAccountInvalidEmail => 'Enter a valid e-mail address.';

  @override
  String get deleteAccountNote =>
      'Deletion waits for a grace period and for upcoming appointments; medical records stay with the practice as required by regulations.';
}
