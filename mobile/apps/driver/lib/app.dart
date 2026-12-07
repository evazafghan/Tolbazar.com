import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import 'l10n/app_localizations.dart';
import 'l10n/cupertino_fallback.dart';
import 'screens/home_screen.dart';
import 'screens/signin_screen.dart';
import 'state/driver_session.dart';
import 'widgets/scope.dart';

class DriverApp extends StatelessWidget {
  const DriverApp({super.key, required this.session});
  final DriverSession session;

  @override
  Widget build(BuildContext context) {
    return SessionScope(
      session: session,
      child: ListenableBuilder(
        listenable: session,
        builder: (context, _) => MaterialApp(
          onGenerateTitle: (context) => AppLocalizations.of(context).driver_appName,
          debugShowCheckedModeBanner: false,
          locale: session.locale,
          supportedLocales: DriverSession.supportedLocales,
          localizationsDelegates: const [
            AppLocalizations.delegate,
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
            CupertinoFallbackDelegate(),
          ],
          theme: TbTheme.light(session.locale),
          // Signing in or out swaps the whole screen stack.
          home: session.signedIn ? const HomeScreen(key: Key('home')) : const SignInScreen(key: Key('signin')),
        ),
      ),
    );
  }
}
