import 'dart:async';

import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import 'order_text.dart';
import 'scope.dart';

/// Where is my delivery: status, courier's first name and vehicle, last position time and the
/// code to read to the courier at the door. Polls every 15 s while the delivery can change
/// (DELIVERY_ENGINE.md §7).
class DeliveryTrackingCard extends StatefulWidget {
  const DeliveryTrackingCard({
    super.key,
    required this.order,
    required this.vendorOrder,
    this.onStatusChanged,
  });

  /// Store parts that can be tracked.
  static const statuses = ['ready', 'out_for_delivery', 'delivered'];

  /// TEST ONLY switch: widget tests turn polling off so frames settle.
  static bool polling = true;
  static const interval = Duration(seconds: 15);

  final String order;
  final String vendorOrder;

  /// Called when the store order's status moved on (the order screen reloads).
  final VoidCallback? onStatusChanged;

  @override
  State<DeliveryTrackingCard> createState() => _DeliveryTrackingCardState();
}

class _DeliveryTrackingCardState extends State<DeliveryTrackingCard> {
  Tracking? _tracking;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _load() async {
    if (!mounted) return;
    try {
      final next = await context.readSession.api.tracking(
        widget.order,
        widget.vendorOrder,
      );
      if (!mounted) return;
      final before = _tracking?.vendorOrderStatus;
      setState(() => _tracking = next);
      if (before != null && before != next.vendorOrderStatus) {
        widget.onStatusChanged?.call();
      }
      _timer?.cancel();
      if (next.live && DeliveryTrackingCard.polling) {
        _timer = Timer(DeliveryTrackingCard.interval, _load);
      }
    } catch (_) {
      // No panel until it loads; the order itself still shows its status.
    }
  }

  @override
  Widget build(BuildContext context) {
    final tr = _tracking;
    if (tr == null) return const SizedBox.shrink();
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final state = switch (tr.state) {
      'assigned' => l.tracking_assigned,
      'onTheWay' => l.tracking_onTheWay,
      'delivered' => l.tracking_delivered,
      'failed' => l.tracking_failed,
      'cancelled' => l.tracking_cancelled,
      _ => l.tracking_waiting,
    };
    final vehicle = switch (tr.vehicleType) {
      'bicycle' => l.tracking_vehicle_bicycle,
      'motorcycle' => l.tracking_vehicle_motorcycle,
      'car' => l.tracking_vehicle_car,
      'van' => l.tracking_vehicle_van,
      'rickshaw' => l.tracking_vehicle_rickshaw,
      _ => null,
    };
    return Container(
      key: Key('tracking-${widget.vendorOrder}'),
      margin: const EdgeInsetsDirectional.only(top: TbSpace.s2),
      padding: const EdgeInsetsDirectional.all(TbSpace.s3),
      decoration: BoxDecoration(
        color: TbColors.primarySoft,
        borderRadius: BorderRadius.circular(TbRadius.sm),
      ),
      child: Semantics(
        liveRegion: true,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l.tracking_title, style: t.labelLarge),
            Text(
              state,
              style: t.bodyMedium?.copyWith(
                color: tr.live || tr.state == 'delivered'
                    ? null
                    : TbColors.danger,
              ),
            ),
            if (tr.live && tr.courierName != null)
              Text(
                [l.tracking_courier(tr.courierName!), ?vehicle].join(' · '),
                style: t.bodySmall,
              ),
            if (tr.positionAt != null)
              Text(
                l.tracking_position(context.kabulDateTime(tr.positionAt!)),
                style: t.bodySmall,
              ),
            if (tr.deliveryCode != null) ...[
              const SizedBox(height: TbSpace.s2),
              Text(l.tracking_code, style: t.labelLarge),
              Text(
                tr.deliveryCode!,
                key: const Key('delivery-code'),
                textDirection: TextDirection.ltr,
                style: t.headlineSmall?.copyWith(letterSpacing: 4),
              ),
              Text(l.tracking_codeHint, style: t.bodySmall),
            ],
          ],
        ),
      ),
    );
  }
}
