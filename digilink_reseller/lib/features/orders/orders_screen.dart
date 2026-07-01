import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:intl/intl.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> with SingleTickerProviderStateMixin {
  bool _isLoading = true;
  List<Map<String, dynamic>> _orders = [];
  String? _error;
  String _filter = 'all';
  late TabController _tabCtrl;

  final _tabs = ['all', 'neutral', 'logo', 'custom'];
  final _tabLabels = ['Tutti', 'Neutre', 'Logo', 'Personalizzate'];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: _tabs.length, vsync: this);
    _tabCtrl.addListener(() {
      if (!_tabCtrl.indexIsChanging) {
        setState(() => _filter = _tabs[_tabCtrl.index]);
      }
    });
    _load();
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.orders);
    if (mounted) {
      if (res['success'] == true) {
        final data = res['data'] as Map<String, dynamic>? ?? {};
        final list = (data['orders'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
        setState(() { _orders = list; _isLoading = false; });
      } else {
        setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
      }
    }
  }

  List<Map<String, dynamic>> get _filtered {
    if (_filter == 'all') return _orders;
    return _orders.where((o) {
      switch (_filter) {
        case 'neutral': return (int.tryParse(o['neutral_qty']?.toString() ?? '0') ?? 0) > 0;
        case 'logo': return (int.tryParse(o['logo_qty']?.toString() ?? '0') ?? 0) > 0;
        case 'custom': return (int.tryParse(o['custom_qty']?.toString() ?? '0') ?? 0) > 0;
        default: return true;
      }
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Ordini'),
        backgroundColor: AppColors.card,
        bottom: TabBar(
          controller: _tabCtrl,
          isScrollable: true,
          tabAlignment: TabAlignment.start,
          labelColor: AppColors.orange,
          unselectedLabelColor: AppColors.subtext,
          indicatorColor: AppColors.orange,
          indicatorSize: TabBarIndicatorSize.label,
          labelStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
          tabs: _tabLabels.map((l) => Tab(text: l)).toList(),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: AppColors.orange))
          : _error != null
              ? Center(child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.error_outline, size: 48, color: AppColors.subtext),
                    const SizedBox(height: 12),
                    Text(_error!, style: const TextStyle(color: AppColors.subtext)),
                    const SizedBox(height: 20),
                    ElevatedButton(onPressed: _load, child: const Text('Riprova')),
                  ],
                ))
              : RefreshIndicator(
                  color: AppColors.orange,
                  onRefresh: _load,
                  child: _filtered.isEmpty
                      ? const Center(child: Text('Nessun ordine', style: TextStyle(color: AppColors.subtext)))
                      : ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _filtered.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (context, i) => _OrderCard(
                            order: _filtered[i],
                            animDelay: i * 40,
                          ),
                        ),
                ),
    );
  }
}

class _OrderCard extends StatelessWidget {
  final Map<String, dynamic> order;
  final int animDelay;

  const _OrderCard({required this.order, this.animDelay = 0});

  @override
  Widget build(BuildContext context) {
    final code = order['order_code'] as String? ?? '';
    final date = order['created_at'] as String? ?? '';
    final neutral = int.tryParse(order['neutral_qty']?.toString() ?? '0') ?? 0;
    final logo = int.tryParse(order['logo_qty']?.toString() ?? '0') ?? 0;
    final custom = int.tryParse(order['custom_qty']?.toString() ?? '0') ?? 0;
    final total = neutral + logo + custom;
    final amount = double.tryParse(order['total_amount']?.toString() ?? '0') ?? 0;
    final status = order['status'] as String? ?? 'paid';
    final email = order['customer_email'] as String? ?? '';

    String dateStr = '';
    try {
      if (date.isNotEmpty) dateStr = DateFormat('dd/MM/yyyy').format(DateTime.parse(date));
    } catch (_) {}

    final statusInfo = _statusInfo(status);

    return Container(
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: AppColors.orangeMuted,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.receipt_outlined, color: AppColors.orange, size: 20),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('#$code',
                              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AppColors.text)),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            decoration: BoxDecoration(
                              color: statusInfo.$2,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(statusInfo.$1,
                                style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: statusInfo.$3)),
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(dateStr, style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
            decoration: const BoxDecoration(
              border: Border(top: BorderSide(color: AppColors.border)),
            ),
            child: Row(
              children: [
                _Chip(label: '$total card', icon: Icons.style_outlined),
                const SizedBox(width: 8),
                if (neutral > 0) _Chip(label: 'N×$neutral', color: AppColors.orangeVeryLight),
                if (logo > 0) ...[const SizedBox(width: 6), _Chip(label: 'L×$logo', color: AppColors.orangeSoft)],
                if (custom > 0) ...[const SizedBox(width: 6), _Chip(label: 'P×$custom', color: AppColors.orangeLight)],
                const Spacer(),
                if (amount > 0)
                  Text(
                    NumberFormat.currency(locale: 'it_IT', symbol: '€').format(amount),
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.text),
                  ),
              ],
            ),
          ),
          if (email.isNotEmpty)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
              child: Row(
                children: [
                  const Icon(Icons.person_outline, size: 14, color: AppColors.subtext),
                  const SizedBox(width: 6),
                  Text(email, style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                ],
              ),
            ),
        ],
      ),
    )
        .animate(delay: Duration(milliseconds: animDelay))
        .fadeIn(duration: 350.ms)
        .slideY(begin: 0.1, curve: Curves.easeOut);
  }

  (String, Color, Color) _statusInfo(String status) {
    switch (status) {
      case 'paid': return ('Pagato', AppColors.successBg, AppColors.success);
      case 'failed': return ('Errore sync', AppColors.errorBg, AppColors.error);
      default: return ('In verifica', AppColors.warningBg, AppColors.warning);
    }
  }
}

class _Chip extends StatelessWidget {
  final String label;
  final IconData? icon;
  final Color color;

  const _Chip({required this.label, this.icon, this.color = AppColors.bg});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 12, color: AppColors.subtext),
            const SizedBox(width: 4),
          ],
          Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.text)),
        ],
      ),
    );
  }
}
