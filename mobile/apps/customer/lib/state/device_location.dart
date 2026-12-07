import 'package:geolocator/geolocator.dart';

import '../api/models.dart';

/// The device's current position, used for a delivery address so stores can work out
/// distance-based fees. No maps provider is involved until one is chosen (Phase 8).
abstract interface class DeviceLocation {
  /// Null when the customer refused permission or the position is unavailable.
  Future<LatLng?> current();
}

/// Platform location services (Android fused location / iOS Core Location).
class GeolocatorLocation implements DeviceLocation {
  const GeolocatorLocation();

  @override
  Future<LatLng?> current() async {
    try {
      if (!await Geolocator.isLocationServiceEnabled()) return null;
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        return null;
      }
      final p = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 15),
        ),
      );
      double round(double v) => double.parse(v.toStringAsFixed(6));
      return LatLng(round(p.latitude), round(p.longitude));
    } on Exception {
      return null;
    }
  }
}
