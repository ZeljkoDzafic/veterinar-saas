import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:veterinarian_saas_mobile/api/portal_api.dart';
import 'package:veterinarian_saas_mobile/models/farm.dart';
import 'package:veterinarian_saas_mobile/models/lab_sample.dart';
import 'package:veterinarian_saas_mobile/models/withdrawal.dart';

import 'support/harness.dart';

void main() {
  test('every portal request carries the bearer token and JSON accept', () async {
    final FakeServer s = FakeServer(<String, Handler>{
      'GET /api/portal/animals': (_) => json(<String, dynamic>{'data': <dynamic>[]}),
    });
    await apiFor(s).getAnimals();
    expect(s.requests.single.headers['Authorization'], 'Bearer tok-123');
    expect(s.requests.single.headers['Accept'], 'application/json');
  });

  test('farms, animals, health and reproductive events hit the documented routes', () async {
    final FakeServer s = FakeServer(<String, Handler>{
      'GET /api/portal/farms': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 3, 'name': 'Farma', 'herds': <dynamic>[]}
            ]
          }),
      'GET /api/portal/farms/3/animals': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 1, 'ear_tag': 'BA1'}
            ]
          }),
      'GET /api/portal/farms/3/health-events': (_) => json(<String, dynamic>{'data': <dynamic>[]}),
      'GET /api/portal/farms/3/reproductive-events': (_) => json(<String, dynamic>{'data': <dynamic>[]}),
    });
    final PortalApi api = apiFor(s);
    final List<Farm> farms = await api.getFarms();
    expect(farms.single.id, '3');
    expect((await api.getFarmAnimals('3', herdId: '7')).single.earTag, 'BA1');
    expect(s.requests.last.url.queryParameters, <String, String>{'herd_id': '7'});
    await api.getHealthEvents('3', type: 'vaccination');
    expect(s.requests.last.url.queryParameters['type'], 'vaccination');
    await api.getReproductiveEvents('3');
  });

  test('withdrawals keep the server disclaimer and can request active only', () async {
    final FakeServer s = FakeServer(<String, Handler>{
      'GET /api/portal/withdrawals': (_) => json(<String, dynamic>{'data': <dynamic>[], 'disclaimer': 'pomoć, ne pravni savjet'}),
    });
    final WithdrawalList l = await apiFor(s).getWithdrawals(activeOnly: true);
    expect(l.disclaimer, 'pomoć, ne pravni savjet');
    expect(s.requests.single.url.queryParameters['active'], '1');
  });

  test('samples list and detail', () async {
    final FakeServer s = FakeServer(<String, Handler>{
      'GET /api/portal/samples': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 4, 'status': 'sent_to_lab', 'sample_code': 'S-1'}
            ]
          }),
      'GET /api/portal/samples/4': (_) => json(<String, dynamic>{
            'data': <String, dynamic>{
              'id': 4,
              'status': 'completed',
              'results': <dynamic>[
                <String, dynamic>{'name': 'Hb', 'value': '9', 'ref_low': '12', 'ref_high': '18', 'flag': 'L'}
              ]
            }
          }),
    });
    final PortalApi api = apiFor(s);
    expect((await api.getSamples(status: 'sent_to_lab')).single.sampleCode, 'S-1');
    final LabSample d = await api.getSample('4');
    expect(d.results.single.isAbnormal, isTrue);
  });

  test('cancelAppointment posts the reason; 422 carries the server message', () async {
    int calls = 0;
    final FakeServer s = FakeServer(<String, Handler>{
      'POST /api/portal/appointments/5/cancel': (http.Request r) {
        calls++;
        expect(jsonDecode(r.body), <String, dynamic>{'reason': 'bolestan sam'});
        return json(<String, dynamic>{'message': 'Termin se više ne može otkazati putem portala. Pozovite ambulantu.'}, 422);
      },
    });
    await expectLater(
      apiFor(s).cancelAppointment('5', reason: 'bolestan sam'),
      throwsA(isA<PortalApiException>().having((PortalApiException e) => e.statusCode, 'status', 422).having((PortalApiException e) => e.message, 'message', contains('Pozovite'))),
    );
    expect(calls, 1);
  });

  test('ics is returned as text', () async {
    final FakeServer s = FakeServer(<String, Handler>{
      'GET /api/portal/appointments/5/ics': (_) => http.Response('BEGIN:VCALENDAR\nEND:VCALENDAR', 200, headers: const <String, String>{'content-type': 'text/calendar; charset=utf-8'}),
    });
    expect(await apiFor(s).getAppointmentIcs('5'), startsWith('BEGIN:VCALENDAR'));
  });

  test('document download returns raw bytes', () async {
    final FakeServer s = FakeServer(<String, Handler>{
      'GET /api/portal/documents/14/download': (_) => http.Response.bytes(<int>[37, 80, 68, 70], 200),
    });
    expect(await apiFor(s).downloadDocument('14'), <int>[37, 80, 68, 70]);
  });

  test('a 401 surfaces as unauthorized', () async {
    final FakeServer s = FakeServer(<String, Handler>{'GET /api/portal/reminders': (_) => json(<String, dynamic>{'message': 'Unauthenticated.'}, 401)});
    await expectLater(apiFor(s).getReminders(), throwsA(isA<PortalApiException>().having((PortalApiException e) => e.isUnauthorized, 'unauthorized', isTrue)));
  });

  test('reminders ask for the horizon in days', () async {
    final FakeServer s = FakeServer(<String, Handler>{
      'GET /api/portal/reminders': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'kind': 'pet_vaccination', 'subject': 'Reks', 'title': 'Bjesnoća', 'due_at': '2026-12-20', 'overdue': false}
            ]
          }),
    });
    final result = await apiFor(s).getReminders(days: 90);
    expect(result.single.subject, 'Reks');
    expect(s.requests.single.url.queryParameters['days'], '90');
  });

  test('notifications: list and mark read', () async {
    final FakeServer s = FakeServer(<String, Handler>{
      'GET /api/portal/notifications': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 'n1', 'title': 'Nalaz je spreman', 'data': <String, dynamic>{'sample_id': 4}, 'read_at': null}
            ]
          }),
      'POST /api/portal/notifications/n1/read': (_) => json(<String, dynamic>{'read': true}),
    });
    final PortalApi api = apiFor(s);
    expect((await api.getNotifications()).single.sampleId, '4');
    await api.markNotificationRead('n1');
    expect(s.requests.last.method, 'POST');
  });

  group('push devices', () {
    test('registerDevice returns true on 201 and sends token + platform', () async {
      final FakeServer s = FakeServer(<String, Handler>{
        'POST /api/portal/devices': (http.Request r) {
          expect(jsonDecode(r.body), <String, dynamic>{'token': 'x' * 30, 'platform': 'android'});
          return json(<String, dynamic>{'registered': true}, 201);
        },
      });
      expect(await apiFor(s).registerDevice(pushToken: 'x' * 30, platform: 'android'), isTrue);
    });

    test('404 push_disabled is not an error, just false', () async {
      final FakeServer s = FakeServer(<String, Handler>{'POST /api/portal/devices': (_) => json(<String, dynamic>{'code': 'push_disabled'}, 404)});
      expect(await apiFor(s).registerDevice(pushToken: 'x' * 30, platform: 'ios'), isFalse);
    });

    test('other errors still throw', () async {
      final FakeServer s = FakeServer(<String, Handler>{'POST /api/portal/devices': (_) => json(<String, dynamic>{}, 500)});
      await expectLater(apiFor(s).registerDevice(pushToken: 'x' * 30, platform: 'ios'), throwsA(isA<PortalApiException>()));
    });

    test('unregister is a DELETE with the token in the body and accepts 204', () async {
      final FakeServer s = FakeServer(<String, Handler>{
        'DELETE /api/portal/devices': (http.Request r) {
          expect(jsonDecode(r.body), <String, dynamic>{'token': 'y' * 30});
          return http.Response('', 204);
        },
      });
      await apiFor(s).unregisterDevice('y' * 30);
      expect(s.requests.single.method, 'DELETE');
    });
  });

  group('OTP login', () {
    test('sendOtp posts phone and optional practice without a token', () async {
      final FakeServer s = FakeServer(<String, Handler>{
        'POST /api/portal/auth/otp/send': (http.Request r) {
          expect(r.headers.containsKey('Authorization'), isFalse);
          expect(jsonDecode(r.body), <String, dynamic>{'phone': '+38761111222', 'practice': 'vet-sarajevo'});
          return json(<String, dynamic>{'message': 'ok'});
        },
      });
      await PortalAuthApi(client: s.client, baseUrl: testBase).sendOtp('+38761111222', practice: ' vet-sarajevo ');
    });

    test('verifyOtp returns the token and owner', () async {
      final FakeServer s = FakeServer(<String, Handler>{
        'POST /api/portal/auth/otp/verify': (_) => json(<String, dynamic>{
              'data': <String, dynamic>{
                'token': '1|abc',
                'owner': <String, dynamic>{'id': 8, 'name': 'Amra Hodžić', 'preferred_language': 'bs'}
              }
            }),
      });
      final PortalLogin login = await PortalAuthApi(client: s.client, baseUrl: testBase).verifyOtp('+38761111222', '123456');
      expect(login.token, '1|abc');
      expect(login.owner.name, 'Amra Hodžić');
    });

    test('wrong code is a 401 exception', () async {
      final FakeServer s = FakeServer(<String, Handler>{'POST /api/portal/auth/otp/verify': (_) => json(<String, dynamic>{'message': 'Nevažeći ili istekao kod.'}, 401)});
      await expectLater(PortalAuthApi(client: s.client, baseUrl: testBase).verifyOtp('1', '000000'), throwsA(isA<PortalApiException>().having((PortalApiException e) => e.isUnauthorized, 'u', isTrue)));
    });
  });
}
