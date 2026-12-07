// JSON shapes of the Driver app API (API_DOCUMENTATION.md §3.5).
typedef Json = Map<String, dynamic>;

class Money {
  const Money({required this.amount, required this.currency, required this.formatted});
  factory Money.fromJson(Json j) =>
      Money(amount: j['amount'] as int, currency: j['currency'] as String, formatted: j['formatted'] as String);
  static Money? maybe(Object? j) => j == null ? null : Money.fromJson(j as Json);

  final int amount;
  final String currency;
  final String formatted;
}

class LatLng {
  const LatLng(this.lat, this.lng);
  static LatLng? maybe(Object? j) =>
      j == null ? null : LatLng(((j as Json)['lat'] as num).toDouble(), (j['lng'] as num).toDouble());
  final double lat;
  final double lng;
}

/// Localized name map from the API ({ps, fa, en}); picks the locale, then English.
String pickName(Object? names, String locale) {
  if (names is! Map) return '';
  return (names[locale] ?? names['en'] ?? names.values.firstOrNull ?? '') as String;
}

class OtpRequested {
  const OtpRequested({required this.resendAfter});
  factory OtpRequested.fromJson(Json j) => OtpRequested(resendAfter: j['resend_after'] as int);
  final int resendAfter;
}

class AuthSession {
  const AuthSession({required this.token, required this.phone});
  factory AuthSession.fromJson(Json j) =>
      AuthSession(token: j['token'] as String, phone: (j['user'] as Json)['phone'] as String);
  final String token;
  final String phone;
}

/// Who I am in the Driver app: a TolBazar driver, a store's driver, or both.
class DriverMe {
  const DriverMe({this.platform, this.stores = const []});
  factory DriverMe.fromJson(Json j) => DriverMe(
    platform: j['platform'] == null ? null : PlatformProfile.fromJson(j['platform'] as Json),
    stores: [for (final v in (j['vendor'] as List? ?? const [])) StoreDriver.fromJson(v as Json)],
  );
  final PlatformProfile? platform;
  final List<StoreDriver> stores;

  bool get isPlatform => platform != null;
}

class PlatformProfile {
  const PlatformProfile({required this.status, required this.online, required this.vehicleType});
  factory PlatformProfile.fromJson(Json j) => PlatformProfile(
    status: j['status'] as String,
    online: j['availability'] == 'online',
    vehicleType: j['vehicle_type'] as String,
  );
  final String status;
  final bool online;
  final String vehicleType;

  bool get approved => status == 'approved';
}

class StoreDriver {
  const StoreDriver({required this.uuid, required this.businessName});
  factory StoreDriver.fromJson(Json j) =>
      StoreDriver(uuid: j['uuid'] as String, businessName: (j['business'] as Json?)?['display_name']);
  final String uuid;
  final Object? businessName;
}

class Offer {
  const Offer({
    required this.uuid,
    required this.expiresAt,
    required this.toPickupM,
    required this.tripM,
    required this.storeName,
    required this.dropoffProvince,
    required this.earning,
    required this.cash,
  });
  factory Offer.fromJson(Json j) {
    final job = j['job'] as Json;
    return Offer(
      uuid: j['uuid'] as String,
      expiresAt: DateTime.parse(j['expires_at'] as String),
      toPickupM: j['distance_to_pickup_m'] as int,
      tripM: job['distance_m'] as int,
      storeName: (job['store'] as Json)['name'],
      dropoffProvince: ((job['dropoff'] as Json)['province'] as Json?)?['name'] as String?,
      earning: Money.fromJson(job['earning'] as Json),
      cash: Money.fromJson(job['cash_to_collect'] as Json),
    );
  }
  final String uuid;
  final DateTime expiresAt;
  final int toPickupM;
  final int tripM;
  final Object? storeName;
  final String? dropoffProvince;
  final Money earning;
  final Money cash;
}

class Job {
  const Job({
    required this.uuid,
    required this.mode,
    required this.status,
    required this.number,
    required this.storeName,
    required this.storeAddress,
    required this.storePhone,
    required this.pickup,
    required this.recipientName,
    required this.recipientPhone,
    required this.landmark,
    required this.addressLine,
    required this.dropoff,
    required this.distanceM,
    required this.cash,
    required this.earning,
    required this.codeAttemptsLeft,
  });
  factory Job.fromJson(Json j) {
    final store = j['store'] as Json;
    final drop = j['dropoff'] as Json;
    return Job(
      uuid: j['uuid'] as String,
      mode: j['mode'] as String,
      status: j['status'] as String,
      number: (j['vendor_order'] as Json?)?['number'] as String? ?? '',
      storeName: store['name'],
      storeAddress: store['address'] as String?,
      storePhone: store['phone'] as String?,
      pickup: LatLng.maybe(store['location']),
      recipientName: drop['recipient_name'] as String?,
      recipientPhone: drop['recipient_phone'] as String?,
      landmark: drop['landmark'] as String?,
      addressLine: drop['address_line'] as String?,
      dropoff: LatLng.maybe(drop['location']),
      distanceM: j['distance_m'] as int,
      cash: Money.fromJson(j['cash_to_collect'] as Json),
      earning: Money.maybe(j['earning']),
      codeAttemptsLeft: j['code_attempts_left'] as int?,
    );
  }
  final String uuid;
  final String mode;
  final String status;
  final String number;
  final Object? storeName;
  final String? storeAddress;
  final String? storePhone;
  final LatLng? pickup;
  final String? recipientName;
  final String? recipientPhone;
  final String? landmark;
  final String? addressLine;
  final LatLng? dropoff;
  final int distanceM;
  final Money cash;
  final Money? earning;
  final int? codeAttemptsLeft;

  bool get live => const ['assigned', 'picked_up'].contains(status);
}

class Earnings {
  const Earnings({required this.items, required this.totals});
  factory Earnings.fromJson(Json j) => Earnings(
    items: [for (final e in j['data'] as List) EarningItem.fromJson(e as Json)],
    totals: [for (final t in (j['meta'] as Json)['totals'] as List) EarningTotal.fromJson(t as Json)],
  );
  final List<EarningItem> items;
  final List<EarningTotal> totals;
}

class EarningItem {
  const EarningItem({required this.net, required this.cash, required this.createdAt});
  factory EarningItem.fromJson(Json j) => EarningItem(
    net: Money.fromJson(j['net'] as Json),
    cash: Money.fromJson(j['cash_collected'] as Json),
    createdAt: DateTime.parse(j['created_at'] as String),
  );
  final Money net;
  final Money cash;
  final DateTime createdAt;
}

class EarningTotal {
  const EarningTotal({required this.status, required this.jobs, required this.net, required this.cash});
  factory EarningTotal.fromJson(Json j) => EarningTotal(
    status: j['status'] as String,
    jobs: j['jobs'] as int,
    net: Money.fromJson(j['net'] as Json),
    cash: Money.fromJson(j['cash_collected'] as Json),
  );
  final String status;
  final int jobs;
  final Money net;
  final Money cash;
}
