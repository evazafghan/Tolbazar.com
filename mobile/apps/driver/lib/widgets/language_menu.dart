import 'package:flutter/material.dart';

import '../state/driver_session.dart';
import 'scope.dart';

/// Language switch in the app bar (ps / fa / en).
class LanguageMenu extends StatelessWidget {
  const LanguageMenu({super.key});

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final names = {'ps': l.lang_ps, 'fa': l.lang_fa, 'en': l.lang_en};
    return PopupMenuButton<String>(
      key: const Key('language'),
      icon: const Icon(Icons.translate),
      tooltip: l.lang_label,
      initialValue: context.session.locale.languageCode,
      onSelected: (code) => context.readSession.setLocale(Locale(code)),
      itemBuilder: (_) => [
        for (final loc in DriverSession.supportedLocales)
          PopupMenuItem(value: loc.languageCode, child: Text(names[loc.languageCode]!)),
      ],
    );
  }
}
