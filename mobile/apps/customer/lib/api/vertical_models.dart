// Vertical details (RATING_SYSTEM.md Part B): real estate, vehicles and handicrafts.
// They mirror `verticalDetails` and `productContact` in web/packages/api-client/src/schemas.ts.
import 'models.dart';

sealed class VerticalDetails {
  const VerticalDetails();

  /// `real_estate`, `vehicles` or `handicrafts`.
  String get vertical;

  static VerticalDetails? maybe(Object? j) {
    if (j == null) return null;
    final m = j as Json;
    return switch (m['vertical']) {
      'real_estate' => PropertyDetails.fromJson(m),
      'vehicles' => VehicleDetails.fromJson(m),
      'handicrafts' => HandicraftDetails.fromJson(m),
      _ => null,
    };
  }
}

class PropertyDetails extends VerticalDetails {
  const PropertyDetails({
    required this.purpose,
    required this.propertyType,
    required this.areaM2,
    this.rooms,
    this.floor,
    required this.hasDeed,
    this.deedType,
    required this.features,
  });
  factory PropertyDetails.fromJson(Json j) => PropertyDetails(
    purpose: j['purpose'] as String,
    propertyType: j['property_type'] as String,
    areaM2: j['area_m2'] as int,
    rooms: j['rooms'] as int?,
    floor: j['floor'] as int?,
    hasDeed: j['has_deed'] as bool,
    deedType: j['deed_type'] as String?,
    features: [for (final f in j['features'] as List) f as String],
  );
  @override
  String get vertical => 'real_estate';
  final String purpose;
  final String propertyType;
  final int areaM2;
  final int? rooms;
  final int? floor;
  final bool hasDeed;
  final String? deedType;
  final List<String> features;
}

class VehicleDetails extends VerticalDetails {
  const VehicleDetails({
    required this.make,
    required this.model,
    required this.year,
    this.mileageKm,
    required this.fuel,
    required this.transmission,
    this.plateProvince,
    required this.customsCleared,
  });
  factory VehicleDetails.fromJson(Json j) => VehicleDetails(
    make: j['make'] as String,
    model: j['model'] as String,
    year: j['year'] as int,
    mileageKm: j['mileage_km'] as int?,
    fuel: j['fuel'] as String,
    transmission: j['transmission'] as String,
    plateProvince: j['plate_province'] as String?,
    customsCleared: j['customs_cleared'] as bool,
  );
  @override
  String get vertical => 'vehicles';
  final String make;
  final String model;
  final int year;
  final int? mileageKm;
  final String fuel;
  final String transmission;
  final String? plateProvince;
  final bool customsCleared;
}

class HandicraftDetails extends VerticalDetails {
  const HandicraftDetails({
    this.originProvince,
    this.artisanName,
    required this.materials,
    this.technique,
  });
  factory HandicraftDetails.fromJson(Json j) => HandicraftDetails(
    originProvince: j['origin_province'] as String?,
    artisanName: j['artisan_name'] as String?,
    materials: [for (final m in j['materials'] as List) m as String],
    technique: j['technique'] as String?,
  );
  @override
  String get vertical => 'handicrafts';
  final String? originProvince;
  final String? artisanName;
  final List<String> materials;
  final String? technique;
}

/// `GET /products/{uuid}/contact`: phone numbers of the stores selling an
/// enquiry-only product (signed-in customers only).
class StoreContact {
  const StoreContact({
    required this.uuid,
    required this.slug,
    this.name,
    this.phone,
  });
  factory StoreContact.fromJson(Json j) => StoreContact(
    uuid: j['uuid'] as String,
    slug: j['slug'] as String,
    name: j['name'] as String?,
    phone: j['phone'] as String?,
  );
  final String uuid;
  final String slug;
  final String? name;
  final String? phone;
}
