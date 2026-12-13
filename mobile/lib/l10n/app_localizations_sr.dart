// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Serbian (`sr`).
class AppLocalizationsSr extends AppLocalizations {
  AppLocalizationsSr([String locale = 'sr']) : super(locale);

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
    return 'Sledeći termin: $time';
  }

  @override
  String get call => 'Pozovi';

  @override
  String get directions => 'Navigacija';

  @override
  String get bookAppointment => 'Zakaži termin';

  @override
  String get emergencyTitle => 'Hitna veterinarska pomoć';

  @override
  String get emergencyMessage =>
      'Ako vaša životinja ima hitan slučaj, odmah pozovite najbližu dežurnu ordinaciju.';

  @override
  String get emergencyDisclaimer =>
      'Ovo je informativni servis. U hitnim slučajevima kontaktirajte najbližu veterinarsku hitnu službu direktno.';

  @override
  String get noEmergencyFound =>
      'Nema dežurne ordinacije u blizini. Pozivam nacionalni hitni broj.';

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
  String get otp => 'Verifikacioni kod';

  @override
  String get sendOtp => 'Pošalji kod';

  @override
  String get verifyOtp => 'Verifikuj';

  @override
  String get myAnimals => 'Moje životinje';

  @override
  String get myAppointments => 'Moji termini';

  @override
  String get myVaccinations => 'Vakcinacije';

  @override
  String get myMedications => 'Lekovi';

  @override
  String get consents => 'Saglasnosti';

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
  String get animalSex => 'Pol';

  @override
  String get animalDob => 'Datum rođenja';

  @override
  String get animalMicrochip => 'Mikročip';

  @override
  String get animalWeight => 'Težina (kg)';

  @override
  String get animalBcs => 'Bodova stanja (BCS)';

  @override
  String get save => 'Sačuvaj';

  @override
  String get cancel => 'Otkaži';

  @override
  String get delete => 'Obriši';

  @override
  String get edit => 'Uredi';

  @override
  String get viewCertificate => 'Prikaži sertifikat';

  @override
  String get downloadCertificate => 'Preuzmi sertifikat';

  @override
  String get shareCertificate => 'Podeli sertifikat';

  @override
  String get requestRefill => 'Zatraži ponovno izdavanje';

  @override
  String get refillRequested => 'Zahtev za ponovno izdavanje je poslat';

  @override
  String get noAppointments => 'Nema termina';

  @override
  String get noAnimals => 'Još nema dodatih životinja';

  @override
  String get noVaccinations => 'Nema vakcinacija';

  @override
  String get noMedications => 'Nema aktivnih lekova';

  @override
  String get upcoming => 'Predstojeći';

  @override
  String get past => 'Prošli';

  @override
  String get cancelAppointment => 'Otkaži termin';

  @override
  String get confirmCancel =>
      'Da li ste sigurni da želite da otkažete ovaj termin?';

  @override
  String get cancellationReason => 'Razlog (opciono)';

  @override
  String get appointmentCancelled => 'Termin otkazan';

  @override
  String get grantConsent => 'Daj saglasnost';

  @override
  String get revokeConsent => 'Opozovi saglasnost';

  @override
  String get consentDetails => 'Detalji saglasnosti';

  @override
  String get whatData => 'Šta podaci';

  @override
  String get whichPractice => 'Koja ordinacija';

  @override
  String get untilWhen => 'Do kada';

  @override
  String get exportData => 'Izvezi moje podatke';

  @override
  String get exporting => 'Priprema izveštaja...';

  @override
  String get exportReady => 'Izvoz spreman';

  @override
  String get language => 'Jezik';

  @override
  String get notifications => 'Obaveštenja';

  @override
  String get pushNotifications => 'Push obaveštenja';

  @override
  String get emailNotifications => 'Email obaveštenja';

  @override
  String get smsNotifications => 'SMS obaveštenja';

  @override
  String get whatsappNotifications => 'WhatsApp obaveštenja';

  @override
  String get theme => 'Tema';

  @override
  String get lightTheme => 'Svetla';

  @override
  String get darkTheme => 'Tamna';

  @override
  String get systemTheme => 'Sistemska';

  @override
  String get logout => 'Odjava';

  @override
  String get confirmLogout => 'Da li ste sigurni da želite da se odjavite?';

  @override
  String get error => 'Greška';

  @override
  String get retry => 'Pokušaj ponovo';

  @override
  String get loading => 'Učitavanje...';

  @override
  String get noInternet => 'Nema internet konekcije';

  @override
  String get offlineMode =>
      'Offline režim - neke funkcije mogu biti ograničene';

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
  String get speciesSmallMammal => 'Sitni sisar';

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
  String get serviceImaging => 'Snimanje';

  @override
  String get serviceDental => 'Stomatologija';

  @override
  String get serviceLab => 'Laboratorija';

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
  String get vaccinationStatusDueSoon => 'Uskoro dospeva';

  @override
  String get vaccinationStatusOverdue => 'Prošao rok';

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
      'Unesite broj telefona koji vaša ordinacija ima u evidenciji. Poslaćemo vam jednokratni kod SMS-om.';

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
  String get enterCode => 'Kod od 6 cifara';

  @override
  String get changeNumber => 'Promenite broj';

  @override
  String get invalidCode => 'Nevažeći ili istekao kod.';

  @override
  String get tooManyAttempts => 'Previše pokušaja. Pokušajte kasnije.';

  @override
  String get loginFailed =>
      'Prijava nije uspela. Proverite vezu i pokušajte ponovo.';

  @override
  String get sessionExpired => 'Sesija je istekla. Prijavite se ponovo.';

  @override
  String get loadFailed => 'Podaci nisu učitani.';

  @override
  String get portalPublicNote => 'Ordinacije i hitna pomoć rade i bez prijave.';

  @override
  String greeting(Object name) {
    return 'Zdravo, $name';
  }

  @override
  String get emptyPortalTitle => 'Za sada nema podataka';

  @override
  String get emptyPortalMessage =>
      'Ordinacija će upisati vaše životinje i gazdinstva. Kada to uradi, podaci se pojavljuju ovde.';

  @override
  String get tabPets => 'Ljubimci';

  @override
  String get tabFarms => 'Gazdinstva';

  @override
  String get tabWithdrawals => 'Karence';

  @override
  String get tabSamples => 'Uzorci';

  @override
  String get tabReminders => 'Podsetnici';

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
  String get petAge => 'Starost';

  @override
  String get petWeight => 'Težina';

  @override
  String get petSterilized => 'Kastriran / sterilisana';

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
  String get sectionVaccinations => 'Vakcinacije';

  @override
  String get sectionDewormings => 'Dehelmintizacija';

  @override
  String get sectionWeights => 'Istorija težine';

  @override
  String get sectionMedications => 'Aktivni lekovi';

  @override
  String get noDewormings => 'Nema evidentirane dehelmintizacije';

  @override
  String get noWeights => 'Nema evidentiranih težina';

  @override
  String administeredOn(Object date) {
    return 'Primenjeno $date';
  }

  @override
  String nextDueOn(Object date) {
    return 'Sledeće $date';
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
      'Ovaj termin se više ne može otkazati u aplikaciji. Pozovite ordinaciju.';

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
  String get statusHeld => 'Rezervisan';

  @override
  String get noDocuments => 'Nema dokumenata';

  @override
  String get noDocumentsMessage =>
      'Dokumenti koje veterinar podeli sa vama pojavljuju se ovde.';

  @override
  String get openDocument => 'Otvori';

  @override
  String get documentOpenFailed => 'Dokument se nije mogao otvoriti.';

  @override
  String get noFarms => 'Nema upisanih gazdinstava';

  @override
  String get noFarmsMessage => 'Veterinar upisuje vaše gazdinstvo i stada.';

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
  String get repInsemination => 'Osemenjavanje';

  @override
  String get repPregnancyCheck => 'Provera gravidnosti';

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
      'Za preparate koje je veterinar evidentirao nema karence na snazi.';

  @override
  String get withdrawalDisclaimerFixed =>
      'Karencu upisuje i potvrđuje veterinar. Ovaj prikaz je pomoć, ne pravni savet. Pre prodaje mleka, mesa ili jaja proverite sa svojim veterinarom.';

  @override
  String get withdrawalMeat => 'Meso';

  @override
  String get withdrawalMilk => 'Mleko';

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
    return 'Preparat: $name';
  }

  @override
  String get withdrawalHistory => 'Istekle';

  @override
  String get withdrawalActiveTitle => 'Na snazi';

  @override
  String get noSamples => 'Nema uzoraka';

  @override
  String get noSamplesMessage =>
      'Uzorci se pojavljuju ovde kada ih veterinar oslobodi za vas.';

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
  String get sentToLabLabel => 'Poslat laboratoriju';

  @override
  String get reportedAtLabel => 'Nalaz izdat';

  @override
  String get sampleStatusReceived => 'Primljen';

  @override
  String get sampleStatusInProgress => 'U obradi';

  @override
  String get sampleStatusSentToLab => 'Poslat laboratoriju';

  @override
  String get sampleStatusCompleted => 'Gotov';

  @override
  String get sampleStatusCancelled => 'Otkazan';

  @override
  String get resultsTitle => 'Rezultati';

  @override
  String get resultsPending =>
      'Rezultati će se pojaviti ovde kada nalaz bude gotov.';

  @override
  String get resultParameter => 'Parametar';

  @override
  String get resultValue => 'Vrednost';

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
      other: '$count rezultata van referentnih vrednosti',
      few: '$count rezultata van referentnih vrednosti',
      one: '$count rezultat van referentnih vrednosti',
    );
    return '$_temp0';
  }

  @override
  String get allResultsNormal => 'Svi rezultati su u referentnim vrednostima.';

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
  String get noReminders => 'Nema podsetnika';

  @override
  String get noRemindersMessage =>
      'Vakcinacije, dehelmintizacije, rokovi stada i očekivana teljenja pojavljuju se ovde.';

  @override
  String get reminderPetVaccination => 'Vakcinacija';

  @override
  String get reminderPetDeworming => 'Dehelmintizacija';

  @override
  String get reminderHerdVaccination => 'Vakcinacija stada';

  @override
  String get reminderHerdTreatment => 'Tretman stada';

  @override
  String get reminderHerdDeworming => 'Dehelmintizacija stada';

  @override
  String get reminderHerdInspection => 'Pregled stada';

  @override
  String get reminderExpectedCalving => 'Očekivano teljenje';

  @override
  String get reminderOther => 'Podsetnik';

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
  String get noNotifications => 'Nema obaveštenja';

  @override
  String get noNotificationsMessage =>
      'Ovde ćete videti obaveštenje kada nalaz bude spreman.';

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
      'Push obaveštenja nisu uključena u ovoj verziji. Obaveštenja se vide u aplikaciji.';

  @override
  String get pushStatusNoToken =>
      'Push je uključen, ali uređaj još nema push token.';

  @override
  String get pushStatusServerOff => 'Server još ne šalje push obaveštenja.';

  @override
  String get pushStatusRegistered => 'Ovaj uređaj prima push obaveštenja.';

  @override
  String get consentsEmpty => 'Nema saglasnosti za deljenje';

  @override
  String get consentStatusActive => 'Aktivna';

  @override
  String get consentStatusInactive => 'Neaktivna';

  @override
  String get consentRevokeConfirm => 'Opozvati ovu saglasnost?';

  @override
  String get consentRevoked => 'Saglasnost je opozvana';

  @override
  String versionLabel(Object version) {
    return 'Verzija $version';
  }

  @override
  String get moreTitle => 'Više';

  @override
  String get moreBookingHint => 'Izaberite uslugu i slobodan termin';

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
      'Deo adrese ambulante, npr. veterinar-sarajevo';

  @override
  String get noFavorites => 'Nema favorita';

  @override
  String get noFavoritesMessage =>
      'Dodajte ambulantu ili veterinara kome verujete.';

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
      'Ako vam ljubimac nestane, prijavite ga ovde.';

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
      'Kada ga uključite, ko skenira QR kod vidi javnu stranicu ljubimca i može da vas kontaktira preko ambulante. Podaci o vlasniku se ne prikazuju. Možete ga u svakom trenutku promeniti ili opozvati.';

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
      'Stari QR kod prestaje da važi. Ako ste ga već odštampali, morate ga zameniti.';

  @override
  String get qrRotated => 'Novi QR kod je spreman.';

  @override
  String get qrRevoke => 'Opozovi QR profil';

  @override
  String get qrRevokeConfirm =>
      'Javna stranica ljubimca prestaje da bude dostupna.';

  @override
  String get qrRevoked => 'QR profil je opozvan.';

  @override
  String get noBookableServices => 'Nema usluga za zakazivanje';

  @override
  String get noBookableServicesMessage =>
      'Termin možete da dogovorite telefonom sa svojom ambulantom.';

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
  String get bookingFreeSlots => 'Slobodni termini (narednih 14 dana)';

  @override
  String get bookingPickService =>
      'Izaberite uslugu da vidite slobodne termine.';

  @override
  String get bookingPickAnimal => 'Izaberite ljubimca da biste zakazali.';

  @override
  String get bookingNoSlots => 'Nema slobodnih termina u narednih 14 dana.';

  @override
  String get bookingConfirmTitle => 'Zakazati termin?';

  @override
  String get bookingDirectNote => 'Termin se potvrđuje odmah.';

  @override
  String get bookingIndirectNote => 'Ambulanta mora potvrditi termin.';

  @override
  String get bookingReason => 'Razlog posete (neobavezno)';

  @override
  String get bookingBook => 'Zakaži';

  @override
  String get bookingConfirmed => 'Termin je zakazan.';

  @override
  String get bookingRequested =>
      'Zahtev za termin je poslat; ambulanta će ga potvrditi.';

  @override
  String get bookingSlotTaken =>
      'Taj termin je u međuvremenu zauzet. Izaberite drugi.';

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
      'Navedite ambulantu: izaberite je sa liste ili upišite njenu oznaku.';

  @override
  String get practiceCodeRequiredLabel => 'Šifra ordinacije (obavezno)';

  @override
  String get choosePractice => 'Izaberi ambulantu';

  @override
  String get practicePickerCity => 'Pretraži po gradu...';

  @override
  String get codeNoChannelHint =>
      'Kod ne stiže? Možda vaša ambulanta još nema uključen kanal za slanje koda (SMS, Viber, WhatsApp ili Telegram). Zamolite ambulantu da poveže kanal i pokušajte ponovo.';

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
  String get depositStatusRefundPending => 'Povraćaj čeka potvrdu';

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
    return 'Iskorišćeno $used od $total, preostalo $left';
  }

  @override
  String packageExpiresOn(Object when) {
    return 'Važi do $when';
  }

  @override
  String get deleteAccountTitle => 'Brisanje naloga ili izvoz podataka';

  @override
  String get deleteAccountHelp =>
      'Unesite e-adresu koju vaša ambulanta ima u evidenciji. Ako za nju postoji nalog vlasnika, poslaćemo jednokratni link za potvrdu. Odgovor je isti za svaku adresu.';

  @override
  String get deleteAccountEmail => 'E-adresa';

  @override
  String get deleteAccountRequestDelete => 'Zatraži brisanje naloga';

  @override
  String get deleteAccountRequestExport => 'Zatraži izvoz podataka';

  @override
  String get deleteAccountSent =>
      'Ako za ovu adresu postoji nalog vlasnika, poslali smo link za potvrdu zahteva.';

  @override
  String get deleteAccountInvalidEmail => 'Unesite ispravnu e-adresu.';

  @override
  String get deleteAccountNote =>
      'Brisanje čeka rok za predomišljanje i nadolazeće termine; medicinski karton ostaje kod ambulante kako propisi nalažu.';
}

/// The translations for Serbian, using the Cyrillic script (`sr_Cyrl`).
class AppLocalizationsSrCyrl extends AppLocalizationsSr {
  AppLocalizationsSrCyrl() : super('sr_Cyrl');

  @override
  String get appTitle => 'Мој Ветеринар';

  @override
  String get tabPractices => 'Ординације';

  @override
  String get tabPortal => 'Мој портал';

  @override
  String get tabEmergency => 'Хитна помоћ';

  @override
  String get searchPlaceholder => 'Претражи по граду или врсти животиње...';

  @override
  String get filterSpecies => 'Врста животиње';

  @override
  String get filterService => 'Услуга';

  @override
  String get filterLanguage => 'Језик';

  @override
  String get filterOpenNow => 'Отворено сада';

  @override
  String get filterEmergency => 'Хитна помоћ';

  @override
  String distanceKm(Object distance) {
    return '$distance км';
  }

  @override
  String nextAvailable(Object time) {
    return 'Следећи термин: $time';
  }

  @override
  String get call => 'Позови';

  @override
  String get directions => 'Навигација';

  @override
  String get bookAppointment => 'Закажи термин';

  @override
  String get emergencyTitle => 'Хитна ветеринарска помоћ';

  @override
  String get emergencyMessage =>
      'Ако ваша животиња има хитан случај, одмах позовите најближу дежурну ординацију.';

  @override
  String get emergencyDisclaimer =>
      'Ово је информативни сервис. У хитним случајевима контактирајте најближу ветеринарску хитну службу директно.';

  @override
  String get noEmergencyFound =>
      'Нема дежурне ординације у близини. Позивам национални хитни број.';

  @override
  String get nationalEmergencyNumbers => 'Национални хитни бројеви';

  @override
  String get login => 'Пријава';

  @override
  String get register => 'Регистрација';

  @override
  String get email => 'Имејл';

  @override
  String get phone => 'Телефон';

  @override
  String get otp => 'Верификациони код';

  @override
  String get sendOtp => 'Пошаљи код';

  @override
  String get verifyOtp => 'Верификуј';

  @override
  String get myAnimals => 'Моје животиње';

  @override
  String get myAppointments => 'Моји термини';

  @override
  String get myVaccinations => 'Вакцинације';

  @override
  String get myMedications => 'Лекови';

  @override
  String get consents => 'Сагласности';

  @override
  String get settings => 'Поставке';

  @override
  String get addAnimal => 'Додај животињу';

  @override
  String get animalName => 'Име';

  @override
  String get animalSpecies => 'Врста';

  @override
  String get animalBreed => 'Раса';

  @override
  String get animalSex => 'Пол';

  @override
  String get animalDob => 'Датум рођења';

  @override
  String get animalMicrochip => 'Микрочип';

  @override
  String get animalWeight => 'Тежина (kg)';

  @override
  String get animalBcs => 'Бодова стања (BCS)';

  @override
  String get save => 'Сачувај';

  @override
  String get cancel => 'Откажи';

  @override
  String get delete => 'Обриши';

  @override
  String get edit => 'Уреди';

  @override
  String get viewCertificate => 'Прикажи сертификат';

  @override
  String get downloadCertificate => 'Преузми сертификат';

  @override
  String get shareCertificate => 'Подели сертификат';

  @override
  String get requestRefill => 'Затражи поновно издавање';

  @override
  String get refillRequested => 'Захтев за поновно издавање је послат';

  @override
  String get noAppointments => 'Нема термина';

  @override
  String get noAnimals => 'Још нема додатих животиња';

  @override
  String get noVaccinations => 'Нема вакцинација';

  @override
  String get noMedications => 'Нема активних лекова';

  @override
  String get upcoming => 'Предстојећи';

  @override
  String get past => 'Прошли';

  @override
  String get cancelAppointment => 'Откажи термин';

  @override
  String get confirmCancel =>
      'Да ли сте сигурни да желите да откажете овај термин?';

  @override
  String get cancellationReason => 'Разлог (опционо)';

  @override
  String get appointmentCancelled => 'Термин отказан';

  @override
  String get grantConsent => 'Дај сагласност';

  @override
  String get revokeConsent => 'Опозови сагласност';

  @override
  String get consentDetails => 'Детаљи сагласности';

  @override
  String get whatData => 'Шта подаци';

  @override
  String get whichPractice => 'Која ординација';

  @override
  String get untilWhen => 'До када';

  @override
  String get exportData => 'Извези моје податке';

  @override
  String get exporting => 'Припрема извештаја...';

  @override
  String get exportReady => 'Извоз спреман';

  @override
  String get language => 'Језик';

  @override
  String get notifications => 'Обавештења';

  @override
  String get pushNotifications => 'Пуш обавештења';

  @override
  String get emailNotifications => 'Имејл обавештења';

  @override
  String get smsNotifications => 'SMS обавештења';

  @override
  String get whatsappNotifications => 'WhatsApp обавештења';

  @override
  String get theme => 'Тема';

  @override
  String get lightTheme => 'Светла';

  @override
  String get darkTheme => 'Тамна';

  @override
  String get systemTheme => 'Системска';

  @override
  String get logout => 'Одјава';

  @override
  String get confirmLogout => 'Да ли сте сигурни да желите да се одјавите?';

  @override
  String get error => 'Грешка';

  @override
  String get retry => 'Покушај поново';

  @override
  String get loading => 'Учитавање...';

  @override
  String get noInternet => 'Нема интернет конекције';

  @override
  String get offlineMode => 'Офлајн режим - неке функције могу бити ограничене';

  @override
  String get speciesCanine => 'Пас';

  @override
  String get speciesFeline => 'Мачка';

  @override
  String get speciesEquine => 'Коњ';

  @override
  String get speciesBovine => 'Говедо';

  @override
  String get speciesAvian => 'Птица';

  @override
  String get speciesReptile => 'Гмаз';

  @override
  String get speciesSmallMammal => 'Ситни сисар';

  @override
  String get speciesExotic => 'Егзотична';

  @override
  String get speciesWildlife => 'Дивља';

  @override
  String get serviceConsultation => 'Преглед';

  @override
  String get serviceVaccination => 'Вакцинација';

  @override
  String get serviceSurgery => 'Кирургија';

  @override
  String get serviceHospitalization => 'Хоспитализација';

  @override
  String get serviceEmergency => 'Хитна помоћ';

  @override
  String get serviceImaging => 'Снимање';

  @override
  String get serviceDental => 'Стоматологија';

  @override
  String get serviceLab => 'Лабораторија';

  @override
  String get serviceTelemedicine => 'Телемедицина';

  @override
  String get serviceEuthanasia => 'Еутаназија';

  @override
  String get statusRequested => 'На чекању';

  @override
  String get statusConfirmed => 'Потврђен';

  @override
  String get statusCheckedIn => 'Пријављен';

  @override
  String get statusInProgress => 'У току';

  @override
  String get statusCompleted => 'Завршен';

  @override
  String get statusCancelled => 'Отказан';

  @override
  String get statusNoShow => 'Није дошао';

  @override
  String get vaccinationStatusUpcoming => 'Ускоро';

  @override
  String get vaccinationStatusDueSoon => 'Ускоро доспева';

  @override
  String get vaccinationStatusOverdue => 'Прошао рок';

  @override
  String get vaccinationStatusCompleted => 'У реду';

  @override
  String get medicationStatusActive => 'Активан';

  @override
  String get medicationStatusCompleted => 'Завршен';

  @override
  String get medicationStatusStopped => 'Прекинут';

  @override
  String get loginTitle => 'Пријава власника';

  @override
  String get loginIntro =>
      'Унесите број телефона који ваша ординација има у евиденцији. Послаћемо вам једнократни код SMS-ом.';

  @override
  String get phoneLabel => 'Број телефона';

  @override
  String get practiceCodeLabel => 'Шифра ординације (није обавезно)';

  @override
  String get practiceCodeHelp =>
      'Попуните само ако сте клијент више ординација.';

  @override
  String get codeSentInfo => 'Ако за овај број постоји рачун, код је послан.';

  @override
  String get enterCode => 'Код од 6 цифара';

  @override
  String get changeNumber => 'Промените број';

  @override
  String get invalidCode => 'Неважећи или истекао код.';

  @override
  String get tooManyAttempts => 'Превише покушаја. Покушајте касније.';

  @override
  String get loginFailed =>
      'Пријава није успела. Проверите везу и покушајте поново.';

  @override
  String get sessionExpired => 'Сесија је истекла. Пријавите се поново.';

  @override
  String get loadFailed => 'Подаци нису учитани.';

  @override
  String get portalPublicNote => 'Ординације и хитна помоћ раде и без пријаве.';

  @override
  String greeting(Object name) {
    return 'Здраво, $name';
  }

  @override
  String get emptyPortalTitle => 'За сада нема података';

  @override
  String get emptyPortalMessage =>
      'Ординација ће уписати ваше животиње и газдинства. Када то уради, подаци се појављују овде.';

  @override
  String get tabPets => 'Љубимци';

  @override
  String get tabFarms => 'Газдинства';

  @override
  String get tabWithdrawals => 'Каренце';

  @override
  String get tabSamples => 'Узорци';

  @override
  String get tabReminders => 'Подсетници';

  @override
  String get tabDocuments => 'Документи';

  @override
  String get tabAppointments => 'Термини';

  @override
  String get petIdCard => 'ID картица љубимца';

  @override
  String get petMicrochip => 'Микрочип';

  @override
  String get petPassport => 'Пасош';

  @override
  String get petAge => 'Старост';

  @override
  String get petWeight => 'Тежина';

  @override
  String get petSterilized => 'Кастриран / стерилисана';

  @override
  String get petAlerts => 'Медицинска упозорења';

  @override
  String get petNoPets => 'Нема уписаних љубимаца';

  @override
  String get petNoPetsMessage =>
      'Ординација уписује ваше љубимце након првог прегледа.';

  @override
  String get sexMale => 'Мужјак';

  @override
  String get sexFemale => 'Женка';

  @override
  String get sectionVaccinations => 'Вакцинације';

  @override
  String get sectionDewormings => 'Дехелминтизација';

  @override
  String get sectionWeights => 'Историја тежине';

  @override
  String get sectionMedications => 'Активни лекови';

  @override
  String get noDewormings => 'Нема евидентиране дехелминтизације';

  @override
  String get noWeights => 'Нема евидентираних тежина';

  @override
  String administeredOn(Object date) {
    return 'Примењено $date';
  }

  @override
  String nextDueOn(Object date) {
    return 'Следеће $date';
  }

  @override
  String get overdueLabel => 'Касни';

  @override
  String get dueSoonLabel => 'Ускоро';

  @override
  String adverseReaction(Object text) {
    return 'Реакција: $text';
  }

  @override
  String weightKg(Object kg) {
    return '$kg кг';
  }

  @override
  String get appointmentsEmptyMessage =>
      'Немате заказаних термина. Термин закажите у ординацији.';

  @override
  String get cannotCancelAppointment =>
      'Овај термин се више не може отказати у апликацији. Позовите ординацију.';

  @override
  String get addToCalendar => 'Додај у календар';

  @override
  String get calendarFailed => 'Календар се није могао отворити.';

  @override
  String get keepAppointment => 'Задржи термин';

  @override
  String appointmentWith(Object name) {
    return 'Код: $name';
  }

  @override
  String get statusHeld => 'Резервисан';

  @override
  String get noDocuments => 'Нема докумената';

  @override
  String get noDocumentsMessage =>
      'Документи које ветеринар подели са вама појављују се овде.';

  @override
  String get openDocument => 'Отвори';

  @override
  String get documentOpenFailed => 'Документ се није могао отворити.';

  @override
  String get noFarms => 'Нема уписаних газдинстава';

  @override
  String get noFarmsMessage => 'Ветеринар уписује ваше газдинство и стада.';

  @override
  String get herdsTitle => 'Стада';

  @override
  String headCountLabel(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count грла',
      few: '$count грла',
      one: '$count грло',
      zero: 'Нема грла',
    );
    return '$_temp0';
  }

  @override
  String get herdAnimalsTitle => 'Грла (маркице)';

  @override
  String get earTag => 'Маркица';

  @override
  String get healthEventsTitle => 'Здравље стада';

  @override
  String get reproductionTitle => 'Репродукција';

  @override
  String get noHerdAnimals => 'Нема уписаних грла';

  @override
  String get noHealthEvents => 'Нема здравствених догађаја';

  @override
  String get noReproEvents => 'Нема репродуктивних догађаја';

  @override
  String get eventVaccination => 'Вакцинација';

  @override
  String get eventTreatment => 'Третман';

  @override
  String get eventDeworming => 'Дехелминтизација';

  @override
  String get eventInspection => 'Преглед стада';

  @override
  String get repInsemination => 'Осемењавање';

  @override
  String get repPregnancyCheck => 'Провера гравидности';

  @override
  String get repCalving => 'Тељење';

  @override
  String get repAbortion => 'Побачај';

  @override
  String expectedCalving(Object date) {
    return 'Очекивано тељење $date';
  }

  @override
  String performedBy(Object name) {
    return 'Извршио: $name';
  }

  @override
  String outcomeLabel(Object text) {
    return 'Исход: $text';
  }

  @override
  String sireLabel(Object text) {
    return 'Отац: $text';
  }

  @override
  String get eventsAll => 'Све';

  @override
  String withdrawalsActiveBanner(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count активних каренци',
      few: '$count активне каренце',
      one: '$count активна каренца',
    );
    return '$_temp0';
  }

  @override
  String get withdrawalsNoneActive => 'Нема активних каренци';

  @override
  String get withdrawalsNoneActiveMessage =>
      'За препарате које је ветеринар евидентирао нема каренце на снази.';

  @override
  String get withdrawalDisclaimerFixed =>
      'Каренцу уписује и потврђује ветеринар. Овај приказ је помоћ, не правни савет. Пре продаје млека, меса или јаја проверите са својим ветеринаром.';

  @override
  String get withdrawalMeat => 'Месо';

  @override
  String get withdrawalMilk => 'Млеко';

  @override
  String get withdrawalEggs => 'Јаја';

  @override
  String withdrawalDaysLeft(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'Још $count дана',
      one: 'Још $count дан',
      zero: 'Истекла',
    );
    return '$_temp0';
  }

  @override
  String withdrawalUntil(Object date) {
    return 'до $date';
  }

  @override
  String withdrawalDoNotSell(Object date) {
    return 'Не продавати до $date';
  }

  @override
  String withdrawalProduct(Object name) {
    return 'Препарат: $name';
  }

  @override
  String get withdrawalHistory => 'Истекле';

  @override
  String get withdrawalActiveTitle => 'На снази';

  @override
  String get noSamples => 'Нема узорака';

  @override
  String get noSamplesMessage =>
      'Узорци се појављују овде када их ветеринар ослободи за вас.';

  @override
  String get sampleCodeLabel => 'Шифра узорка';

  @override
  String get sampleTypeLabel => 'Врста узорка';

  @override
  String get sampleSubject => 'Односи се на';

  @override
  String get collectedAtLabel => 'Узет';

  @override
  String get collectedByLabel => 'Узео';

  @override
  String get testsRequestedLabel => 'Шта се тестира';

  @override
  String get externalLabLabel => 'Лабораториј';

  @override
  String get sentToLabLabel => 'Послат лабораторију';

  @override
  String get reportedAtLabel => 'Налаз издат';

  @override
  String get sampleStatusReceived => 'Примљен';

  @override
  String get sampleStatusInProgress => 'У обради';

  @override
  String get sampleStatusSentToLab => 'Послат лабораторију';

  @override
  String get sampleStatusCompleted => 'Готов';

  @override
  String get sampleStatusCancelled => 'Отказан';

  @override
  String get resultsTitle => 'Резултати';

  @override
  String get resultsPending =>
      'Резултати ће се појавити овде када налаз буде готов.';

  @override
  String get resultParameter => 'Параметар';

  @override
  String get resultValue => 'Вредност';

  @override
  String get resultReference => 'Референца';

  @override
  String get flagNormal => 'Нормално';

  @override
  String get flagHigh => 'Повишено';

  @override
  String get flagLow => 'Снижено';

  @override
  String get flagCriticalHigh => 'Јако повишено';

  @override
  String get flagCriticalLow => 'Јако снижено';

  @override
  String get flagAbnormal => 'Одступа';

  @override
  String get flagPositive => 'Позитивно';

  @override
  String abnormalSummary(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count резултата ван референтних вредности',
      few: '$count резултата ван референтних вредности',
      one: '$count резултат ван референтних вредности',
    );
    return '$_temp0';
  }

  @override
  String get allResultsNormal => 'Сви резултати су у референтним вредностима.';

  @override
  String get vetNoteTitle => 'Напомена ветеринара';

  @override
  String get resultsDisclaimerFixed =>
      'Резултати су информативни и нису дијагноза; тумачење даје ваш ветеринар.';

  @override
  String get downloadPdfReport => 'Отвори PDF налаз';

  @override
  String get pdfOpenFailed => 'PDF налаз се није могао отворити.';

  @override
  String get hasAbnormalBadge => 'Обратите пажњу';

  @override
  String get noReminders => 'Нема подсетника';

  @override
  String get noRemindersMessage =>
      'Вакцинације, дехелминтизације, рокови стада и очекивана тељења појављују се овде.';

  @override
  String get reminderPetVaccination => 'Вакцинација';

  @override
  String get reminderPetDeworming => 'Дехелминтизација';

  @override
  String get reminderHerdVaccination => 'Вакцинација стада';

  @override
  String get reminderHerdTreatment => 'Третман стада';

  @override
  String get reminderHerdDeworming => 'Дехелминтизација стада';

  @override
  String get reminderHerdInspection => 'Преглед стада';

  @override
  String get reminderExpectedCalving => 'Очекивано тељење';

  @override
  String get reminderOther => 'Подсетник';

  @override
  String get dueTodayLabel => 'Данас';

  @override
  String dueInDays(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'За $count дана',
      one: 'За $count дан',
    );
    return '$_temp0';
  }

  @override
  String overdueDays(num count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: 'Касни $count дана',
      one: 'Касни $count дан',
    );
    return '$_temp0';
  }

  @override
  String get noNotifications => 'Нема обавештења';

  @override
  String get noNotificationsMessage =>
      'Овде ћете видети обавештење када налаз буде спреман.';

  @override
  String unreadCount(Object count) {
    return '$count непрочитано';
  }

  @override
  String get accountSection => 'Рачун';

  @override
  String signedInAs(Object name) {
    return 'Пријављени сте као $name';
  }

  @override
  String get pushStatusDisabledInApp =>
      'Пуш обавештења нису укључена у овој верзији. Обавештења се виде у апликацији.';

  @override
  String get pushStatusNoToken =>
      'Пуш је укључен, али уређај још нема пуш токен.';

  @override
  String get pushStatusServerOff => 'Сервер још не шаље пуш обавештења.';

  @override
  String get pushStatusRegistered => 'Овај уређај прима пуш обавештења.';

  @override
  String get consentsEmpty => 'Нема сагласности за дељење';

  @override
  String get consentStatusActive => 'Активна';

  @override
  String get consentStatusInactive => 'Неактивна';

  @override
  String get consentRevokeConfirm => 'Опозвати ову сагласност?';

  @override
  String get consentRevoked => 'Сагласност је опозвана';

  @override
  String versionLabel(Object version) {
    return 'Верзија $version';
  }

  @override
  String get moreTitle => 'Више';

  @override
  String get moreBookingHint => 'Изаберите услугу и слободан термин';

  @override
  String get moreFavoritesHint => 'Ваше амбуланте и ветеринари';

  @override
  String get moreLostHint => 'Пријавите изгубљеног љубимца';

  @override
  String get bannerOpenLink => 'Сазнајте више';

  @override
  String get favorites => 'Фаворити';

  @override
  String get favoritePractices => 'Амбуланте';

  @override
  String get favoritePractitioners => 'Ветеринари';

  @override
  String get addFavoritePractice => 'Додај амбуланту';

  @override
  String get addFavoritePractitioner => 'Додај ветеринара';

  @override
  String get practiceSlugLabel => 'Ознака амбуланте';

  @override
  String get practiceSlugHint =>
      'Део адресе амбуланте, нпр. veterinar-sarajevo';

  @override
  String get noFavorites => 'Нема фаворита';

  @override
  String get noFavoritesMessage =>
      'Додајте амбуланту или ветеринара коме верујете.';

  @override
  String get noPractitioners => 'Нема доступних ветеринара.';

  @override
  String get favoriteAdded => 'Додано у фаворите';

  @override
  String get favoriteRemoved => 'Уклоњено из фаворита';

  @override
  String get favoriteNotFound => 'Амбуланта или ветеринар није пронађен.';

  @override
  String get removeFavorite => 'Уклони из фаворита';

  @override
  String get lostPets => 'Изгубљени љубимци';

  @override
  String get reportLostPet => 'Пријави изгубљеног љубимца';

  @override
  String get noLostReports => 'Нема пријава';

  @override
  String get noLostReportsMessage =>
      'Ако вам љубимац нестане, пријавите га овде.';

  @override
  String get lostStatusActive => 'Активна';

  @override
  String get lostStatusFound => 'Пронађен';

  @override
  String get lostStatusClosed => 'Затворена';

  @override
  String lostLastSeenArea(Object area) {
    return 'Подручје: $area';
  }

  @override
  String lostLastSeenAt(Object date) {
    return 'Виђен: $date';
  }

  @override
  String get markFound => 'Пронађен је';

  @override
  String get closeReport => 'Затвори пријаву';

  @override
  String get lostReported => 'Пријава је послана.';

  @override
  String get lostResolved => 'Пријава је ажурирана.';

  @override
  String get lostAlreadyActive =>
      'За овог љубимца већ постоји активна пријава.';

  @override
  String get lostPrivacyNote =>
      'Не уносите телефон ни имејл: уклањају се из текста. Локација се не шаље, само опис подручја.';

  @override
  String get lostWhichPet => 'Љубимац';

  @override
  String get lostAreaLabel => 'Подручје (нпр. насеље, улица)';

  @override
  String get lostPickDate => 'Одаберите датум када је виђен';

  @override
  String get lostDescriptionLabel => 'Опис (боја, знакови препознавања)';

  @override
  String get lostShowName => 'Прикажи име љубимца у јавној пријави';

  @override
  String get lostSubmit => 'Пошаљи пријаву';

  @override
  String get qrProfile => 'QR профил';

  @override
  String qrProfileTitle(Object name) {
    return 'QR профил: $name';
  }

  @override
  String get qrOffTitle => 'QR профил је искључен';

  @override
  String get qrExplain =>
      'Када га укључите, ко скенира QR код види јавну страницу љубимца и може да вас контактира преко амбуланте. Подаци о власнику се не приказују. Можете га у сваком тренутку променити или опозвати.';

  @override
  String get qrShowName => 'Име љубимца';

  @override
  String get qrShowMicrochip => 'Број микрочипа';

  @override
  String qrVisibleFields(Object chip, Object name) {
    return 'Видљиво: $name, $chip';
  }

  @override
  String get qrEnable => 'Укључи QR профил';

  @override
  String get qrRotate => 'Нови QR код';

  @override
  String get qrRotateConfirm =>
      'Стари QR код престаје да важи. Ако сте га већ одштампали, морате га заменити.';

  @override
  String get qrRotated => 'Нови QR код је спреман.';

  @override
  String get qrRevoke => 'Опозови QR профил';

  @override
  String get qrRevokeConfirm =>
      'Јавна страница љубимца престаје да буде доступна.';

  @override
  String get qrRevoked => 'QR профил је опозван.';

  @override
  String get noBookableServices => 'Нема услуга за заказивање';

  @override
  String get noBookableServicesMessage =>
      'Термин можете да договорите телефоном са својом амбулантом.';

  @override
  String minutesShort(Object n) {
    return '$n мин';
  }

  @override
  String get bookingService => 'Услуга';

  @override
  String get bookingPractitioner => 'Ветеринар';

  @override
  String get bookingAnyPractitioner => 'Било који ветеринар';

  @override
  String get bookingFreeSlots => 'Слободни термини (наредних 14 дана)';

  @override
  String get bookingPickService =>
      'Изаберите услугу да видите слободне термине.';

  @override
  String get bookingPickAnimal => 'Изаберите љубимца да бисте заказали.';

  @override
  String get bookingNoSlots => 'Нема слободних термина у наредних 14 дана.';

  @override
  String get bookingConfirmTitle => 'Заказати термин?';

  @override
  String get bookingDirectNote => 'Термин се потврђује одмах.';

  @override
  String get bookingIndirectNote => 'Амбуланта мора потврдити термин.';

  @override
  String get bookingReason => 'Разлог посете (необавезно)';

  @override
  String get bookingBook => 'Закажи';

  @override
  String get bookingConfirmed => 'Термин је заказан.';

  @override
  String get bookingRequested =>
      'Захтев за термин је послат; амбуланта ће га потврдити.';

  @override
  String get bookingSlotTaken =>
      'Тај термин је у међувремену заузет. Изаберите други.';

  @override
  String get directoryBihTitle => 'Именик установа';

  @override
  String get directoryBihSearch => 'Претражи по називу...';

  @override
  String get directoryBihEmpty => 'Нема резултата.';

  @override
  String get directoryBihMore => 'Прикажи још';

  @override
  String get directoryPets => 'Кућни љубимци';

  @override
  String get directoryLivestock => 'Стока';

  @override
  String get directoryEmergency => 'Хитна помоћ';

  @override
  String get directoryWeekend => 'Викендом';

  @override
  String get directoryFieldVisits => 'Излазак на терен';

  @override
  String get practiceRequiredError =>
      'Наведите амбуланту: изаберите је са листе или упишите њену ознаку.';

  @override
  String get practiceCodeRequiredLabel => 'Шифра ординације (обавезно)';

  @override
  String get choosePractice => 'Изабери амбуланту';

  @override
  String get practicePickerCity => 'Претражи по граду...';

  @override
  String get codeNoChannelHint =>
      'Код не стиже? Можда ваша амбуланта још нема укључен канал за слање кода (SMS, Viber, WhatsApp или Telegram). Замолите амбуланту да повеже канал и покушајте поново.';

  @override
  String get depositsPackages => 'Депозити и пакети';

  @override
  String get depositsPackagesHint =>
      'Депозити за термине и унапријед плаћени пакети';

  @override
  String get depositsSection => 'Депозити';

  @override
  String get packagesSection => 'Пакети';

  @override
  String get noDeposits => 'Нема депозита';

  @override
  String get noPackages => 'Нема пакета';

  @override
  String get depositsUnavailable =>
      'Депозити и пакети нису доступни у вашој амбуланти.';

  @override
  String get depositStatusPending => 'Чека уплату';

  @override
  String get depositStatusPaid => 'Плаћено';

  @override
  String get depositStatusApplied => 'Пренесено на рачун';

  @override
  String get depositStatusRefundPending => 'Повраћај чека потврду';

  @override
  String get depositStatusRefunded => 'Враћено';

  @override
  String get depositStatusForfeited => 'Задржала амбуланта';

  @override
  String get depositStatusExpired => 'Истекло';

  @override
  String get depositStatusCancelled => 'Отказано';

  @override
  String get depositPayAtReception => 'Уплатите на рецепцији амбуланте.';

  @override
  String depositPayUntil(Object when) {
    return 'Уплатите до $when';
  }

  @override
  String get packageStatusPendingPayment => 'Чека уплату';

  @override
  String get packageStatusActive => 'Активан';

  @override
  String get packageStatusExhausted => 'Искориштен';

  @override
  String get packageStatusExpired => 'Истекао';

  @override
  String get packageStatusRefunded => 'Враћен';

  @override
  String get packageStatusCancelled => 'Отказан';

  @override
  String packageSessions(int used, int total, int left) {
    return 'Искоришћено $used од $total, преостало $left';
  }

  @override
  String packageExpiresOn(Object when) {
    return 'Важи до $when';
  }

  @override
  String get deleteAccountTitle => 'Брисање налога или извоз података';

  @override
  String get deleteAccountHelp =>
      'Унесите е-адресу коју ваша амбуланта има у евиденцији. Ако за њу постоји налог власника, послаћемо једнократни линк за потврду. Одговор је исти за сваку адресу.';

  @override
  String get deleteAccountEmail => 'Е-адреса';

  @override
  String get deleteAccountRequestDelete => 'Затражи брисање налога';

  @override
  String get deleteAccountRequestExport => 'Затражи извоз података';

  @override
  String get deleteAccountSent =>
      'Ако за ову адресу постоји налог власника, послали смо линк за потврду захтева.';

  @override
  String get deleteAccountInvalidEmail => 'Унесите исправну е-адресу.';

  @override
  String get deleteAccountNote =>
      'Брисање чека рок за предомишљање и надолазеће термине; медицински картон остаје код амбуланте како прописи налажу.';
}
