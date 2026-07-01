import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:intl/intl.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';

class UserOrdersScreen extends StatefulWidget {
  const UserOrdersScreen({super.key});

  @override
  State<UserOrdersScreen> createState() => _UserOrdersScreenState();
}

class _UserOrdersScreenState extends State<UserOrdersScreen> {
  bool _isLoading = true;
  String? _error;
  List<Map<String, dynamic>> _orders = [];
  final _dateFmt  = DateFormat('dd/MM/yyyy', 'it_IT');
  final _currFmt  = NumberFormat.currency(locale: 'it_IT', symbol: '€', decimalDigits: 2);

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.userOrders);
    if (!mounted) return;
    if (res['success'] == true) {
      final data = res['data'] as Map<String, dynamic>? ?? {};
      setState(() {
        _orders    = (data['orders'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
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
        title: const Text('.ordini'),
        backgroundColor: AppColors.card,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _isLoading ? null : _load,
            tooltip: 'Aggiorna',
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: AppColors.indigo))
          : _error != null
              ? _buildError()
              : _orders.isEmpty
                  ? _buildEmpty()
                  : _buildList(),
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

  Widget _buildEmpty() {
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
              child: const Icon(Icons.receipt_long_outlined, size: 34, color: AppColors.subtext),
            ),
            const SizedBox(height: 18),
            const Text('Nessun ordine',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.text)),
            const SizedBox(height: 8),
            const Text('Non hai ancora effettuato nessun ordine.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, color: AppColors.subtext, height: 1.5)),
          ],
        ),
      ),
    );
  }

  Widget _buildList() {
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _orders.length,
      itemBuilder: (_, i) {
        final o          = _orders[i];
        final numero     = o['numero_ordine']  as String? ?? '';
        final data       = o['data']           as String? ?? '';
        final quantita   = o['quantita']       as int?    ?? 0;
        final tipologia  = o['tipologia']      as String? ?? '';
        final statoNome  = o['stato_nome']     as String? ?? '';
        final statoColor = o['stato_colore']   as String? ?? '#888888';
        final importo    = (o['importo']       as num?)?.toDouble() ?? 0.0;

        Color color;
        try { color = _hexToColor(statoColor); }
        catch (_) { color = AppColors.subtext; }

        return Container(
          margin: const EdgeInsets.only(bottom: 10),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.card,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.border),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 46, height: 46,
                decoration: BoxDecoration(
                  color: AppColors.indigoMuted,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.receipt_long_outlined, color: AppColors.indigo, size: 22),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text('#$numero',
                            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: AppColors.text)),
                        const Spacer(),
                        _statusChip(statoNome, color),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '$quantita card · $tipologia',
                      style: const TextStyle(fontSize: 12, color: AppColors.subtext),
                    ),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        Text(_fmtDate(data),
                            style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
                        const Spacer(),
                        Text(_currFmt.format(importo),
                            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.text)),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ).animate().fadeIn(duration: 280.ms, delay: Duration(milliseconds: i * 40));
      },
    );
  }

  Widget _statusChip(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withAlpha(26),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withAlpha(76)),
      ),
      child: Text(label, style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: color)),
    );
  }

  Color _hexToColor(String hex) {
    hex = hex.replaceAll('#', '');
    if (hex.length == 6) hex = 'FF$hex';
    return Color(int.parse(hex, radix: 16));
  }
}
