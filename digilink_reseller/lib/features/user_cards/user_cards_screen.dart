import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';
import 'card_detail_screen.dart';

class UserCardsScreen extends StatefulWidget {
  const UserCardsScreen({super.key});

  @override
  State<UserCardsScreen> createState() => _UserCardsScreenState();
}

class _UserCardsScreenState extends State<UserCardsScreen> {
  bool _isLoading = true;
  String? _error;

  List<Map<String, dynamic>> _mycards = [];
  List<Map<String, dynamic>> _waiting = [];
  List<Map<String, dynamic>> _assocGroups = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.userCards);
    if (!mounted) return;
    if (res['success'] == true) {
      final data = res['data'] as Map<String, dynamic>? ?? {};
      setState(() {
        _mycards    = _toList(data['mycards']);
        _waiting    = _toList(data['waiting']);
        _assocGroups = _toList(data['assoc_groups']);
        _isLoading  = false;
      });
    } else {
      setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
    }
  }

  List<Map<String, dynamic>> _toList(dynamic raw) =>
      (raw as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('.cards'),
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
              : _buildContent(),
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

  Widget _buildContent() {
    final hasContent = _mycards.isNotEmpty || _waiting.isNotEmpty || _assocGroups.isNotEmpty;
    if (!hasContent) {
      return _buildEmpty();
    }

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (_waiting.isNotEmpty) ...[
          _sectionHeader('In attesa di associazione', AppColors.warning),
          const SizedBox(height: 8),
          ..._waiting.map((w) => _buildWaitingItem(w)),
          const SizedBox(height: 20),
        ],
        if (_mycards.isNotEmpty) ...[
          _sectionHeader('Le mie card', AppColors.indigo),
          const SizedBox(height: 8),
          ..._mycards.asMap().entries.map((e) => _buildCardItem(e.value, e.key)),
          const SizedBox(height: 20),
        ],
        for (final group in _assocGroups) ...[
          _sectionHeader(group['admin_name'] as String? ?? 'Card associate', AppColors.subtext),
          const SizedBox(height: 8),
          ..._toList(group['cards']).asMap().entries.map((e) => _buildCardItem(e.value, e.key)),
          const SizedBox(height: 20),
        ],
      ],
    );
  }

  Widget _sectionHeader(String title, Color color) {
    return Row(
      children: [
        Container(
          width: 4, height: 18,
          decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(2)),
        ),
        const SizedBox(width: 10),
        Text(title,
            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: color)),
      ],
    );
  }

  Widget _buildCardItem(Map<String, dynamic> card, int index) {
    final id         = card['identificativo'] as String? ?? '';
    final nome       = card['nome_display']   as String? ?? '';
    final tipo       = card['tipo']           as String? ?? '';
    final isLinked   = card['is_linked']      as bool?   ?? false;
    final orderNum   = card['order_number']   as String? ?? '';

    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: () => Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => CardDetailScreen(identificativo: id)),
      ).then((_) => _load()),
      child: Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.card,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppColors.border),
        ),
        child: Row(
          children: [
            Container(
              width: 46, height: 46,
              decoration: BoxDecoration(
                color: AppColors.indigoMuted,
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Icon(Icons.credit_card, color: AppColors.indigo, size: 24),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    nome.isNotEmpty ? nome : id,
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.text),
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 3),
                  Text(
                    nome.isNotEmpty ? id : '',
                    style: const TextStyle(fontSize: 11, color: AppColors.subtext),
                    overflow: TextOverflow.ellipsis,
                  ),
                  if (orderNum.isNotEmpty)
                    Text('Ordine #$orderNum',
                        style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
                ],
              ),
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                _chip(tipo, AppColors.subtext),
                const SizedBox(height: 4),
                _chip(
                  isLinked ? 'Attiva' : 'Non assegnata',
                  isLinked ? AppColors.success : AppColors.warning,
                ),
              ],
            ),
            const SizedBox(width: 4),
            const Icon(Icons.chevron_right_rounded, size: 18, color: AppColors.subtext),
          ],
        ),
      ),
    ).animate().fadeIn(duration: 280.ms, delay: Duration(milliseconds: index * 40));
  }

  Widget _buildWaitingItem(Map<String, dynamic> w) {
    final num = w['numero_ordine'] as String? ?? '';
    final qty = w['quantita']     as int?    ?? 0;
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.warningBg,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.warning.withAlpha(76)),
      ),
      child: Row(
        children: [
          const Icon(Icons.hourglass_empty_rounded, color: AppColors.warning, size: 22),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('$qty card in attesa di associazione',
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.warning)),
                if (num.isNotEmpty)
                  Text('Ordine #$num',
                      style: const TextStyle(fontSize: 11, color: AppColors.warning)),
              ],
            ),
          ),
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
              child: const Icon(Icons.credit_card_outlined, size: 34, color: AppColors.subtext),
            ),
            const SizedBox(height: 18),
            const Text('Nessuna card',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.text)),
            const SizedBox(height: 8),
            const Text('Non hai ancora nessuna card NFC associata al tuo account.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, color: AppColors.subtext, height: 1.5)),
          ],
        ),
      ),
    );
  }

  Widget _chip(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: color.withAlpha(26),
        borderRadius: BorderRadius.circular(7),
        border: Border.all(color: color.withAlpha(76)),
      ),
      child: Text(label, style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: color)),
    );
  }
}
