import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../state/app_session.dart';
import '../widgets/scope.dart';
import 'auctions_screen.dart';
import 'my_auctions_screen.dart';
import 'orders_screen.dart';
import 'ratings_screen.dart';
import 'signin_screen.dart';
import 'stars_screen.dart';

class AccountScreen extends StatelessWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final session = context.session;
    final names = {'ps': l.lang_ps, 'fa': l.lang_fa, 'en': l.lang_en};
    return Scaffold(
      appBar: AppBar(title: Text(l.nav_account)),
      body: ListView(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        children: [
          if (session.signedIn) ...[
            Text(
              l.auth_signedInAs(session.phone ?? ''),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: TbSpace.s2),
            ListTile(
              key: const Key('my-orders'),
              contentPadding: EdgeInsetsDirectional.zero,
              leading: const Icon(Icons.receipt_long_outlined),
              title: Text(l.nav_orders),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => OrdersScreen.open(context),
            ),
            ListTile(
              key: const Key('account-my-auctions'),
              contentPadding: EdgeInsetsDirectional.zero,
              leading: const Icon(Icons.gavel_outlined),
              title: Text(l.auctions_my_title),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => MyAuctionsScreen.open(context),
            ),
            ListTile(
              key: const Key('account-stars'),
              contentPadding: EdgeInsetsDirectional.zero,
              leading: const Icon(Icons.auto_awesome_outlined),
              title: Text(l.nav_stars),
              subtitle: Text(l.stars_subtitle),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => StarsScreen.open(context),
            ),
            ListTile(
              key: const Key('account-ratings'),
              contentPadding: EdgeInsetsDirectional.zero,
              leading: const Icon(Icons.star_outline),
              title: Text(l.nav_ratings),
              subtitle: Text(l.ratings_subtitle),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => RatingsScreen.open(context),
            ),
            const SizedBox(height: TbSpace.s2),
            OutlinedButton(
              onPressed: () => context.readSession.signOut(),
              child: Text(l.auth_signOut),
            ),
          ] else
            FilledButton(
              onPressed: () => SignInScreen.open(context),
              child: Text(l.auth_signIn),
            ),
          ListTile(
            key: const Key('account-auctions'),
            contentPadding: EdgeInsetsDirectional.zero,
            leading: const Icon(Icons.storefront_outlined),
            title: Text(l.auctions_title),
            subtitle: Text(l.auctions_subtitle),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => AuctionsScreen.open(context),
          ),
          SectionHeader(title: l.lang_label),
          RadioGroup<String>(
            groupValue: session.locale.languageCode,
            onChanged: (code) => context.readSession.setLocale(Locale(code!)),
            child: Column(
              children: [
                for (final loc in AppSession.supportedLocales)
                  RadioListTile<String>(
                    value: loc.languageCode,
                    title: Text(names[loc.languageCode]!),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
