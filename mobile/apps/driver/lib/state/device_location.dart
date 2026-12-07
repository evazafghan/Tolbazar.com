import 'package:geolocator/geolocator.dart';

import '../api/models.dart';

/// The device's position, reported to TolBazar while online or on a delivery
/// (DELIVERY_ENGINE.md §6). Foreground only in v1.
abstract interface class DeviceLocation {
  /// Null when permission was refused or no position is available.
  Future<({LatLng at, int? accuracy})?> current();
}

class GeolocatorLocation implements DeviceLocation {
  const GeolocatorLocation();

  @override
  Future<({LatLng at, int? accuracy})?> current() async {
    try {
      if (!await Geolocator.isLocationServiceEnabled()) return null;
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied || permission == LocationPermission.deniedForever) {
        return null;
      }
      final p = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(accuracy: LocationAccuracy.high, timeLimit: Duration(seconds: 15)),
      );
      double round(double v) => double.parse(v.toStringAsFixed(6));
      return (at: LatLng(round(p.latitude), round(p.longitude)), accuracy: p.accuracy.round());
    } on Exception {
      return null;
    }
  }
}
