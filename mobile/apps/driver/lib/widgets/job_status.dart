import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import 'scope.dart';

/// A delivery job status as a badge with its localized label.
class JobStatusBadge extends StatelessWidget {
  const JobStatusBadge(this.status, {super.key});
  final String status;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final (label, tone) = switch (status) {
      'pending' => (l.driver_status_pending, TbTone.pending),
      'offering' => (l.driver_status_offering, TbTone.pending),
      'assigned' => (l.driver_status_assigned, TbTone.info),
      'picked_up' => (l.driver_status_picked_up, TbTone.info),
      'delivered' => (l.driver_status_delivered, TbTone.success),
      'failed' => (l.driver_status_failed, TbTone.danger),
      _ => (l.driver_status_cancelled, TbTone.danger),
    };
    return StatusBadge(label: label, tone: tone);
  }
}
