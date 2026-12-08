import 'dart:async';

import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../api/stars_models.dart';
import '../widgets/order_text.dart';
import '../widgets/scope.dart';
import 'address_form_screen.dart';
import 'order_screen.dart';

/// Errors that mean "the quote is no longer valid": show a notice and price again.
const _requoteCodes = {
  'QUOTE_EXPIRED',
  'PRICE_CHANGED',
  'STOCK_CHANGED',
  'QUOTE_ALREADY_PLACED',
  'QUOTE_NOT_FOUND',
  'QUOTE_NOT_PLACEABLE',
};

/// Checkout for the signed-in cart: delivery address, how each store gets the order to
/// the customer, totals priced by the API, and cash-on-delivery placement. Every amount
/// comes from the quote; nothing is calculated here.
class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({super.key});

  static Future<void> open(BuildContext context) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => const CheckoutScreen()));

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  final _note = TextEditingController();
  List<Address>? _addresses;
  List<Province> _provinces = const [];
  String? _addressUuid;
  final _choices = <String, FulfillmentMethod>{};
  Quote? _quote;

  /// The customer's usable Stars coupons, and the one chosen (null: none).
  List<Coupon> _coupons = const [];
  String? _couponUuid;
  Object? _error;
  String? _notice;
  bool _quoting = false;
  bool _placing = false;
  int _seq = 0;
  Timer? _expiry;

  @override
  void initState() {
    super.initState();
    _start();
  }

  @override
  void dispose() {
    _expiry?.cancel();
    _note.dispose();
    super.dispose();
  }

  ApiClient get _api => context.readSession.api;

  Future<void> _start() async {
    setState(() => _error = null);
    try {
      final (addresses, provinces) = await (
        _api.addresses(),
        _api.provinces(),
      ).wait;
      // Coupons are optional: checkout still works if they cannot be loaded.
      final coupons = await _api
          .coupons(usable: true)
          .catchError((Object _) => const <Coupon>[]);
      if (!mounted) return;
      setState(() {
        _coupons = coupons;
        _addresses = addresses;
        _provinces = provinces;
        _addressUuid = addresses.isEmpty
            ? null
            : addresses
                  .firstWhere((a) => a.isDefault, orElse: () => addresses.first)
                  .uuid;
      });
      await _requote();
    } on ParallelWaitError<
      (List<Address>?, List<Province>?),
      (AsyncError?, AsyncError?)
    > catch (e) {
      if (mounted) {
        setState(() => _error = e.errors.$1?.error ?? e.errors.$2?.error);
      }
    } catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  /// Prices the cart for the current address and choices. Only the newest answer is kept.
  Future<void> _requote() async {
    final seq = ++_seq;
    setState(() => _quoting = true);
    try {
      final q = await _api.quote(
        addressUuid: _addressUuid,
        fulfillment: Map.of(_choices),
        coupon: _couponUuid,
      );
      if (!mounted || seq != _seq) return;
      setState(() {
        _quote = q;
        _error = null;
      });
      _scheduleRefresh(q);
    } catch (e) {
      if (mounted && seq == _seq) setState(() => _error = e);
    } finally {
      if (mounted && seq == _seq) setState(() => _quoting = false);
    }
  }

  /// Prices again shortly before the quote expires, so "Place order" never uses a stale one.
  void _scheduleRefresh(Quote q) {
    _expiry?.cancel();
    final wait =
        q.expiresAt.difference(DateTime.now()) - const Duration(seconds: 30);
    _expiry = Timer(
      wait < const Duration(seconds: 5) ? const Duration(seconds: 5) : wait,
      () {
        if (mounted && !_placing) _requote();
      },
    );
  }

  Future<void> _addAddress() async {
    final a = await AddressFormScreen.open(context, _provinces);
    if (a == null || !mounted) return;
    setState(() {
      _addresses = [...?_addresses, a];
      _addressUuid = a.uuid;
    });
    await _requote();
  }

  Future<void> _place() async {
    final q = _quote;
    if (q == null || !q.placeable) return;
    setState(() {
      _placing = true;
      _notice = null;
    });
    try {
      final note = _note.text.trim();
      final order = await _api.placeOrder(
        q.quoteId,
        // One key per quote: a retry after a lost response returns the same order.
        idempotencyKey: 'checkout-${q.quoteId}',
        note: note.isEmpty ? null : note,
      );
      _expiry?.cancel();
      if (!mounted) return;
      final session = context.readSession;
      unawaited(session.refreshCart().then((_) {}, onError: (Object _) {}));
      await Navigator.of(context).pushReplacement(
        MaterialPageRoute(
          builder: (_) => OrderScreen(uuid: order.uuid, placed: true),
        ),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      if (_requoteCodes.contains(e.code)) {
        setState(() => _notice = context.l10n.checkout_changed);
        await _requote();
      } else {
        setState(() => _notice = context.errorText(e));
      }
    } finally {
      if (mounted) setState(() => _placing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final q = _quote;
    return Scaffold(
      appBar: AppBar(
        title: Text(l.checkout_title),
        bottom: _quoting
            ? const PreferredSize(
                preferredSize: Size.fromHeight(2),
                child: LinearProgressIndicator(minHeight: 2),
              )
            : null,
      ),
      body: q == null
          ? (_error != null
                ? EmptyState(
                    icon: Icons.cloud_off_outlined,
                    title: l.error_title,
                    message: context.errorText(_error!),
                    actionLabel: l.common_retry,
                    onAction: _addresses == null ? _start : _requote,
                  )
                : Center(
                    child: CircularProgressIndicator(
                      semanticsLabel: l.common_loading,
                    ),
                  ))
          : _body(q),
    );
  }

  Widget _body(Quote q) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    const gap = SizedBox(height: TbSpace.s3);
    return ListView(
      padding: const EdgeInsetsDirectional.all(TbSpace.s4),
      children: [
        if (_notice != null) ...[
          Semantics(
            liveRegion: true,
            child: StatusBadge(label: _notice!, tone: TbTone.pending),
          ),
          gap,
        ],
        if (_error != null) ...[
          StatusBadge(label: context.errorText(_error!), tone: TbTone.danger),
          gap,
        ],
        SectionHeader(title: l.checkout_deliverTo),
        RadioGroup<String>(
          groupValue: _addressUuid ?? '',
          onChanged: (v) {
            setState(() => _addressUuid = v == '' ? null : v);
            _requote();
          },
          child: Column(
            children: [
              for (final a in _addresses ?? const <Address>[])
                RadioListTile<String>(
                  key: Key('address-${a.uuid}'),
                  value: a.uuid,
                  title: Text(a.label ?? a.recipientName),
                  subtitle: Text(
                    [a.landmark, ?a.province?.name].join(' · '),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              RadioListTile<String>(
                key: const Key('address-none'),
                value: '',
                title: Text(l.checkout_noAddress),
              ),
            ],
          ),
        ),
        Align(
          alignment: AlignmentDirectional.centerStart,
          child: TextButton.icon(
            key: const Key('add-address'),
            onPressed: _addAddress,
            icon: const Icon(Icons.add_location_alt_outlined),
            label: Text(l.checkout_addAddress),
          ),
        ),
        for (final issue in q.issues.where((i) => i == 'CART_EMPTY'))
          StatusBadge(label: _issueText(issue, null), tone: TbTone.danger),
        for (final g in q.groups) _group(g),
        if (_coupons.isNotEmpty || q.coupon != null) ..._couponSection(q),
        const Divider(height: TbSpace.s6),
        _row(l.checkout_subtotal, q.totals.subtotal.formatted),
        _row(l.checkout_deliveryFee, context.feeText(q.totals.deliveryFee)),
        if (q.totals.starsDiscount.amount > 0)
          _row(
            l.checkout_starsDiscount,
            '−${q.totals.starsDiscount.formatted}',
            key: const Key('checkout-stars-discount'),
          ),
        if (q.vendorSavings.amount > 0)
          Padding(
            padding: const EdgeInsetsDirectional.only(bottom: TbSpace.s2),
            child: Text(
              l.checkout_savings(q.vendorSavings.formatted),
              style: t.bodyMedium?.copyWith(color: TbColors.success),
            ),
          ),
        _row(l.checkout_total, q.totals.total.formatted, strong: true),
        SectionHeader(title: l.checkout_payment),
        Text(l.checkout_cod, style: t.titleSmall),
        const SizedBox(height: TbSpace.s1),
        Text(
          l.checkout_codHint,
          style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
        ),
        gap,
        TextField(
          key: const Key('checkout-note'),
          controller: _note,
          maxLength: 500,
          minLines: 1,
          maxLines: 3,
          decoration: InputDecoration(labelText: l.checkout_note),
        ),
        gap,
        FilledButton(
          key: const Key('place-order'),
          onPressed: q.placeable && !_placing && !_quoting ? _place : null,
          child: Text(_placing ? l.checkout_placing : l.checkout_place),
        ),
        // Coupon issues are fixed above (choose another coupon or none), not in the cart.
        if (!q.placeable && q.issues.any((i) => !i.startsWith('COUPON_'))) ...[
          const SizedBox(height: TbSpace.s2),
          OutlinedButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(l.checkout_fixInCart),
          ),
        ],
      ],
    );
  }

  /// Stars coupons: one per order, chosen here and priced by the API.
  List<Widget> _couponSection(Quote q) {
    final l = context.l10n;
    final issue = q.coupon?.issue;
    return [
      SectionHeader(title: l.checkout_coupon),
      RadioGroup<String>(
        key: const Key('checkout-coupons'),
        groupValue: _couponUuid ?? '',
        onChanged: (v) {
          setState(() => _couponUuid = v == '' ? null : v);
          _requote();
        },
        child: Column(
          children: [
            RadioListTile<String>(
              key: const Key('coupon-none'),
              value: '',
              title: Text(l.checkout_noCoupon),
            ),
            for (final c in _coupons)
              RadioListTile<String>(
                key: Key('coupon-${c.uuid}'),
                value: c.uuid,
                title: Text(
                  l.checkout_couponOption(c.name ?? c.code, c.value.formatted),
                ),
                subtitle: c.minOrder.amount > 0
                    ? Text(l.stars_minOrder(c.minOrder.formatted))
                    : null,
              ),
          ],
        ),
      ),
      if (issue != null)
        Semantics(
          liveRegion: true,
          child: StatusBadge(
            key: const Key('coupon-issue'),
            label: _couponIssueText(issue, q.coupon!.uuid),
            tone: TbTone.danger,
          ),
        ),
    ];
  }

  String _couponIssueText(String code, String uuid) {
    final l = context.l10n;
    return switch (code) {
      'COUPON_USED' => l.checkout_issue_COUPON_USED,
      'COUPON_EXPIRED' => l.checkout_issue_COUPON_EXPIRED,
      'COUPON_CURRENCY' => l.checkout_issue_COUPON_CURRENCY,
      'COUPON_MIN_ORDER' => l.checkout_issue_COUPON_MIN_ORDER(
        _coupons.where((c) => c.uuid == uuid).firstOrNull?.minOrder.formatted ??
            '',
      ),
      _ => l.checkout_issue_COUPON_NOT_FOUND,
    };
  }

  Widget _row(String label, String value, {bool strong = false, Key? key}) {
    final t = Theme.of(context).textTheme;
    final style = strong ? t.titleMedium : t.bodyMedium;
    return Padding(
      key: key,
      padding: const EdgeInsetsDirectional.only(bottom: TbSpace.s2),
      child: Row(
        children: [
          Expanded(child: Text(label, style: style)),
          Text(value, style: style),
        ],
      ),
    );
  }

  String _issueText(String code, QuoteGroup? g) {
    final l = context.l10n;
    return switch (code) {
      'ITEM_UNAVAILABLE' => l.checkout_issue_ITEM_UNAVAILABLE,
      'ITEM_QUANTITY_LIMIT' => l.checkout_issue_ITEM_QUANTITY_LIMIT,
      'ITEM_INSUFFICIENT_STOCK' => l.checkout_issue_ITEM_INSUFFICIENT_STOCK,
      'STORE_UNAVAILABLE' => l.checkout_issue_STORE_UNAVAILABLE,
      'NO_FULFILLMENT_METHOD' => l.checkout_issue_NO_FULFILLMENT_METHOD,
      'METHOD_UNAVAILABLE' => l.checkout_issue_METHOD_UNAVAILABLE,
      'BELOW_MIN_ORDER' => l.checkout_issue_BELOW_MIN_ORDER(
        g?.minOrder.formatted ?? '',
      ),
      'CART_EMPTY' => l.checkout_issue_CART_EMPTY,
      _ => l.checkout_issue_CURRENCY_MISMATCH,
    };
  }

  String _reasonText(String? reason) {
    final l = context.l10n;
    return switch (reason) {
      'NOT_OFFERED' => l.checkout_reason_NOT_OFFERED,
      'NOT_YET_AVAILABLE' => l.checkout_reason_NOT_YET_AVAILABLE,
      'ADDRESS_REQUIRED' => l.checkout_reason_ADDRESS_REQUIRED,
      'OUT_OF_RANGE' => l.checkout_reason_OUT_OF_RANGE,
      'OUT_OF_AREA' => l.checkout_reason_OUT_OF_AREA,
      _ => '',
    };
  }

  Widget _group(QuoteGroup g) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final selected = _choices[g.store.uuid] ?? g.method;
    return Card(
      key: Key('group-${g.store.slug}'),
      margin: const EdgeInsetsDirectional.only(top: TbSpace.s3),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s3),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(g.store.name ?? '', style: t.titleSmall),
            for (final issue in g.issues)
              Padding(
                padding: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                child: StatusBadge(
                  label: _issueText(issue, g),
                  tone: TbTone.danger,
                ),
              ),
            for (final i in g.items)
              Padding(
                padding: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Text(
                        '${i.name ?? ''} × ${context.digits(i.qty)}',
                        style: t.bodyMedium,
                      ),
                    ),
                    const SizedBox(width: TbSpace.s2),
                    Text(i.lineTotal.formatted, style: t.bodyMedium),
                  ],
                ),
              ),
            const SizedBox(height: TbSpace.s3),
            Text(l.checkout_howToReceive, style: t.labelLarge),
            RadioGroup<String>(
              groupValue: selected ?? '',
              onChanged: (m) {
                if (m == null || m == '') return;
                setState(() => _choices[g.store.uuid] = m);
                _requote();
              },
              child: Column(
                children: [
                  for (final o in g.options)
                    RadioListTile<String>(
                      key: Key('method-${g.store.slug}-${o.method}'),
                      value: o.method,
                      enabled: o.available,
                      contentPadding: EdgeInsetsDirectional.zero,
                      title: Row(
                        children: [
                          Expanded(child: Text(context.methodLabel(o.method))),
                          if (o.available && o.fee != null)
                            Text(context.feeText(o.fee!)),
                        ],
                      ),
                      subtitle: Text(
                        o.available
                            ? [
                                ?context.etaText(o.eta),
                                if (o.distanceKm != null)
                                  context.distanceText(o.distanceKm!),
                              ].join(' · ')
                            : _reasonText(o.reason),
                      ),
                    ),
                ],
              ),
            ),
            if (selected == 'pickup' && g.pickupAddress != null)
              Text(l.checkout_pickupAt(g.pickupAddress!), style: t.bodySmall),
            const Divider(height: TbSpace.s5),
            _row(l.checkout_subtotal, g.subtotal.formatted),
            _row(l.checkout_deliveryFee, context.feeText(g.fee)),
            _row(l.checkout_total, g.total.formatted, strong: true),
          ],
        ),
      ),
    );
  }
}
