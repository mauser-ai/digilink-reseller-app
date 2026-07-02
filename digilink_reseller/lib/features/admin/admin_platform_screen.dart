import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/constants.dart';
import '../../core/theme.dart';

class AdminPlatformScreen extends StatelessWidget {
  const AdminPlatformScreen({super.key});

  static final List<_PlatformAction> _actions = [
    _PlatformAction(
      label: 'Dashboard',
      icon: Icons.dashboard_outlined,
      url: Uri.parse('${ApiConstants.platformBase}/'),
    ),
    _PlatformAction(
      label: 'Ordini',
      icon: Icons.receipt_long_outlined,
      url: Uri.parse('${ApiConstants.platformBase}/#orders.php'),
    ),
    _PlatformAction(
      label: 'Spedizioni',
      icon: Icons.local_shipping_outlined,
      url: Uri.parse('${ApiConstants.platformBase}/#shipments.php'),
    ),
    _PlatformAction(
      label: 'Monitoraggio',
      icon: Icons.query_stats_outlined,
      url: Uri.parse('${ApiConstants.platformBase}/#monitoring.php'),
    ),
    _PlatformAction(
      label: 'Cards',
      icon: Icons.credit_card_outlined,
      url: Uri.parse('${ApiConstants.platformBase}/#cards.php'),
    ),
    _PlatformAction(
      label: 'Clienti',
      icon: Icons.people_alt_outlined,
      url: Uri.parse('${ApiConstants.platformBase}/#customers.php'),
    ),
  ];

  Future<void> _open(BuildContext context, _PlatformAction action) async {
    final opened =
        await launchUrl(action.url, mode: LaunchMode.externalApplication);
    if (!opened && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Non riesco ad aprire la piattaforma'),
          backgroundColor: AppColors.error,
          behavior: SnackBarBehavior.floating,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final desktop = MediaQuery.of(context).size.width >= 800;
    final crossAxisCount = desktop ? 3 : 2;

    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('.digilink'),
        backgroundColor: AppColors.card,
      ),
      body: ListView(
        padding:
            EdgeInsets.fromLTRB(desktop ? 0 : 16, 18, desktop ? 0 : 16, 28),
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            decoration: BoxDecoration(
              color: AppColors.card,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: AppColors.border),
            ),
            child: const Row(
              children: [
                Icon(Icons.admin_panel_settings_outlined,
                    color: AppColors.indigo, size: 22),
                SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'Operativita super admin',
                    style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AppColors.text),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: _actions.length,
            gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: crossAxisCount,
              mainAxisSpacing: 12,
              crossAxisSpacing: 12,
              childAspectRatio: desktop ? 3.1 : 1.42,
            ),
            itemBuilder: (context, index) {
              final action = _actions[index];
              return _PlatformActionTile(
                action: action,
                onTap: () => _open(context, action),
              );
            },
          ),
        ],
      ),
    );
  }
}

class _PlatformAction {
  final String label;
  final IconData icon;
  final Uri url;

  const _PlatformAction({
    required this.label,
    required this.icon,
    required this.url,
  });
}

class _PlatformActionTile extends StatelessWidget {
  final _PlatformAction action;
  final VoidCallback onTap;

  const _PlatformActionTile({
    required this.action,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.card,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(8),
        side: const BorderSide(color: AppColors.border),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(8),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: AppColors.indigoMuted,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(action.icon, color: AppColors.indigo, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  action.label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: AppColors.text,
                  ),
                ),
              ),
              const Icon(Icons.open_in_new_rounded,
                  color: AppColors.subtext, size: 18),
            ],
          ),
        ),
      ),
    );
  }
}
