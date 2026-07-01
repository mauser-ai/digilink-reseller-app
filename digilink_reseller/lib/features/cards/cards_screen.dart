import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:intl/intl.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';

class CardsScreen extends StatefulWidget {
  const CardsScreen({super.key});

  @override
  State<CardsScreen> createState() => _CardsScreenState();
}

class _CardsScreenState extends State<CardsScreen> with SingleTickerProviderStateMixin {
  bool _isLoading = true;
  String? _error;

  int _neutralStock = 0;
  int _totalNeutral = 0;
  int _soldNeutral  = 0;

  List<Map<String, dynamic>> _movements = [];
  List<Map<String, dynamic>> _soldCards = [];

  late final TabController _tabCtrl;
  final _dateFmt = DateFormat('dd/MM/yyyy', 'it_IT');

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 2, vsync: this);
    _load();
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.cards);
    if (!mounted) return;
    if (res['success'] == true) {
      final data = res['data'] as Map<String, dynamic>? ?? {};
      setState(() {
        _neutralStock = (data['neutral_stock'] as num?)?.toInt() ?? 0;
        _totalNeutral = (data['total_neutral'] as num?)?.toInt() ?? 0;
        _soldNeutral  = (data['sold_neutral']  as num?)?.toInt() ?? 0;
        _movements = List<Map<String, dynamic>>.from(
          (data['supply_movements'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
        );
        _soldCards = List<Map<String, dynamic>>.from(
          (data['sold_cards'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
        );
        _isLoading = false;
      });
    } else {
      setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
    }
  }

  String _fmtDate(String raw) {
    try { return _dateFmt.format(DateTime.parse(raw)); } catch (_) { return raw; }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Card'),
        backgroundColor: AppColors.card,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _isLoading ? null : _load,
            tooltip: 'Aggiorna',
          ),
        ],
        bottom: TabBar(
          controller: _tabCtrl,
          labelColor: AppColors.orange,
          unselectedLabelColor: AppColors.subtext,
          indicatorColor: AppColors.orange,
          tabs: const [
            Tab(text: 'Rifornimenti'),
            Tab(text: 'Vendute'),
          ],
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: AppColors.orange))
          : _error != null
              ? _buildError()
              : Column(
                  children: [
                    _buildStockHeader(),
                    Expanded(
                      child: TabBarView(
                        controller: _tabCtrl,
                        children: [
                          _buildMovementsList(),
                          _buildSoldCardsList(),
                        ],
                      ),
                    ),
                  ],
                ),
    );
  }

  Widget _buildError() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(Icons.error_outline, size: 48, color: AppColors.subtext),
          const SizedBox(height: 12),
          Text(_error!, style: const TextStyle(color: AppColors.subtext)),
          const SizedBox(height: 20),
          ElevatedButton(onPressed: _load, child: const Text('Riprova')),
        ],
      ),
    );
  }

  Widget _buildStockHeader() {
    return Container(
      color: AppColors.card,
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 20),
      child: Row(
        children: [
          Expanded(child: _stockTile('Disponibili', '$_neutralStock', AppColors.success, AppColors.successBg, Icons.inventory_2_outlined)),
          const SizedBox(width: 10),
          Expanded(child: _stockTile('Vendute', '$_soldNeutral', AppColors.orange, AppColors.orangeMuted, Icons.check_circle_outline)),
          const SizedBox(width: 10),
          Expanded(child: _stockTile('Totale\nricevute', '$_totalNeutral', AppColors.subtext, AppColors.bg, Icons.credit_card_outlined)),
        ],
      ),
    ).animate().fadeIn(duration: 300.ms);
  }

  Widget _stockTile(String label, String value, Color color, Color bg, IconData icon) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 10),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: color.withAlpha(51)),
      ),
      child: Column(
        children: [
          Icon(icon, size: 20, color: color),
          const SizedBox(height: 6),
          Text(value,
              style: TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: color)),
          const SizedBox(height: 2),
          Text(label,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: AppColors.subtext)),
        ],
      ),
    );
  }

  Widget _buildMovementsList() {
    if (_movements.isEmpty) {
      return _buildEmpty(
        Icons.local_shipping_outlined,
        'Nessun rifornimento',
        'I rifornimenti di card neutre vengono assegnati dall\'amministratore della piattaforma.',
      );
    }
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _movements.length,
      itemBuilder: (_, i) {
        final m        = _movements[i];
        final qty      = m['qty']           as int?    ?? 0;
        final ref      = m['reference']     as String? ?? '';
        final ddt      = m['ddt_code']      as String? ?? '';
        final delivery = m['delivery_type'] as String? ?? 'shipment';
        final date     = m['date']          as String? ?? '';
        final notes    = m['notes']         as String? ?? '';

        return Container(
          margin: const EdgeInsets.only(bottom: 10),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.card,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppColors.border),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 44, height: 44,
                decoration: BoxDecoration(
                  color: AppColors.successBg,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.add_box_outlined, color: AppColors.success, size: 22),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text('+$qty card neutre',
                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AppColors.text)),
                        const Spacer(),
                        _chip(
                          delivery == 'manual' ? 'Consegna diretta' : 'Spedizione',
                          delivery == 'manual' ? AppColors.orange : AppColors.subtext,
                        ),
                      ],
                    ),
                    if (ref.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text('Rif. $ref', style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                    ],
                    if (ddt.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text('DDT: $ddt', style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                    ],
                    if (notes.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(notes, style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                    ],
                    if (date.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Text(_fmtDate(date),
                          style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ).animate().fadeIn(duration: 300.ms, delay: Duration(milliseconds: i * 40));
      },
    );
  }

  Widget _buildSoldCardsList() {
    if (_soldCards.isEmpty) {
      return _buildEmpty(
        Icons.sell_outlined,
        'Nessuna card venduta',
        'Le card vengono associate automaticamente ai clienti al momento della vendita.',
      );
    }
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _soldCards.length,
      itemBuilder: (_, i) {
        final c      = _soldCards[i];
        final id     = c['identifier']     as String? ?? '';
        final order  = c['order_code']     as String? ?? '';
        final email  = c['customer_email'] as String? ?? '';
        final soldAt = c['sold_at']        as String? ?? '';

        return Container(
          margin: const EdgeInsets.only(bottom: 10),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.card,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppColors.border),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 44, height: 44,
                decoration: BoxDecoration(
                  color: AppColors.orangeMuted,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.credit_card, color: AppColors.orange, size: 22),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            id.isNotEmpty ? id : '—',
                            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700,
                                color: AppColors.text, letterSpacing: 0.5),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        _chip('Assegnata', AppColors.success),
                      ],
                    ),
                    if (email.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Row(
                        children: [
                          const Icon(Icons.person_outline, size: 13, color: AppColors.subtext),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(email,
                                style: const TextStyle(fontSize: 12, color: AppColors.subtext),
                                overflow: TextOverflow.ellipsis),
                          ),
                        ],
                      ),
                    ],
                    if (order.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text('Ordine: $order',
                          style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
                    ],
                    if (soldAt.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(_fmtDate(soldAt),
                          style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ).animate().fadeIn(duration: 300.ms, delay: Duration(milliseconds: i * 40));
      },
    );
  }

  Widget _buildEmpty(IconData icon, String title, String subtitle) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(40),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 72, height: 72,
              decoration: BoxDecoration(
                color: AppColors.bg,
                shape: BoxShape.circle,
                border: Border.all(color: AppColors.border, width: 2),
              ),
              child: Icon(icon, size: 34, color: AppColors.subtext),
            ),
            const SizedBox(height: 18),
            Text(title,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.text)),
            const SizedBox(height: 8),
            Text(subtitle,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 13, color: AppColors.subtext, height: 1.5)),
          ],
        ),
      ),
    );
  }

  Widget _chip(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withAlpha(26),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withAlpha(76)),
      ),
      child: Text(label,
          style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: color)),
    );
  }
}
