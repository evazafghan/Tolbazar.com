// Stars response models (/api/v1/me/stars, /stars/rewards, /me/coupons). Stars are loyalty
// points, not ratings. They mirror the web contract (web/packages/api-client/src/schemas.ts,
// Stars section) and are tested against the same responses recorded from the real API.
import 'models.dart';

class StarsWallet {
  const StarsWallet({
    required this.available,
    required this.pending,
    required this.totalEarned,
    required this.totalRedeemed,
    required this.totalExpired,
    required this.frozen,
    this.expiringStars,
    this.expiringAt,
  });
  factory StarsWallet.fromJson(Json j) {
    final e = j['expiring_soon'] as Json?;
    return StarsWallet(
      available: j['available'] as int,
      pending: j['pending'] as int,
      totalEarned: j['total_earned'] as int,
      totalRedeemed: j['total_redeemed'] as int,
      totalExpired: j['total_expired'] as int,
      frozen: j['frozen'] as bool,
      expiringStars: e?['stars'] as int?,
      expiringAt: e == null ? null : DateTime.parse(e['first_at'] as String),
    );
  }
  final int available;
  final int pending;
  final int totalEarned;
  final int totalRedeemed;
  final int totalExpired;
  final bool frozen;

  /// Stars that expire soon, and when the first of them do (null: none soon).
  final int? expiringStars;
  final DateTime? expiringAt;
}

/// earn, redeem, expire, admin_award, admin_deduction, refund_reversal, promo_bonus.
typedef StarTransactionType = String;

class StarTransaction {
  const StarTransaction({
    required this.uuid,
    required this.type,
    required this.stars,
    required this.status,
    this.availableAt,
    this.note,
    required this.createdAt,
  });
  factory StarTransaction.fromJson(Json j) => StarTransaction(
    uuid: j['uuid'] as String,
    type: j['type'] as String,
    stars: j['stars'] as int,
    status: j['status'] as String,
    availableAt: j['available_at'] == null
        ? null
        : DateTime.parse(j['available_at'] as String),
    note: j['note'] as String?,
    createdAt: DateTime.parse(j['created_at'] as String),
  );
  final String uuid;
  final StarTransactionType type;

  /// Signed: positive credits, negative debits.
  final int stars;

  /// pending, available, void.
  final String status;
  final DateTime? availableAt;

  /// Only on admin awards and deductions.
  final String? note;
  final DateTime createdAt;
}

class StarTransactionPage {
  const StarTransactionPage({required this.data, this.nextCursor});
  factory StarTransactionPage.fromJson(Json j) => StarTransactionPage(
    data: [
      for (final t in j['data'] as List) StarTransaction.fromJson(t as Json),
    ],
    nextCursor: (j['meta'] as Json)['next_cursor'] as String?,
  );
  final List<StarTransaction> data;
  final String? nextCursor;
}

class StarReward {
  const StarReward({
    required this.uuid,
    this.name,
    this.description,
    required this.costStars,
    required this.value,
    required this.minOrder,
    required this.validDays,
    required this.inStock,
  });
  factory StarReward.fromJson(Json j) => StarReward(
    uuid: j['uuid'] as String,
    name: j['name'] as String?,
    description: j['description'] as String?,
    costStars: j['cost_stars'] as int,
    value: Money.fromJson(j['value'] as Json),
    minOrder: Money.fromJson(j['min_order'] as Json),
    validDays: j['valid_days'] as int,
    inStock: j['in_stock'] as bool,
  );
  final String uuid;
  final String? name;
  final String? description;
  final int costStars;
  final Money value;
  final Money minOrder;
  final int validDays;
  final bool inStock;
}

class Coupon {
  const Coupon({
    required this.uuid,
    required this.code,
    this.name,
    required this.value,
    required this.minOrder,
    required this.status,
    required this.expiresAt,
    this.usedAt,
  });
  factory Coupon.fromJson(Json j) => Coupon(
    uuid: j['uuid'] as String,
    code: j['code'] as String,
    name: j['name'] as String?,
    value: Money.fromJson(j['value'] as Json),
    minOrder: Money.fromJson(j['min_order'] as Json),
    status: j['status'] as String,
    expiresAt: DateTime.parse(j['expires_at'] as String),
    usedAt: j['used_at'] == null
        ? null
        : DateTime.parse(j['used_at'] as String),
  );
  final String uuid;
  final String code;
  final String? name;
  final Money value;
  final Money minOrder;

  /// issued, used, expired.
  final String status;
  final DateTime expiresAt;
  final DateTime? usedAt;
}

class StarRedemption {
  const StarRedemption({
    required this.uuid,
    required this.stars,
    required this.coupon,
  });
  factory StarRedemption.fromJson(Json j) => StarRedemption(
    uuid: j['uuid'] as String,
    stars: j['stars'] as int,
    coupon: Coupon.fromJson(j['coupon'] as Json),
  );
  final String uuid;
  final int stars;
  final Coupon coupon;
}
