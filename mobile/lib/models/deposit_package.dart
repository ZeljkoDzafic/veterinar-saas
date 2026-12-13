import 'json_util.dart';

/// Depozit za termin (`GET /portal/deposits`). Samo čitanje: uplatu i stanje vodi ambulanta.
class AppointmentDeposit {
  const AppointmentDeposit({
    required this.id,
    required this.status,
    required this.amount,
    required this.currency,
    this.service,
    this.startsAt,
    this.dueAt,
    this.refundAmount,
    this.payAtReception = false,
  });

  final String id;

  /// pending | paid | applied | refund_pending | refunded | forfeited | expired | cancelled
  final String status;
  final String amount;
  final String currency;
  final String? service;
  final DateTime? startsAt;
  final DateTime? dueAt;
  final String? refundAmount;
  final bool payAtReception;

  bool get isPending => status == 'pending';

  factory AppointmentDeposit.fromJson(Map<String, dynamic> json) => AppointmentDeposit(
        id: asString(json['id']) ?? '',
        status: asString(json['status']) ?? 'pending',
        amount: asString(json['amount']) ?? '0.00',
        currency: asString(json['currency']) ?? '',
        service: asString(json['service']),
        startsAt: asDate(json['starts_at']),
        dueAt: asDate(json['due_at']),
        refundAmount: asString(json['refund_amount']),
        payAtReception: asBool(json['pay_at_reception']),
      );
}

/// Prepaid paket usluga (`GET /portal/packages`).
class OwnerPackage {
  const OwnerPackage({
    required this.id,
    required this.name,
    required this.status,
    required this.sessionsTotal,
    required this.sessionsUsed,
    required this.sessionsLeft,
    this.expiresAt,
    this.pricePaid,
    this.currency,
  });

  final String id;
  final String name;

  /// pending_payment | active | exhausted | expired | refunded | cancelled
  final String status;
  final int sessionsTotal;
  final int sessionsUsed;
  final int sessionsLeft;
  final DateTime? expiresAt;
  final String? pricePaid;
  final String? currency;

  factory OwnerPackage.fromJson(Map<String, dynamic> json) {
    final int total = asInt(json['sessions_total']) ?? 0;
    final int used = asInt(json['sessions_used']) ?? 0;
    return OwnerPackage(
      id: asString(json['id']) ?? '',
      name: asString(json['name']) ?? '',
      status: asString(json['status']) ?? 'active',
      sessionsTotal: total,
      sessionsUsed: used,
      sessionsLeft: asInt(json['sessions_left']) ?? (total - used).clamp(0, total),
      expiresAt: asDate(json['expires_at']),
      pricePaid: asString(json['price_paid']),
      currency: asString(json['currency']),
    );
  }
}
