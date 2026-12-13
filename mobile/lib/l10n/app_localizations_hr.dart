// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Croatian (`hr`).
class AppLocalizationsHr extends AppLocalizations {
  AppLocalizationsHr([String locale = 'hr']) : super(locale);

  @override
  String get appTitle => 'Moj Veterinar';

  @override
  String get tabPractices => 'Ordinacije';

  @override
  String get tabPortal => 'Moj portal';

  @override
  String get tabEmergency => 'Hitna pomoć';

  @override
  String get searchPlaceholder => 'Pretraži po gradu ili vrsti životinje...';

  @override
  String get filterSpecies => 'Vrsta životinje';

  @override
  String get filterService => 'Usluga';

  @override
  String get filterLanguage => 'Jezik';

  @override
  String get filterOpenNow => 'Otvoreno sada';

  @override
  String get filterEmergency => 'Hitna pomoć';

  @override
  String distanceKm(Object distance) {
    return '$distance km';
  }

  @override
  String nextAvailable(Object time) {
    return 'Sljedeći termin: $time';
  }

  @override
  String get call => 'Nazovi';

  @override
  String get directions => 'Upute';

  @override
  String get bookAppointment => 'Zakaži termin';

  @override
  String get emergencyTitle => 'Hitna veterinarska pomoć';

  @override
  String get emergencyMessage =>
      'Ako vaša životinja ima hitan slučaj, odmah nazovite najbližu dežurnu ordinaciju.';

  @override
  String get emergencyDisclaimer =>
      'Ovo je informativna usluga. U hitnim slučajevima izravno se obratite najbližoj veterinarskoj hitnoj službi.';

  @override
  String get noEmergencyFound =>
      'Nema dežurne ordinacije u blizini. Nazivam nacionalni hitni broj.';

  @override
  String get nationalEmergencyNumbers => 'Nacionalni hitni brojevi';

  @override
  String get login => 'Prijava';

  @override
  String get register => 'Registracija';

  @override
  String get email => 'Email';

  @override
  String get phone => 'Telefon';

  @override
  String get otp => 'Verifikacijski kod';

  @override
  String get sendOtp => 'Pošalji kod';

  @override
  String get verifyOtp => 'Potvrdi';

  @override
  String get myAnimals => 'Moje životinje';

  @override
  String get myAppointments => 'Moji termini';

  @override
  String get myVaccinations => 'Cijepljenja';

  @override
  String get myMedications => 'Lijekovi';

  @override
  String get consents => 'Privole';

  @override
  String get settings => 'Postavke';

  @override
  String get addAnimal => 'Dodaj životinju';

  @override
  String get animalName => 'Ime';

  @override
  String get animalSpecies => 'Vrsta';

  @override
  String get animalBreed => 'Rasa';

  @override
  String get animalSex => 'Spol';

  @override
  String get animalDob => 'Datum rođenja';

  @override
  String get animalMicrochip => 'Mikročip';

  @override
  String get animalWeight => 'Težina (kg)';

  @override
  String get animalBcs => 'Ocjena tjelesne kondicije (BCS)';

  @override
  String get save => 'Spremi';

  @override
  String get cancel => 'Otkaži';

  @override
  String get delete => 'Izbriši';

  @override
  String get edit => 'Uredi';

  @override
  String get viewCertificate => 'Prikaži potvrdu';

  @override
  String get downloadCertificate => 'Preuzmi potvrdu';

  @override
  String get shareCertificate => 'Podijeli potvrdu';

  @override
  String get requestRefill => 'Zatraži ponovno izdavanje';

  @override
  String get refillRequested => 'Zahtjev za ponovno izdavanje je poslan';

  @override
  String get noAppointments => 'Nema termina';

  @override
  String get noAnimals => 'Još nema dodanih životinja';

  @override
  String get noVaccinations => 'Nema cijepljenja';

  @override
  String get noMedications => 'Nema aktivnih lijekova';

  @override
  String get upcoming => 'Nadolazeći';

  @override
  String get past => 'Prošli';

  @override
  String get cancelAppointment => 'Otkaži termin';

  @override
  String get confirmCancel =>
      'Jeste li sigurni da želite otkazati ovaj termin?';

  @override
  String get cancellationReason => 'Razlog (neobavezno)';

  @override
  String get appointmentCancelled => 'Termin otkazan';

  @override
  String get grantConsent => 'Daj privolu';

  @override
  String get revokeConsent => 'Opozovi privolu';

  @override
  String get consentDetails => 'Detalji privole';

  @override
  String get whatData => 'Koji podaci';

  @override
  String get whichPractice => 'Koja ordinacija';

  @override
  String get untilWhen => 'Do kada';

  @override
  String get exportData => 'Izvezi moje podatke';

  @override
  String get exporting => 'Priprema izvješća...';

  @override
  String get exportReady => 'Izvoz je spreman';

  @override
  String get language => 'Jezik';

  @override
  String get notifications => 'Obavijesti';

  @override
  String get pushNotifications => 'Push obavijesti';

  @override
  String get emailNotifications => 'Email obavijesti';

  @override
  String get smsNotifications => 'SMS obavijesti';

  @override
  String get whatsappNotifications => 'WhatsApp obavijesti';

  @override
  String get theme => 'Tema';

  @override
  String get lightTheme => 'Svijetla';

  @override
  String get darkTheme => 'Tamna';

  @override
  String get systemTheme => 'Sustavna';

  @override
  String get logout => 'Odjava';

  @override
  String get confirmLogout => 'Jeste li sigurni da se želite odjaviti?';

  @override
  String get error => 'Greška';

  @override
  String get retry => 'Pokušaj ponovo';

  @override
  String get loading => 'Učitavanje...';

  @override
  String get noInternet => 'Nema internetske veze';

  @override
  String get offlineMode =>
      'Izvanmrežni način - neke funkcije mogu biti ograničene';

  @override
  String get speciesCanine => 'Pas';

  @override
  String get speciesFeline => 'Mačka';

  @override
  String get speciesEquine => 'Konj';

  @override
  String get speciesBovine => 'Govedo';

  @override
  String get speciesAvian => 'Ptica';

  @override
  String get speciesReptile => 'Gmaz';

  @override
  String get speciesSmallMammal => 'Sitni sisavac';

  @override
  String get speciesExotic => 'Egzotična';

  @override
  String get speciesWildlife => 'Divlja';

  @override
  String get serviceConsultation => 'Pregled';

  @override
  String get serviceVaccination => 'Vakcinacija';

  @override
  String get serviceSurgery => 'Kirurgija';

  @override
  String get serviceHospitalization => 'Hospitalizacija';

  @override
  String get serviceEmergency => 'Hitna pomoć';

  @override
  String get serviceImaging => 'Slikovna dijagnostika';

  @override
  String get serviceDental => 'Stomatologija';

  @override
  String get serviceLab => 'Laboratorij';

  @override
  String get serviceTelemedicine => 'Telemedicina';

  @override
  String get serviceEuthanasia => 'Eutanazija';

  @override
  String get statusRequested => 'Na čekanju';

  @override
  String get statusConfirmed => 'Potvrđen';

  @override
  String get statusCheckedIn => 'Prijavljen';

  @override
  String get statusInProgress => 'U toku';

  @override
  String get statusCompleted => 'Završen';

  @override
  String get statusCancelled => 'Otkazan';

  @override
  String get statusNoShow => 'Nije došao';

  @override
  String get vaccinationStatusUpcoming => 'Uskoro';

  @override
  String get vaccinationStatusDueSoon => 'Uskoro dospijeva';

  @override
  String get vaccinationStatusOverdue => 'Rok je prošao';

  @override
  String get vaccinationStatusCompleted => 'U redu';

  @override
  String get medicationStatusActive => 'Aktivan';

  @override
  String get medicationStatusCompleted => 'Završen';

  @override
  String get medicationStatusStopped => 'Prekinut';

  @override
  String get loginTitle => 'Prijava vlasnika';

  @override
  String get loginIntro =>
      'Unesite broj telefona koji vaša ordinacija ima u evidenciji. Poslat ćemo vam jednokratni kod SMS-om.';

  @override
  String get phoneLabel => 'Broj telefona';

  @override
  String get practiceCodeLabel => 'Šifra ordinacije (nije obavezno)';

  @override
  String get practiceCodeHelp =>
      'Popunite samo ako ste klijent više ordinacija.';

  @override
  String get codeSentInfo => 'Ako za ovaj broj postoji račun, kod je poslan.';

  @override
  String get enterCode => 'Kod od 6 znamenki';

  @override
  String get changeNumber => 'Promijeni broj';

  @override
  String get invalidCode => 'Nevažeći ili istekao kod.';

  @override
  String get tooManyAttempts => 'Previše pokušaja. Pokušajte kasnije.';

  @override
  String get loginFailed =>
      'Prijava nije uspjela. Provjerite vezu i pokušajte ponovno.';

  @override
  String get sessionExpired => 'Sesija je istekla. Prijavite se ponovno.';

  @override
  String get loadFailed => 'Podaci nisu učitani.';

  @override
  String get portalPublicNote => 'Ordinacije i hitna pomoć rade i bez prijave.';

  @override
  String greeting(Object name) {
    return 'Pozdrav, $name';
  }

  @override
  String get emptyPortalTitle => 'Za sada nema podataka';

  @override
  String get emptyPortalMessage =>
      'Ordinacija će upisati vaše životinje i gospodarstva. Kad to učini, podaci se pojavljuju ovdje.';

  @override
  String get tabPets => 'Ljubimci';

  @override
  String get tabFarms => 'Gospodarstva';

  @override
  String get tabWithdrawals => 'Karence';

  @override
  String get tabSamples => 'Uzorci';

  @override
  String get tabReminders => 'Podsjetnici';

  @override
  String get tabDocuments => 'Dokumenti';

  @override
  String get tabAppointments => 'Termini';

  @override
  String get petIdCard => 'ID kartica ljubimca';

  @override
  String get petMicrochip => 'Mikročip';

  @override
  String get petPassport => 'Pasoš';

  @override
  String get petAge => 'Dob';

  @override
  String get petWeight => 'Težina';

  @override
  String get petSterilized => 'Kastriran / sterilizirana';

  @override
  String get petAlerts => 'Medicinska upozorenja';

  @override
  String get petNoPets => 'Nema upisanih ljubimaca';

  @override
  String get petNoPetsMessage =>
      'Ordinacija upisuje vaše ljubimce nakon prvog pregleda.';

  @override
  String get sexMale => 'Mužjak';

  @override
  String get sexFemale => 'Ženka';

  @override
  String get sectionVaccinations => 'Cijepljenja';

  @override
  String get sectionDewormings => 'Dehelmintizacija';

  @override
  String get sectionWeights => 'Povijest težine';

  @override
  String get sectionMedications => 'Aktivni lijekovi';

  @override
  String get noDewormings => 'Nema evidentirane dehelmintizacije';

  @override
  String get noWeights => 'Nema evidentiranih težina';

  @override
  String administeredOn(Object date) {
    return 'Primijenjeno $date';
  }

  @override
  String nextDueOn(Object date) {
    return 'Sljedeće $date';
  }

  @override
  String get overdueLabel => 'Kasni';

  @override
  String get dueSoonLabel => 'Uskoro';

  @override
  String adverseReaction(Object text) {
    return 'Reakcija: $text';
  }

  @override
  String weightKg(Object kg) {
    return '$kg kg';
  }

  @override
  String get appointmentsEmptyMessage =>
      'Nemate zakazanih termina. Termin zakažite u ordinaciji.';

  @override
  String get cannotCancelAppointment =>
      'Ovaj se termin više ne može otkazati u aplikaciji. Nazovite ordinaciju.';

  @override
  String get addToCalendar => 'Dodaj u kalendar';

  @override
  String get calendarFailed => 'Kalendar se nije mogao otvoriti.';

  @override
  String get keepAppointment => 'Zadrži termin';

  @override
  String appointmentWith(Object name) {
    return 'Kod: $name';
  }

  @override
  String get statusHeld => 'Rezerviran';

  @override
  String get noDocuments => 'Nema dokumenata';

  @override
  String get noDocumentsMessage =>
      'Dokumenti koje veterinar podijeli s vama pojavljuju se ovdje.';

  @override
  String get openDocument => 'Otvori';

  @override
  String get documentOpenFailed => 'Dokument se nije mogao otvoriti.';

  @override
  String get noFarms => 'Nema upisanih gospodarstava';

  @override
  String get noFarmsMessage => 'Veterinar upisuje vaše gospodarstvo i stada.';

  @override
  String get herdsTitle => 'Stada';

  @override
  String headCountLabel(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count grla',
      few: '$count grla',
      one: '$count grlo',
      zero: 'Nema grla',
    );
    return '$_temp0';
  }

  @override
  String get herdAnimalsTitle => 'Grla (markice)';

  @override
  String get earTag => 'Markica';

  @override
  String get healthEventsTitle => 'Zdravlje stada';

  @override
  String get reproductionTitle => 'Reprodukcija';

  @override
  String get noHerdAnimals => 'Nema upisanih grla';

  @override
  String get noHealthEvents => 'Nema zdravstvenih događaja';

  @override
  String get noReproEvents => 'Nema reproduktivnih događaja';

  @override
  String get eventVaccination => 'Vakcinacija';

  @override
  String get eventTreatment => 'Tretman';

  @override
  String get eventDeworming => 'Dehelmintizacija';

  @override
  String get eventInspection => 'Pregled stada';

  @override
  String get repInsemination => 'Osjemenjivanje';

  @override
  String get repPregnancyCheck => 'Provjera gravidnosti';

  @override
  String get repCalving => 'Teljenje';

  @override
  String get repAbortion => 'Pobačaj';

  @override
  String expectedCalving(Object date) {
    return 'Očekivano teljenje $date';
  }

  @override
  String performedBy(Object name) {
    return 'Izvršio: $name';
  }

  @override
  String outcomeLabel(Object text) {
    return 'Ishod: $text';
  }

  @override
  String sireLabel(Object text) {
    return 'Otac: $text';
  }

  @override
  String get eventsAll => 'Sve';

  @override
  String withdrawalsActiveBanner(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count aktivnih karenci',
      few: '$count aktivne karence',
      one: '$count aktivna karenca',
    );
    return '$_temp0';
  }

  @override
  String get withdrawalsNoneActive => 'Nema aktivnih karenci';

  @override
  String get withdrawalsNoneActiveMessage =>
      'Za pripravke koje je veterinar evidentirao nema karence na snazi.';

  @override
  String get withdrawalDisclaimerFixed =>
      'Karencu upisuje i potvrđuje veterinar. Ovaj prikaz je pomoć, a ne pravni savjet. Prije prodaje mlijeka, mesa ili jaja provjerite sa svojim veterinarom.';

  @override
  String get withdrawalMeat => 'Meso';

  @override
  String get withdrawalMilk => 'Mlijeko';

  @override
  String get withdrawalEggs => 'Jaja';

  @override
  String withdrawalDaysLeft(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'Još $count dana',
      one: 'Još $count dan',
      zero: 'Istekla',
    );
    return '$_temp0';
  }

  @override
  String withdrawalUntil(Object date) {
    return 'do $date';
  }

  @override
  String withdrawalDoNotSell(Object date) {
    return 'Ne prodavati do $date';
  }

  @override
  String withdrawalProduct(Object name) {
    return 'Pripravak: $name';
  }

  @override
  String get withdrawalHistory => 'Istekle';

  @override
  String get withdrawalActiveTitle => 'Na snazi';

  @override
  String get noSamples => 'Nema uzoraka';

  @override
  String get noSamplesMessage =>
      'Uzorci se pojavljuju ovdje kad ih veterinar oslobodi za vas.';

  @override
  String get sampleCodeLabel => 'Šifra uzorka';

  @override
  String get sampleTypeLabel => 'Vrsta uzorka';

  @override
  String get sampleSubject => 'Odnosi se na';

  @override
  String get collectedAtLabel => 'Uzet';

  @override
  String get collectedByLabel => 'Uzeo';

  @override
  String get testsRequestedLabel => 'Šta se testira';

  @override
  String get externalLabLabel => 'Laboratorij';

  @override
  String get sentToLabLabel => 'Poslan laboratoriju';

  @override
  String get reportedAtLabel => 'Nalaz izdan';

  @override
  String get sampleStatusReceived => 'Primljen';

  @override
  String get sampleStatusInProgress => 'U obradi';

  @override
  String get sampleStatusSentToLab => 'Poslan laboratoriju';

  @override
  String get sampleStatusCompleted => 'Gotov';

  @override
  String get sampleStatusCancelled => 'Otkazan';

  @override
  String get resultsTitle => 'Rezultati';

  @override
  String get resultsPending =>
      'Rezultati će se pojaviti ovdje kad nalaz bude gotov.';

  @override
  String get resultParameter => 'Parametar';

  @override
  String get resultValue => 'Vrijednost';

  @override
  String get resultReference => 'Referenca';

  @override
  String get flagNormal => 'Normalno';

  @override
  String get flagHigh => 'Povišeno';

  @override
  String get flagLow => 'Sniženo';

  @override
  String get flagCriticalHigh => 'Jako povišeno';

  @override
  String get flagCriticalLow => 'Jako sniženo';

  @override
  String get flagAbnormal => 'Odstupa';

  @override
  String get flagPositive => 'Pozitivno';

  @override
  String abnormalSummary(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count rezultata izvan referentnih vrijednosti',
      few: '$count rezultata izvan referentnih vrijednosti',
      one: '$count rezultat izvan referentnih vrijednosti',
    );
    return '$_temp0';
  }

  @override
  String get allResultsNormal =>
      'Svi rezultati su unutar referentnih vrijednosti.';

  @override
  String get vetNoteTitle => 'Napomena veterinara';

  @override
  String get resultsDisclaimerFixed =>
      'Rezultati su informativni i nisu dijagnoza; tumačenje daje vaš veterinar.';

  @override
  String get downloadPdfReport => 'Otvori PDF nalaz';

  @override
  String get pdfOpenFailed => 'PDF nalaz se nije mogao otvoriti.';

  @override
  String get hasAbnormalBadge => 'Obratite pažnju';

  @override
  String get noReminders => 'Nema podsjetnika';

  @override
  String get noRemindersMessage =>
      'Cijepljenja, dehelmintizacije, rokovi stada i očekivana teljenja pojavljuju se ovdje.';

  @override
  String get reminderPetVaccination => 'Cijepljenje';

  @override
  String get reminderPetDeworming => 'Dehelmintizacija';

  @override
  String get reminderHerdVaccination => 'Cijepljenje stada';

  @override
  String get reminderHerdTreatment => 'Tretman stada';

  @override
  String get reminderHerdDeworming => 'Dehelmintizacija stada';

  @override
  String get reminderHerdInspection => 'Pregled stada';

  @override
  String get reminderExpectedCalving => 'Očekivano teljenje';

  @override
  String get reminderOther => 'Podsjetnik';

  @override
  String get dueTodayLabel => 'Danas';

  @override
  String dueInDays(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'Za $count dana',
      one: 'Za $count dan',
    );
    return '$_temp0';
  }

  @override
  String overdueDays(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'Kasni $count dana',
      one: 'Kasni $count dan',
    );
    return '$_temp0';
  }

  @override
  String get noNotifications => 'Nema obavijesti';

  @override
  String get noNotificationsMessage =>
      'Ovdje ćete vidjeti obavijest kad nalaz bude spreman.';

  @override
  String unreadCount(Object count) {
    return '$count nepročitano';
  }

  @override
  String get accountSection => 'Račun';

  @override
  String signedInAs(Object name) {
    return 'Prijavljeni ste kao $name';
  }

  @override
  String get pushStatusDisabledInApp =>
      'Push obavijesti nisu uključene u ovoj verziji. Obavijesti se vide u aplikaciji.';

  @override
  String get pushStatusNoToken =>
      'Push je uključen, ali uređaj još nema push token.';

  @override
  String get pushStatusServerOff => 'Poslužitelj još ne šalje push obavijesti.';

  @override
  String get pushStatusRegistered => 'Ovaj uređaj prima push obavijesti.';

  @override
  String get consentsEmpty => 'Nema privola za dijeljenje';

  @override
  String get consentStatusActive => 'Aktivna';

  @override
  String get consentStatusInactive => 'Neaktivna';

  @override
  String get consentRevokeConfirm => 'Opozvati ovu privolu?';

  @override
  String get consentRevoked => 'Privola je opozvana';

  @override
  String versionLabel(Object version) {
    return 'Verzija $version';
  }

  @override
  String get moreTitle => 'Više';

  @override
  String get moreBookingHint => 'Odaberite uslugu i slobodan termin';

  @override
  String get moreFavoritesHint => 'Vaše ambulante i veterinari';

  @override
  String get moreLostHint => 'Prijavite izgubljenog ljubimca';

  @override
  String get bannerOpenLink => 'Saznajte više';

  @override
  String get favorites => 'Favoriti';

  @override
  String get favoritePractices => 'Ambulante';

  @override
  String get favoritePractitioners => 'Veterinari';

  @override
  String get addFavoritePractice => 'Dodaj ambulantu';

  @override
  String get addFavoritePractitioner => 'Dodaj veterinara';

  @override
  String get practiceSlugLabel => 'Oznaka ambulante';

  @override
  String get practiceSlugHint =>
      'Dio adrese ambulante, npr. veterinar-sarajevo';

  @override
  String get noFavorites => 'Nema favorita';

  @override
  String get noFavoritesMessage =>
      'Dodajte ambulantu ili veterinara kojem vjerujete.';

  @override
  String get noPractitioners => 'Nema dostupnih veterinara.';

  @override
  String get favoriteAdded => 'Dodano u favorite';

  @override
  String get favoriteRemoved => 'Uklonjeno iz favorita';

  @override
  String get favoriteNotFound => 'Ambulanta ili veterinar nije pronađen.';

  @override
  String get removeFavorite => 'Ukloni iz favorita';

  @override
  String get lostPets => 'Izgubljeni ljubimci';

  @override
  String get reportLostPet => 'Prijavi izgubljenog ljubimca';

  @override
  String get noLostReports => 'Nema prijava';

  @override
  String get noLostReportsMessage =>
      'Ako Vam ljubimac nestane, prijavite ga ovdje.';

  @override
  String get lostStatusActive => 'Aktivna';

  @override
  String get lostStatusFound => 'Pronađen';

  @override
  String get lostStatusClosed => 'Zatvorena';

  @override
  String lostLastSeenArea(Object area) {
    return 'Područje: $area';
  }

  @override
  String lostLastSeenAt(Object date) {
    return 'Viđen: $date';
  }

  @override
  String get markFound => 'Pronađen je';

  @override
  String get closeReport => 'Zatvori prijavu';

  @override
  String get lostReported => 'Prijava je poslana.';

  @override
  String get lostResolved => 'Prijava je ažurirana.';

  @override
  String get lostAlreadyActive =>
      'Za ovog ljubimca već postoji aktivna prijava.';

  @override
  String get lostPrivacyNote =>
      'Ne unosite telefon ni e-mail: uklanjaju se iz teksta. Lokacija se ne šalje, samo opis područja.';

  @override
  String get lostWhichPet => 'Ljubimac';

  @override
  String get lostAreaLabel => 'Područje (npr. naselje, ulica)';

  @override
  String get lostPickDate => 'Odaberite datum kada je viđen';

  @override
  String get lostDescriptionLabel => 'Opis (boja, znakovi prepoznavanja)';

  @override
  String get lostShowName => 'Prikaži ime ljubimca u javnoj prijavi';

  @override
  String get lostSubmit => 'Pošalji prijavu';

  @override
  String get qrProfile => 'QR profil';

  @override
  String qrProfileTitle(Object name) {
    return 'QR profil: $name';
  }

  @override
  String get qrOffTitle => 'QR profil je isključen';

  @override
  String get qrExplain =>
      'Kad ga uključite, tko skenira QR kod vidi javnu stranicu ljubimca i može vas kontaktirati preko ambulante. Podaci o vlasniku se ne prikazuju. Možete ga u svakom trenutku promijeniti ili opozvati.';

  @override
  String get qrShowName => 'Ime ljubimca';

  @override
  String get qrShowMicrochip => 'Broj mikročipa';

  @override
  String qrVisibleFields(Object chip, Object name) {
    return 'Vidljivo: $name, $chip';
  }

  @override
  String get qrEnable => 'Uključi QR profil';

  @override
  String get qrRotate => 'Novi QR kod';

  @override
  String get qrRotateConfirm =>
      'Stari QR kod prestaje vrijediti. Ako ste ga već ispisali, morate ga zamijeniti.';

  @override
  String get qrRotated => 'Novi QR kod je spreman.';

  @override
  String get qrRevoke => 'Opozovi QR profil';

  @override
  String get qrRevokeConfirm =>
      'Javna stranica ljubimca prestaje biti dostupna.';

  @override
  String get qrRevoked => 'QR profil je opozvan.';

  @override
  String get noBookableServices => 'Nema usluga za zakazivanje';

  @override
  String get noBookableServicesMessage =>
      'Termin možete dogovoriti telefonom sa svojom ambulantom.';

  @override
  String minutesShort(Object n) {
    return '$n min';
  }

  @override
  String get bookingService => 'Usluga';

  @override
  String get bookingPractitioner => 'Veterinar';

  @override
  String get bookingAnyPractitioner => 'Bilo koji veterinar';

  @override
  String get bookingFreeSlots => 'Slobodni termini (idućih 14 dana)';

  @override
  String get bookingPickService =>
      'Odaberite uslugu da biste vidjeli slobodne termine.';

  @override
  String get bookingPickAnimal => 'Odaberite ljubimca da biste zakazali.';

  @override
  String get bookingNoSlots => 'Nema slobodnih termina u idućih 14 dana.';

  @override
  String get bookingConfirmTitle => 'Zakazati termin?';

  @override
  String get bookingDirectNote => 'Termin se potvrđuje odmah.';

  @override
  String get bookingIndirectNote => 'Ambulanta mora potvrditi termin.';

  @override
  String get bookingReason => 'Razlog posjeta (neobavezno)';

  @override
  String get bookingBook => 'Zakaži';

  @override
  String get bookingConfirmed => 'Termin je zakazan.';

  @override
  String get bookingRequested =>
      'Zahtjev za termin je poslan; ambulanta će ga potvrditi.';

  @override
  String get bookingSlotTaken =>
      'Taj je termin u međuvremenu zauzet. Odaberite drugi.';

  @override
  String get directoryBihTitle => 'Imenik ustanova';

  @override
  String get directoryBihSearch => 'Pretraži po nazivu...';

  @override
  String get directoryBihEmpty => 'Nema rezultata.';

  @override
  String get directoryBihMore => 'Prikaži još';

  @override
  String get directoryPets => 'Kućni ljubimci';

  @override
  String get directoryLivestock => 'Stoka';

  @override
  String get directoryEmergency => 'Hitna pomoć';

  @override
  String get directoryWeekend => 'Vikendom';

  @override
  String get directoryFieldVisits => 'Izlazak na teren';

  @override
  String get practiceRequiredError =>
      'Navedite ambulantu: odaberite je s popisa ili upišite njezinu oznaku.';

  @override
  String get practiceCodeRequiredLabel => 'Šifra ordinacije (obavezno)';

  @override
  String get choosePractice => 'Odaberi ambulantu';

  @override
  String get practicePickerCity => 'Pretraži po gradu...';

  @override
  String get codeNoChannelHint =>
      'Kod ne stiže? Možda vaša ambulanta još nema uključen kanal za slanje koda (SMS, Viber, WhatsApp ili Telegram). Zamolite ambulantu da poveže kanal i pokušajte ponovno.';

  @override
  String get depositsPackages => 'Depoziti i paketi';

  @override
  String get depositsPackagesHint =>
      'Depoziti za termine i unaprijed plaćeni paketi';

  @override
  String get depositsSection => 'Depoziti';

  @override
  String get packagesSection => 'Paketi';

  @override
  String get noDeposits => 'Nema depozita';

  @override
  String get noPackages => 'Nema paketa';

  @override
  String get depositsUnavailable =>
      'Depoziti i paketi nisu dostupni u vašoj ambulanti.';

  @override
  String get depositStatusPending => 'Čeka uplatu';

  @override
  String get depositStatusPaid => 'Plaćeno';

  @override
  String get depositStatusApplied => 'Preneseno na račun';

  @override
  String get depositStatusRefundPending => 'Povrat čeka potvrdu';

  @override
  String get depositStatusRefunded => 'Vraćeno';

  @override
  String get depositStatusForfeited => 'Zadržala ambulanta';

  @override
  String get depositStatusExpired => 'Isteklo';

  @override
  String get depositStatusCancelled => 'Otkazano';

  @override
  String get depositPayAtReception => 'Uplatite na recepciji ambulante.';

  @override
  String depositPayUntil(Object when) {
    return 'Uplatite do $when';
  }

  @override
  String get packageStatusPendingPayment => 'Čeka uplatu';

  @override
  String get packageStatusActive => 'Aktivan';

  @override
  String get packageStatusExhausted => 'Iskorišten';

  @override
  String get packageStatusExpired => 'Istekao';

  @override
  String get packageStatusRefunded => 'Vraćen';

  @override
  String get packageStatusCancelled => 'Otkazan';

  @override
  String packageSessions(int used, int total, int left) {
    return 'Iskorišteno $used od $total, preostalo $left';
  }

  @override
  String packageExpiresOn(Object when) {
    return 'Važi do $when';
  }

  @override
  String get deleteAccountTitle => 'Brisanje naloga ili izvoz podataka';

  @override
  String get deleteAccountHelp =>
      'Unesite e-adresu koju vaša ambulanta ima u evidenciji. Ako za nju postoji vlasnički račun, poslat ćemo jednokratni link za potvrdu. Odgovor je isti za svaku adresu.';

  @override
  String get deleteAccountEmail => 'E-adresa';

  @override
  String get deleteAccountRequestDelete => 'Zatraži brisanje naloga';

  @override
  String get deleteAccountRequestExport => 'Zatraži izvoz podataka';

  @override
  String get deleteAccountSent =>
      'Ako za ovu adresu postoji vlasnički račun, poslali smo link za potvrdu zahtjeva.';

  @override
  String get deleteAccountInvalidEmail => 'Unesite ispravnu e-adresu.';

  @override
  String get deleteAccountNote =>
      'Brisanje čeka rok za predomišljanje i nadolazeće termine; medicinski karton ostaje kod ambulante kako propisi nalažu.';
}
