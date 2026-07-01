import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import '../../core/theme.dart';
import 'admin_assign_screen.dart';

class AdminResellerDetailScreen extends StatelessWidget {
  final Map<String, dynamic> reseller;

  const AdminResellerDetailScreen({super.key, required this.reseller});

  @override
  Widget build(BuildContext context) {
    final label         = reseller['label']         as String? ?? '';
    final email         = reseller['email']         as String? ?? '';
    final phone         = reseller['phone']         as String? ?? '';
    final partitaIva    = reseller['partita_iva']   as String? ?? '';
    final neutralStock  = reseller['neutral_stock'] as int?    ?? 0;
    final pending       = reseller['pending_requests'] as int? ?? 0;
    final recentOrders  = reseller['recent_orders'] as int?    ?? 0;
    final paymentLabel  = reseller['payment_label'] as String? ?? '';

    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: Text(label),
        backgroundColor: AppColors.card,
        foregroundColor: AppColors.text,
        elevation: 0,
        surfaceTintColor: Colors.transparent,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(height: 1, color: AppColors.border),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _buildSection(
              title: 'Dati rivenditore',
              children: [
                _buildRow(Icons.person_outline, 'Nome', label),
                _buildRow(Icons.email_outlined, 'Email', email),
                if (phone.isNotEmpty) _buildRow(Icons.phone_outlined, 'Telefono', phone),
                if (partitaIva.isNotEmpty) _buildRow(Icons.receipt_outlined, 'P.IVA', partitaIva),
                if (paymentLabel.isNotEmpty) _buildRow(Icons.credit_card_outlined, 'Pagamento', paymentLabel),
              ],
            ).animate().fadeIn(duration: 300.ms).slideY(begin: 0.15),
            const SizedBox(height: 14),
            _buildSection(
              title: 'Statistiche',
              children: [
                _StatRow(label: 'Card neutre disponibili', value: neutralStock, color: AppColors.indigo),
                _StatRow(label: 'Richieste in attesa',     value: pending,      color: AppColors.warning),
                _StatRow(label: 'Ordini recenti',          value: recentOrders, color: AppColors.success),
              ],
            ).animate(delay: 80.ms).fadeIn(duration: 300.ms).slideY(begin: 0.15),
            const SizedBox(height: 24),
            FilledButton.icon(
              onPressed: () => Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => AdminAssignScreen(
                    preselectedResellerId: reseller['id'] as int?,
                    preselectedResellerLabel: label,
                  ),
                ),
              ),
              icon: const Icon(Icons.qr_code_scanner),
              label: const Text('Assegna card a questo rivenditore'),
              style: FilledButton.styleFrom(
                backgroundColor: AppColors.indigo,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
            ).animate(delay: 160.ms).fadeIn(duration: 300.ms).slideY(begin: 0.2),
          ],
        ),
      ),
    );
  }

  Widget _buildSection({required String title, required List<Widget> children}) {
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
          Text(title, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.subtext, letterSpacing: 0.3)),
          const SizedBox(height: 12),
          ...children,
        ],
      ),
    );
  }

  Widget _buildRow(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        children: [
          Icon(icon, size: 18, color: AppColors.subtext),
          const SizedBox(width: 10),
          Text(label, style: const TextStyle(fontSize: 13, color: AppColors.subtext)),
          const SizedBox(width: 8),
          Expanded(
            child: Text(value, textAlign: TextAlign.end, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.text)),
          ),
        ],
      ),
    );
  }
}

class _StatRow extends StatelessWidget {
  final String label;
  final int value;
  final Color color;

  const _StatRow({required this.label, required this.value, required this.color});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        children: [
          Container(width: 8, height: 8, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
          const SizedBox(width: 10),
          Expanded(child: Text(label, style: const TextStyle(fontSize: 13, color: AppColors.subtext))),
          Text('$value', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: color)),
        ],
      ),
    );
  }
}
