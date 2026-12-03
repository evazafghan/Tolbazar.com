import 'package:flutter/material.dart';

import '../tokens.g.dart';

/// Current price, optional crossed-out previous price and discount badge. Amounts arrive
/// already formatted by the API (integer minor units, localized AFN), so no money maths here.
class PriceText extends StatelessWidget {
  const PriceText({
    super.key,
    required this.current,
    this.compareAt,
    this.discountLabel,
    this.large = false,
  });

  final String current;
  final String? compareAt;

  /// e.g. "-10%", localized by the caller; shown only with [compareAt].
  final String? discountLabel;
  final bool large;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Wrap(
      spacing: TbSpace.s2,
      crossAxisAlignment: WrapCrossAlignment.center,
      children: [
        Text(current, style: (large ? t.titleLarge : t.titleSmall)),
        if (compareAt != null)
          Text(
            compareAt!,
            style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong, decoration: TextDecoration.lineThrough),
          ),
        if (compareAt != null && discountLabel != null)
          Container(
            padding: const EdgeInsetsDirectional.symmetric(horizontal: TbSpace.s2, vertical: 2),
            decoration: BoxDecoration(color: TbColors.danger, borderRadius: BorderRadius.circular(TbRadius.sm)),
            child: Text(discountLabel!, style: t.labelSmall?.copyWith(color: TbColors.onPrimary)),
          ),
      ],
    );
  }
}
