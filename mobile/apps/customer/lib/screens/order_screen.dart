import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../widgets/async_view.dart';
import '../widgets/delivery_tracking.dart';
import '../widgets/order_text.dart';
import '../widgets/scope.dart';

/// One order: each store's part with its status, pickup code, items, refunds and history,
/// and the customer's cancel / return actions.
class OrderScreen extends StatefulWidget {
  const OrderScreen({super.key, required this.uuid, this.placed = false});
  final String uuid;

  /// Just placed: show the thank-you banner.
  final bool placed;

  static Future<void> open(BuildContext context, String uuid) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => OrderScreen(uuid: uuid)));

  @override
  State<OrderScreen> createState() => _OrderScreenState();
}

class _OrderScreenState extends State<OrderScreen> {
  int _version = 0;

  void _reload() => setState(() => _version++);

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final api = context.session.api;
    return Scaffold(
      appBar: AppBar(title: Text(l.orders_title)),
      body: AsyncView<Order>(
        reloadKey: _version,
        load: () => api.order(widget.uuid),
        builder: (context, order, reload) => RefreshIndicator(
          onRefresh: reload,
          child: _OrderBody(
            order: order,
            placed: widget.placed,
            onChanged: _reload,
          ),
        ),
      ),
    );
  }
}

class _OrderBody extends StatelessWidget {
  const _OrderBody({
    required this.order,
    required this.placed,
    required this.onChanged,
  });
  final Order order;
  final bool placed;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final a = order.address;
    return ListView(
      padding: const EdgeInsetsDirectional.all(TbSpace.s4),
      children: [
        if (placed)
          Card(
            key: const Key('placed-banner'),
            color: TbColors.primary.withValues(alpha: 0.08),
            child: Padding(
              padding: const EdgeInsetsDirectional.all(TbSpace.s3),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(l.orders_placedBanner, style: t.titleSmall),
                  const SizedBox(height: TbSpace.s1),
                  Text(l.orders_placedHint, style: t.bodySmall),
                ],
              ),
            ),
          ),
        const SizedBox(height: TbSpace.s2),
        Text(
          l.orders_number(context.digits(order.number)),
          style: t.titleMedium,
        ),
        Text(
          l.orders_placedOn(context.kabulDateTime(order.placedAt)),
          style: t.bodySmall,
        ),
        const SizedBox(height: TbSpace.s2),
        StatusBadge(
          label: context.orderStatusLabel(order.status),
          tone: statusTone(order.status),
        ),
        for (final vo in order.vendorOrders)
          _VendorOrderCard(order: order.uuid, vo: vo, onChanged: onChanged),
        if (a != null) ...[
          SectionHeader(title: l.checkout_deliverTo),
          Text(a.label ?? a.recipientName, style: t.bodyMedium),
          Text([a.landmark, ?a.addressLine].join(' · '), style: t.bodySmall),
        ],
        if (order.note != null) ...[
          SectionHeader(title: l.orders_note),
          Text(order.note!, style: t.bodyMedium),
        ],
        const Divider(height: TbSpace.s6),
        _amountRow(
          context,
          l.checkout_subtotal,
          order.totals.subtotal.formatted,
        ),
        _amountRow(
          context,
          l.checkout_deliveryFee,
          context.feeText(order.totals.deliveryFee),
        ),
        if (order.totals.starsDiscount.amount > 0)
          _amountRow(
            context,
            l.checkout_starsDiscount,
            '−${order.totals.starsDiscount.formatted}',
          ),
        _amountRow(
          context,
          l.checkout_total,
          order.totals.total.formatted,
          strong: true,
        ),
        const SizedBox(height: TbSpace.s1),
        Text(l.checkout_cod, style: t.bodySmall),
      ],
    );
  }
}

Widget _amountRow(
  BuildContext context,
  String label,
  String value, {
  bool strong = false,
}) {
  final t = Theme.of(context).textTheme;
  final style = strong ? t.titleMedium : t.bodyMedium;
  return Padding(
    padding: const EdgeInsetsDirectional.only(bottom: TbSpace.s1),
    child: Row(
      children: [
        Expanded(child: Text(label, style: style)),
        Text(value, style: style),
      ],
    ),
  );
}

class _VendorOrderCard extends StatelessWidget {
  const _VendorOrderCard({
    required this.order,
    required this.vo,
    required this.onChanged,
  });
  final String order;
  final VendorOrder vo;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final eta = context.etaText(vo.eta);
    final p = vo.pickup;
    return Card(
      key: Key('vendor-order-${vo.uuid}'),
      margin: const EdgeInsetsDirectional.only(top: TbSpace.s3),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s3),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(vo.store?.name ?? '', style: t.titleSmall),
                ),
                StatusBadge(
                  label: context.vendorOrderStatusLabel(vo.status),
                  tone: statusTone(vo.status),
                ),
              ],
            ),
            Text(
              [context.methodLabel(vo.method), ?eta].join(' · '),
              style: t.bodySmall,
            ),
            if (p?.code != null) ...[
              const SizedBox(height: TbSpace.s2),
              Text(l.orders_pickupCode, style: t.labelLarge),
              Text(
                p!.code!,
                key: const Key('pickup-code'),
                textDirection: TextDirection.ltr,
                style: t.headlineSmall?.copyWith(letterSpacing: 4),
              ),
              Text(l.orders_pickupCodeHint, style: t.bodySmall),
            ],
            if (p?.address != null)
              Text(l.checkout_pickupAt(p!.address!), style: t.bodySmall),
            if (p?.phone != null)
              Text(
                '${l.orders_storePhone}: ${p!.phone!}',
                style: t.bodySmall,
                textDirection: TextDirection.ltr,
              ),
            if (vo.method != 'pickup' &&
                DeliveryTrackingCard.statuses.contains(vo.status))
              DeliveryTrackingCard(
                key: ValueKey('tracking-${vo.uuid}-${vo.status}'),
                order: order,
                vendorOrder: vo.uuid,
                onStatusChanged: onChanged,
              ),
            for (final i in vo.items)
              Padding(
                padding: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        '${i.name ?? ''} × ${context.digits(i.qty)}',
                        style: t.bodyMedium,
                      ),
                    ),
                    Text(i.lineTotal.formatted, style: t.bodyMedium),
                  ],
                ),
              ),
            const Divider(height: TbSpace.s5),
            _amountRow(
              context,
              l.checkout_deliveryFee,
              context.feeText(vo.totals.deliveryFee),
            ),
            if (vo.totals.starsDiscount.amount > 0)
              _amountRow(
                context,
                l.checkout_starsDiscount,
                '−${vo.totals.starsDiscount.formatted}',
              ),
            _amountRow(
              context,
              l.checkout_total,
              vo.totals.total.formatted,
              strong: true,
            ),
            for (final r in vo.refunds)
              Text(
                '${l.orders_refund(r.amount.formatted)} · ${context.refundStatusLabel(r.status)}',
                style: t.bodySmall,
              ),
            if (vo.canRequestReturn && vo.returnDeadline != null)
              Text(
                l.orders_returnBy(context.kabulDateTime(vo.returnDeadline!)),
                style: t.bodySmall,
              ),
            if (vo.history.isNotEmpty)
              ExpansionTile(
                tilePadding: EdgeInsetsDirectional.zero,
                title: Text(l.orders_history, style: t.labelLarge),
                children: [
                  for (final h in vo.history)
                    ListTile(
                      dense: true,
                      contentPadding: EdgeInsetsDirectional.zero,
                      title: Text(context.vendorOrderStatusLabel(h.status)),
                      trailing: Text(context.kabulDateTime(h.at)),
                    ),
                ],
              ),
            if (vo.canCancel || vo.canRequestReturn)
              Wrap(
                spacing: TbSpace.s2,
                children: [
                  if (vo.canCancel)
                    OutlinedButton(
                      key: Key('cancel-${vo.uuid}'),
                      onPressed: () => _cancel(context),
                      child: Text(l.orders_cancel),
                    ),
                  if (vo.canRequestReturn)
                    OutlinedButton(
                      key: Key('return-${vo.uuid}'),
                      onPressed: () => _return(context),
                      child: Text(l.orders_requestReturn),
                    ),
                ],
              ),
          ],
        ),
      ),
    );
  }

  Future<void> _act(
    BuildContext context,
    Future<void> Function(ApiClient api) action,
  ) async {
    final api = context.readSession.api;
    try {
      await action(api);
    } catch (e) {
      if (context.mounted) context.toast(context.errorText(e));
    }
    onChanged(); // the order may have moved on (e.g. the store accepted it meanwhile)
  }

  Future<void> _cancel(BuildContext context) async {
    final reason = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      builder: (_) => const _CancelSheet(),
    );
    if (reason == null || !context.mounted) return;
    await _act(context, (api) => api.cancelVendorOrder(order, vo.uuid, reason));
  }

  Future<void> _return(BuildContext context) async {
    final reason = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      builder: (_) => const _ReturnSheet(),
    );
    if (reason == null || !context.mounted) return;
    await _act(context, (api) => api.requestReturn(order, vo.uuid, reason));
  }
}

class _CancelSheet extends StatefulWidget {
  const _CancelSheet();

  @override
  State<_CancelSheet> createState() => _CancelSheetState();
}

class _CancelSheetState extends State<_CancelSheet> {
  String _reason = cancelReasons.first;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return SafeArea(
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              l.orders_cancelReason,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            RadioGroup<String>(
              groupValue: _reason,
              onChanged: (v) => setState(() => _reason = v!),
              child: Column(
                children: [
                  for (final r in cancelReasons)
                    RadioListTile<String>(
                      key: Key('reason-$r'),
                      value: r,
                      contentPadding: EdgeInsetsDirectional.zero,
                      title: Text(context.cancelReasonLabel(r)),
                    ),
                ],
              ),
            ),
            FilledButton(
              key: const Key('confirm-cancel'),
              style: FilledButton.styleFrom(backgroundColor: TbColors.danger),
              onPressed: () => Navigator.of(context).pop(_reason),
              child: Text(l.orders_confirmCancel),
            ),
            TextButton(
              onPressed: () => Navigator.of(context).pop(),
              child: Text(l.orders_keep),
            ),
          ],
        ),
      ),
    );
  }
}

class _ReturnSheet extends StatefulWidget {
  const _ReturnSheet();

  @override
  State<_ReturnSheet> createState() => _ReturnSheetState();
}

class _ReturnSheetState extends State<_ReturnSheet> {
  final _reason = TextEditingController();

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    return Padding(
      padding: EdgeInsetsDirectional.only(
        start: TbSpace.s4,
        end: TbSpace.s4,
        top: TbSpace.s4,
        bottom: TbSpace.s4 + MediaQuery.viewInsetsOf(context).bottom,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          TextField(
            key: const Key('return-reason'),
            controller: _reason,
            maxLength: 500,
            minLines: 3,
            maxLines: 5,
            decoration: InputDecoration(labelText: l.orders_returnReason),
            onChanged: (_) => setState(() {}),
          ),
          ListenableBuilder(
            listenable: _reason,
            builder: (context, _) => FilledButton(
              key: const Key('send-return'),
              // The API needs at least 5 characters.
              onPressed: _reason.text.trim().length >= 5
                  ? () => Navigator.of(context).pop(_reason.text.trim())
                  : null,
              child: Text(l.orders_sendReturn),
            ),
          ),
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(l.orders_keep),
          ),
        ],
      ),
    );
  }
}
