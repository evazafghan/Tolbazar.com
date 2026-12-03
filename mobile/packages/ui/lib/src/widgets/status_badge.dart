import 'package:flutter/material.dart';

import '../tokens.g.dart';

enum TbTone { success, pending, danger, info }

/// Status as a coloured dot plus a label in the body text colour: the colour is never the
/// only signal, and the text keeps AA contrast (DESIGN_SYSTEM.md §3).
class StatusBadge extends StatelessWidget {
  const StatusBadge({super.key, required this.label, required this.tone});

  final String label;
  final TbTone tone;

  Color get _dot => switch (tone) {
        TbTone.success => TbColors.success,
        TbTone.pending => TbColors.pending,
        TbTone.danger => TbColors.danger,
        TbTone.info => TbColors.info,
      };

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(width: TbSpace.s2, height: TbSpace.s2, decoration: BoxDecoration(color: _dot, shape: BoxShape.circle)),
        const SizedBox(width: TbSpace.s1 + 2),
        Flexible(child: Text(label, style: Theme.of(context).textTheme.bodySmall)),
      ],
    );
  }
}
