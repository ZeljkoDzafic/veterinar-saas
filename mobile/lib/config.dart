// Konfiguracija mobilne aplikacije
// Ovaj fajl se NE commituje sa pravim tajnama — koristi se .env ili build-time varijable.

const String apiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'http://localhost:8000/api',
);

// Backend rute su /api/public/* i /api/portal/* (nema /v1); klijent dodaje /public/... i /portal/...
// na ovu bazu. `/public/slots`, `/public/certificates/*` i `/public/triage/red-flags` iz klijenta
// još nemaju rutu (u ugovoru su x-status: planned). NIJE verifikovano (nema Flutter SDK-a).
const String publicApiBaseUrl = String.fromEnvironment(
  'PUBLIC_API_BASE_URL',
  defaultValue: 'http://localhost:8000/api',
);

// Vreme zahtjeva
const Duration apiTimeout = Duration(seconds: 15);

// Offline storage ključevi
const String offlineAnimalsKey = 'offline_animals';
const String offlineAppointmentsKey = 'offline_appointments';
const String offlineVaccinationsKey = 'offline_vaccinations';
const String offlineMedicationsKey = 'offline_medications';
const String offlineCertificatesKey = 'offline_certificates';
const String offlineConsentsKey = 'offline_consents';

// Push notifikacije
const String fcmTopicAppointments = 'appointments';
const String fcmTopicVaccinations = 'vaccinations';
const String fcmTopicMedications = 'medications';
const String fcmTopicEmergency = 'emergency';

// Deep link sheme
const String deepLinkScheme = 'veterinarsaas';
const String deepLinkAppointment = '$deepLinkScheme://appointment';
const String deepLinkAnimal = '$deepLinkScheme://animal';
const String deepLinkVaccination = '$deepLinkScheme://vaccination';
const String deepLinkMedication = '$deepLinkScheme://medication';
const String deepLinkCertificate = '$deepLinkScheme://certificate';