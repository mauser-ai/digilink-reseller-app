import 'dart:async';

import 'package:app_links/app_links.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:provider/provider.dart';
import 'core/api_client.dart';
import 'core/theme.dart';
import 'features/auth/auth_provider.dart';
import 'features/auth/login_screen.dart';
import 'features/dashboard/dashboard_provider.dart';
import 'features/public_card/public_card_screen.dart';
import 'widgets/app_shell.dart';

final GlobalKey<NavigatorState> appNavigatorKey = GlobalKey<NavigatorState>();

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setPreferredOrientations(
      [DeviceOrientation.portraitUp, DeviceOrientation.portraitDown]);
  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(
    statusBarColor: Colors.transparent,
    statusBarIconBrightness: Brightness.dark,
  ));
  await ApiClient.init();
  runApp(const DigliinkResellerApp());
}

class DigliinkResellerApp extends StatefulWidget {
  const DigliinkResellerApp({super.key});

  @override
  State<DigliinkResellerApp> createState() => _DigliinkResellerAppState();
}

class _DigliinkResellerAppState extends State<DigliinkResellerApp> {
  final AppLinks _appLinks = AppLinks();
  StreamSubscription<Uri>? _linkSub;
  String? _lastOpenedCard;

  @override
  void initState() {
    super.initState();
    _initDeepLinks();
  }

  @override
  void dispose() {
    _linkSub?.cancel();
    super.dispose();
  }

  Future<void> _initDeepLinks() async {
    try {
      final initialUri = await _appLinks.getInitialLink();
      if (initialUri != null) {
        WidgetsBinding.instance
            .addPostFrameCallback((_) => _handleUri(initialUri));
      }
      _linkSub = _appLinks.uriLinkStream.listen(_handleUri);
    } catch (_) {
      // Deep links are a convenience path; the app must still open normally.
    }
  }

  void _handleUri(Uri uri) {
    final cardId = _extractCardId(uri);
    if (cardId == null || cardId == _lastOpenedCard) return;
    _lastOpenedCard = cardId;
    appNavigatorKey.currentState
        ?.push(
      MaterialPageRoute(
          builder: (_) => PublicCardScreen(identificativo: cardId)),
    )
        .then(
      (_) {
        if (_lastOpenedCard == cardId) _lastOpenedCard = null;
      },
    );
  }

  String? _extractCardId(Uri uri) {
    if (uri.scheme == 'digilink' &&
        uri.host == 'card' &&
        uri.pathSegments.isNotEmpty) {
      return uri.pathSegments.first.trim();
    }

    final host = uri.host.toLowerCase();
    if (host != 'digilink.cards' && host != 'www.digilink.cards') {
      return null;
    }
    final segments = uri.pathSegments;
    final cardIndex = segments.indexOf('card');
    if (cardIndex < 1 || segments[cardIndex - 1] != 'app') {
      return null;
    }
    if (segments.length <= cardIndex + 1) {
      return null;
    }
    final id = segments[cardIndex + 1].trim();
    return id.isEmpty ? null : id;
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (_) => AuthProvider()),
        ChangeNotifierProvider(create: (_) => DashboardProvider()),
      ],
      child: MaterialApp(
        navigatorKey: appNavigatorKey,
        title: 'Digilink',
        debugShowCheckedModeBanner: false,
        theme: AppTheme.light,
        home: const _AuthGate(),
      ),
    );
  }
}

class _AuthGate extends StatefulWidget {
  const _AuthGate();

  @override
  State<_AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<_AuthGate> {
  bool _checking = true;

  @override
  void initState() {
    super.initState();
    _check();
  }

  Future<void> _check() async {
    await context.read<AuthProvider>().checkAuth();
    if (mounted) setState(() => _checking = false);
  }

  @override
  Widget build(BuildContext context) {
    if (_checking) {
      return Scaffold(
        backgroundColor: AppColors.bg,
        body: Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: 72,
                height: 72,
                decoration: BoxDecoration(
                  color: AppColors.card,
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: AppColors.border),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.orange.withValues(alpha: 0.1),
                      blurRadius: 20,
                      offset: const Offset(0, 6),
                    ),
                  ],
                ),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(19),
                  child: SvgPicture.asset(
                    'assets/images/logomark.svg',
                    colorFilter: const ColorFilter.mode(
                        AppColors.indigo, BlendMode.srcIn),
                    fit: BoxFit.cover,
                  ),
                ),
              ),
              const SizedBox(height: 20),
              const SizedBox(
                width: 28,
                height: 28,
                child: CircularProgressIndicator(
                    strokeWidth: 2.5, color: AppColors.orange),
              ),
            ],
          ),
        ),
      );
    }

    final isAuth = context.watch<AuthProvider>().isAuthenticated;
    return isAuth ? const AppShell() : const LoginScreen();
  }
}
