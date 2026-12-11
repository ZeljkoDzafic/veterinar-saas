import 'json_util.dart';

/// Jedna linija karence (meso, mlijeko ili jaja) sa datumom isteka.
class WithdrawalLine {
  const WithdrawalLine({this.until, required this.active, this.daysLeft});

  final DateTime? until;
  final bool active;

  /// Dani koje je SERVER izračunao u trenutku odgovora; klijent ih preračunava lokalno
  /// ([daysRemaining]) da prikaz ostane tačan i kad je odgovor star.
  final int? daysLeft;

  static WithdrawalLine? tryParse(Object? json) {
    if (json is! Map<String, dynamic>) return null;
    return WithdrawalLine(
      until: asDate(json['until']),
      active: asBool(json['active']),
      daysLeft: asInt(json['days_left']),
    );
  }

  /// Preostalo kalendarskih dana do isteka u lokalnom vremenu; 0 kad je istekla; `null` bez datuma.
  /// Ako datum nedostaje a server je poslao `days_left`, koristi se on.
  int? daysRemaining(DateTime now) {
    final DateTime? u = until;
    if (u == null) return daysLeft;
    final DateTime local = u.toLocal();
    if (!now.isBefore(local)) return 0;
    final int d = daysBetween(now, local);
    return d < 1 ? 1 : d;
  }

  bool isActiveAt(DateTime now) => until != null ? now.isBefore(until!.toLocal()) : active;
}

/// Karenca po jednoj potvrdi primjene preparata (`GET /portal/withdrawals`).
class Withdrawal {
  const Withdrawal({
    required this.id,
    this.farmId,
    this.herdId,
    this.productName,
    this.administeredAt,
    this.meat,
    this.milk,
    this.eggs,
    required this.active,
    this.ruleVersionVerified,
    this.notes,
  });

  final String id;
  final String? farmId;
  final String? herdId;
  final String? productName;
  final DateTime? administeredAt;
  final WithdrawalLine? meat;
  final WithdrawalLine? milk;
  final WithdrawalLine? eggs;
  final bool active;
  final String? ruleVersionVerified;
  final String? notes;

  factory Withdrawal.fromJson(Map<String, dynamic> json) => Withdrawal(
        id: asString(json['id']) ?? '',
        farmId: asString(json['farm_id']),
        herdId: asString(json['farm_herd_id']),
        productName: asString(json['product_name']),
        administeredAt: asDate(json['administered_at']),
        meat: WithdrawalLine.tryParse(json['meat']),
        milk: WithdrawalLine.tryParse(json['milk']),
        eggs: WithdrawalLine.tryParse(json['eggs']),
        active: asBool(json['active']),
        ruleVersionVerified: asString(json['rule_version_verified']),
        notes: asString(json['notes']),
      );

  List<WithdrawalLine> get lines => <WithdrawalLine?>[meat, milk, eggs].whereType<WithdrawalLine>().toList();

  bool isActiveAt(DateTime now) => lines.any((WithdrawalLine l) => l.isActiveAt(now));

  /// Najkasniji datum isteka među aktivnim linijama (kad se smije prodavati SVE).
  DateTime? latestUntil(DateTime now) {
    DateTime? latest;
    for (final WithdrawalLine l in lines) {
      if (l.until != null && l.isActiveAt(now) && (latest == null || l.until!.isAfter(latest))) latest = l.until;
    }
    return latest;
  }
}

/// Odgovor `/portal/withdrawals`: redovi + napomena "pomoć, ne pravni savjet" sa servera.
class WithdrawalList {
  const WithdrawalList({required this.items, this.disclaimer});

  final List<Withdrawal> items;
  final String? disclaimer;

  factory WithdrawalList.fromJson(Map<String, dynamic> json) =>
      WithdrawalList(items: dataList(json).map(Withdrawal.fromJson).toList(), disclaimer: asString(json['disclaimer']));
}
