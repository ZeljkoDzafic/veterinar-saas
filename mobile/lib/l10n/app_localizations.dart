import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_bs.dart';
import 'app_localizations_en.dart';
import 'app_localizations_hr.dart';
import 'app_localizations_sr.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'l10n/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale)
      : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations? of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations);
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
    delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
  ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('bs'),
    Locale('en'),
    Locale('hr'),
    Locale('sr'),
    Locale.fromSubtags(languageCode: 'sr', scriptCode: 'Cyrl')
  ];

  /// No description provided for @appTitle.
  ///
  /// In en, this message translates to:
  /// **'Moj Veterinar'**
  String get appTitle;

  /// No description provided for @tabPractices.
  ///
  /// In en, this message translates to:
  /// **'Practices'**
  String get tabPractices;

  /// No description provided for @tabPortal.
  ///
  /// In en, this message translates to:
  /// **'My Portal'**
  String get tabPortal;

  /// No description provided for @tabEmergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get tabEmergency;

  /// No description provided for @searchPlaceholder.
  ///
  /// In en, this message translates to:
  /// **'Search by city or animal type...'**
  String get searchPlaceholder;

  /// No description provided for @filterSpecies.
  ///
  /// In en, this message translates to:
  /// **'Animal Type'**
  String get filterSpecies;

  /// No description provided for @filterService.
  ///
  /// In en, this message translates to:
  /// **'Service'**
  String get filterService;

  /// No description provided for @filterLanguage.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get filterLanguage;

  /// No description provided for @filterOpenNow.
  ///
  /// In en, this message translates to:
  /// **'Open Now'**
  String get filterOpenNow;

  /// No description provided for @filterEmergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get filterEmergency;

  /// No description provided for @distanceKm.
  ///
  /// In en, this message translates to:
  /// **'{distance} km'**
  String distanceKm(Object distance);

  /// No description provided for @nextAvailable.
  ///
  /// In en, this message translates to:
  /// **'Next available: {time}'**
  String nextAvailable(Object time);

  /// No description provided for @call.
  ///
  /// In en, this message translates to:
  /// **'Call'**
  String get call;

  /// No description provided for @directions.
  ///
  /// In en, this message translates to:
  /// **'Directions'**
  String get directions;

  /// No description provided for @bookAppointment.
  ///
  /// In en, this message translates to:
  /// **'Book Appointment'**
  String get bookAppointment;

  /// No description provided for @emergencyTitle.
  ///
  /// In en, this message translates to:
  /// **'Emergency Veterinary Care'**
  String get emergencyTitle;

  /// No description provided for @emergencyMessage.
  ///
  /// In en, this message translates to:
  /// **'If your animal has an emergency, call the nearest emergency clinic immediately.'**
  String get emergencyMessage;

  /// No description provided for @emergencyDisclaimer.
  ///
  /// In en, this message translates to:
  /// **'This is an informational service. In emergencies, contact the nearest veterinary emergency service directly.'**
  String get emergencyDisclaimer;

  /// No description provided for @noEmergencyFound.
  ///
  /// In en, this message translates to:
  /// **'No emergency clinic found nearby. Calling national emergency number.'**
  String get noEmergencyFound;

  /// No description provided for @nationalEmergencyNumbers.
  ///
  /// In en, this message translates to:
  /// **'National Emergency Numbers'**
  String get nationalEmergencyNumbers;

  /// No description provided for @login.
  ///
  /// In en, this message translates to:
  /// **'Log In'**
  String get login;

  /// No description provided for @register.
  ///
  /// In en, this message translates to:
  /// **'Register'**
  String get register;

  /// No description provided for @email.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get email;

  /// No description provided for @phone.
  ///
  /// In en, this message translates to:
  /// **'Phone'**
  String get phone;

  /// No description provided for @otp.
  ///
  /// In en, this message translates to:
  /// **'Verification Code'**
  String get otp;

  /// No description provided for @sendOtp.
  ///
  /// In en, this message translates to:
  /// **'Send Code'**
  String get sendOtp;

  /// No description provided for @verifyOtp.
  ///
  /// In en, this message translates to:
  /// **'Verify'**
  String get verifyOtp;

  /// No description provided for @myAnimals.
  ///
  /// In en, this message translates to:
  /// **'My Animals'**
  String get myAnimals;

  /// No description provided for @myAppointments.
  ///
  /// In en, this message translates to:
  /// **'My Appointments'**
  String get myAppointments;

  /// No description provided for @myVaccinations.
  ///
  /// In en, this message translates to:
  /// **'Vaccinations'**
  String get myVaccinations;

  /// No description provided for @myMedications.
  ///
  /// In en, this message translates to:
  /// **'Medications'**
  String get myMedications;

  /// No description provided for @consents.
  ///
  /// In en, this message translates to:
  /// **'Consents'**
  String get consents;

  /// No description provided for @settings.
  ///
  /// In en, this message translates to:
  /// **'Settings'**
  String get settings;

  /// No description provided for @addAnimal.
  ///
  /// In en, this message translates to:
  /// **'Add Animal'**
  String get addAnimal;

  /// No description provided for @animalName.
  ///
  /// In en, this message translates to:
  /// **'Name'**
  String get animalName;

  /// No description provided for @animalSpecies.
  ///
  /// In en, this message translates to:
  /// **'Species'**
  String get animalSpecies;

  /// No description provided for @animalBreed.
  ///
  /// In en, this message translates to:
  /// **'Breed'**
  String get animalBreed;

  /// No description provided for @animalSex.
  ///
  /// In en, this message translates to:
  /// **'Sex'**
  String get animalSex;

  /// No description provided for @animalDob.
  ///
  /// In en, this message translates to:
  /// **'Date of Birth'**
  String get animalDob;

  /// No description provided for @animalMicrochip.
  ///
  /// In en, this message translates to:
  /// **'Microchip'**
  String get animalMicrochip;

  /// No description provided for @animalWeight.
  ///
  /// In en, this message translates to:
  /// **'Weight (kg)'**
  String get animalWeight;

  /// No description provided for @animalBcs.
  ///
  /// In en, this message translates to:
  /// **'Body Condition Score'**
  String get animalBcs;

  /// No description provided for @save.
  ///
  /// In en, this message translates to:
  /// **'Save'**
  String get save;

  /// No description provided for @cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get cancel;

  /// No description provided for @delete.
  ///
  /// In en, this message translates to:
  /// **'Delete'**
  String get delete;

  /// No description provided for @edit.
  ///
  /// In en, this message translates to:
  /// **'Edit'**
  String get edit;

  /// No description provided for @viewCertificate.
  ///
  /// In en, this message translates to:
  /// **'View Certificate'**
  String get viewCertificate;

  /// No description provided for @downloadCertificate.
  ///
  /// In en, this message translates to:
  /// **'Download Certificate'**
  String get downloadCertificate;

  /// No description provided for @shareCertificate.
  ///
  /// In en, this message translates to:
  /// **'Share Certificate'**
  String get shareCertificate;

  /// No description provided for @requestRefill.
  ///
  /// In en, this message translates to:
  /// **'Request Refill'**
  String get requestRefill;

  /// No description provided for @refillRequested.
  ///
  /// In en, this message translates to:
  /// **'Refill requested'**
  String get refillRequested;

  /// No description provided for @noAppointments.
  ///
  /// In en, this message translates to:
  /// **'No appointments'**
  String get noAppointments;

  /// No description provided for @noAnimals.
  ///
  /// In en, this message translates to:
  /// **'No animals added yet'**
  String get noAnimals;

  /// No description provided for @noVaccinations.
  ///
  /// In en, this message translates to:
  /// **'No vaccinations'**
  String get noVaccinations;

  /// No description provided for @noMedications.
  ///
  /// In en, this message translates to:
  /// **'No active medications'**
  String get noMedications;

  /// No description provided for @upcoming.
  ///
  /// In en, this message translates to:
  /// **'Upcoming'**
  String get upcoming;

  /// No description provided for @past.
  ///
  /// In en, this message translates to:
  /// **'Past'**
  String get past;

  /// No description provided for @cancelAppointment.
  ///
  /// In en, this message translates to:
  /// **'Cancel Appointment'**
  String get cancelAppointment;

  /// No description provided for @confirmCancel.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to cancel this appointment?'**
  String get confirmCancel;

  /// No description provided for @cancellationReason.
  ///
  /// In en, this message translates to:
  /// **'Reason (optional)'**
  String get cancellationReason;

  /// No description provided for @appointmentCancelled.
  ///
  /// In en, this message translates to:
  /// **'Appointment cancelled'**
  String get appointmentCancelled;

  /// No description provided for @grantConsent.
  ///
  /// In en, this message translates to:
  /// **'Grant Consent'**
  String get grantConsent;

  /// No description provided for @revokeConsent.
  ///
  /// In en, this message translates to:
  /// **'Revoke Consent'**
  String get revokeConsent;

  /// No description provided for @consentDetails.
  ///
  /// In en, this message translates to:
  /// **'Consent Details'**
  String get consentDetails;

  /// No description provided for @whatData.
  ///
  /// In en, this message translates to:
  /// **'What data'**
  String get whatData;

  /// No description provided for @whichPractice.
  ///
  /// In en, this message translates to:
  /// **'Which practice'**
  String get whichPractice;

  /// No description provided for @untilWhen.
  ///
  /// In en, this message translates to:
  /// **'Until when'**
  String get untilWhen;

  /// No description provided for @exportData.
  ///
  /// In en, this message translates to:
  /// **'Export My Data'**
  String get exportData;

  /// No description provided for @exporting.
  ///
  /// In en, this message translates to:
  /// **'Preparing export...'**
  String get exporting;

  /// No description provided for @exportReady.
  ///
  /// In en, this message translates to:
  /// **'Export ready'**
  String get exportReady;

  /// No description provided for @language.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get language;

  /// No description provided for @notifications.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get notifications;

  /// No description provided for @pushNotifications.
  ///
  /// In en, this message translates to:
  /// **'Push Notifications'**
  String get pushNotifications;

  /// No description provided for @emailNotifications.
  ///
  /// In en, this message translates to:
  /// **'Email Notifications'**
  String get emailNotifications;

  /// No description provided for @smsNotifications.
  ///
  /// In en, this message translates to:
  /// **'SMS Notifications'**
  String get smsNotifications;

  /// No description provided for @whatsappNotifications.
  ///
  /// In en, this message translates to:
  /// **'WhatsApp Notifications'**
  String get whatsappNotifications;

  /// No description provided for @theme.
  ///
  /// In en, this message translates to:
  /// **'Theme'**
  String get theme;

  /// No description provided for @lightTheme.
  ///
  /// In en, this message translates to:
  /// **'Light'**
  String get lightTheme;

  /// No description provided for @darkTheme.
  ///
  /// In en, this message translates to:
  /// **'Dark'**
  String get darkTheme;

  /// No description provided for @systemTheme.
  ///
  /// In en, this message translates to:
  /// **'System'**
  String get systemTheme;

  /// No description provided for @logout.
  ///
  /// In en, this message translates to:
  /// **'Log Out'**
  String get logout;

  /// No description provided for @confirmLogout.
  ///
  /// In en, this message translates to:
  /// **'Are you sure you want to log out?'**
  String get confirmLogout;

  /// No description provided for @error.
  ///
  /// In en, this message translates to:
  /// **'Error'**
  String get error;

  /// No description provided for @retry.
  ///
  /// In en, this message translates to:
  /// **'Retry'**
  String get retry;

  /// No description provided for @loading.
  ///
  /// In en, this message translates to:
  /// **'Loading...'**
  String get loading;

  /// No description provided for @noInternet.
  ///
  /// In en, this message translates to:
  /// **'No internet connection'**
  String get noInternet;

  /// No description provided for @offlineMode.
  ///
  /// In en, this message translates to:
  /// **'Offline mode - some features may be limited'**
  String get offlineMode;

  /// No description provided for @speciesCanine.
  ///
  /// In en, this message translates to:
  /// **'Dog'**
  String get speciesCanine;

  /// No description provided for @speciesFeline.
  ///
  /// In en, this message translates to:
  /// **'Cat'**
  String get speciesFeline;

  /// No description provided for @speciesEquine.
  ///
  /// In en, this message translates to:
  /// **'Horse'**
  String get speciesEquine;

  /// No description provided for @speciesBovine.
  ///
  /// In en, this message translates to:
  /// **'Cattle'**
  String get speciesBovine;

  /// No description provided for @speciesAvian.
  ///
  /// In en, this message translates to:
  /// **'Bird'**
  String get speciesAvian;

  /// No description provided for @speciesReptile.
  ///
  /// In en, this message translates to:
  /// **'Reptile'**
  String get speciesReptile;

  /// No description provided for @speciesSmallMammal.
  ///
  /// In en, this message translates to:
  /// **'Small Mammal'**
  String get speciesSmallMammal;

  /// No description provided for @speciesExotic.
  ///
  /// In en, this message translates to:
  /// **'Exotic'**
  String get speciesExotic;

  /// No description provided for @speciesWildlife.
  ///
  /// In en, this message translates to:
  /// **'Wildlife'**
  String get speciesWildlife;

  /// No description provided for @serviceConsultation.
  ///
  /// In en, this message translates to:
  /// **'Consultation'**
  String get serviceConsultation;

  /// No description provided for @serviceVaccination.
  ///
  /// In en, this message translates to:
  /// **'Vaccination'**
  String get serviceVaccination;

  /// No description provided for @serviceSurgery.
  ///
  /// In en, this message translates to:
  /// **'Surgery'**
  String get serviceSurgery;

  /// No description provided for @serviceHospitalization.
  ///
  /// In en, this message translates to:
  /// **'Hospitalization'**
  String get serviceHospitalization;

  /// No description provided for @serviceEmergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get serviceEmergency;

  /// No description provided for @serviceImaging.
  ///
  /// In en, this message translates to:
  /// **'Imaging'**
  String get serviceImaging;

  /// No description provided for @serviceDental.
  ///
  /// In en, this message translates to:
  /// **'Dental'**
  String get serviceDental;

  /// No description provided for @serviceLab.
  ///
  /// In en, this message translates to:
  /// **'Laboratory'**
  String get serviceLab;

  /// No description provided for @serviceTelemedicine.
  ///
  /// In en, this message translates to:
  /// **'Telemedicine'**
  String get serviceTelemedicine;

  /// No description provided for @serviceEuthanasia.
  ///
  /// In en, this message translates to:
  /// **'Euthanasia'**
  String get serviceEuthanasia;

  /// No description provided for @statusRequested.
  ///
  /// In en, this message translates to:
  /// **'Pending'**
  String get statusRequested;

  /// No description provided for @statusConfirmed.
  ///
  /// In en, this message translates to:
  /// **'Confirmed'**
  String get statusConfirmed;

  /// No description provided for @statusCheckedIn.
  ///
  /// In en, this message translates to:
  /// **'Checked In'**
  String get statusCheckedIn;

  /// No description provided for @statusInProgress.
  ///
  /// In en, this message translates to:
  /// **'In Progress'**
  String get statusInProgress;

  /// No description provided for @statusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get statusCompleted;

  /// No description provided for @statusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get statusCancelled;

  /// No description provided for @statusNoShow.
  ///
  /// In en, this message translates to:
  /// **'No Show'**
  String get statusNoShow;

  /// No description provided for @vaccinationStatusUpcoming.
  ///
  /// In en, this message translates to:
  /// **'Upcoming'**
  String get vaccinationStatusUpcoming;

  /// No description provided for @vaccinationStatusDueSoon.
  ///
  /// In en, this message translates to:
  /// **'Due Soon'**
  String get vaccinationStatusDueSoon;

  /// No description provided for @vaccinationStatusOverdue.
  ///
  /// In en, this message translates to:
  /// **'Overdue'**
  String get vaccinationStatusOverdue;

  /// No description provided for @vaccinationStatusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get vaccinationStatusCompleted;

  /// No description provided for @medicationStatusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get medicationStatusActive;

  /// No description provided for @medicationStatusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get medicationStatusCompleted;

  /// No description provided for @medicationStatusStopped.
  ///
  /// In en, this message translates to:
  /// **'Stopped'**
  String get medicationStatusStopped;

  /// No description provided for @loginTitle.
  ///
  /// In en, this message translates to:
  /// **'Owner sign-in'**
  String get loginTitle;

  /// No description provided for @loginIntro.
  ///
  /// In en, this message translates to:
  /// **'Enter the phone number your veterinary practice has on file. We will text you a one-time code.'**
  String get loginIntro;

  /// No description provided for @phoneLabel.
  ///
  /// In en, this message translates to:
  /// **'Phone number'**
  String get phoneLabel;

  /// No description provided for @practiceCodeLabel.
  ///
  /// In en, this message translates to:
  /// **'Practice code (optional)'**
  String get practiceCodeLabel;

  /// No description provided for @practiceCodeHelp.
  ///
  /// In en, this message translates to:
  /// **'Fill in only if you are a client of several practices.'**
  String get practiceCodeHelp;

  /// No description provided for @codeSentInfo.
  ///
  /// In en, this message translates to:
  /// **'If an account exists for this number, a code has been sent.'**
  String get codeSentInfo;

  /// No description provided for @enterCode.
  ///
  /// In en, this message translates to:
  /// **'6-digit code'**
  String get enterCode;

  /// No description provided for @changeNumber.
  ///
  /// In en, this message translates to:
  /// **'Use a different number'**
  String get changeNumber;

  /// No description provided for @invalidCode.
  ///
  /// In en, this message translates to:
  /// **'Invalid or expired code.'**
  String get invalidCode;

  /// No description provided for @tooManyAttempts.
  ///
  /// In en, this message translates to:
  /// **'Too many attempts. Try again later.'**
  String get tooManyAttempts;

  /// No description provided for @loginFailed.
  ///
  /// In en, this message translates to:
  /// **'Sign-in failed. Check your connection and try again.'**
  String get loginFailed;

  /// No description provided for @sessionExpired.
  ///
  /// In en, this message translates to:
  /// **'Your session has expired. Please sign in again.'**
  String get sessionExpired;

  /// No description provided for @loadFailed.
  ///
  /// In en, this message translates to:
  /// **'Data could not be loaded.'**
  String get loadFailed;

  /// No description provided for @portalPublicNote.
  ///
  /// In en, this message translates to:
  /// **'Practices and emergency help work without signing in.'**
  String get portalPublicNote;

  /// No description provided for @greeting.
  ///
  /// In en, this message translates to:
  /// **'Hello, {name}'**
  String greeting(Object name);

  /// No description provided for @emptyPortalTitle.
  ///
  /// In en, this message translates to:
  /// **'Nothing here yet'**
  String get emptyPortalTitle;

  /// No description provided for @emptyPortalMessage.
  ///
  /// In en, this message translates to:
  /// **'Your practice will add your animals and farms. Records appear here once they do.'**
  String get emptyPortalMessage;

  /// No description provided for @tabPets.
  ///
  /// In en, this message translates to:
  /// **'Pets'**
  String get tabPets;

  /// No description provided for @tabFarms.
  ///
  /// In en, this message translates to:
  /// **'Farms'**
  String get tabFarms;

  /// No description provided for @tabWithdrawals.
  ///
  /// In en, this message translates to:
  /// **'Withdrawal periods'**
  String get tabWithdrawals;

  /// No description provided for @tabSamples.
  ///
  /// In en, this message translates to:
  /// **'Samples'**
  String get tabSamples;

  /// No description provided for @tabReminders.
  ///
  /// In en, this message translates to:
  /// **'Reminders'**
  String get tabReminders;

  /// No description provided for @tabDocuments.
  ///
  /// In en, this message translates to:
  /// **'Documents'**
  String get tabDocuments;

  /// No description provided for @tabAppointments.
  ///
  /// In en, this message translates to:
  /// **'Appointments'**
  String get tabAppointments;

  /// No description provided for @petIdCard.
  ///
  /// In en, this message translates to:
  /// **'Pet ID card'**
  String get petIdCard;

  /// No description provided for @petMicrochip.
  ///
  /// In en, this message translates to:
  /// **'Microchip'**
  String get petMicrochip;

  /// No description provided for @petPassport.
  ///
  /// In en, this message translates to:
  /// **'Passport'**
  String get petPassport;

  /// No description provided for @petAge.
  ///
  /// In en, this message translates to:
  /// **'Age'**
  String get petAge;

  /// No description provided for @petWeight.
  ///
  /// In en, this message translates to:
  /// **'Weight'**
  String get petWeight;

  /// No description provided for @petSterilized.
  ///
  /// In en, this message translates to:
  /// **'Neutered / spayed'**
  String get petSterilized;

  /// No description provided for @petAlerts.
  ///
  /// In en, this message translates to:
  /// **'Medical alerts'**
  String get petAlerts;

  /// No description provided for @petNoPets.
  ///
  /// In en, this message translates to:
  /// **'No pets on record'**
  String get petNoPets;

  /// No description provided for @petNoPetsMessage.
  ///
  /// In en, this message translates to:
  /// **'Your practice adds your pets after the first visit.'**
  String get petNoPetsMessage;

  /// No description provided for @sexMale.
  ///
  /// In en, this message translates to:
  /// **'Male'**
  String get sexMale;

  /// No description provided for @sexFemale.
  ///
  /// In en, this message translates to:
  /// **'Female'**
  String get sexFemale;

  /// No description provided for @sectionVaccinations.
  ///
  /// In en, this message translates to:
  /// **'Vaccinations'**
  String get sectionVaccinations;

  /// No description provided for @sectionDewormings.
  ///
  /// In en, this message translates to:
  /// **'Deworming'**
  String get sectionDewormings;

  /// No description provided for @sectionWeights.
  ///
  /// In en, this message translates to:
  /// **'Weight history'**
  String get sectionWeights;

  /// No description provided for @sectionMedications.
  ///
  /// In en, this message translates to:
  /// **'Active medications'**
  String get sectionMedications;

  /// No description provided for @noDewormings.
  ///
  /// In en, this message translates to:
  /// **'No deworming records'**
  String get noDewormings;

  /// No description provided for @noWeights.
  ///
  /// In en, this message translates to:
  /// **'No weight records'**
  String get noWeights;

  /// No description provided for @administeredOn.
  ///
  /// In en, this message translates to:
  /// **'Given {date}'**
  String administeredOn(Object date);

  /// No description provided for @nextDueOn.
  ///
  /// In en, this message translates to:
  /// **'Next due {date}'**
  String nextDueOn(Object date);

  /// No description provided for @overdueLabel.
  ///
  /// In en, this message translates to:
  /// **'Overdue'**
  String get overdueLabel;

  /// No description provided for @dueSoonLabel.
  ///
  /// In en, this message translates to:
  /// **'Due soon'**
  String get dueSoonLabel;

  /// No description provided for @adverseReaction.
  ///
  /// In en, this message translates to:
  /// **'Reaction: {text}'**
  String adverseReaction(Object text);

  /// No description provided for @weightKg.
  ///
  /// In en, this message translates to:
  /// **'{kg} kg'**
  String weightKg(Object kg);

  /// No description provided for @appointmentsEmptyMessage.
  ///
  /// In en, this message translates to:
  /// **'You have no appointments. Book one with your practice.'**
  String get appointmentsEmptyMessage;

  /// No description provided for @cannotCancelAppointment.
  ///
  /// In en, this message translates to:
  /// **'This appointment can no longer be cancelled in the app. Please call the practice.'**
  String get cannotCancelAppointment;

  /// No description provided for @addToCalendar.
  ///
  /// In en, this message translates to:
  /// **'Add to calendar'**
  String get addToCalendar;

  /// No description provided for @calendarFailed.
  ///
  /// In en, this message translates to:
  /// **'The calendar file could not be opened.'**
  String get calendarFailed;

  /// No description provided for @keepAppointment.
  ///
  /// In en, this message translates to:
  /// **'Keep appointment'**
  String get keepAppointment;

  /// No description provided for @appointmentWith.
  ///
  /// In en, this message translates to:
  /// **'With {name}'**
  String appointmentWith(Object name);

  /// No description provided for @statusHeld.
  ///
  /// In en, this message translates to:
  /// **'Held'**
  String get statusHeld;

  /// No description provided for @noDocuments.
  ///
  /// In en, this message translates to:
  /// **'No documents'**
  String get noDocuments;

  /// No description provided for @noDocumentsMessage.
  ///
  /// In en, this message translates to:
  /// **'Documents your veterinarian shares with you appear here.'**
  String get noDocumentsMessage;

  /// No description provided for @openDocument.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get openDocument;

  /// No description provided for @documentOpenFailed.
  ///
  /// In en, this message translates to:
  /// **'The document could not be opened.'**
  String get documentOpenFailed;

  /// No description provided for @noFarms.
  ///
  /// In en, this message translates to:
  /// **'No farms on record'**
  String get noFarms;

  /// No description provided for @noFarmsMessage.
  ///
  /// In en, this message translates to:
  /// **'Your veterinarian records your farm and herds.'**
  String get noFarmsMessage;

  /// No description provided for @herdsTitle.
  ///
  /// In en, this message translates to:
  /// **'Herds'**
  String get herdsTitle;

  /// No description provided for @headCountLabel.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =0{No head} one{{count} head} other{{count} head}}'**
  String headCountLabel(num count);

  /// No description provided for @herdAnimalsTitle.
  ///
  /// In en, this message translates to:
  /// **'Animals (ear tags)'**
  String get herdAnimalsTitle;

  /// No description provided for @earTag.
  ///
  /// In en, this message translates to:
  /// **'Ear tag'**
  String get earTag;

  /// No description provided for @healthEventsTitle.
  ///
  /// In en, this message translates to:
  /// **'Herd health'**
  String get healthEventsTitle;

  /// No description provided for @reproductionTitle.
  ///
  /// In en, this message translates to:
  /// **'Reproduction'**
  String get reproductionTitle;

  /// No description provided for @noHerdAnimals.
  ///
  /// In en, this message translates to:
  /// **'No animals recorded'**
  String get noHerdAnimals;

  /// No description provided for @noHealthEvents.
  ///
  /// In en, this message translates to:
  /// **'No health events'**
  String get noHealthEvents;

  /// No description provided for @noReproEvents.
  ///
  /// In en, this message translates to:
  /// **'No reproductive events'**
  String get noReproEvents;

  /// No description provided for @eventVaccination.
  ///
  /// In en, this message translates to:
  /// **'Vaccination'**
  String get eventVaccination;

  /// No description provided for @eventTreatment.
  ///
  /// In en, this message translates to:
  /// **'Treatment'**
  String get eventTreatment;

  /// No description provided for @eventDeworming.
  ///
  /// In en, this message translates to:
  /// **'Deworming'**
  String get eventDeworming;

  /// No description provided for @eventInspection.
  ///
  /// In en, this message translates to:
  /// **'Herd inspection'**
  String get eventInspection;

  /// No description provided for @repInsemination.
  ///
  /// In en, this message translates to:
  /// **'Insemination'**
  String get repInsemination;

  /// No description provided for @repPregnancyCheck.
  ///
  /// In en, this message translates to:
  /// **'Pregnancy check'**
  String get repPregnancyCheck;

  /// No description provided for @repCalving.
  ///
  /// In en, this message translates to:
  /// **'Calving'**
  String get repCalving;

  /// No description provided for @repAbortion.
  ///
  /// In en, this message translates to:
  /// **'Abortion'**
  String get repAbortion;

  /// No description provided for @expectedCalving.
  ///
  /// In en, this message translates to:
  /// **'Expected calving {date}'**
  String expectedCalving(Object date);

  /// No description provided for @performedBy.
  ///
  /// In en, this message translates to:
  /// **'By {name}'**
  String performedBy(Object name);

  /// No description provided for @outcomeLabel.
  ///
  /// In en, this message translates to:
  /// **'Outcome: {text}'**
  String outcomeLabel(Object text);

  /// No description provided for @sireLabel.
  ///
  /// In en, this message translates to:
  /// **'Sire: {text}'**
  String sireLabel(Object text);

  /// No description provided for @eventsAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get eventsAll;

  /// No description provided for @withdrawalsActiveBanner.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{count} active withdrawal period} other{{count} active withdrawal periods}}'**
  String withdrawalsActiveBanner(num count);

  /// No description provided for @withdrawalsNoneActive.
  ///
  /// In en, this message translates to:
  /// **'No active withdrawal periods'**
  String get withdrawalsNoneActive;

  /// No description provided for @withdrawalsNoneActiveMessage.
  ///
  /// In en, this message translates to:
  /// **'Products you recorded with your veterinarian have no running withdrawal period.'**
  String get withdrawalsNoneActiveMessage;

  /// No description provided for @withdrawalDisclaimerFixed.
  ///
  /// In en, this message translates to:
  /// **'Withdrawal periods are entered and confirmed by your veterinarian. This view is a help, not legal advice. Check with your veterinarian before selling milk, meat or eggs.'**
  String get withdrawalDisclaimerFixed;

  /// No description provided for @withdrawalMeat.
  ///
  /// In en, this message translates to:
  /// **'Meat'**
  String get withdrawalMeat;

  /// No description provided for @withdrawalMilk.
  ///
  /// In en, this message translates to:
  /// **'Milk'**
  String get withdrawalMilk;

  /// No description provided for @withdrawalEggs.
  ///
  /// In en, this message translates to:
  /// **'Eggs'**
  String get withdrawalEggs;

  /// No description provided for @withdrawalDaysLeft.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =0{Ended} one{{count} day left} other{{count} days left}}'**
  String withdrawalDaysLeft(num count);

  /// No description provided for @withdrawalUntil.
  ///
  /// In en, this message translates to:
  /// **'until {date}'**
  String withdrawalUntil(Object date);

  /// No description provided for @withdrawalDoNotSell.
  ///
  /// In en, this message translates to:
  /// **'Do not sell until {date}'**
  String withdrawalDoNotSell(Object date);

  /// No description provided for @withdrawalProduct.
  ///
  /// In en, this message translates to:
  /// **'Product: {name}'**
  String withdrawalProduct(Object name);

  /// No description provided for @withdrawalHistory.
  ///
  /// In en, this message translates to:
  /// **'Ended'**
  String get withdrawalHistory;

  /// No description provided for @withdrawalActiveTitle.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get withdrawalActiveTitle;

  /// No description provided for @noSamples.
  ///
  /// In en, this message translates to:
  /// **'No samples'**
  String get noSamples;

  /// No description provided for @noSamplesMessage.
  ///
  /// In en, this message translates to:
  /// **'Samples appear here once your veterinarian releases them to you.'**
  String get noSamplesMessage;

  /// No description provided for @sampleCodeLabel.
  ///
  /// In en, this message translates to:
  /// **'Sample code'**
  String get sampleCodeLabel;

  /// No description provided for @sampleTypeLabel.
  ///
  /// In en, this message translates to:
  /// **'Sample type'**
  String get sampleTypeLabel;

  /// No description provided for @sampleSubject.
  ///
  /// In en, this message translates to:
  /// **'Concerns'**
  String get sampleSubject;

  /// No description provided for @collectedAtLabel.
  ///
  /// In en, this message translates to:
  /// **'Collected'**
  String get collectedAtLabel;

  /// No description provided for @collectedByLabel.
  ///
  /// In en, this message translates to:
  /// **'Collected by'**
  String get collectedByLabel;

  /// No description provided for @testsRequestedLabel.
  ///
  /// In en, this message translates to:
  /// **'Tests'**
  String get testsRequestedLabel;

  /// No description provided for @externalLabLabel.
  ///
  /// In en, this message translates to:
  /// **'Laboratory'**
  String get externalLabLabel;

  /// No description provided for @sentToLabLabel.
  ///
  /// In en, this message translates to:
  /// **'Sent to lab'**
  String get sentToLabLabel;

  /// No description provided for @reportedAtLabel.
  ///
  /// In en, this message translates to:
  /// **'Report issued'**
  String get reportedAtLabel;

  /// No description provided for @sampleStatusReceived.
  ///
  /// In en, this message translates to:
  /// **'Received'**
  String get sampleStatusReceived;

  /// No description provided for @sampleStatusInProgress.
  ///
  /// In en, this message translates to:
  /// **'In progress'**
  String get sampleStatusInProgress;

  /// No description provided for @sampleStatusSentToLab.
  ///
  /// In en, this message translates to:
  /// **'Sent to lab'**
  String get sampleStatusSentToLab;

  /// No description provided for @sampleStatusCompleted.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get sampleStatusCompleted;

  /// No description provided for @sampleStatusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get sampleStatusCancelled;

  /// No description provided for @resultsTitle.
  ///
  /// In en, this message translates to:
  /// **'Results'**
  String get resultsTitle;

  /// No description provided for @resultsPending.
  ///
  /// In en, this message translates to:
  /// **'Results will appear here when the report is ready.'**
  String get resultsPending;

  /// No description provided for @resultParameter.
  ///
  /// In en, this message translates to:
  /// **'Parameter'**
  String get resultParameter;

  /// No description provided for @resultValue.
  ///
  /// In en, this message translates to:
  /// **'Value'**
  String get resultValue;

  /// No description provided for @resultReference.
  ///
  /// In en, this message translates to:
  /// **'Reference'**
  String get resultReference;

  /// No description provided for @flagNormal.
  ///
  /// In en, this message translates to:
  /// **'Normal'**
  String get flagNormal;

  /// No description provided for @flagHigh.
  ///
  /// In en, this message translates to:
  /// **'High'**
  String get flagHigh;

  /// No description provided for @flagLow.
  ///
  /// In en, this message translates to:
  /// **'Low'**
  String get flagLow;

  /// No description provided for @flagCriticalHigh.
  ///
  /// In en, this message translates to:
  /// **'Very high'**
  String get flagCriticalHigh;

  /// No description provided for @flagCriticalLow.
  ///
  /// In en, this message translates to:
  /// **'Very low'**
  String get flagCriticalLow;

  /// No description provided for @flagAbnormal.
  ///
  /// In en, this message translates to:
  /// **'Abnormal'**
  String get flagAbnormal;

  /// No description provided for @flagPositive.
  ///
  /// In en, this message translates to:
  /// **'Positive'**
  String get flagPositive;

  /// No description provided for @abnormalSummary.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{count} result outside the reference range} other{{count} results outside the reference range}}'**
  String abnormalSummary(num count);

  /// No description provided for @allResultsNormal.
  ///
  /// In en, this message translates to:
  /// **'All results are within the reference range.'**
  String get allResultsNormal;

  /// No description provided for @vetNoteTitle.
  ///
  /// In en, this message translates to:
  /// **'Veterinarian note'**
  String get vetNoteTitle;

  /// No description provided for @resultsDisclaimerFixed.
  ///
  /// In en, this message translates to:
  /// **'Results are informational and not a diagnosis; your veterinarian interprets them.'**
  String get resultsDisclaimerFixed;

  /// No description provided for @downloadPdfReport.
  ///
  /// In en, this message translates to:
  /// **'Open PDF report'**
  String get downloadPdfReport;

  /// No description provided for @pdfOpenFailed.
  ///
  /// In en, this message translates to:
  /// **'The PDF report could not be opened.'**
  String get pdfOpenFailed;

  /// No description provided for @hasAbnormalBadge.
  ///
  /// In en, this message translates to:
  /// **'Needs attention'**
  String get hasAbnormalBadge;

  /// No description provided for @noReminders.
  ///
  /// In en, this message translates to:
  /// **'No reminders'**
  String get noReminders;

  /// No description provided for @noRemindersMessage.
  ///
  /// In en, this message translates to:
  /// **'Vaccinations, deworming, herd deadlines and expected calvings show up here.'**
  String get noRemindersMessage;

  /// No description provided for @reminderPetVaccination.
  ///
  /// In en, this message translates to:
  /// **'Vaccination'**
  String get reminderPetVaccination;

  /// No description provided for @reminderPetDeworming.
  ///
  /// In en, this message translates to:
  /// **'Deworming'**
  String get reminderPetDeworming;

  /// No description provided for @reminderHerdVaccination.
  ///
  /// In en, this message translates to:
  /// **'Herd vaccination'**
  String get reminderHerdVaccination;

  /// No description provided for @reminderHerdTreatment.
  ///
  /// In en, this message translates to:
  /// **'Herd treatment'**
  String get reminderHerdTreatment;

  /// No description provided for @reminderHerdDeworming.
  ///
  /// In en, this message translates to:
  /// **'Herd deworming'**
  String get reminderHerdDeworming;

  /// No description provided for @reminderHerdInspection.
  ///
  /// In en, this message translates to:
  /// **'Herd inspection'**
  String get reminderHerdInspection;

  /// No description provided for @reminderExpectedCalving.
  ///
  /// In en, this message translates to:
  /// **'Expected calving'**
  String get reminderExpectedCalving;

  /// No description provided for @reminderOther.
  ///
  /// In en, this message translates to:
  /// **'Reminder'**
  String get reminderOther;

  /// No description provided for @dueTodayLabel.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get dueTodayLabel;

  /// No description provided for @dueInDays.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{In {count} day} other{In {count} days}}'**
  String dueInDays(num count);

  /// No description provided for @overdueDays.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{count} day overdue} other{{count} days overdue}}'**
  String overdueDays(num count);

  /// No description provided for @noNotifications.
  ///
  /// In en, this message translates to:
  /// **'No notifications'**
  String get noNotifications;

  /// No description provided for @noNotificationsMessage.
  ///
  /// In en, this message translates to:
  /// **'You will see a notice here when a report is ready.'**
  String get noNotificationsMessage;

  /// No description provided for @unreadCount.
  ///
  /// In en, this message translates to:
  /// **'{count} unread'**
  String unreadCount(Object count);

  /// No description provided for @accountSection.
  ///
  /// In en, this message translates to:
  /// **'Account'**
  String get accountSection;

  /// No description provided for @signedInAs.
  ///
  /// In en, this message translates to:
  /// **'Signed in as {name}'**
  String signedInAs(Object name);

  /// No description provided for @pushStatusDisabledInApp.
  ///
  /// In en, this message translates to:
  /// **'Push notifications are not enabled in this build. Notices appear in the app.'**
  String get pushStatusDisabledInApp;

  /// No description provided for @pushStatusNoToken.
  ///
  /// In en, this message translates to:
  /// **'Push is enabled but this device has no push token yet.'**
  String get pushStatusNoToken;

  /// No description provided for @pushStatusServerOff.
  ///
  /// In en, this message translates to:
  /// **'The server does not send push notifications yet.'**
  String get pushStatusServerOff;

  /// No description provided for @pushStatusRegistered.
  ///
  /// In en, this message translates to:
  /// **'This device receives push notifications.'**
  String get pushStatusRegistered;

  /// No description provided for @consentsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No sharing consents'**
  String get consentsEmpty;

  /// No description provided for @consentStatusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get consentStatusActive;

  /// No description provided for @consentStatusInactive.
  ///
  /// In en, this message translates to:
  /// **'Inactive'**
  String get consentStatusInactive;

  /// No description provided for @consentRevokeConfirm.
  ///
  /// In en, this message translates to:
  /// **'Revoke this consent?'**
  String get consentRevokeConfirm;

  /// No description provided for @consentRevoked.
  ///
  /// In en, this message translates to:
  /// **'Consent revoked'**
  String get consentRevoked;

  /// No description provided for @versionLabel.
  ///
  /// In en, this message translates to:
  /// **'Version {version}'**
  String versionLabel(Object version);

  /// No description provided for @moreTitle.
  ///
  /// In en, this message translates to:
  /// **'More'**
  String get moreTitle;

  /// No description provided for @moreBookingHint.
  ///
  /// In en, this message translates to:
  /// **'Pick a service and a free slot'**
  String get moreBookingHint;

  /// No description provided for @moreFavoritesHint.
  ///
  /// In en, this message translates to:
  /// **'Your practices and veterinarians'**
  String get moreFavoritesHint;

  /// No description provided for @moreLostHint.
  ///
  /// In en, this message translates to:
  /// **'Report a lost pet'**
  String get moreLostHint;

  /// No description provided for @bannerOpenLink.
  ///
  /// In en, this message translates to:
  /// **'Learn more'**
  String get bannerOpenLink;

  /// No description provided for @favorites.
  ///
  /// In en, this message translates to:
  /// **'Favorites'**
  String get favorites;

  /// No description provided for @favoritePractices.
  ///
  /// In en, this message translates to:
  /// **'Practices'**
  String get favoritePractices;

  /// No description provided for @favoritePractitioners.
  ///
  /// In en, this message translates to:
  /// **'Veterinarians'**
  String get favoritePractitioners;

  /// No description provided for @addFavoritePractice.
  ///
  /// In en, this message translates to:
  /// **'Add a practice'**
  String get addFavoritePractice;

  /// No description provided for @addFavoritePractitioner.
  ///
  /// In en, this message translates to:
  /// **'Add a veterinarian'**
  String get addFavoritePractitioner;

  /// No description provided for @practiceSlugLabel.
  ///
  /// In en, this message translates to:
  /// **'Practice handle'**
  String get practiceSlugLabel;

  /// No description provided for @practiceSlugHint.
  ///
  /// In en, this message translates to:
  /// **'The part of the practice address, e.g. vet-sarajevo'**
  String get practiceSlugHint;

  /// No description provided for @noFavorites.
  ///
  /// In en, this message translates to:
  /// **'No favorites yet'**
  String get noFavorites;

  /// No description provided for @noFavoritesMessage.
  ///
  /// In en, this message translates to:
  /// **'Add a practice or veterinarian you trust.'**
  String get noFavoritesMessage;

  /// No description provided for @noPractitioners.
  ///
  /// In en, this message translates to:
  /// **'No veterinarians available.'**
  String get noPractitioners;

  /// No description provided for @favoriteAdded.
  ///
  /// In en, this message translates to:
  /// **'Added to favorites'**
  String get favoriteAdded;

  /// No description provided for @favoriteRemoved.
  ///
  /// In en, this message translates to:
  /// **'Removed from favorites'**
  String get favoriteRemoved;

  /// No description provided for @favoriteNotFound.
  ///
  /// In en, this message translates to:
  /// **'Practice or veterinarian not found.'**
  String get favoriteNotFound;

  /// No description provided for @removeFavorite.
  ///
  /// In en, this message translates to:
  /// **'Remove from favorites'**
  String get removeFavorite;

  /// No description provided for @lostPets.
  ///
  /// In en, this message translates to:
  /// **'Lost pets'**
  String get lostPets;

  /// No description provided for @reportLostPet.
  ///
  /// In en, this message translates to:
  /// **'Report a lost pet'**
  String get reportLostPet;

  /// No description provided for @noLostReports.
  ///
  /// In en, this message translates to:
  /// **'No reports'**
  String get noLostReports;

  /// No description provided for @noLostReportsMessage.
  ///
  /// In en, this message translates to:
  /// **'If your pet goes missing, report it here.'**
  String get noLostReportsMessage;

  /// No description provided for @lostStatusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get lostStatusActive;

  /// No description provided for @lostStatusFound.
  ///
  /// In en, this message translates to:
  /// **'Found'**
  String get lostStatusFound;

  /// No description provided for @lostStatusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get lostStatusClosed;

  /// No description provided for @lostLastSeenArea.
  ///
  /// In en, this message translates to:
  /// **'Area: {area}'**
  String lostLastSeenArea(Object area);

  /// No description provided for @lostLastSeenAt.
  ///
  /// In en, this message translates to:
  /// **'Last seen: {date}'**
  String lostLastSeenAt(Object date);

  /// No description provided for @markFound.
  ///
  /// In en, this message translates to:
  /// **'Mark as found'**
  String get markFound;

  /// No description provided for @closeReport.
  ///
  /// In en, this message translates to:
  /// **'Close report'**
  String get closeReport;

  /// No description provided for @lostReported.
  ///
  /// In en, this message translates to:
  /// **'Report submitted.'**
  String get lostReported;

  /// No description provided for @lostResolved.
  ///
  /// In en, this message translates to:
  /// **'Report updated.'**
  String get lostResolved;

  /// No description provided for @lostAlreadyActive.
  ///
  /// In en, this message translates to:
  /// **'This pet already has an active report.'**
  String get lostAlreadyActive;

  /// No description provided for @lostPrivacyNote.
  ///
  /// In en, this message translates to:
  /// **'Do not enter a phone number or e-mail: they are removed from the text. No location is sent, only an area description.'**
  String get lostPrivacyNote;

  /// No description provided for @lostWhichPet.
  ///
  /// In en, this message translates to:
  /// **'Pet'**
  String get lostWhichPet;

  /// No description provided for @lostAreaLabel.
  ///
  /// In en, this message translates to:
  /// **'Area (e.g. neighbourhood, street)'**
  String get lostAreaLabel;

  /// No description provided for @lostPickDate.
  ///
  /// In en, this message translates to:
  /// **'Pick the date it was last seen'**
  String get lostPickDate;

  /// No description provided for @lostDescriptionLabel.
  ///
  /// In en, this message translates to:
  /// **'Description (colour, distinguishing marks)'**
  String get lostDescriptionLabel;

  /// No description provided for @lostShowName.
  ///
  /// In en, this message translates to:
  /// **'Show the pet\'s name in the public report'**
  String get lostShowName;

  /// No description provided for @lostSubmit.
  ///
  /// In en, this message translates to:
  /// **'Submit report'**
  String get lostSubmit;

  /// No description provided for @qrProfile.
  ///
  /// In en, this message translates to:
  /// **'QR profile'**
  String get qrProfile;

  /// No description provided for @qrProfileTitle.
  ///
  /// In en, this message translates to:
  /// **'QR profile: {name}'**
  String qrProfileTitle(Object name);

  /// No description provided for @qrOffTitle.
  ///
  /// In en, this message translates to:
  /// **'The QR profile is off'**
  String get qrOffTitle;

  /// No description provided for @qrExplain.
  ///
  /// In en, this message translates to:
  /// **'When you turn it on, anyone scanning the QR code sees the pet\'s public page and can reach you via the practice. Owner details are never shown. You can change or revoke it at any time.'**
  String get qrExplain;

  /// No description provided for @qrShowName.
  ///
  /// In en, this message translates to:
  /// **'Pet name'**
  String get qrShowName;

  /// No description provided for @qrShowMicrochip.
  ///
  /// In en, this message translates to:
  /// **'Microchip number'**
  String get qrShowMicrochip;

  /// No description provided for @qrVisibleFields.
  ///
  /// In en, this message translates to:
  /// **'Visible: {name}, {chip}'**
  String qrVisibleFields(Object chip, Object name);

  /// No description provided for @qrEnable.
  ///
  /// In en, this message translates to:
  /// **'Turn on QR profile'**
  String get qrEnable;

  /// No description provided for @qrRotate.
  ///
  /// In en, this message translates to:
  /// **'New QR code'**
  String get qrRotate;

  /// No description provided for @qrRotateConfirm.
  ///
  /// In en, this message translates to:
  /// **'The old QR code stops working. If you already printed it, you must replace it.'**
  String get qrRotateConfirm;

  /// No description provided for @qrRotated.
  ///
  /// In en, this message translates to:
  /// **'New QR code is ready.'**
  String get qrRotated;

  /// No description provided for @qrRevoke.
  ///
  /// In en, this message translates to:
  /// **'Revoke QR profile'**
  String get qrRevoke;

  /// No description provided for @qrRevokeConfirm.
  ///
  /// In en, this message translates to:
  /// **'The pet\'s public page will no longer be available.'**
  String get qrRevokeConfirm;

  /// No description provided for @qrRevoked.
  ///
  /// In en, this message translates to:
  /// **'QR profile revoked.'**
  String get qrRevoked;

  /// No description provided for @noBookableServices.
  ///
  /// In en, this message translates to:
  /// **'No services to book'**
  String get noBookableServices;

  /// No description provided for @noBookableServicesMessage.
  ///
  /// In en, this message translates to:
  /// **'You can arrange an appointment by phone with your practice.'**
  String get noBookableServicesMessage;

  /// No description provided for @minutesShort.
  ///
  /// In en, this message translates to:
  /// **'{n} min'**
  String minutesShort(Object n);

  /// No description provided for @bookingService.
  ///
  /// In en, this message translates to:
  /// **'Service'**
  String get bookingService;

  /// No description provided for @bookingPractitioner.
  ///
  /// In en, this message translates to:
  /// **'Veterinarian'**
  String get bookingPractitioner;

  /// No description provided for @bookingAnyPractitioner.
  ///
  /// In en, this message translates to:
  /// **'Any veterinarian'**
  String get bookingAnyPractitioner;

  /// No description provided for @bookingFreeSlots.
  ///
  /// In en, this message translates to:
  /// **'Free appointments (next 14 days)'**
  String get bookingFreeSlots;

  /// No description provided for @bookingPickService.
  ///
  /// In en, this message translates to:
  /// **'Pick a service to see free appointments.'**
  String get bookingPickService;

  /// No description provided for @bookingPickAnimal.
  ///
  /// In en, this message translates to:
  /// **'Pick a pet to book.'**
  String get bookingPickAnimal;

  /// No description provided for @bookingNoSlots.
  ///
  /// In en, this message translates to:
  /// **'No free appointments in the next 14 days.'**
  String get bookingNoSlots;

  /// No description provided for @bookingConfirmTitle.
  ///
  /// In en, this message translates to:
  /// **'Book this appointment?'**
  String get bookingConfirmTitle;

  /// No description provided for @bookingDirectNote.
  ///
  /// In en, this message translates to:
  /// **'The appointment is confirmed immediately.'**
  String get bookingDirectNote;

  /// No description provided for @bookingIndirectNote.
  ///
  /// In en, this message translates to:
  /// **'The practice has to confirm the appointment.'**
  String get bookingIndirectNote;

  /// No description provided for @bookingReason.
  ///
  /// In en, this message translates to:
  /// **'Reason for the visit (optional)'**
  String get bookingReason;

  /// No description provided for @bookingBook.
  ///
  /// In en, this message translates to:
  /// **'Book'**
  String get bookingBook;

  /// No description provided for @bookingConfirmed.
  ///
  /// In en, this message translates to:
  /// **'Appointment booked.'**
  String get bookingConfirmed;

  /// No description provided for @bookingRequested.
  ///
  /// In en, this message translates to:
  /// **'Appointment requested; the practice will confirm it.'**
  String get bookingRequested;

  /// No description provided for @bookingSlotTaken.
  ///
  /// In en, this message translates to:
  /// **'That slot was just taken. Please pick another.'**
  String get bookingSlotTaken;

  /// No description provided for @directoryBihTitle.
  ///
  /// In en, this message translates to:
  /// **'Directory'**
  String get directoryBihTitle;

  /// No description provided for @directoryBihSearch.
  ///
  /// In en, this message translates to:
  /// **'Search by name...'**
  String get directoryBihSearch;

  /// No description provided for @directoryBihEmpty.
  ///
  /// In en, this message translates to:
  /// **'No results.'**
  String get directoryBihEmpty;

  /// No description provided for @directoryBihMore.
  ///
  /// In en, this message translates to:
  /// **'Show more'**
  String get directoryBihMore;

  /// No description provided for @directoryPets.
  ///
  /// In en, this message translates to:
  /// **'Pets'**
  String get directoryPets;

  /// No description provided for @directoryLivestock.
  ///
  /// In en, this message translates to:
  /// **'Livestock'**
  String get directoryLivestock;

  /// No description provided for @directoryEmergency.
  ///
  /// In en, this message translates to:
  /// **'Emergency'**
  String get directoryEmergency;

  /// No description provided for @directoryWeekend.
  ///
  /// In en, this message translates to:
  /// **'Weekends'**
  String get directoryWeekend;

  /// No description provided for @directoryFieldVisits.
  ///
  /// In en, this message translates to:
  /// **'Field visits'**
  String get directoryFieldVisits;

  /// No description provided for @practiceRequiredError.
  ///
  /// In en, this message translates to:
  /// **'Please specify your practice: pick it from the list or enter its code.'**
  String get practiceRequiredError;

  /// No description provided for @practiceCodeRequiredLabel.
  ///
  /// In en, this message translates to:
  /// **'Practice code (required)'**
  String get practiceCodeRequiredLabel;

  /// No description provided for @choosePractice.
  ///
  /// In en, this message translates to:
  /// **'Choose a practice'**
  String get choosePractice;

  /// No description provided for @practicePickerCity.
  ///
  /// In en, this message translates to:
  /// **'Search by city...'**
  String get practicePickerCity;

  /// No description provided for @codeNoChannelHint.
  ///
  /// In en, this message translates to:
  /// **'Code not arriving? Your practice may not have a channel for sending codes turned on yet (SMS, Viber, WhatsApp or Telegram). Ask the practice to link a channel and try again.'**
  String get codeNoChannelHint;

  /// No description provided for @depositsPackages.
  ///
  /// In en, this message translates to:
  /// **'Deposits and packages'**
  String get depositsPackages;

  /// No description provided for @depositsPackagesHint.
  ///
  /// In en, this message translates to:
  /// **'Deposits for appointments and prepaid packages'**
  String get depositsPackagesHint;

  /// No description provided for @depositsSection.
  ///
  /// In en, this message translates to:
  /// **'Deposits'**
  String get depositsSection;

  /// No description provided for @packagesSection.
  ///
  /// In en, this message translates to:
  /// **'Packages'**
  String get packagesSection;

  /// No description provided for @noDeposits.
  ///
  /// In en, this message translates to:
  /// **'No deposits'**
  String get noDeposits;

  /// No description provided for @noPackages.
  ///
  /// In en, this message translates to:
  /// **'No packages'**
  String get noPackages;

  /// No description provided for @depositsUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Deposits and packages are not available for your practice.'**
  String get depositsUnavailable;

  /// No description provided for @depositStatusPending.
  ///
  /// In en, this message translates to:
  /// **'Waiting for payment'**
  String get depositStatusPending;

  /// No description provided for @depositStatusPaid.
  ///
  /// In en, this message translates to:
  /// **'Paid'**
  String get depositStatusPaid;

  /// No description provided for @depositStatusApplied.
  ///
  /// In en, this message translates to:
  /// **'Applied to an invoice'**
  String get depositStatusApplied;

  /// No description provided for @depositStatusRefundPending.
  ///
  /// In en, this message translates to:
  /// **'Refund pending'**
  String get depositStatusRefundPending;

  /// No description provided for @depositStatusRefunded.
  ///
  /// In en, this message translates to:
  /// **'Refunded'**
  String get depositStatusRefunded;

  /// No description provided for @depositStatusForfeited.
  ///
  /// In en, this message translates to:
  /// **'Kept by the practice'**
  String get depositStatusForfeited;

  /// No description provided for @depositStatusExpired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get depositStatusExpired;

  /// No description provided for @depositStatusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get depositStatusCancelled;

  /// No description provided for @depositPayAtReception.
  ///
  /// In en, this message translates to:
  /// **'Pay at the practice reception.'**
  String get depositPayAtReception;

  /// No description provided for @depositPayUntil.
  ///
  /// In en, this message translates to:
  /// **'Pay by {when}'**
  String depositPayUntil(Object when);

  /// No description provided for @packageStatusPendingPayment.
  ///
  /// In en, this message translates to:
  /// **'Waiting for payment'**
  String get packageStatusPendingPayment;

  /// No description provided for @packageStatusActive.
  ///
  /// In en, this message translates to:
  /// **'Active'**
  String get packageStatusActive;

  /// No description provided for @packageStatusExhausted.
  ///
  /// In en, this message translates to:
  /// **'Used up'**
  String get packageStatusExhausted;

  /// No description provided for @packageStatusExpired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get packageStatusExpired;

  /// No description provided for @packageStatusRefunded.
  ///
  /// In en, this message translates to:
  /// **'Refunded'**
  String get packageStatusRefunded;

  /// No description provided for @packageStatusCancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get packageStatusCancelled;

  /// No description provided for @packageSessions.
  ///
  /// In en, this message translates to:
  /// **'Used {used} of {total}, left {left}'**
  String packageSessions(int used, int total, int left);

  /// No description provided for @packageExpiresOn.
  ///
  /// In en, this message translates to:
  /// **'Valid until {when}'**
  String packageExpiresOn(Object when);

  /// No description provided for @deleteAccountTitle.
  ///
  /// In en, this message translates to:
  /// **'Delete account or export data'**
  String get deleteAccountTitle;

  /// No description provided for @deleteAccountHelp.
  ///
  /// In en, this message translates to:
  /// **'Enter the e-mail address your practice has on file. If an owner account exists for it, we send a one-time link to confirm. The answer is the same for every address.'**
  String get deleteAccountHelp;

  /// No description provided for @deleteAccountEmail.
  ///
  /// In en, this message translates to:
  /// **'E-mail address'**
  String get deleteAccountEmail;

  /// No description provided for @deleteAccountRequestDelete.
  ///
  /// In en, this message translates to:
  /// **'Request account deletion'**
  String get deleteAccountRequestDelete;

  /// No description provided for @deleteAccountRequestExport.
  ///
  /// In en, this message translates to:
  /// **'Request data export'**
  String get deleteAccountRequestExport;

  /// No description provided for @deleteAccountSent.
  ///
  /// In en, this message translates to:
  /// **'If an owner account exists for this address, we sent a link to confirm the request.'**
  String get deleteAccountSent;

  /// No description provided for @deleteAccountInvalidEmail.
  ///
  /// In en, this message translates to:
  /// **'Enter a valid e-mail address.'**
  String get deleteAccountInvalidEmail;

  /// No description provided for @deleteAccountNote.
  ///
  /// In en, this message translates to:
  /// **'Deletion waits for a grace period and for upcoming appointments; medical records stay with the practice as required by regulations.'**
  String get deleteAccountNote;
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['bs', 'en', 'hr', 'sr'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when language+script codes are specified.
  switch (locale.languageCode) {
    case 'sr':
      {
        switch (locale.scriptCode) {
          case 'Cyrl':
            return AppLocalizationsSrCyrl();
        }
        break;
      }
  }

  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'bs':
      return AppLocalizationsBs();
    case 'en':
      return AppLocalizationsEn();
    case 'hr':
      return AppLocalizationsHr();
    case 'sr':
      return AppLocalizationsSr();
  }

  throw FlutterError(
      'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
      'an issue with the localizations generation tool. Please file an issue '
      'on GitHub with a reproducible sample app and the gen-l10n configuration '
      'that was used.');
}
