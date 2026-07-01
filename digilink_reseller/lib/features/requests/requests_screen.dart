import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:intl/intl.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';

class RequestsScreen extends StatefulWidget {
  const RequestsScreen({super.key});

  @override
  State<RequestsScreen> createState() => _RequestsScreenState();
}

class _RequestsScreenState extends State<RequestsScreen> with SingleTickerProviderStateMixin {
  bool _isLoading = true;
  List<Map<String, dynamic>> _requests = [];
  String? _error;
  String _status = 'all';
  late TabController _tabCtrl;

  final _tabs = ['all', 'new', 'confirmed', 'cancelled'];
  final _tabLabels = ['Tutte', 'Nuove', 'Confermate', 'Annullate'];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: _tabs.length, vsync: this);
    _tabCtrl.addListener(() {
      if (!_tabCtrl.indexIsChanging) {
        setState(() => _status = _tabs[_tabCtrl.index]);
        _load();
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
    final res = await ApiClient.get(ApiConstants.requests, params: {'status': _status});
    if (mounted) {
      if (res['success'] == true) {
        final data = res['data'] as Map<String, dynamic>? ?? {};
        final list = (data['requests'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
        setState(() { _requests = list; _isLoading = false; });
      } else {
        setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
      }
    }
  }

  Future<void> _confirm(String requestCode) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text('Conferma richiesta', style: TextStyle(fontWeight: FontWeight.w800)),
        content: Text('Sei sicuro di voler confermare la richiesta $requestCode?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Annulla')),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Conferma'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    _showLoading();
    final res = await ApiClient.post(ApiConstants.requests, {
      'action': 'confirm',
      'request_code': requestCode,
    });
    if (mounted) {
      Navigator.pop(context);
      if (res['success'] == true) {
        _load();
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Richiesta confermata con successo'),
            backgroundColor: AppColors.success,
            behavior: SnackBarBehavior.floating,
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error'] as String? ?? 'Errore'),
            backgroundColor: AppColors.error,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    }
  }

  Future<void> _cancel(String requestCode) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text('Annulla richiesta', style: TextStyle(fontWeight: FontWeight.w800)),
        content: Text('Vuoi annullare la richiesta $requestCode?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('No')),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.error),
            child: const Text('Annulla richiesta'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    _showLoading();
    final res = await ApiClient.post(ApiConstants.requests, {
      'action': 'cancel',
      'request_code': requestCode,
    });
    if (mounted) {
      Navigator.pop(context);
      if (res['success'] == true) {
        _load();
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Richiesta annullata'), behavior: SnackBarBehavior.floating),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error'] as String? ?? 'Errore'),
            backgroundColor: AppColors.error,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    }
  }

  void _showLoading() {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator(color: AppColors.orange)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Richieste acquisto'),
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
                  child: _requests.isEmpty
                      ? const Center(child: Text('Nessuna richiesta', style: TextStyle(color: AppColors.subtext)))
                      : ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _requests.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (context, i) => _RequestCard(
                            request: _requests[i],
                            animDelay: i * 40,
                            onConfirm: _confirm,
                            onCancel: _cancel,
                          ),
                        ),
                ),
    );
  }
}

class _RequestCard extends StatelessWidget {
  final Map<String, dynamic> request;
  final int animDelay;
  final Function(String) onConfirm;
  final Function(String) onCancel;

  const _RequestCard({
    required this.request,
    required this.onConfirm,
    required this.onCancel,
    this.animDelay = 0,
  });

  @override
  Widget build(BuildContext context) {
    final code = request['request_code'] as String? ?? '';
    final date = request['created_at'] as String? ?? '';
    final cardType = request['card_type'] as String? ?? '';
    final qty = int.tryParse(request['quantity']?.toString() ?? '0') ?? 0;
    final name = request['customer_name'] as String? ?? '';
    final email = request['customer_email'] as String? ?? '';
    final phone = request['customer_phone'] as String? ?? '';
    final status = request['status'] as String? ?? 'new';
    final notes = request['notes'] as String? ?? '';

    String dateStr = '';
    try {
      if (date.isNotEmpty) dateStr = DateFormat('dd/MM/yyyy HH:mm').format(DateTime.parse(date));
    } catch (_) {}

    final statusInfo = _statusInfo(status);
    final isNew = status == 'new';

    return Container(
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isNew ? AppColors.orange.withOpacity(0.4) : AppColors.border,
          width: isNew ? 1.5 : 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(code,
                          style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: AppColors.text)),
                    ),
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
                const SizedBox(height: 6),
                Text(dateStr, style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                const SizedBox(height: 12),
                _InfoRow(icon: Icons.style_outlined, label: '$qty× ${_cardTypeLabel(cardType)}'),
                if (name.isNotEmpty) _InfoRow(icon: Icons.person_outline, label: name),
                if (email.isNotEmpty) _InfoRow(icon: Icons.email_outlined, label: email),
                if (phone.isNotEmpty) _InfoRow(icon: Icons.phone_outlined, label: phone),
                if (notes.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: AppColors.bg,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: AppColors.border),
                    ),
                    child: Text(notes, style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                  ),
                ],
              ],
            ),
          ),
          if (isNew)
            Container(
              padding: const EdgeInsets.fromLTRB(12, 12, 12, 12),
              decoration: const BoxDecoration(
                border: Border(top: BorderSide(color: AppColors.border)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => onCancel(code),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.subtext,
                        side: const BorderSide(color: AppColors.border),
                        padding: const EdgeInsets.symmetric(vertical: 10),
                      ),
                      child: const Text('Annulla', style: TextStyle(fontWeight: FontWeight.w700)),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton(
                      onPressed: () => onConfirm(code),
                      style: ElevatedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 10),
                      ),
                      child: const Text('Conferma vendita', style: TextStyle(fontWeight: FontWeight.w700)),
                    ),
                  ),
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

  (String, Color, Color) _statusInfo(String s) {
    switch (s) {
      case 'new': return ('Nuova', AppColors.warningBg, AppColors.warning);
      case 'confirmed': return ('Confermata', AppColors.successBg, AppColors.success);
      case 'cancelled': return ('Annullata', AppColors.errorBg, AppColors.error);
      default: return (s, AppColors.bg, AppColors.subtext);
    }
  }

  String _cardTypeLabel(String type) {
    switch (type) {
      case 'neutral': return 'Card Neutrale';
      case 'logo': return 'Card con Logo';
      case 'custom': return 'Card Personalizzata';
      default: return type;
    }
  }
}

class _InfoRow extends StatelessWidget {
  final IconData icon;
  final String label;

  const _InfoRow({required this.icon, required this.label});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        children: [
          Icon(icon, size: 14, color: AppColors.subtext),
          const SizedBox(width: 8),
          Expanded(child: Text(label, style: const TextStyle(fontSize: 13, color: AppColors.text))),
        ],
      ),
    );
  }
}
