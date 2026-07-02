import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../core/theme.dart';
import '../features/auth/auth_provider.dart';
// Reseller screens
import '../features/dashboard/dashboard_screen.dart';
import '../features/orders/orders_screen.dart';
import '../features/requests/requests_screen.dart';
import '../features/buy/buy_screen.dart';
import '../features/account/account_screen.dart';
// User screens
import '../features/user_cards/user_cards_screen.dart';
import '../features/user_orders/user_orders_screen.dart';
import '../features/user_account/user_account_screen.dart';
// Admin screens
import '../features/admin/admin_resellers_screen.dart';
import '../features/admin/admin_assign_screen.dart';
import '../features/admin/admin_platform_screen.dart';

const double _kDesktop = 800;

class AppShell extends StatelessWidget {
  const AppShell({super.key});

  @override
  Widget build(BuildContext context) {
    final tipologia = context.watch<AuthProvider>().tipologia;
    if (tipologia == 3) return const _SuperAdminShell();
    if (tipologia == 2) return const _ResellerShell();
    return const _UserShell();
  }
}

// ── Reseller (orange) ─────────────────────────────────────────────────────────

class _ResellerShell extends StatefulWidget {
  const _ResellerShell();
  @override
  State<_ResellerShell> createState() => _ResellerShellState();
}

class _ResellerShellState extends State<_ResellerShell> {
  int _idx = 0;
  void _go(int i) => setState(() => _idx = i);

  static const _screens = [
    DashboardScreen(),
    OrdersScreen(),
    RequestsScreen(),
    BuyScreen(),
    AccountScreen(),
  ];

  static const _deskItems = [
    _DeskItem(0, 'dashboard'),
    _DeskItem(1, 'ordini'),
    _DeskItem(2, 'richieste'),
    _DeskItem(4, 'account'),
  ];

  @override
  Widget build(BuildContext context) {
    final desktop = MediaQuery.of(context).size.width >= _kDesktop;

    if (desktop) {
      return Scaffold(
        backgroundColor: AppColors.bg,
        body: Column(children: [
          _DesktopTopBar(
            sectionLabel: 'PANNELLO DI CONTROLLO',
            accentColor: AppColors.orange,
            accentMuted: AppColors.orangeMuted,
            current: _idx,
            onTap: _go,
            items: _deskItems,
            ctaItem: const _DeskItem(3, 'Vendi'),
          ),
          Expanded(
              child: _DesktopContentArea(
                  child: IndexedStack(index: _idx, children: _screens))),
        ]),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.bg,
      body: IndexedStack(index: _idx, children: _screens),
      bottomNavigationBar: _FloatingNavBar(children: [
        _NavTab(
            icon: Icons.grid_view_outlined,
            activeIcon: Icons.grid_view_rounded,
            index: 0,
            current: _idx,
            onTap: _go),
        _NavTab(
            icon: Icons.receipt_long_outlined,
            activeIcon: Icons.receipt_long_rounded,
            index: 1,
            current: _idx,
            onTap: _go),
        _VendiButton(isSelected: _idx == 3, onTap: () => _go(3)),
        _NavTab(
            icon: Icons.inbox_outlined,
            activeIcon: Icons.inbox_rounded,
            index: 2,
            current: _idx,
            onTap: _go),
        _NavTab(
            icon: Icons.person_outline,
            activeIcon: Icons.person,
            index: 4,
            current: _idx,
            onTap: _go),
      ]),
    );
  }
}

// ── User (indigo) ─────────────────────────────────────────────────────────────

class _UserShell extends StatefulWidget {
  const _UserShell();
  @override
  State<_UserShell> createState() => _UserShellState();
}

class _UserShellState extends State<_UserShell> {
  int _idx = 0;
  void _go(int i) => setState(() => _idx = i);

  static const _screens = [
    UserCardsScreen(),
    UserOrdersScreen(),
    UserAccountScreen(),
  ];

  static const _deskItems = [
    _DeskItem(0, 'cards'),
    _DeskItem(1, 'ordini'),
    _DeskItem(2, 'account'),
  ];

  ThemeData _theme(BuildContext context) => Theme.of(context).copyWith(
        colorScheme:
            Theme.of(context).colorScheme.copyWith(primary: AppColors.indigo),
        elevatedButtonTheme: ElevatedButtonThemeData(
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.indigo,
            foregroundColor: Colors.white,
            elevation: 0,
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          ),
        ),
        inputDecorationTheme: Theme.of(context).inputDecorationTheme.copyWith(
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide:
                    const BorderSide(color: AppColors.indigo, width: 1.5),
              ),
            ),
      );

  @override
  Widget build(BuildContext context) {
    final desktop = MediaQuery.of(context).size.width >= _kDesktop;

    if (desktop) {
      return Scaffold(
        backgroundColor: AppColors.bg,
        body: Column(children: [
          _DesktopTopBar(
            sectionLabel: 'AREA CLIENTE',
            accentColor: AppColors.indigo,
            accentMuted: AppColors.indigoMuted,
            current: _idx,
            onTap: _go,
            items: _deskItems,
          ),
          Expanded(
            child: _DesktopContentArea(
              child: Theme(
                data: _theme(context),
                child: IndexedStack(index: _idx, children: _screens),
              ),
            ),
          ),
        ]),
      );
    }

    return Theme(
      data: _theme(context),
      child: Scaffold(
        backgroundColor: AppColors.bg,
        body: IndexedStack(index: _idx, children: _screens),
        bottomNavigationBar: _FloatingNavBar(children: [
          _NavTab(
              icon: Icons.credit_card_outlined,
              activeIcon: Icons.credit_card,
              index: 0,
              current: _idx,
              onTap: _go,
              activeColor: AppColors.indigo,
              activeBg: AppColors.indigoMuted),
          _NavTab(
              icon: Icons.receipt_long_outlined,
              activeIcon: Icons.receipt_long_rounded,
              index: 1,
              current: _idx,
              onTap: _go,
              activeColor: AppColors.indigo,
              activeBg: AppColors.indigoMuted),
          _NavTab(
              icon: Icons.person_outline,
              activeIcon: Icons.person,
              index: 2,
              current: _idx,
              onTap: _go,
              activeColor: AppColors.indigo,
              activeBg: AppColors.indigoMuted),
        ]),
      ),
    );
  }
}

// ── Super Admin (profile switch) ──────────────────────────────────────────────

enum _SuperAdminMode { platform, resellers }

class _SuperAdminShell extends StatefulWidget {
  const _SuperAdminShell();
  @override
  State<_SuperAdminShell> createState() => _SuperAdminShellState();
}

class _SuperAdminShellState extends State<_SuperAdminShell> {
  int _idx = 0;
  _SuperAdminMode _mode = _SuperAdminMode.platform;

  void _go(int i) => setState(() => _idx = i);
  void _changeMode(_SuperAdminMode mode) {
    if (_mode == mode) return;
    setState(() {
      _mode = mode;
      _idx = 0;
    });
  }

  static const _platformScreens = [
    AdminPlatformScreen(),
    UserAccountScreen(),
  ];

  static const _resellerScreens = [
    AdminResellersScreen(),
    AdminAssignScreen(),
    AccountScreen(),
  ];

  static const _platformDeskItems = [
    _DeskItem(0, 'operativita'),
    _DeskItem(1, 'account'),
  ];

  static const _resellerDeskItems = [
    _DeskItem(0, 'rivenditori'),
    _DeskItem(1, 'assegna / ddt'),
    _DeskItem(2, 'account'),
  ];

  List<Widget> get _screens =>
      _mode == _SuperAdminMode.platform ? _platformScreens : _resellerScreens;

  List<_DeskItem> get _deskItems => _mode == _SuperAdminMode.platform
      ? _platformDeskItems
      : _resellerDeskItems;

  Color get _accent =>
      _mode == _SuperAdminMode.platform ? AppColors.indigo : AppColors.orange;

  Color get _accentMuted => _mode == _SuperAdminMode.platform
      ? AppColors.indigoMuted
      : AppColors.orangeMuted;

  String get _sectionLabel => _mode == _SuperAdminMode.platform
      ? 'SUPER ADMIN'
      : 'GESTIONE RIVENDITORI';

  ThemeData _theme(BuildContext context) => Theme.of(context).copyWith(
        colorScheme: Theme.of(context).colorScheme.copyWith(primary: _accent),
        elevatedButtonTheme: ElevatedButtonThemeData(
          style: ElevatedButton.styleFrom(
            backgroundColor: _accent,
            foregroundColor: Colors.white,
            elevation: 0,
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          ),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final desktop = MediaQuery.of(context).size.width >= _kDesktop;

    if (desktop) {
      return Scaffold(
        backgroundColor: AppColors.bg,
        body: Column(children: [
          _DesktopTopBar(
            sectionLabel: _sectionLabel,
            accentColor: _accent,
            accentMuted: _accentMuted,
            current: _idx,
            onTap: _go,
            items: _deskItems,
            trailing: _SuperAdminModeSwitch(
              mode: _mode,
              onChanged: _changeMode,
              compact: true,
            ),
          ),
          Expanded(
            child: _DesktopContentArea(
              child: Theme(
                data: _theme(context),
                child: IndexedStack(index: _idx, children: _screens),
              ),
            ),
          ),
        ]),
      );
    }

    return Theme(
      data: _theme(context),
      child: Scaffold(
        backgroundColor: AppColors.bg,
        body: Column(
          children: [
            SafeArea(
              bottom: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 4),
                child: _SuperAdminModeSwitch(
                  mode: _mode,
                  onChanged: _changeMode,
                  compact: false,
                ),
              ),
            ),
            Expanded(child: IndexedStack(index: _idx, children: _screens)),
          ],
        ),
        bottomNavigationBar: _FloatingNavBar(children: [
          if (_mode == _SuperAdminMode.platform) ...[
            _NavTab(
                icon: Icons.dashboard_outlined,
                activeIcon: Icons.dashboard,
                index: 0,
                current: _idx,
                onTap: _go,
                activeColor: _accent,
                activeBg: _accentMuted),
            _NavTab(
                icon: Icons.person_outline,
                activeIcon: Icons.person,
                index: 1,
                current: _idx,
                onTap: _go,
                activeColor: _accent,
                activeBg: _accentMuted),
          ] else ...[
            _NavTab(
                icon: Icons.people_outline,
                activeIcon: Icons.people,
                index: 0,
                current: _idx,
                onTap: _go,
                activeColor: _accent,
                activeBg: _accentMuted),
            _NavTab(
                icon: Icons.qr_code_scanner_outlined,
                activeIcon: Icons.qr_code_scanner,
                index: 1,
                current: _idx,
                onTap: _go,
                activeColor: _accent,
                activeBg: _accentMuted),
            _NavTab(
                icon: Icons.person_outline,
                activeIcon: Icons.person,
                index: 2,
                current: _idx,
                onTap: _go,
                activeColor: _accent,
                activeBg: _accentMuted),
          ],
        ]),
      ),
    );
  }
}

class _SuperAdminModeSwitch extends StatelessWidget {
  final _SuperAdminMode mode;
  final ValueChanged<_SuperAdminMode> onChanged;
  final bool compact;

  const _SuperAdminModeSwitch({
    required this.mode,
    required this.onChanged,
    required this.compact,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        mainAxisSize: compact ? MainAxisSize.min : MainAxisSize.max,
        children: [
          _SuperAdminModeButton(
            label: 'Digilink',
            icon: Icons.admin_panel_settings_outlined,
            color: AppColors.indigo,
            selected: mode == _SuperAdminMode.platform,
            compact: compact,
            onTap: () => onChanged(_SuperAdminMode.platform),
          ),
          const SizedBox(width: 4),
          _SuperAdminModeButton(
            label: 'Rivenditori',
            icon: Icons.storefront_outlined,
            color: AppColors.orange,
            selected: mode == _SuperAdminMode.resellers,
            compact: compact,
            onTap: () => onChanged(_SuperAdminMode.resellers),
          ),
        ],
      ),
    );
  }
}

class _SuperAdminModeButton extends StatelessWidget {
  final String label;
  final IconData icon;
  final Color color;
  final bool selected;
  final bool compact;
  final VoidCallback onTap;

  const _SuperAdminModeButton({
    required this.label,
    required this.icon,
    required this.color,
    required this.selected,
    required this.compact,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final foreground = selected ? Colors.white : AppColors.subtext;
    final bg = selected ? color : Colors.transparent;
    final child = Material(
      color: bg,
      borderRadius: BorderRadius.circular(6),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(6),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 160),
          padding: EdgeInsets.symmetric(
            horizontal: compact ? 10 : 12,
            vertical: compact ? 7 : 9,
          ),
          decoration: BoxDecoration(borderRadius: BorderRadius.circular(6)),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            mainAxisSize: compact ? MainAxisSize.min : MainAxisSize.max,
            children: [
              Icon(icon, size: 16, color: foreground),
              const SizedBox(width: 6),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: compact ? 12 : 13,
                    fontWeight: FontWeight.w800,
                    color: foreground,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );

    if (compact) return child;
    return Expanded(child: child);
  }
}

// ── Desktop top nav bar ───────────────────────────────────────────────────────

class _DeskItem {
  final int index;
  final String label;
  const _DeskItem(this.index, this.label);
}

class _DesktopTopBar extends StatelessWidget {
  final String sectionLabel;
  final Color accentColor;
  final Color accentMuted;
  final int current;
  final ValueChanged<int> onTap;
  final List<_DeskItem> items;
  final _DeskItem? ctaItem;
  final Widget? trailing;

  const _DesktopTopBar({
    required this.sectionLabel,
    required this.accentColor,
    required this.accentMuted,
    required this.current,
    required this.onTap,
    required this.items,
    this.ctaItem,
    this.trailing,
  });

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final email = (auth.user?['email'] as String?)?.isNotEmpty == true
        ? auth.user!['email'] as String
        : auth.displayName;

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          height: 72,
          color: AppColors.card,
          padding: const EdgeInsets.symmetric(horizontal: 52),
          child: Row(
            children: [
              // Logo
              Image.asset('assets/images/logo_reseller.png', height: 26),
              const SizedBox(width: 40),
              // Section label
              Text(
                sectionLabel,
                style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: AppColors.text,
                  letterSpacing: 1.2,
                ),
              ),
              const SizedBox(width: 24),
              Container(width: 1, height: 18, color: AppColors.border),
              const SizedBox(width: 24),
              // Nav items
              ...items.map((item) => _DeskNavTab(
                    item: item,
                    active: item.index == current,
                    onTap: () => onTap(item.index),
                    accentColor: accentColor,
                  )),
              // CTA button (Vendi)
              if (ctaItem != null) ...[
                const SizedBox(width: 12),
                _DeskCtaButton(
                  item: ctaItem!,
                  active: ctaItem!.index == current,
                  onTap: () => onTap(ctaItem!.index),
                  color: accentColor,
                  mutedBg: accentMuted,
                ),
              ],
              if (trailing != null) ...[
                const SizedBox(width: 18),
                trailing!,
              ],
              const Spacer(),
              // User email
              Text(
                email,
                style: const TextStyle(
                  fontSize: 13,
                  color: AppColors.subtext,
                  fontWeight: FontWeight.w500,
                ),
              ),
              const SizedBox(width: 12),
              _DeskLogoutBtn(auth: auth),
            ],
          ),
        ),
        Container(height: 1, color: AppColors.border),
      ],
    );
  }
}

class _DeskNavTab extends StatefulWidget {
  final _DeskItem item;
  final bool active;
  final VoidCallback onTap;
  final Color accentColor;

  const _DeskNavTab({
    required this.item,
    required this.active,
    required this.onTap,
    required this.accentColor,
  });

  @override
  State<_DeskNavTab> createState() => _DeskNavTabState();
}

class _DeskNavTabState extends State<_DeskNavTab> {
  bool _hovered = false;

  @override
  Widget build(BuildContext context) {
    final active = widget.active;
    final textColor = active
        ? widget.accentColor
        : (_hovered ? AppColors.text : AppColors.subtext);

    return MouseRegion(
      cursor: SystemMouseCursors.click,
      onEnter: (_) => setState(() => _hovered = true),
      onExit: (_) => setState(() => _hovered = false),
      child: GestureDetector(
        onTap: widget.onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 150),
          height: 72,
          padding: const EdgeInsets.symmetric(horizontal: 18),
          decoration: BoxDecoration(
            border: Border(
              bottom: BorderSide(
                color: active ? widget.accentColor : Colors.transparent,
                width: 2,
              ),
            ),
          ),
          child: Center(
            child: RichText(
              text: TextSpan(
                children: [
                  TextSpan(
                    text: '.',
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.w900,
                      color: widget.accentColor,
                      height: 1,
                    ),
                  ),
                  TextSpan(
                    text: widget.item.label,
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                      color: textColor,
                      letterSpacing: -0.1,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _DeskCtaButton extends StatefulWidget {
  final _DeskItem item;
  final bool active;
  final VoidCallback onTap;
  final Color color;
  final Color mutedBg;

  const _DeskCtaButton({
    required this.item,
    required this.active,
    required this.onTap,
    required this.color,
    required this.mutedBg,
  });

  @override
  State<_DeskCtaButton> createState() => _DeskCtaButtonState();
}

class _DeskCtaButtonState extends State<_DeskCtaButton> {
  bool _hovered = false;

  @override
  Widget build(BuildContext context) {
    final active = widget.active;

    return MouseRegion(
      cursor: SystemMouseCursors.click,
      onEnter: (_) => setState(() => _hovered = true),
      onExit: (_) => setState(() => _hovered = false),
      child: GestureDetector(
        onTap: widget.onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 150),
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
          decoration: BoxDecoration(
            color: active
                ? widget.color
                : (_hovered ? widget.mutedBg : widget.mutedBg),
            borderRadius: BorderRadius.circular(20),
            border: Border.all(
              color:
                  active ? widget.color : widget.color.withValues(alpha: 0.25),
            ),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                Icons.add_rounded,
                size: 14,
                color: active ? Colors.white : widget.color,
              ),
              const SizedBox(width: 5),
              Text(
                widget.item.label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: active ? Colors.white : widget.color,
                  letterSpacing: 0.1,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DeskLogoutBtn extends StatefulWidget {
  final AuthProvider auth;
  const _DeskLogoutBtn({required this.auth});

  @override
  State<_DeskLogoutBtn> createState() => _DeskLogoutBtnState();
}

class _DeskLogoutBtnState extends State<_DeskLogoutBtn> {
  bool _hovered = false;

  @override
  Widget build(BuildContext context) {
    return MouseRegion(
      cursor: SystemMouseCursors.click,
      onEnter: (_) => setState(() => _hovered = true),
      onExit: (_) => setState(() => _hovered = false),
      child: GestureDetector(
        onTap: () => widget.auth.logout(),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 150),
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          decoration: BoxDecoration(
            color: _hovered ? AppColors.border : Colors.transparent,
            borderRadius: BorderRadius.circular(8),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                Icons.logout_rounded,
                size: 14,
                color: _hovered ? AppColors.text : AppColors.subtext,
              ),
              const SizedBox(width: 5),
              Text(
                'Esci',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                  color: _hovered ? AppColors.text : AppColors.subtext,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ── Desktop content area ──────────────────────────────────────────────────────

class _DesktopContentArea extends StatelessWidget {
  final Widget child;
  const _DesktopContentArea({required this.child});

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        const double maxW = 1400;
        const double sidePad = 64;
        final double totalPad = constraints.maxWidth > maxW
            ? (constraints.maxWidth - maxW) / 2 + sidePad
            : sidePad;
        return Padding(
          padding: EdgeInsets.symmetric(horizontal: totalPad),
          child: child,
        );
      },
    );
  }
}

// ── Mobile shared widgets ─────────────────────────────────────────────────────

class _FloatingNavBar extends StatelessWidget {
  final List<Widget> children;
  const _FloatingNavBar({required this.children});

  @override
  Widget build(BuildContext context) {
    return Container(
      color: AppColors.bg,
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 14),
          child: Container(
            decoration: BoxDecoration(
              color: AppColors.card,
              borderRadius: BorderRadius.circular(28),
              boxShadow: const [
                BoxShadow(
                    color: Color(0x14000000),
                    blurRadius: 32,
                    spreadRadius: 0,
                    offset: Offset(0, 10)),
                BoxShadow(
                    color: Color(0x08000000),
                    blurRadius: 8,
                    spreadRadius: 0,
                    offset: Offset(0, 2)),
              ],
            ),
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: children,
            ),
          ),
        ),
      ),
    );
  }
}

class _NavTab extends StatelessWidget {
  final IconData icon;
  final IconData activeIcon;
  final int index;
  final int current;
  final ValueChanged<int> onTap;
  final Color activeColor;
  final Color activeBg;

  const _NavTab({
    required this.icon,
    required this.activeIcon,
    required this.index,
    required this.current,
    required this.onTap,
    this.activeColor = AppColors.orange,
    this.activeBg = AppColors.orangeMuted,
  });

  @override
  Widget build(BuildContext context) {
    final active = current == index;
    return GestureDetector(
      onTap: () => onTap(index),
      behavior: HitTestBehavior.opaque,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 250),
        curve: Curves.easeInOut,
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
        decoration: BoxDecoration(
          color: active ? activeBg : Colors.transparent,
          borderRadius: BorderRadius.circular(16),
        ),
        child: Icon(
          active ? activeIcon : icon,
          color: active ? activeColor : AppColors.subtext,
          size: 22,
        ),
      ),
    );
  }
}

class _VendiButton extends StatelessWidget {
  final bool isSelected;
  final VoidCallback onTap;

  const _VendiButton({required this.isSelected, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      behavior: HitTestBehavior.opaque,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        width: 54,
        height: 54,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: isSelected ? const Color(0xFFE8600C) : AppColors.orange,
          boxShadow: [
            BoxShadow(
              color:
                  AppColors.orange.withValues(alpha: isSelected ? 0.55 : 0.40),
              blurRadius: 20,
              spreadRadius: 0,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        child: const Icon(Icons.add_rounded, color: Colors.white, size: 30),
      ),
    );
  }
}
