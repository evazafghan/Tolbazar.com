import 'dart:async';

import 'package:flutter/widgets.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import 'device_location.dart';
import 'session_storage.dart';

/// App-wide state: language, sign-in, who I am, online status, and the background work
/// while the app is open: position reports (about every 10 s on a job, 60 s online and
/// idle) and offer polling every 5 s while online (DELIVERY_ENGINE.md §6–7).
class DriverSession extends ChangeNotifier {
  DriverSession({
    required this._api,
    required this._storage,
    required this.platform,
    this.location = const GeolocatorLocation(),
    this.timers = true,
  });

  static const supportedLocales = [Locale('ps'), Locale('fa'), Locale('en')];
  static const _kLocale = 'locale', _kToken = 'token', _kPhone = 'phone';
  static const offerPoll = Duration(seconds: 5);
  static const jobReport = Duration(seconds: 10);
  static const idleReport = Duration(seconds: 60);

  final SessionStorage _storage;
  final String platform;
  final DeviceLocation location;

  /// False in widget tests: background timers are driven by hand there.
  final bool timers;

  ApiClient _api;
  Locale _locale = const Locale('ps');
  String? _phone;
  DriverMe? _me;
  bool _online = false;
  List<Offer> _offers = const [];
  List<Job> _jobs = const [];
  Timer? _offerTimer;
  Timer? _locationTimer;
  DateTime? _lastReport;

  ApiClient get api => _api;
  Locale get locale => _locale;
  bool get signedIn => _api.token != null;
  String? get phone => _phone;
  DriverMe? get me => _me;
  bool get online => _online;
  List<Offer> get offers => _offers;
  List<Job> get jobs => _jobs;
  bool get onJob => _jobs.any((j) => j.live);

  Future<void> load(Locale? deviceLocale) async {
    final saved = await _storage.read(_kLocale);
    final device = deviceLocale?.languageCode;
    final code = saved ?? (supportedLocales.any((l) => l.languageCode == device) ? device! : 'ps');
    _locale = Locale(code);
    _api = _api.copyWith(locale: code, token: await _storage.read(_kToken));
    _phone = await _storage.read(_kPhone);
    notifyListeners();
    if (signedIn) await refresh();
  }

  Future<void> setLocale(Locale locale) async {
    _locale = locale;
    _api = _api.copyWith(locale: locale.languageCode);
    await _storage.write(_kLocale, locale.languageCode);
    notifyListeners();
  }

  Future<OtpRequested> requestCode(String phone) => _api.requestOtp(phone);

  /// Signs in to the Driver app. Accounts that are not drivers get DRIVER_NOT_APPROVED.
  Future<void> signIn(String phone, String code) async {
    final s = await _api.verifyOtp(phone, code, platform: platform);
    _api = _api.copyWith(token: s.token);
    _phone = s.phone;
    await _storage.write(_kToken, s.token);
    await _storage.write(_kPhone, s.phone);
    notifyListeners();
    await refresh();
  }

  Future<void> signOut() async {
    try {
      if (_online) await _api.setOnline(false);
      await _api.logout();
    } on ApiException {
      // The token is forgotten locally either way.
    }
    _stopTimers();
    _api = _api.copyWith(clearToken: true);
    _me = null;
    _online = false;
    _offers = const [];
    _jobs = const [];
    await _storage.write(_kToken, null);
    await _storage.write(_kPhone, null);
    notifyListeners();
  }

  /// Reloads profile, jobs and (when online) offers. A revoked token signs out.
  Future<void> refresh() async {
    try {
      _me = await _api.me();
      _online = _me!.platform?.online ?? false;
      _jobs = await _api.jobs();
      _offers = _online && (_me!.platform?.approved ?? false) ? await _api.offers() : const [];
    } on ApiException catch (e) {
      if (e.status == 401) {
        await signOut();
        return;
      }
      rethrow;
    } finally {
      _schedule();
      notifyListeners();
    }
  }

  /// Going online needs a fresh position: it is reported first.
  Future<void> setOnline(bool online) async {
    if (online) {
      final sent = await reportLocation(force: true);
      if (!sent) throw const ApiException(409, 'LOCATION_REQUIRED');
    }
    _online = await _api.setOnline(online);
    if (!_online) _offers = const [];
    _schedule();
    notifyListeners();
    if (_online) await pollOffers();
  }

  Future<void> pollOffers() async {
    if (!_online) return;
    try {
      _offers = await _api.offers();
      notifyListeners();
    } on ApiException {
      // Next poll tries again.
    }
  }

  /// Sends the current position. Returns false when the device has none (permission refused).
  Future<bool> reportLocation({bool force = false}) async {
    final due = onJob ? jobReport : idleReport;
    final now = DateTime.now();
    if (!force && _lastReport != null && now.difference(_lastReport!) < due - const Duration(seconds: 1)) {
      return true;
    }
    final p = await location.current();
    if (p == null) return false;
    try {
      await _api.sendLocations([(at: p.at, time: now, accuracy: p.accuracy)]);
      _lastReport = now;
      return true;
    } on ApiException {
      return false;
    }
  }

  Future<Job> accept(Offer offer) async {
    try {
      final job = await _api.acceptOffer(offer.uuid);
      _jobs = [job, ..._jobs.where((j) => j.uuid != job.uuid)];
      return job;
    } finally {
      _offers = _offers.where((o) => o.uuid != offer.uuid).toList();
      _schedule();
      notifyListeners();
    }
  }

  Future<void> decline(Offer offer) async {
    _offers = _offers.where((o) => o.uuid != offer.uuid).toList();
    notifyListeners();
    try {
      await _api.rejectOffer(offer.uuid);
    } on ApiException {
      // Expired or taken already: nothing to undo.
    }
  }

  /// Keeps the job list in step after an action on the job screen.
  void updateJob(Job job) {
    _jobs = [
      for (final j in _jobs)
        if (j.uuid == job.uuid) job else j,
    ].where((j) => j.live).toList();
    _schedule();
    notifyListeners();
  }

  void _schedule() {
    if (!timers) return;
    final wantOffers = signedIn && _online;
    if (wantOffers && _offerTimer == null) {
      _offerTimer = Timer.periodic(offerPoll, (_) => pollOffers());
    } else if (!wantOffers) {
      _offerTimer?.cancel();
      _offerTimer = null;
    }
    final wantLocation = signedIn && (_online || onJob);
    _locationTimer?.cancel();
    _locationTimer = wantLocation ? Timer.periodic(onJob ? jobReport : idleReport, (_) => reportLocation()) : null;
  }

  void _stopTimers() {
    _offerTimer?.cancel();
    _locationTimer?.cancel();
    _offerTimer = null;
    _locationTimer = null;
  }

  @override
  void dispose() {
    _stopTimers();
    super.dispose();
  }
}
