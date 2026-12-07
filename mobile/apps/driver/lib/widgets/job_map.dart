import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart' as ll;
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import 'scope.dart';

/// Store and drop-off on OpenStreetMap tiles (ADR-12). Tests turn the tiles off with
/// [JobMap.tilesEnabled] so no network is used.
class JobMap extends StatelessWidget {
  const JobMap({super.key, this.pickup, this.dropoff});

  static bool tilesEnabled = true;
  static const tileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

  final LatLng? pickup;
  final LatLng? dropoff;

  @override
  Widget build(BuildContext context) {
    final points = [
      for (final p in [pickup, dropoff])
        if (p != null) ll.LatLng(p.lat, p.lng),
    ];
    if (points.isEmpty) return const SizedBox.shrink();
    final fit = points.length == 1
        ? MapOptions(initialCenter: points.first, initialZoom: 15)
        : MapOptions(
            initialCameraFit: CameraFit.coordinates(coordinates: points, padding: const EdgeInsets.all(TbSpace.s6)),
          );
    Marker marker(LatLng? p, IconData icon, Color color) => Marker(
      point: ll.LatLng(p!.lat, p.lng),
      width: 36,
      height: 36,
      child: Icon(icon, color: color, size: 36),
    );
    return Semantics(
      label: context.l10n.driver_job_map,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(TbRadius.md),
        child: SizedBox(
          height: 200,
          child: FlutterMap(
            options: fit,
            children: [
              if (tilesEnabled)
                TileLayer(urlTemplate: tileUrl, userAgentPackageName: 'com.tolbazar.driver')
              else
                const ColoredBox(color: TbColors.background),
              MarkerLayer(
                markers: [
                  if (pickup != null) marker(pickup, Icons.storefront, TbColors.primaryDark),
                  if (dropoff != null) marker(dropoff, Icons.location_on, TbColors.danger),
                ],
              ),
              // Required attribution for OpenStreetMap tiles (a proper name, not translated).
              const Align(
                alignment: AlignmentDirectional.bottomEnd,
                child: ColoredBox(
                  color: TbColors.surface,
                  child: Padding(
                    padding: EdgeInsetsDirectional.symmetric(horizontal: TbSpace.s1),
                    child: Text('© OpenStreetMap', textDirection: TextDirection.ltr, style: TextStyle(fontSize: 11)),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
