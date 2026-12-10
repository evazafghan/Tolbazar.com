import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import 'scope.dart';

/// Loads [load] once (again on retry or when [reloadKey] changes) and shows a spinner,
/// a friendly error with "Try again", or [builder].
class AsyncView<T> extends StatefulWidget {
  const AsyncView({
    super.key,
    required this.load,
    required this.builder,
    this.reloadKey,
  });

  final Future<T> Function() load;
  final Widget Function(
    BuildContext context,
    T data,
    Future<void> Function() reload,
  )
  builder;
  final Object? reloadKey;

  @override
  State<AsyncView<T>> createState() => _AsyncViewState<T>();
}

class _AsyncViewState<T> extends State<AsyncView<T>> {
  late Future<T> _future = widget.load();

  @override
  void didUpdateWidget(AsyncView<T> old) {
    super.didUpdateWidget(old);
    if (old.reloadKey != widget.reloadKey) _future = widget.load();
  }

  Future<void> _reload() async {
    final f = widget.load();
    // A block body: an arrow would return the Future to setState, which it rejects.
    setState(() {
      _future = f;
    });
    await f.then((_) {}, onError: (_) {});
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<T>(
      future: _future,
      builder: (context, snap) {
        if (snap.connectionState != ConnectionState.done) {
          return Center(
            child: CircularProgressIndicator(
              semanticsLabel: context.l10n.common_loading,
            ),
          );
        }
        if (snap.hasError) {
          return EmptyState(
            icon: Icons.cloud_off_outlined,
            title: context.l10n.error_title,
            message: context.errorText(snap.error!),
            actionLabel: context.l10n.common_retry,
            onAction: _reload,
          );
        }
        return widget.builder(context, snap.data as T, _reload);
      },
    );
  }
}
