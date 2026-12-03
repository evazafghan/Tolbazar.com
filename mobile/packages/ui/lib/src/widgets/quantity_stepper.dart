import 'package:flutter/material.dart';

import '../tokens.g.dart';

/// − value + control with 44 px targets. [display] lets the caller localize the digits.
class QuantityStepper extends StatelessWidget {
  const QuantityStepper({
    super.key,
    required this.value,
    required this.onChanged,
    required this.increaseLabel,
    required this.decreaseLabel,
    required this.display,
    this.min = 1,
    this.max = 999,
    this.enabled = true,
  });

  final int value;
  final int min;
  final int max;
  final bool enabled;
  final ValueChanged<int> onChanged;
  final String increaseLabel;
  final String decreaseLabel;
  final String Function(int) display;

  @override
  Widget build(BuildContext context) {
    Widget button(IconData icon, String label, int? next) => IconButton(
          tooltip: label,
          constraints: const BoxConstraints.tightFor(width: TbSize.touchMin, height: TbSize.touchMin),
          onPressed: enabled && next != null ? () => onChanged(next) : null,
          icon: Icon(icon, size: 20, semanticLabel: label),
        );
    return DecoratedBox(
      decoration: BoxDecoration(
        border: Border.all(color: TbColors.border),
        borderRadius: BorderRadius.circular(TbRadius.md),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          button(Icons.remove, decreaseLabel, value > min ? value - 1 : null),
          ConstrainedBox(
            constraints: const BoxConstraints(minWidth: TbSpace.s8),
            child: Text(display(value), textAlign: TextAlign.center, style: Theme.of(context).textTheme.titleSmall),
          ),
          button(Icons.add, increaseLabel, value < max ? value + 1 : null),
        ],
      ),
    );
  }
}
