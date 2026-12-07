import 'package:flutter/widgets.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import 'scope.dart';

/// Wording shared by checkout and the order screens (same rules as the website).
extension OrderText on BuildContext {
  String methodLabel(FulfillmentMethod m) => switch (m) {
    'vendor_delivery' => l10n.checkout_method_vendor_delivery,
    'platform_delivery' => l10n.checkout_method_platform_delivery,
    _ => l10n.checkout_method_pickup,
  };

  /// "30–45 min", or hours from an hour up; one number when both ends are equal.
  String? etaText(Eta? eta) {
    if (eta == null) return null;
    final hours = eta.min >= 60;
    int h(int v) => (v / 60).round().clamp(1, 1 << 30);
    final (min, max) = hours ? (h(eta.min), h(eta.max)) : (eta.min, eta.max);
    final l = l10n;
    if (min == max) {
      return hours
          ? l.checkout_etaHoursExact(digits(min))
          : l.checkout_etaExact(digits(min));
    }
    return hours
        ? l.checkout_etaHours(digits(min), digits(max))
        : l.checkout_eta(digits(min), digits(max));
  }

  String distanceText(double km) => l10n.checkout_distance(
    digits(km == km.roundToDouble() ? km.toInt() : km.toStringAsFixed(1)),
  );

  /// The fee, or "Free" for zero.
  String feeText(Money fee) =>
      fee.amount == 0 ? l10n.checkout_free : fee.formatted;

  String orderStatusLabel(String s) => switch (s) {
    'pending_payment' => l10n.orders_status_pending_payment,
    'partially_completed' => l10n.orders_status_partially_completed,
    'completed' => l10n.orders_status_completed,
    'cancelled' => l10n.orders_status_cancelled,
    _ => l10n.orders_status_in_progress,
  };

  String vendorOrderStatusLabel(String s) {
    final l = l10n;
    return switch (s) {
      'pending_payment' => l.orders_voStatus_pending_payment,
      'placed' => l.orders_voStatus_placed,
      'accepted' => l.orders_voStatus_accepted,
      'rejected' => l.orders_voStatus_rejected,
      'preparing' => l.orders_voStatus_preparing,
      'ready' => l.orders_voStatus_ready,
      'ready_for_pickup' => l.orders_voStatus_ready_for_pickup,
      'out_for_delivery' => l.orders_voStatus_out_for_delivery,
      'delivered' => l.orders_voStatus_delivered,
      'picked_up' => l.orders_voStatus_picked_up,
      'completed' => l.orders_voStatus_completed,
      'cancelled' => l.orders_voStatus_cancelled,
      'return_requested' => l.orders_voStatus_return_requested,
      'returned' => l.orders_voStatus_returned,
      _ => l.orders_voStatus_refunded,
    };
  }

  String refundStatusLabel(String s) {
    final l = l10n;
    return switch (s) {
      'requested' => l.orders_refundStatus_requested,
      'approved' => l.orders_refundStatus_approved,
      'processing' => l.orders_refundStatus_processing,
      'completed' => l.orders_refundStatus_completed,
      _ => l.orders_refundStatus_rejected,
    };
  }

  String cancelReasonLabel(String r) {
    final l = l10n;
    return switch (r) {
      'changed_mind' => l.orders_reason_changed_mind,
      'ordered_by_mistake' => l.orders_reason_ordered_by_mistake,
      'found_cheaper' => l.orders_reason_found_cheaper,
      'delivery_too_slow' => l.orders_reason_delivery_too_slow,
      _ => l.orders_reason_other,
    };
  }

  /// Date and time in Kabul (Solar Hijri date for ps/fa).
  String kabulDateTime(DateTime at) {
    final k = kabulDay(at);
    String two(int v) => v.toString().padLeft(2, '0');
    return '${formatKabulDate(at, locale)} ${digits('${two(k.hour)}:${two(k.minute)}')}';
  }
}

/// Badge colour for an order or store-order status; the label always comes with it.
TbTone statusTone(String status) => switch (status) {
  'completed' || 'delivered' || 'picked_up' => TbTone.success,
  'rejected' || 'cancelled' || 'returned' || 'refunded' => TbTone.danger,
  'placed' || 'pending_payment' || 'return_requested' => TbTone.pending,
  _ => TbTone.info,
};
