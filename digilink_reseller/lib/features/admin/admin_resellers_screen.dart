import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';
import 'admin_reseller_detail_screen.dart';
import 'admin_assign_screen.dart';

class AdminResellersScreen extends StatefulWidget {
  const AdminResellersScreen({super.key});

  @override
  State<AdminResellersScreen> createState() => _AdminResellersScreenState();
}

class _AdminResellersScreenState extends State<AdminResellersScreen> {
  List<Map<String, dynamic>> _resellers = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _loading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.adminResellers);
    if (!mounted) return;
    if (res['success'] == true) {
      final raw = res['data'];
      setState(() {
        _resellers = List<Map<String, dynamic>>.from((raw is List) ? raw : []);
        _loading = false;
      });
    } else {
      setState(() { _error = res['error'] as String? ?? 'Errore'; _loading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Rivenditori'),
        backgroundColor: AppColors.card,
        foregroundColor: AppColors.text,
        elevation: 0,
        surfaceTintColor: Colors.transparent,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(height: 1, color: AppColors.border),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_outlined),
            onPressed: _load,
            tooltip: 'Aggiorna',
          ),
        ],
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return const Center(child: CircularProgressIndicator(color: AppColors.indigo));
    }
    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline, color: AppColors.error, size: 48),
              const SizedBox(height: 16),
              Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: AppColors.subtext)),
              const SizedBox(height: 20),
              FilledButton(onPressed: _load, child: const Text('Riprova')),
            ],
          ),
        ),
      );
    }
    if (_resellers.isEmpty) {
      return const Center(
        child: Text('Nessun rivenditore trovato', style: TextStyle(color: AppColors.subtext)),
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      color: AppColors.indigo,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _resellers.length,
        itemBuilder: (context, i) => _ResellerCard(
          reseller: _resellers[i],
          onAssign: () => Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => AdminAssignScreen(
                preselectedResellerId: _resellers[i]['id'] as int?,
                preselectedResellerLabel: _resellers[i]['label'] as String?,
              ),
            ),
          ),
        ).animate(delay: (i * 40).ms).fadeIn(duration: 300.ms).slideY(begin: 0.15),
      ),
    );
  }
}

class _ResellerCard extends StatelessWidget {
  final Map<String, dynamic> reseller;
  final VoidCallback onAssign;

  const _ResellerCard({required this.reseller, required this.onAssign});

  @override
  Widget build(BuildContext context) {
    final label        = reseller['label'] as String? ?? '';
    final email        = reseller['email'] as String? ?? '';
    final neutralStock = reseller['neutral_stock'] as int? ?? 0;
    final pending      = reseller['pending_requests'] as int? ?? 0;

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () => Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => AdminResellerDetailScreen(reseller: reseller)),
        ),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Container(
                width: 44, height: 44,
                decoration: BoxDecoration(
                  color: AppColors.indigoMuted,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.storefront_outlined, color: AppColors.indigo, size: 22),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(label, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600, color: AppColors.text)),
                    const SizedBox(height: 2),
                    Text(email, style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        _Badge(label: '$neutralStock disponibili', color: AppColors.indigo, bg: AppColors.indigoMuted),
                        if (pending > 0) ...[
                          const SizedBox(width: 6),
                          _Badge(label: '$pending richieste', color: AppColors.warning, bg: AppColors.warningBg),
                        ],
                      ],
                    ),
                  ],
                ),
              ),
              IconButton(
                icon: const Icon(Icons.qr_code_scanner, color: AppColors.indigo, size: 22),
                onPressed: onAssign,
                tooltip: 'Assegna card',
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  final String label;
  final Color color;
  final Color bg;

  const _Badge({required this.label, required this.color, required this.bg});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(6)),
      child: Text(label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: color)),
    );
  }
}
