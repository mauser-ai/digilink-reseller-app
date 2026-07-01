import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';

class AdminAssignScreen extends StatefulWidget {
  final int? preselectedResellerId;
  final String? preselectedResellerLabel;

  const AdminAssignScreen({
    super.key,
    this.preselectedResellerId,
    this.preselectedResellerLabel,
  });

  @override
  State<AdminAssignScreen> createState() => _AdminAssignScreenState();
}

class _AdminAssignScreenState extends State<AdminAssignScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tab;

  List<Map<String, dynamic>> _resellers = [];
  bool _loadingResellers = true;

  @override
  void initState() {
    super.initState();
    _tab = TabController(length: 2, vsync: this);
    _loadResellers();
  }

  @override
  void dispose() {
    _tab.dispose();
    super.dispose();
  }

  Future<void> _loadResellers() async {
    final res = await ApiClient.get(ApiConstants.adminResellers);
    if (!mounted) return;
    if (res['success'] == true) {
      final raw = res['data'];
      setState(() {
        _resellers = List<Map<String, dynamic>>.from((raw is List) ? raw : []);
        _loadingResellers = false;
      });
    } else {
      setState(() => _loadingResellers = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Card & DDT'),
        backgroundColor: AppColors.card,
        foregroundColor: AppColors.text,
        elevation: 0,
        surfaceTintColor: Colors.transparent,
        bottom: TabBar(
          controller: _tab,
          labelColor: AppColors.indigo,
          unselectedLabelColor: AppColors.subtext,
          indicatorColor: AppColors.indigo,
          indicatorSize: TabBarIndicatorSize.label,
          labelStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
          dividerColor: AppColors.border,
          tabs: const [
            Tab(text: 'Assegna'),
            Tab(text: 'DDT spedizioni'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tab,
        children: [
          _AssignTab(
            resellers: _resellers,
            loadingResellers: _loadingResellers,
            preselectedResellerId: widget.preselectedResellerId,
            preselectedResellerLabel: widget.preselectedResellerLabel,
          ),
          _DdtTab(
            resellers: _resellers,
            loadingResellers: _loadingResellers,
          ),
        ],
      ),
    );
  }
}

// ── Tab 1: Assegna card ───────────────────────────────────────────────────────

class _AssignTab extends StatefulWidget {
  final List<Map<String, dynamic>> resellers;
  final bool loadingResellers;
  final int? preselectedResellerId;
  final String? preselectedResellerLabel;

  const _AssignTab({
    required this.resellers,
    required this.loadingResellers,
    this.preselectedResellerId,
    this.preselectedResellerLabel,
  });

  @override
  State<_AssignTab> createState() => _AssignTabState();
}

class _AssignTabState extends State<_AssignTab> {
  int? _selectedResellerId;
  final List<String> _scannedCards = [];
  final _manualCtrl = TextEditingController();
  bool _assigning = false;

  @override
  void initState() {
    super.initState();
    _selectedResellerId = widget.preselectedResellerId;
    if (_selectedResellerId == null && widget.resellers.isNotEmpty) {
      _selectedResellerId = widget.resellers.first['id'] as int?;
    }
  }

  @override
  void didUpdateWidget(_AssignTab old) {
    super.didUpdateWidget(old);
    if (_selectedResellerId == null && widget.resellers.isNotEmpty) {
      setState(() => _selectedResellerId = widget.resellers.first['id'] as int?);
    }
  }

  @override
  void dispose() {
    _manualCtrl.dispose();
    super.dispose();
  }

  String _extractIdentifier(String raw) {
    final trimmed = raw.trim();
    if (trimmed.contains('/')) return trimmed.split('/').last.toUpperCase();
    return trimmed.toUpperCase();
  }

  void _addCard(String raw) {
    final id = _extractIdentifier(raw);
    if (id.isEmpty) return;
    if (_scannedCards.contains(id)) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text('$id già nella lista'),
        behavior: SnackBarBehavior.floating,
        backgroundColor: AppColors.warning,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        duration: const Duration(seconds: 2),
      ));
      return;
    }
    setState(() => _scannedCards.add(id));
  }

  void _removeCard(String id) => setState(() => _scannedCards.remove(id));

  void _addManual() {
    final text = _manualCtrl.text.trim();
    if (text.isEmpty) return;
    _addCard(text);
    _manualCtrl.clear();
  }

  Future<void> _openScanner() async {
    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _ScannerSheet(onScanned: (code) {
        Navigator.pop(context);
        _addCard(code);
      }),
    );
  }

  Future<void> _assign() async {
    if (_selectedResellerId == null) { _showError('Seleziona un rivenditore'); return; }
    if (_scannedCards.isEmpty) { _showError('Nessuna card da assegnare'); return; }

    setState(() => _assigning = true);
    final res = await ApiClient.post(ApiConstants.adminAssignCards, {
      'reseller_id': _selectedResellerId,
      'identifiers': _scannedCards,
    });
    if (!mounted) return;
    setState(() => _assigning = false);

    if (res['success'] == true) {
      final data     = res['data'] as Map<String, dynamic>? ?? {};
      final assigned = data['assigned'] as int? ?? 0;
      final errors   = List<Map<String, dynamic>>.from((data['errors'] as List?) ?? []);
      if (errors.isEmpty) {
        setState(() => _scannedCards.clear());
      } else {
        final failedIds = errors.map((e) => e['identifier'] as String).toSet();
        setState(() => _scannedCards.removeWhere((id) => !failedIds.contains(id)));
      }
      _showResult(assigned, errors);
    } else {
      _showError(res['error'] as String? ?? 'Errore durante l\'assegnazione');
    }
  }

  void _showError(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text(msg),
      backgroundColor: AppColors.error,
      behavior: SnackBarBehavior.floating,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
    ));
  }

  void _showResult(int assigned, List<Map<String, dynamic>> errors) {
    showDialog(
      context: context,
      builder: (_) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Row(children: [
          Icon(assigned > 0 ? Icons.check_circle_outline : Icons.error_outline,
              color: assigned > 0 ? AppColors.success : AppColors.error),
          const SizedBox(width: 10),
          const Text('Risultato'),
        ]),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Assegnate: $assigned card', style: const TextStyle(fontWeight: FontWeight.w600)),
            if (errors.isNotEmpty) ...[
              const SizedBox(height: 12),
              Text('Errori (${errors.length}):', style: const TextStyle(color: AppColors.error, fontWeight: FontWeight.w600)),
              const SizedBox(height: 6),
              ...errors.map((e) => Padding(
                padding: const EdgeInsets.only(bottom: 4),
                child: Text('• ${e['identifier']}: ${e['error']}',
                    style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
              )),
            ],
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Chiudi')),
        ],
      ),
    );
  }

  String? get _selectedLabel {
    if (_selectedResellerId == null) return null;
    final match = widget.resellers.where((r) => r['id'] == _selectedResellerId);
    if (match.isEmpty) return widget.preselectedResellerLabel;
    return match.first['label'] as String?;
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _buildResellerPicker().animate().fadeIn(duration: 300.ms),
                const SizedBox(height: 16),
                _buildManualInput().animate(delay: 60.ms).fadeIn(duration: 300.ms),
                const SizedBox(height: 16),
                _buildScanButton().animate(delay: 120.ms).fadeIn(duration: 300.ms),
                const SizedBox(height: 20),
                if (_scannedCards.isNotEmpty)
                  _buildCardList().animate(delay: 60.ms).fadeIn(duration: 300.ms),
              ],
            ),
          ),
        ),
        if (_scannedCards.isNotEmpty) _buildAssignBar(),
      ],
    );
  }

  Widget _buildResellerPicker() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Rivenditore', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.subtext)),
          const SizedBox(height: 10),
          if (widget.loadingResellers)
            const Center(child: SizedBox(height: 24, width: 24, child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.indigo)))
          else
            DropdownButtonFormField<int>(
              value: _selectedResellerId,
              decoration: InputDecoration(
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.border)),
                enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.border)),
                focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.indigo, width: 1.5)),
              ),
              hint: const Text('Seleziona rivenditore'),
              isExpanded: true,
              items: widget.resellers.map((r) => DropdownMenuItem<int>(
                value: r['id'] as int,
                child: Text(r['label'] as String? ?? '', overflow: TextOverflow.ellipsis),
              )).toList(),
              onChanged: (v) => setState(() => _selectedResellerId = v),
            ),
        ],
      ),
    );
  }

  Widget _buildManualInput() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Inserimento manuale', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.subtext)),
          const SizedBox(height: 10),
          Row(children: [
            Expanded(
              child: TextFormField(
                controller: _manualCtrl,
                textCapitalization: TextCapitalization.characters,
                decoration: InputDecoration(
                  hintText: 'Identificativo card (es. ABC123)',
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.border)),
                  enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.border)),
                  focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.indigo, width: 1.5)),
                ),
                onFieldSubmitted: (_) => _addManual(),
              ),
            ),
            const SizedBox(width: 10),
            FilledButton(
              onPressed: _addManual,
              style: FilledButton.styleFrom(
                backgroundColor: AppColors.indigo,
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
              child: const Text('Aggiungi'),
            ),
          ]),
        ],
      ),
    );
  }

  Widget _buildScanButton() {
    return OutlinedButton.icon(
      onPressed: _openScanner,
      icon: const Icon(Icons.qr_code_scanner, color: AppColors.indigo),
      label: const Text('Scansiona QR Code', style: TextStyle(color: AppColors.indigo, fontWeight: FontWeight.w600)),
      style: OutlinedButton.styleFrom(
        padding: const EdgeInsets.symmetric(vertical: 14),
        side: const BorderSide(color: AppColors.indigo),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      ),
    );
  }

  Widget _buildCardList() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(children: [
            const Text('Card da assegnare', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.subtext)),
            const Spacer(),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
              decoration: BoxDecoration(color: AppColors.indigoMuted, borderRadius: BorderRadius.circular(8)),
              child: Text('${_scannedCards.length}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.indigo)),
            ),
            const SizedBox(width: 8),
            GestureDetector(
              onTap: () => setState(() => _scannedCards.clear()),
              child: const Text('Svuota', style: TextStyle(fontSize: 12, color: AppColors.error)),
            ),
          ]),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: _scannedCards.map((id) => Chip(
              label: Text(id, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
              backgroundColor: AppColors.indigoMuted,
              labelStyle: const TextStyle(color: AppColors.indigo),
              deleteIcon: const Icon(Icons.close, size: 14, color: AppColors.indigo),
              onDeleted: () => _removeCard(id),
              materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
              padding: const EdgeInsets.symmetric(horizontal: 4),
            )).toList(),
          ),
        ],
      ),
    );
  }

  Widget _buildAssignBar() {
    final label = _selectedLabel ?? 'rivenditore selezionato';
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
      decoration: const BoxDecoration(
        color: AppColors.card,
        border: Border(top: BorderSide(color: AppColors.border)),
      ),
      child: FilledButton(
        onPressed: _assigning ? null : _assign,
        style: FilledButton.styleFrom(
          backgroundColor: AppColors.indigo,
          padding: const EdgeInsets.symmetric(vertical: 15),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        ),
        child: _assigning
            ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
            : Text('Assegna ${_scannedCards.length} card a $label',
                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
      ),
    );
  }
}

// ── Tab 2: DDT spedizioni ─────────────────────────────────────────────────────

class _DdtTab extends StatefulWidget {
  final List<Map<String, dynamic>> resellers;
  final bool loadingResellers;

  const _DdtTab({required this.resellers, required this.loadingResellers});

  @override
  State<_DdtTab> createState() => _DdtTabState();
}

class _DdtTabState extends State<_DdtTab> {
  int? _selectedResellerId;
  List<Map<String, dynamic>> _movements = [];
  bool _loading = false;
  final Map<int, TextEditingController> _ddtCtrls = {};
  final Map<int, bool> _saving = {};

  @override
  void didUpdateWidget(_DdtTab old) {
    super.didUpdateWidget(old);
    if (_selectedResellerId == null && widget.resellers.isNotEmpty) {
      _selectedResellerId = widget.resellers.first['id'] as int?;
    }
  }

  @override
  void dispose() {
    for (final c in _ddtCtrls.values) c.dispose();
    super.dispose();
  }

  Future<void> _loadMovements(int resellerId) async {
    setState(() { _loading = true; _movements = []; });
    final res = await ApiClient.get('${ApiConstants.adminSupplyDdt}?reseller_id=$resellerId');
    if (!mounted) return;
    if (res['success'] == true) {
      final raw = res['data']['movements'];
      final list = List<Map<String, dynamic>>.from((raw is List) ? raw : []);
      for (final ctrl in _ddtCtrls.values) ctrl.dispose();
      _ddtCtrls.clear();
      for (final m in list) {
        _ddtCtrls[m['id'] as int] = TextEditingController();
      }
      setState(() { _movements = list; _loading = false; });
    } else {
      setState(() => _loading = false);
    }
  }

  Future<void> _saveDdt(int movementId) async {
    final ctrl = _ddtCtrls[movementId];
    final ddt  = ctrl?.text.trim() ?? '';
    if (ddt.isEmpty) return;

    setState(() => _saving[movementId] = true);
    final res = await ApiClient.patch(ApiConstants.adminSupplyDdt, {
      'movement_id': movementId,
      'ddt_code': ddt,
    });
    if (!mounted) return;
    setState(() => _saving[movementId] = false);

    if (res['success'] == true) {
      setState(() => _movements.removeWhere((m) => m['id'] == movementId));
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: const Text('DDT salvato'),
        backgroundColor: AppColors.success,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        duration: const Duration(seconds: 2),
      ));
    } else {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(res['error'] as String? ?? 'Errore'),
        backgroundColor: AppColors.error,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildPicker(),
          const SizedBox(height: 20),
          if (_loading)
            const Center(child: Padding(
              padding: EdgeInsets.only(top: 40),
              child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.indigo),
            ))
          else if (_movements.isEmpty && _selectedResellerId != null)
            _buildEmpty()
          else
            Expanded(child: _buildList()),
        ],
      ),
    );
  }

  Widget _buildPicker() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Rivenditore', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.subtext)),
          const SizedBox(height: 10),
          if (widget.loadingResellers)
            const SizedBox(height: 24, width: 24, child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.indigo))
          else
            DropdownButtonFormField<int>(
              value: _selectedResellerId,
              decoration: InputDecoration(
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.border)),
                enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.border)),
                focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.indigo, width: 1.5)),
              ),
              hint: const Text('Seleziona rivenditore'),
              isExpanded: true,
              items: widget.resellers.map((r) => DropdownMenuItem<int>(
                value: r['id'] as int,
                child: Text(r['label'] as String? ?? '', overflow: TextOverflow.ellipsis),
              )).toList(),
              onChanged: (v) {
                setState(() => _selectedResellerId = v);
                if (v != null) _loadMovements(v);
              },
            ),
        ],
      ),
    );
  }

  Widget _buildEmpty() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.only(top: 60),
        child: Column(
          children: [
            Icon(Icons.check_circle_outline, size: 48, color: AppColors.success.withValues(alpha: 0.6)),
            const SizedBox(height: 16),
            const Text('Nessuna spedizione in attesa di DDT',
                style: TextStyle(color: AppColors.subtext, fontWeight: FontWeight.w600)),
          ],
        ),
      ),
    );
  }

  Widget _buildList() {
    return ListView.separated(
      itemCount: _movements.length,
      separatorBuilder: (_, __) => const SizedBox(height: 12),
      itemBuilder: (_, i) {
        final m   = _movements[i];
        final id  = m['id'] as int;
        final ref = m['reference'] as String? ?? '';
        final qty = m['qty'] as int? ?? 0;
        final dt  = (m['delivery_type'] as String? ?? 'shipment') == 'manual' ? 'Consegna manuale' : 'Spedizione';
        final date = (m['date'] as String? ?? '').substring(0, 10);

        return Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.card,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(color: AppColors.orangeMuted, borderRadius: BorderRadius.circular(8)),
                  child: Text('$qty card', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.orange)),
                ),
                const SizedBox(width: 8),
                Text(dt, style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                const Spacer(),
                Text(date, style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
              ]),
              if (ref.isNotEmpty) ...[
                const SizedBox(height: 6),
                Text('Ref: $ref', style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
              ],
              const SizedBox(height: 12),
              Row(children: [
                Expanded(
                  child: TextFormField(
                    controller: _ddtCtrls[id],
                    textCapitalization: TextCapitalization.characters,
                    decoration: InputDecoration(
                      hintText: 'Codice DDT / riferimento Packlink',
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: const BorderSide(color: AppColors.border)),
                      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: const BorderSide(color: AppColors.border)),
                      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: const BorderSide(color: AppColors.indigo, width: 1.5)),
                    ),
                    style: const TextStyle(fontSize: 13),
                  ),
                ),
                const SizedBox(width: 10),
                FilledButton(
                  onPressed: (_saving[id] == true) ? null : () => _saveDdt(id),
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.indigo,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: (_saving[id] == true)
                      ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Salva', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ]),
            ],
          ),
        );
      },
    );
  }
}

// ── Scanner sheet ─────────────────────────────────────────────────────────────

class _ScannerSheet extends StatefulWidget {
  final ValueChanged<String> onScanned;
  const _ScannerSheet({required this.onScanned});

  @override
  State<_ScannerSheet> createState() => _ScannerSheetState();
}

class _ScannerSheetState extends State<_ScannerSheet> {
  bool _scanned = false;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: MediaQuery.of(context).size.height * 0.65,
      decoration: const BoxDecoration(
        color: Colors.black,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: Column(
        children: [
          const SizedBox(height: 12),
          Container(
            width: 40, height: 4,
            decoration: BoxDecoration(color: Colors.white24, borderRadius: BorderRadius.circular(2)),
          ),
          const SizedBox(height: 16),
          const Text('Inquadra il QR Code della card',
              style: TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w600)),
          const SizedBox(height: 12),
          Expanded(
            child: ClipRRect(
              borderRadius: const BorderRadius.vertical(bottom: Radius.circular(20)),
              child: Stack(
                children: [
                  MobileScanner(
                    onDetect: (capture) {
                      if (_scanned) return;
                      final barcodes = capture.barcodes;
                      if (barcodes.isEmpty) return;
                      final raw = barcodes.first.rawValue ?? '';
                      if (raw.isEmpty) return;
                      _scanned = true;
                      widget.onScanned(raw);
                    },
                  ),
                  Center(
                    child: Container(
                      width: 220, height: 220,
                      decoration: BoxDecoration(
                        border: Border.all(color: AppColors.indigo, width: 2.5),
                        borderRadius: BorderRadius.circular(16),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Annulla', style: TextStyle(color: Colors.white70)),
          ),
          const SizedBox(height: 12),
        ],
      ),
    );
  }
}
