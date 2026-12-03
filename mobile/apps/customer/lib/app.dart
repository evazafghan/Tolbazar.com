import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import 'l10n/app_localizations.dart';
import 'l10n/cupertino_fallback.dart';
import 'screens/account_screen.dart';
import 'screens/cart_screen.dart';
import 'screens/home_screen.dart';
import 'screens/search_screen.dart';
import 'screens/wishlist_screen.dart';
import 'state/app_session.dart';
import 'widgets/scope.dart';

class TolbazarApp extends StatelessWidget {
  const TolbazarApp({super.key, required this.session});
  final AppSession session;

  @override
  Widget build(BuildContext context) {
    return SessionScope(
      session: session,
      child: ListenableBuilder(
        listenable: session,
        builder: (context, _) => MaterialApp(
          onGenerateTitle: (context) => AppLocalizations.of(context).app_name,
          debugShowCheckedModeBanner: false,
          locale: session.locale,
          supportedLocales: AppSession.supportedLocales,
          localizationsDelegates: const [
            AppLocalizations.delegate,
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
            CupertinoFallbackDelegate(),
          ],
          theme: TbTheme.light(session.locale),
          home: const AppShell(),
        ),
      ),
    );
  }
}

/// Bottom navigation: home, search, cart (with count), wishlist, account. Tabs keep their
/// state; product and store pages open on top.
class AppShell extends StatefulWidget {
  const AppShell({super.key});

  @override
  State<AppShell> createState() => _AppShellState();
}

class _AppShellState extends State<AppShell> {
  int _tab = 0;
  SearchRequest _search = const SearchRequest();

  void _openSearch(SearchRequest r) => setState(() {
    _search = r;
    _tab = 1;
  });

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final count = context.session.cartCount;
    return Scaffold(
      body: IndexedStack(
        index: _tab,
        children: [
          HomeScreen(onSearch: _openSearch),
          SearchScreen(request: _search),
          CartScreen(onStartShopping: () => setState(() => _tab = 0)),
          const WishlistScreen(),
          const AccountScreen(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) {
          setState(() => _tab = i);
          // Prices and stock may have changed since the cart was last shown.
          if (i == 2) {
            context.readSession.refreshCart().catchError((Object _) => null);
          }
        },
        destinations: [
          NavigationDestination(
            icon: const Icon(Icons.home_outlined),
            selectedIcon: const Icon(Icons.home),
            label: l.nav_home,
          ),
          NavigationDestination(
            icon: const Icon(Icons.search),
            label: l.nav_search,
          ),
          NavigationDestination(
            icon: Badge(
              isLabelVisible: count > 0,
              label: Text(context.digits(count)),
              backgroundColor: TbColors.danger,
              child: const Icon(Icons.shopping_cart_outlined),
            ),
            label: l.nav_cart,
          ),
          NavigationDestination(
            icon: const Icon(Icons.favorite_border),
            selectedIcon: const Icon(Icons.favorite),
            label: l.nav_wishlist,
          ),
          NavigationDestination(
            icon: const Icon(Icons.person_outline),
            selectedIcon: const Icon(Icons.person),
            label: l.nav_account,
          ),
        ],
      ),
    );
  }
}
