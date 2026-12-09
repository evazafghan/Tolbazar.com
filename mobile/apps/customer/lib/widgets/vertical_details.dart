import 'package:flutter/material.dart';
import 'package:intl/intl.dart' show NumberFormat;
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n/app_localizations.dart';
import '../screens/signin_screen.dart';
import 'scope.dart';

/// Real estate, vehicle or handicraft details (RATING_SYSTEM.md Part B).
class VerticalDetailsCard extends StatelessWidget {
  const VerticalDetailsCard({super.key, required this.details});
  final VerticalDetails details;

  static String title(AppLocalizations l, String vertical) =>
      switch (vertical) {
        'real_estate' => l.vertical_title_real_estate,
        'vehicles' => l.vertical_title_vehicles,
        _ => l.vertical_title_handicrafts,
      };

  List<(String, String)> _rows(BuildContext context) {
    final l = context.l10n;
    String n(int v) => context.digits(v);
    // Areas and distances with thousands separators.
    String big(int v) =>
        context.digits(NumberFormat.decimalPattern('en').format(v));
    String yesNo(bool v) => v ? l.vertical_yes : l.vertical_no;
    return switch (details) {
      PropertyDetails d => [
        (
          l.vertical_purpose,
          d.purpose == 'rent'
              ? l.vertical_purposeValue_rent
              : l.vertical_purposeValue_sale,
        ),
        (
          l.vertical_propertyType,
          switch (d.propertyType) {
            'house' => l.vertical_propertyTypeValue_house,
            'apartment' => l.vertical_propertyTypeValue_apartment,
            'land' => l.vertical_propertyTypeValue_land,
            'shop' => l.vertical_propertyTypeValue_shop,
            'office' => l.vertical_propertyTypeValue_office,
            _ => l.vertical_propertyTypeValue_other,
          },
        ),
        (l.vertical_area, l.vertical_areaValue(big(d.areaM2))),
        if (d.rooms != null) (l.vertical_rooms, n(d.rooms!)),
        if (d.floor != null) (l.vertical_floor, n(d.floor!)),
        (
          l.vertical_deed,
          switch ((d.hasDeed, d.deedType)) {
            (true, 'sharia') => l.vertical_deedValue_sharia,
            (true, 'customary') => l.vertical_deedValue_customary,
            (true, 'other') => l.vertical_deedValue_other,
            (true, _) => l.vertical_yes,
            _ => l.vertical_noDeed,
          },
        ),
        if (d.features.isNotEmpty)
          (
            l.vertical_features,
            d.features.map((f) => _feature(l, f)).join('، '),
          ),
      ],
      VehicleDetails d => [
        (l.vertical_make, d.make),
        (l.vertical_model, d.model),
        (l.vertical_year, n(d.year)),
        if (d.mileageKm != null)
          (l.vertical_mileage, l.vertical_mileageValue(big(d.mileageKm!))),
        (
          l.vertical_fuel,
          switch (d.fuel) {
            'diesel' => l.vertical_fuelValue_diesel,
            'hybrid' => l.vertical_fuelValue_hybrid,
            'electric' => l.vertical_fuelValue_electric,
            'lpg' => l.vertical_fuelValue_lpg,
            'cng' => l.vertical_fuelValue_cng,
            _ => l.vertical_fuelValue_petrol,
          },
        ),
        (
          l.vertical_transmission,
          d.transmission == 'manual'
              ? l.vertical_transmissionValue_manual
              : l.vertical_transmissionValue_automatic,
        ),
        if (d.plateProvince != null) (l.vertical_plate, d.plateProvince!),
        (l.vertical_customs, yesNo(d.customsCleared)),
      ],
      HandicraftDetails d => [
        if (d.originProvince != null) (l.vertical_origin, d.originProvince!),
        if (d.artisanName != null) (l.vertical_artisan, d.artisanName!),
        (l.vertical_materials, d.materials.join('، ')),
        if (d.technique != null) (l.vertical_technique, d.technique!),
        (l.vertical_handmade, yesNo(true)),
      ],
    };
  }

  static String _feature(AppLocalizations l, String f) => switch (f) {
    'water' => l.vertical_feature_water,
    'electricity' => l.vertical_feature_electricity,
    'solar' => l.vertical_feature_solar,
    'generator' => l.vertical_feature_generator,
    'well' => l.vertical_feature_well,
    'parking' => l.vertical_feature_parking,
    'garden' => l.vertical_feature_garden,
    'furnished' => l.vertical_feature_furnished,
    'heating' => l.vertical_feature_heating,
    'basement' => l.vertical_feature_basement,
    'balcony' => l.vertical_feature_balcony,
    'security' => l.vertical_feature_security,
    _ => f,
  };

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Card(
      key: const Key('vertical-details'),
      margin: const EdgeInsetsDirectional.only(top: TbSpace.s3),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s3),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Semantics(
              header: true,
              child: Text(
                title(context.l10n, details.vertical),
                style: t.titleMedium,
              ),
            ),
            const SizedBox(height: TbSpace.s2),
            for (final (label, value) in _rows(context))
              Padding(
                padding: const EdgeInsetsDirectional.only(bottom: TbSpace.s1),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      flex: 2,
                      child: Text(
                        label,
                        style: t.bodySmall?.copyWith(
                          color: TbColors.textMutedStrong,
                        ),
                      ),
                    ),
                    Expanded(flex: 3, child: Text(value, style: t.bodyMedium)),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Enquiry-only products (vehicles, real estate): no cart; signed-in customers
/// see the store phone numbers instead.
class ContactStore extends StatefulWidget {
  const ContactStore({super.key, required this.productUuid});
  final String productUuid;

  @override
  State<ContactStore> createState() => _ContactStoreState();
}

class _ContactStoreState extends State<ContactStore> {
  List<StoreContact>? _stores;
  bool _busy = false;

  Future<void> _load() async {
    final session = context.readSession;
    if (!session.signedIn) {
      await SignInScreen.open(context);
      if (!session.signedIn || !mounted) return;
    }
    setState(() => _busy = true);
    try {
      final stores = await session.api.productContact(widget.productUuid);
      if (mounted) setState(() => _stores = stores);
    } on ApiException catch (e) {
      if (mounted) context.toast(context.errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final stores = _stores;
    return Column(
      key: const Key('contact-store'),
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(l.vertical_enquiry, style: t.bodyMedium),
        const SizedBox(height: TbSpace.s2),
        if (stores == null)
          FilledButton.icon(
            key: const Key('contact-store-button'),
            onPressed: _busy ? null : _load,
            icon: const Icon(Icons.phone_outlined),
            label: Text(_busy ? l.vertical_contactLoading : l.vertical_contact),
          )
        else
          for (final s in stores)
            ListTile(
              key: Key('store-phone-${s.slug}'),
              leading: const Icon(Icons.phone),
              title: Text(l.vertical_call(s.name ?? s.slug)),
              // Phone numbers read left to right in every locale.
              subtitle: s.phone == null
                  ? Text(l.vertical_noPhone)
                  : Directionality(
                      textDirection: TextDirection.ltr,
                      child: SelectableText(s.phone!, style: t.titleMedium),
                    ),
            ),
      ],
    );
  }
}
