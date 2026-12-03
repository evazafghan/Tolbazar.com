import 'package:flutter/material.dart';

import '../tokens.g.dart';

/// Friendly empty / error message with an optional action.
class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.icon, required this.title, this.message, this.actionLabel, this.onAction});

  final IconData icon;
  final String title;
  final String? message;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Center(
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s6),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: TbSpace.s12, color: TbColors.primary),
            const SizedBox(height: TbSpace.s3),
            Text(title, textAlign: TextAlign.center, style: t.titleMedium),
            if (message != null) ...[
              const SizedBox(height: TbSpace.s1),
              Text(message!, textAlign: TextAlign.center, style: t.bodyMedium?.copyWith(color: TbColors.textMutedStrong)),
            ],
            if (actionLabel != null) ...[
              const SizedBox(height: TbSpace.s4),
              FilledButton(onPressed: onAction, child: Text(actionLabel!)),
            ],
          ],
        ),
      ),
    );
  }
}
