import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';
import '../auth/auth_provider.dart';
import 'payment_methods_screen.dart';

class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key});

  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  bool _isLoading = true;
  Map<String, dynamic> _data = {};
  String? _error;
  final _currFmt = NumberFormat.currency(locale: 'it_IT', symbol: '€', decimalDigits: 2);

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.account);
    if (mounted) {
      if (res['success'] == true) {
        setState(() { _data = res['data'] as Map<String, dynamic>? ?? {}; _isLoading = false; });
      } else {
        setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
      }
    }
  }

  Future<void> _showEditSheet(Map<String, dynamic> user) async {
    final nomeCtrl    = TextEditingController(text: user['nome']            as String? ?? '');
    final cognomeCtrl = TextEditingController(text: user['cognome']         as String? ?? '');
    final telCtrl     = TextEditingController(text: user['telefono']        as String? ?? '');
    final rsCtrl      = TextEditingController(text: user['ragione_sociale'] as String? ?? '');
    final pivaCtrl    = TextEditingController(text: user['partita_iva']     as String? ?? '');
    final pecCtrl     = TextEditingController(text: user['pec']             as String? ?? '');
    final sdiCtrl     = TextEditingController(text: user['sdi']             as String? ?? '');
    final formKey     = GlobalKey<FormState>();

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setLocal) {
          bool saving = false;
          return Padding(
            padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
            child: Container(
              decoration: const BoxDecoration(
                color: AppColors.card,
                borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const SizedBox(height: 8),
                  Container(width: 40, height: 4,
                      decoration: BoxDecoration(color: AppColors.border, borderRadius: BorderRadius.circular(2))),
                  const SizedBox(height: 16),
                  const Padding(
                    padding: EdgeInsets.symmetric(horizontal: 20),
                    child: Align(
                      alignment: Alignment.centerLeft,
                      child: Text('Modifica dati',
                          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: AppColors.text)),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Flexible(
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.symmetric(horizontal: 20),
                      child: Form(
                        key: formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            _label('Dati personali'),
                            const SizedBox(height: 10),
                            Row(children: [
                              Expanded(child: _field(nomeCtrl, 'Nome', Icons.person_outline)),
                              const SizedBox(width: 12),
                              Expanded(child: _field(cognomeCtrl, 'Cognome', Icons.person_outline)),
                            ]),
                            const SizedBox(height: 12),
                            _field(telCtrl, 'Telefono', Icons.phone_outlined,
                                keyboardType: TextInputType.phone),
                            const SizedBox(height: 20),
                            _label('Dati aziendali / fatturazione'),
                            const SizedBox(height: 10),
                            _field(rsCtrl, 'Ragione sociale', Icons.business_outlined),
                            const SizedBox(height: 12),
                            _field(pivaCtrl, 'Partita IVA', Icons.badge_outlined),
                            const SizedBox(height: 12),
                            _field(pecCtrl, 'PEC', Icons.email_outlined,
                                keyboardType: TextInputType.emailAddress),
                            const SizedBox(height: 12),
                            _field(sdiCtrl, 'Codice SDI', Icons.qr_code_outlined),
                            const SizedBox(height: 24),
                            SizedBox(
                              width: double.infinity,
                              height: 52,
                              child: StatefulBuilder(
                                builder: (_, setSave) => ElevatedButton(
                                  onPressed: saving ? null : () async {
                                    if (!formKey.currentState!.validate()) return;
                                    setSave(() => saving = true);
                                    final res = await ApiClient.post(ApiConstants.account, {
                                      'nome':            nomeCtrl.text.trim(),
                                      'cognome':         cognomeCtrl.text.trim(),
                                      'telefono':        telCtrl.text.trim(),
                                      'ragione_sociale': rsCtrl.text.trim(),
                                      'partita_iva':     pivaCtrl.text.trim(),
                                      'pec':             pecCtrl.text.trim(),
                                      'sdi':             sdiCtrl.text.trim(),
                                    });
                                    setSave(() => saving = false);
                                    if (!ctx.mounted) return;
                                    if (res['success'] == true) {
                                      Navigator.pop(ctx);
                                      _load();
                                      if (mounted) {
                                        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
                                          content: Text('Dati aggiornati con successo'),
                                          backgroundColor: AppColors.success,
                                          behavior: SnackBarBehavior.floating,
                                        ));
                                      }
                                    } else {
                                      ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(
                                        content: Text(res['error'] as String? ?? 'Errore'),
                                        backgroundColor: AppColors.error,
                                        behavior: SnackBarBehavior.floating,
                                      ));
                                    }
                                  },
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: AppColors.orange,
                                    foregroundColor: Colors.white,
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                                    elevation: 0,
                                  ),
                                  child: saving
                                      ? const SizedBox(width: 22, height: 22,
                                          child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                                      : const Text('Salva',
                                          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                                ),
                              ),
                            ),
                            const SizedBox(height: 20),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );

    nomeCtrl.dispose(); cognomeCtrl.dispose(); telCtrl.dispose();
    rsCtrl.dispose(); pivaCtrl.dispose(); pecCtrl.dispose(); sdiCtrl.dispose();
  }

  Widget _label(String text) => Text(text,
      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.subtext, letterSpacing: 0.4));

  Widget _field(TextEditingController ctrl, String label, IconData icon, {
    TextInputType keyboardType = TextInputType.text,
  }) {
    return TextFormField(
      controller: ctrl,
      keyboardType: keyboardType,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: Icon(icon, size: 18),
        border: const OutlineInputBorder(),
        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final user = _data['user'] as Map<String, dynamic>? ?? {};
    final settlements = (_data['settlements'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
    final billingComplete = _data['billing_complete'] as bool? ?? false;
    final pmList = (_data['payment_methods'] as List? ?? []);

    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Account'),
        backgroundColor: AppColors.card,
        actions: [
          TextButton(
            onPressed: () async {
              final confirmed = await showDialog<bool>(
                context: context,
                builder: (_) => AlertDialog(
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
                  title: const Text('Logout', style: TextStyle(fontWeight: FontWeight.w800)),
                  content: const Text('Sei sicuro di voler uscire?'),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Annulla')),
                    ElevatedButton(
                      onPressed: () => Navigator.pop(context, true),
                      style: ElevatedButton.styleFrom(backgroundColor: AppColors.error),
                      child: const Text('Esci'),
                    ),
                  ],
                ),
              );
              if (confirmed == true && mounted) auth.logout();
            },
            child: const Text('Esci', style: TextStyle(color: AppColors.error, fontWeight: FontWeight.w700)),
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
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      _buildProfileCard(user).animate().fadeIn(duration: 400.ms).slideY(begin: 0.1),
                      const SizedBox(height: 14),
                      if (!billingComplete)
                        _buildBillingWarning().animate(delay: 50.ms).fadeIn(),
                      const SizedBox(height: 14),
                      _buildInfoSection('Dati aziendali', [
                        _InfoItem('Ragione sociale', user['ragione_sociale'] as String? ?? '—'),
                        _InfoItem('P.IVA', user['partita_iva'] as String? ?? '—'),
                        _InfoItem('PEC', user['pec'] as String? ?? '—'),
                        _InfoItem('SDI', user['sdi'] as String? ?? '—'),
                        _InfoItem('Telefono', user['telefono'] as String? ?? '—'),
                      ], onEdit: () => _showEditSheet(user)).animate(delay: 100.ms).fadeIn(),
                      const SizedBox(height: 14),
                      _buildPaymentMethodsCard(pmList).animate(delay: 130.ms).fadeIn(),
                      const SizedBox(height: 14),
                      if (settlements.isNotEmpty)
                        _buildSettlementsSection(settlements).animate(delay: 160.ms).fadeIn(),
                      const SizedBox(height: 80),
                    ],
                  ),
                ),
    );
  }

  Widget _buildProfileCard(Map<String, dynamic> user) {
    final name = [user['nome'] as String? ?? '', user['cognome'] as String? ?? ''].where((s) => s.isNotEmpty).join(' ');
    final rs = user['ragione_sociale'] as String? ?? '';
    final email = user['email'] as String? ?? '';
    final initials = rs.isNotEmpty ? rs[0].toUpperCase() : (name.isNotEmpty ? name[0].toUpperCase() : '?');

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFFFF7017), Color(0xFFFF9446)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: AppColors.orange.withOpacity(0.25),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 56, height: 56,
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.25),
              borderRadius: BorderRadius.circular(16),
            ),
            child: Center(child: Text(initials,
                style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: Colors.white))),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  rs.isNotEmpty ? rs : name,
                  style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Colors.white),
                ),
                const SizedBox(height: 4),
                Text(email, style: TextStyle(fontSize: 13, color: Colors.white.withOpacity(0.8))),
                const SizedBox(height: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: Colors.white.withOpacity(0.2),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const Text('RESELLER',
                      style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Colors.white, letterSpacing: 1)),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBillingWarning() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.warningBg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.orangeSoft),
      ),
      child: Row(
        children: [
          const Icon(Icons.warning_amber_rounded, color: AppColors.warning, size: 20),
          const SizedBox(width: 10),
          const Expanded(
            child: Text('Completa i dati fiscali per abilitare tutte le operazioni.',
                style: TextStyle(fontSize: 13, color: AppColors.warning, fontWeight: FontWeight.w600)),
          ),
          TextButton(
            onPressed: () => launchUrl(Uri.parse('http://digilink.sviluppo.host/app/reseller/billing_reseller.php')),
            child: const Text('Apri', style: TextStyle(fontWeight: FontWeight.w700, color: AppColors.warning)),
          ),
        ],
      ),
    );
  }

  Widget _buildPaymentMethodsCard(List pmList) {
    return GestureDetector(
      onTap: () => Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const PaymentMethodsScreen()),
      ).then((_) => _load()),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 16),
        decoration: BoxDecoration(
          color: AppColors.card,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: AppColors.border),
        ),
        child: Row(
          children: [
            Container(
              width: 40, height: 40,
              decoration: BoxDecoration(
                color: AppColors.orangeMuted,
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Icon(Icons.credit_card_outlined, color: AppColors.orange, size: 20),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Metodi di pagamento',
                      style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.text)),
                  Text(
                    pmList.isEmpty
                        ? 'Nessuna carta salvata'
                        : '${pmList.length} carta${pmList.length == 1 ? '' : 'e'} salvata${pmList.length == 1 ? '' : 'e'}',
                    style: const TextStyle(fontSize: 12, color: AppColors.subtext),
                  ),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded, color: AppColors.subtext),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoSection(String title, List<_InfoItem> items, {VoidCallback? onEdit}) {
    return Container(
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(18, 16, 10, 12),
            child: Row(
              children: [
                Expanded(child: Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.text))),
                if (onEdit != null)
                  InkWell(
                    onTap: onEdit,
                    borderRadius: BorderRadius.circular(10),
                    child: const Padding(
                      padding: EdgeInsets.all(6),
                      child: Icon(Icons.edit_outlined, size: 18, color: AppColors.subtext),
                    ),
                  ),
              ],
            ),
          ),
          const Divider(height: 1),
          ...items.map((item) => Padding(
            padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 120,
                  child: Text(item.label, style: const TextStyle(fontSize: 13, color: AppColors.subtext)),
                ),
                Expanded(
                  child: Text(item.value.isNotEmpty ? item.value : '—',
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.text)),
                ),
              ],
            ),
          )).toList(),
        ],
      ),
    );
  }

  Widget _buildSettlementsSection(List<Map<String, dynamic>> settlements) {
    return Container(
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Padding(
            padding: EdgeInsets.fromLTRB(18, 16, 18, 12),
            child: Text('Storico mensile', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.text)),
          ),
          const Divider(height: 1),
          ...settlements.take(6).map((s) {
            final monthKey = s['month_key'] as String? ?? '';
            final cards = int.tryParse(s['total_cards']?.toString() ?? '0') ?? 0;
            final margin = double.tryParse(s['reseller_margin']?.toString() ?? '0') ?? 0;
            final discount = double.tryParse(s['discount_percent']?.toString() ?? '0') ?? 0;

            return Padding(
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(monthKey, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.text)),
                        Text('$cards card · sconto ${discount.toStringAsFixed(0)}%',
                            style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
                      ],
                    ),
                  ),
                  Text(_currFmt.format(margin),
                      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: AppColors.orange)),
                ],
              ),
            );
          }).toList(),
        ],
      ),
    );
  }
}

class _InfoItem {
  final String label;
  final String value;
  const _InfoItem(this.label, this.value);
}
