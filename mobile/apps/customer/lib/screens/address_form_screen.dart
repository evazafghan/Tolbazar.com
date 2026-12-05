import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/scope.dart';

/// New delivery address. The location comes from the device; stores use it for
/// distance-based delivery fees. Closes with the saved [Address].
class AddressFormScreen extends StatefulWidget {
  const AddressFormScreen({super.key, required this.provinces});
  final List<Province> provinces;

  static Future<Address?> open(
    BuildContext context,
    List<Province> provinces,
  ) => Navigator.of(context).push<Address>(
    MaterialPageRoute(
      builder: (_) => AddressFormScreen(provinces: provinces),
      fullscreenDialog: true,
    ),
  );

  @override
  State<AddressFormScreen> createState() => _AddressFormScreenState();
}

enum _Geo { none, locating, denied, set }

class _AddressFormScreenState extends State<AddressFormScreen> {
  final _label = TextEditingController();
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _landmark = TextEditingController();
  final _line = TextEditingController();
  String? _province;
  LatLng? _location;
  _Geo _geo = _Geo.none;
  String? _error;
  bool _saving = false;

  @override
  void dispose() {
    for (final c in [_label, _name, _phone, _landmark, _line]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _locate() async {
    setState(() => _geo = _Geo.locating);
    final at = await context.readSession.location.current();
    if (!mounted) return;
    setState(() {
      _location = at;
      _geo = at == null ? _Geo.denied : _Geo.set;
    });
  }

  Future<void> _save() async {
    final l = context.l10n;
    String text(TextEditingController c) => c.text.trim();
    if (_location == null) {
      return setState(() => _error = l.address_locationRequired);
    }
    if (text(_name).length < 2 ||
        text(_phone).isEmpty ||
        _province == null ||
        text(_landmark).length < 3) {
      return setState(() => _error = l.error_VALIDATION_FAILED);
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final saved = await context.readSession.api.createAddress(
        NewAddress(
          label: text(_label).isEmpty ? null : text(_label),
          recipientName: text(_name),
          recipientPhone: asciiDigits(text(_phone))
              .replaceAll(RegExp(r'[\s-]'), ''),
          provinceCode: _province!,
          landmark: text(_landmark),
          addressLine: text(_line).isEmpty ? null : text(_line),
          location: _location!,
        ),
      );
      if (mounted) Navigator.of(context).pop(saved);
    } catch (e) {
      if (mounted) setState(() => _error = context.errorText(e));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    const gap = SizedBox(height: TbSpace.s3);
    return Scaffold(
      appBar: AppBar(title: Text(l.checkout_addAddress)),
      body: ListView(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        children: [
          TextField(
            key: const Key('address-label'),
            controller: _label,
            maxLength: 40,
            decoration: InputDecoration(labelText: l.address_label),
          ),
          TextField(
            key: const Key('address-name'),
            controller: _name,
            maxLength: 120,
            autofillHints: const [AutofillHints.name],
            decoration: InputDecoration(labelText: l.address_recipientName),
          ),
          TextField(
            key: const Key('address-phone'),
            controller: _phone,
            keyboardType: TextInputType.phone,
            autofillHints: const [AutofillHints.telephoneNumber],
            textDirection: TextDirection.ltr,
            decoration: InputDecoration(
              labelText: l.address_recipientPhone,
              helperText: l.auth_phoneHint,
            ),
          ),
          gap,
          DropdownButtonFormField<String>(
            key: const Key('address-province'),
            initialValue: _province,
            isExpanded: true,
            decoration: InputDecoration(labelText: l.address_province),
            hint: Text(l.address_chooseProvince),
            items: [
              for (final p in widget.provinces)
                DropdownMenuItem(value: p.code, child: Text(p.name)),
            ],
            onChanged: (v) => setState(() => _province = v),
          ),
          gap,
          TextField(
            key: const Key('address-landmark'),
            controller: _landmark,
            maxLength: 500,
            minLines: 2,
            maxLines: 4,
            decoration: InputDecoration(
              labelText: l.address_landmark,
              hintText: l.address_landmarkHint,
            ),
          ),
          TextField(
            key: const Key('address-line'),
            controller: _line,
            maxLength: 500,
            decoration: InputDecoration(labelText: l.address_addressLine),
          ),
          Text(l.address_location, style: t.titleSmall),
          const SizedBox(height: TbSpace.s2),
          Align(
            alignment: AlignmentDirectional.centerStart,
            child: OutlinedButton.icon(
              key: const Key('address-locate'),
              onPressed: _geo == _Geo.locating ? null : _locate,
              icon: const Icon(Icons.my_location),
              label: Text(
                _geo == _Geo.locating
                    ? l.address_locating
                    : l.address_useLocation,
              ),
            ),
          ),
          const SizedBox(height: TbSpace.s1),
          Semantics(
            liveRegion: true,
            child: Text(switch (_geo) {
              _Geo.set => l.address_locationSet,
              _Geo.denied => l.address_locationDenied,
              _ => l.address_locationRequired,
            }, style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong)),
          ),
          if (_error != null) ...[
            gap,
            Semantics(
              liveRegion: true,
              child: Text(
                _error!,
                style: t.bodyMedium?.copyWith(color: TbColors.danger),
              ),
            ),
          ],
          const SizedBox(height: TbSpace.s4),
          FilledButton(
            key: const Key('address-save'),
            onPressed: _saving ? null : _save,
            child: Text(l.address_save),
          ),
        ],
      ),
    );
  }
}
