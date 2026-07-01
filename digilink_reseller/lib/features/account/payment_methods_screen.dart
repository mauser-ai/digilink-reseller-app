import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:flutter_stripe/flutter_stripe.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';

class PaymentMethodsScreen extends StatefulWidget {
  const PaymentMethodsScreen({super.key});

  @override
  State<PaymentMethodsScreen> createState() => _PaymentMethodsScreenState();
}

class _PaymentMethodsScreenState extends State<PaymentMethodsScreen> {
  bool _isLoading = true;
  bool _isBusy = false;
  List<Map<String, dynamic>> _methods = [];
  String? _error;
  String _stripePk = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.paymentMethods);
    if (!mounted) return;
    if (res['success'] == true) {
      final data = res['data'] as Map<String, dynamic>? ?? {};
      _methods = List<Map<String, dynamic>>.from(
        (data['payment_methods'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
      );
      _stripePk = (data['stripe_pk'] as String? ?? '');
      setState(() => _isLoading = false);
    } else {
      setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
    }
  }

  Future<void> _addCard() async {
    if (_stripePk.isEmpty) {
      _snack('Configurazione Stripe non disponibile', isError: true);
      return;
    }

    setState(() => _isBusy = true);

    // 1. Crea SetupIntent sul server
    final res = await ApiClient.post(ApiConstants.paymentMethods, {'action': 'setup_intent'});
    setState(() => _isBusy = false);

    if (!mounted) return;
    if (res['success'] != true) {
      _snack(res['error'] as String? ?? 'Errore preparazione carta', isError: true);
      return;
    }
    final clientSecret  = res['data']?['client_secret']   as String? ?? '';
    final setupIntentId = res['data']?['setup_intent_id'] as String? ?? '';
    if (clientSecret.isEmpty || setupIntentId.isEmpty) {
      _snack('Risposta server incompleta', isError: true);
      return;
    }

    // 2. Inizializza Stripe con la PK
    Stripe.publishableKey = _stripePk;
    await Stripe.instance.applySettings();

    // 3. Apri il bottom sheet con il form carta
    if (!mounted) return;
    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _AddCardSheet(
        clientSecret: clientSecret,
        setupIntentId: setupIntentId,
        isFirstCard: _methods.isEmpty,
        onSuccess: () {
          _load();
          _snack('Carta aggiunta con successo');
        },
        onError: (msg) => _snack(msg, isError: true),
      ),
    );
  }

  Future<void> _setDefault(int pmId) async {
    setState(() => _isBusy = true);
    final res = await ApiClient.post(ApiConstants.paymentMethods, {'action': 'set_default', 'id': pmId});
    if (!mounted) return;
    setState(() => _isBusy = false);
    if (res['success'] == true) {
      await _load();
    } else {
      _snack(res['error'] as String? ?? 'Errore', isError: true);
    }
  }

  Future<void> _delete(int pmId, String label) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text('Rimuovi carta', style: TextStyle(fontWeight: FontWeight.w800)),
        content: Text('Vuoi rimuovere "$label"?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Annulla')),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.error),
            child: const Text('Rimuovi'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    setState(() => _isBusy = true);
    final res = await ApiClient.delete(ApiConstants.paymentMethods, {'id': pmId});
    if (!mounted) return;
    setState(() => _isBusy = false);
    if (res['success'] == true) {
      _snack('Carta rimossa');
      await _load();
    } else {
      _snack(res['error'] as String? ?? 'Errore', isError: true);
    }
  }

  void _snack(String msg, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text(msg),
      backgroundColor: isError ? AppColors.error : AppColors.success,
      behavior: SnackBarBehavior.floating,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
    ));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Metodi di pagamento'),
        backgroundColor: AppColors.card,
        actions: [
          if (_isBusy)
            const Padding(
              padding: EdgeInsets.all(14),
              child: SizedBox(width: 20, height: 20,
                  child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.orange)),
            )
          else
            IconButton(
              icon: const Icon(Icons.add_rounded),
              color: AppColors.orange,
              tooltip: 'Aggiungi carta',
              onPressed: _addCard,
            ),
        ],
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
                  child: _methods.isEmpty
                      ? ListView(children: [
                          const SizedBox(height: 80),
                          Center(child: Column(children: [
                            Container(
                              width: 72, height: 72,
                              decoration: BoxDecoration(
                                color: AppColors.orangeMuted,
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: const Icon(Icons.credit_card_outlined, size: 36, color: AppColors.orange),
                            ),
                            const SizedBox(height: 16),
                            const Text('Nessun metodo di pagamento',
                                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                            const SizedBox(height: 8),
                            const Text('Aggiungi una carta per iniziare',
                                style: TextStyle(fontSize: 13, color: AppColors.subtext)),
                            const SizedBox(height: 24),
                            ElevatedButton.icon(
                              onPressed: _isBusy ? null : _addCard,
                              icon: const Icon(Icons.add_rounded, size: 18),
                              label: const Text('Aggiungi carta'),
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.orange,
                                foregroundColor: Colors.white,
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
                              ),
                            ),
                          ])),
                        ])
                      : ListView.builder(
                          padding: const EdgeInsets.all(16),
                          itemCount: _methods.length,
                          itemBuilder: (_, i) => _buildCard(_methods[i], i),
                        ),
                ),
    );
  }

  Widget _buildCard(Map<String, dynamic> pm, int i) {
    final id        = int.tryParse(pm['id']?.toString() ?? '0') ?? 0;
    final label     = pm['label'] as String? ?? '';
    final brand     = (pm['brand'] as String? ?? '').toLowerCase();
    final isDefault = pm['is_default'] as bool? ?? false;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: isDefault ? AppColors.orange : AppColors.border, width: isDefault ? 1.5 : 1),
        boxShadow: isDefault
            ? [BoxShadow(color: AppColors.orange.withOpacity(0.10), blurRadius: 12, offset: const Offset(0, 4))]
            : null,
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        child: Row(
          children: [
            Container(
              width: 44, height: 44,
              decoration: BoxDecoration(
                color: isDefault ? AppColors.orangeMuted : AppColors.bg,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(
                brand == 'visa' || brand == 'mastercard' || brand == 'amex'
                    ? Icons.credit_card : Icons.credit_card_outlined,
                color: isDefault ? AppColors.orange : AppColors.subtext, size: 22,
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(label, style: TextStyle(
                    fontSize: 14, fontWeight: FontWeight.w700,
                    color: isDefault ? AppColors.orange : AppColors.text,
                  )),
                  if (isDefault)
                    Container(
                      margin: const EdgeInsets.only(top: 4),
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: AppColors.orangeMuted,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: const Text('Predefinita',
                          style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AppColors.orange)),
                    ),
                ],
              ),
            ),
            PopupMenuButton<String>(
              onSelected: (v) {
                if (v == 'default') _setDefault(id);
                if (v == 'delete') _delete(id, label);
              },
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              itemBuilder: (_) => [
                if (!isDefault)
                  const PopupMenuItem(value: 'default', child: Row(children: [
                    Icon(Icons.star_outline, size: 18, color: AppColors.orange),
                    SizedBox(width: 10),
                    Text('Imposta predefinita'),
                  ])),
                const PopupMenuItem(value: 'delete', child: Row(children: [
                  Icon(Icons.delete_outline, size: 18, color: AppColors.error),
                  SizedBox(width: 10),
                  Text('Rimuovi', style: TextStyle(color: AppColors.error)),
                ])),
              ],
              child: const Icon(Icons.more_vert_rounded, color: AppColors.subtext, size: 22),
            ),
          ],
        ),
      ),
    ).animate(delay: Duration(milliseconds: i * 60)).fadeIn(duration: 300.ms).slideY(begin: 0.1);
  }
}

// ── Bottom sheet con form carta ────────────────────────────────────────────────
class _AddCardSheet extends StatefulWidget {
  final String clientSecret;
  final String setupIntentId;
  final bool isFirstCard;
  final VoidCallback onSuccess;
  final void Function(String) onError;

  const _AddCardSheet({
    required this.clientSecret,
    required this.setupIntentId,
    required this.isFirstCard,
    required this.onSuccess,
    required this.onError,
  });

  @override
  State<_AddCardSheet> createState() => _AddCardSheetState();
}

class _AddCardSheetState extends State<_AddCardSheet> {
  bool _saving = false;
  bool _cardComplete = false;

  Future<void> _save() async {
    if (!_cardComplete) return;
    setState(() => _saving = true);

    try {
      // Conferma il SetupIntent con i dati della carta inseriti nel CardFormField
      await Stripe.instance.confirmSetupIntent(
        paymentIntentClientSecret: widget.clientSecret,
        params: const PaymentMethodParams.card(
          paymentMethodData: PaymentMethodData(),
        ),
      );

      // Notifica il server per salvare il metodo nel DB
      final res = await ApiClient.post(ApiConstants.paymentMethods, {
        'action': 'confirm',
        'setup_intent_id': widget.setupIntentId,
        'set_default': widget.isFirstCard,
      });

      if (!mounted) return;
      if (res['success'] == true) {
        Navigator.pop(context);
        widget.onSuccess();
      } else {
        setState(() => _saving = false);
        widget.onError(res['error'] as String? ?? 'Errore salvataggio');
      }
    } on StripeException catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      if (e.error.code != FailureCode.Canceled) {
        widget.onError(e.error.localizedMessage ?? 'Errore Stripe');
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      widget.onError(e.toString());
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: Container(
        decoration: const BoxDecoration(
          color: AppColors.card,
          borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        ),
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(width: 40, height: 4,
                  decoration: BoxDecoration(color: AppColors.border, borderRadius: BorderRadius.circular(2))),
            ),
            const SizedBox(height: 20),
            const Text('Aggiungi carta',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: AppColors.text)),
            const SizedBox(height: 6),
            const Text('I dati vengono gestiti direttamente da Stripe in modo sicuro.',
                style: TextStyle(fontSize: 12, color: AppColors.subtext)),
            const SizedBox(height: 20),
            CardFormField(
              style: CardFormStyle(
                borderRadius: 12,
                borderColor: AppColors.border,
                textColor: AppColors.text,
                placeholderColor: AppColors.subtext,
                backgroundColor: AppColors.bg,
              ),
              onCardChanged: (details) {
                setState(() => _cardComplete = details?.complete ?? false);
              },
            ),
            const SizedBox(height: 20),
            SizedBox(
              width: double.infinity,
              height: 52,
              child: ElevatedButton(
                onPressed: (_cardComplete && !_saving) ? _save : null,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.orange,
                  foregroundColor: Colors.white,
                  disabledBackgroundColor: AppColors.orangeMuted,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                  elevation: 0,
                ),
                child: _saving
                    ? const SizedBox(width: 22, height: 22,
                        child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                    : const Text('Salva carta',
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
