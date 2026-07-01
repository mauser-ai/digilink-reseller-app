import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../../core/theme.dart';
import '../../widgets/stat_card.dart';
import 'dashboard_provider.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  final _currFmt = NumberFormat.currency(locale: 'it_IT', symbol: '€', decimalDigits: 2);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<DashboardProvider>().load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final dash = context.watch<DashboardProvider>();

    return Scaffold(
      backgroundColor: AppColors.bg,
      body: RefreshIndicator(
        color: AppColors.orange,
        onRefresh: () => dash.load(silent: true),
        child: CustomScrollView(
          slivers: [
            _buildAppBar(dash),
            if (dash.isLoading && !dash.hasData)
              const SliverFillRemaining(child: Center(child: CircularProgressIndicator(color: AppColors.orange)))
            else if (dash.error != null && !dash.hasData)
              SliverFillRemaining(child: _buildError(dash))
            else ...[
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 100),
                sliver: SliverList(
                  delegate: SliverChildListDelegate([
                    if (!dash.billingComplete) _buildBillingBanner(),
                    const SizedBox(height: 20),
                    _buildKpiGrid(dash),
                    const SizedBox(height: 16),
                    _buildDiscountPanel(dash),
                    const SizedBox(height: 16),
                    _buildDistributionPanel(dash),
                    const SizedBox(height: 14),
                    _buildPublicLinkPanel(dash),
                    const SizedBox(height: 16),
                    _buildRecentOrders(dash),
                  ]),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  SliverAppBar _buildAppBar(DashboardProvider dash) {
    return SliverAppBar(
      expandedHeight: 120,
      floating: true,
      snap: true,
      backgroundColor: AppColors.bg,
      surfaceTintColor: AppColors.bg,
      flexibleSpace: FlexibleSpaceBar(
        background: Container(
          padding: const EdgeInsets.fromLTRB(20, 56, 20, 16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              Text(
                'Reseller',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: AppColors.orange,
                  letterSpacing: 1,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                '.dashboard',
                style: TextStyle(
                  fontSize: 34,
                  fontWeight: FontWeight.w900,
                  color: const Color(0xFF5f6070),
                  height: 1,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildBillingBanner() {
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
            child: Text(
              'Completa i dati fiscali per abilitare tutte le funzionalità.',
              style: TextStyle(fontSize: 13, color: AppColors.warning, fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    ).animate().fadeIn(duration: 400.ms);
  }

  Widget _buildKpiGrid(DashboardProvider dash) {
    return LayoutBuilder(builder: (context, c) {
      final crossCount = c.maxWidth > 500 ? 3 : 1;
      if (crossCount == 1) {
        return Column(children: [
          StatCard(
            label: 'Credito disponibile',
            value: _currFmt.format(dash.netDueCompany),
            badge: '+${_currFmt.format(double.tryParse(dash.stats['discount_amount']?.toString() ?? '0') ?? 0)}',
            meta: 'Mese corrente',
            trailing: SizedBox(
              width: 80, height: 40,
              child: CustomPaint(painter: MiniSparkline()),
            ),
            animDelay: 0,
          ),
          const SizedBox(height: 12),
          StatCard(
            label: 'Card vendute nel mese',
            value: '${dash.cardsSold}',
            badge: '+${dash.pendingRequests}',
            meta: 'Richieste in attesa',
            trailing: SizedBox(
              width: 80, height: 40,
              child: CustomPaint(painter: MiniSparkline()),
            ),
            animDelay: 80,
          ),
          const SizedBox(height: 12),
          StatCard(
            label: 'Guadagno nel mese',
            value: _currFmt.format(dash.resellerMargin),
            badge: 'Sconto ${dash.discountPercent.toStringAsFixed(0)}%',
            meta: 'Stock neutre: ${dash.neutralStock}',
            trailing: SizedBox(
              width: 80, height: 40,
              child: CustomPaint(painter: MiniSparkline()),
            ),
            animDelay: 160,
          ),
        ]);
      }
      return Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Expanded(child: StatCard(
          label: 'Credito',
          value: _currFmt.format(dash.netDueCompany),
          meta: 'Mese corrente',
          animDelay: 0,
        )),
        const SizedBox(width: 10),
        Expanded(child: StatCard(
          label: 'Card vendute',
          value: '${dash.cardsSold}',
          badge: '+${dash.pendingRequests}',
          animDelay: 80,
        )),
        const SizedBox(width: 10),
        Expanded(child: StatCard(
          label: 'Guadagno',
          value: _currFmt.format(dash.resellerMargin),
          meta: 'Stock: ${dash.neutralStock}',
          animDelay: 160,
        )),
      ]);
    });
  }

  Widget _buildDiscountPanel(DashboardProvider dash) {
    final sold = dash.cardsSold;
    final discount = dash.discountPercent;
    final toNext = dash.cardsToNextTier;
    final progress = (dash.progressWidth / 100).clamp(0.0, 1.0);

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.mutedCard,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.orangeSoft),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Scontistica applicata', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: AppColors.text)),
                  const SizedBox(height: 2),
                  Text('Card vendute: $sold', style: const TextStyle(fontSize: 13, color: AppColors.subtext)),
                ],
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                decoration: BoxDecoration(
                  color: AppColors.orangeMuted,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: AppColors.orangeSoft),
                ),
                child: Text('${discount.toStringAsFixed(0)}%',
                    style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: AppColors.orange)),
              ),
            ],
          ),
          const SizedBox(height: 18),
          _TierProgressBar(progress: progress),
          const SizedBox(height: 14),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _TierLabel(percent: '15%', cards: '50 card', isActive: discount < 20),
              _TierLabel(percent: '20%', cards: '100 card', isActive: discount >= 20 && discount < 25),
              _TierLabel(percent: '25%', cards: '100+', isActive: discount >= 25),
            ],
          ),
          const SizedBox(height: 14),
          Text(
            toNext > 0
                ? 'Ancora $toNext card per il livello successivo'
                : 'Hai raggiunto il massimo sconto del 25%!',
            style: TextStyle(fontSize: 12, color: AppColors.subtext),
          ),
        ],
      ),
    ).animate(delay: 200.ms).fadeIn(duration: 500.ms).slideY(begin: 0.1);
  }

  Widget _buildDistributionPanel(DashboardProvider dash) {
    final neutral = int.tryParse(dash.distribution['neutral']?.toString() ?? '0') ?? 0;
    final logo = int.tryParse(dash.distribution['logo']?.toString() ?? '0') ?? 0;
    final custom = int.tryParse(dash.distribution['custom']?.toString() ?? '0') ?? 0;
    final total = neutral + logo + custom;

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Distribuzione', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.text)),
          const SizedBox(height: 14),
          if (total > 0) ...[
            _DistBar(label: 'Personalizzate', count: custom, total: total, color: AppColors.orange),
            const SizedBox(height: 8),
            _DistBar(label: 'Con logo', count: logo, total: total, color: AppColors.orangeLight),
            const SizedBox(height: 8),
            _DistBar(label: 'Neutre', count: neutral, total: total, color: AppColors.orangeSoft),
          ] else
            const Text('Nessun dato', style: TextStyle(fontSize: 13, color: AppColors.subtext)),
        ],
      ),
    ).animate(delay: 280.ms).fadeIn(duration: 400.ms);
  }

  Widget _buildPublicLinkPanel(DashboardProvider dash) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Link cliente', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.text)),
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: AppColors.bg,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: AppColors.border),
            ),
            child: Text(
              dash.publicLink.isNotEmpty ? dash.publicLink : '—',
              style: const TextStyle(fontSize: 11, color: AppColors.subtext),
              maxLines: 3,
              overflow: TextOverflow.ellipsis,
            ),
          ),
          const SizedBox(height: 10),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: dash.publicLink.isNotEmpty
                  ? () {
                      Clipboard.setData(ClipboardData(text: dash.publicLink));
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text('Link copiato!'),
                          behavior: SnackBarBehavior.floating,
                          duration: Duration(seconds: 2),
                        ),
                      );
                    }
                  : null,
              icon: const Icon(Icons.copy, size: 16),
              label: const Text('Copia'),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.darkBtn,
                padding: const EdgeInsets.symmetric(vertical: 10),
                textStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
              ),
            ),
          ),
        ],
      ),
    ).animate(delay: 320.ms).fadeIn(duration: 400.ms);
  }

  Widget _buildRecentOrders(DashboardProvider dash) {
    return Container(
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(18, 18, 18, 12),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Ordini recenti', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: AppColors.text)),
                if (dash.pendingRequests > 0)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppColors.warningBg,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      '${dash.pendingRequests} richieste',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.warning),
                    ),
                  ),
              ],
            ),
          ),
          const Divider(height: 1),
          if (dash.recentOrders.isEmpty)
            const Padding(
              padding: EdgeInsets.all(24),
              child: Text('Nessun ordine nel mese corrente', style: TextStyle(color: AppColors.subtext)),
            )
          else
            ...dash.recentOrders.take(8).map((order) => _OrderRow(order: order)).toList(),
        ],
      ),
    ).animate(delay: 380.ms).fadeIn(duration: 400.ms);
  }

  Widget _buildError(DashboardProvider dash) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(Icons.wifi_off, size: 48, color: AppColors.subtext),
          const SizedBox(height: 12),
          Text(dash.error ?? 'Errore', style: const TextStyle(color: AppColors.subtext)),
          const SizedBox(height: 20),
          ElevatedButton(onPressed: dash.load, child: const Text('Riprova')),
        ],
      ),
    );
  }
}

class _TierProgressBar extends StatelessWidget {
  final double progress;
  const _TierProgressBar({required this.progress});

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(builder: (context, c) {
      return Stack(
        clipBehavior: Clip.none,
        children: [
          Container(
            height: 6,
            decoration: BoxDecoration(
              color: AppColors.orangeSoft,
              borderRadius: BorderRadius.circular(999),
            ),
          ),
          AnimatedContainer(
            duration: const Duration(milliseconds: 800),
            curve: Curves.easeOutCubic,
            height: 6,
            width: c.maxWidth * progress,
            decoration: BoxDecoration(
              color: AppColors.orange,
              borderRadius: BorderRadius.circular(999),
            ),
          ),
          AnimatedPositioned(
            duration: const Duration(milliseconds: 800),
            curve: Curves.easeOutCubic,
            left: (c.maxWidth * progress - 7).clamp(0, c.maxWidth - 14),
            top: -4,
            child: Container(
              width: 14,
              height: 14,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white,
                border: Border.all(color: AppColors.orange, width: 3),
              ),
            ),
          ),
        ],
      );
    });
  }
}

class _TierLabel extends StatelessWidget {
  final String percent;
  final String cards;
  final bool isActive;
  const _TierLabel({required this.percent, required this.cards, required this.isActive});

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(percent,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: isActive ? AppColors.orange : AppColors.subtext,
            )),
        Text(cards, style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
      ],
    );
  }
}

class _DistBar extends StatelessWidget {
  final String label;
  final int count;
  final int total;
  final Color color;
  const _DistBar({required this.label, required this.count, required this.total, required this.color});

  @override
  Widget build(BuildContext context) {
    final pct = total > 0 ? count / total : 0.0;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(label, style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
            Text('$count', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.text)),
          ],
        ),
        const SizedBox(height: 4),
        ClipRRect(
          borderRadius: BorderRadius.circular(4),
          child: LinearProgressIndicator(
            value: pct,
            backgroundColor: AppColors.border,
            color: color,
            minHeight: 6,
          ),
        ),
      ],
    );
  }
}

class _OrderRow extends StatelessWidget {
  final Map<String, dynamic> order;
  const _OrderRow({required this.order});

  @override
  Widget build(BuildContext context) {
    final code = order['order_code'] as String? ?? '';
    final date = order['created_at'] as String? ?? '';
    final neutral = int.tryParse(order['neutral_qty']?.toString() ?? '0') ?? 0;
    final logo = int.tryParse(order['logo_qty']?.toString() ?? '0') ?? 0;
    final custom = int.tryParse(order['custom_qty']?.toString() ?? '0') ?? 0;
    final total = neutral + logo + custom;
    final status = order['status'] as String? ?? 'paid';

    String dateStr = '';
    try {
      if (date.isNotEmpty) {
        dateStr = DateFormat('dd/MM/yy').format(DateTime.parse(date));
      }
    } catch (_) {}

    Color statusColor;
    Color statusBg;
    String statusLabel;
    switch (status) {
      case 'paid':
        statusColor = AppColors.success;
        statusBg = AppColors.successBg;
        statusLabel = 'Pagato';
        break;
      case 'failed':
        statusColor = AppColors.error;
        statusBg = AppColors.errorBg;
        statusLabel = 'Fallito';
        break;
      default:
        statusColor = AppColors.warning;
        statusBg = AppColors.warningBg;
        statusLabel = 'In verifica';
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
      decoration: const BoxDecoration(
        border: Border(bottom: BorderSide(color: AppColors.border)),
      ),
      child: Row(
        children: [
          Expanded(
            flex: 2,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('#$code', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.text)),
                Text(dateStr, style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
              ],
            ),
          ),
          Expanded(
            flex: 2,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('$total card', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.text)),
                Text(_buildTypes(neutral, logo, custom),
                    style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: statusBg,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text(statusLabel,
                style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: statusColor)),
          ),
        ],
      ),
    );
  }

  String _buildTypes(int n, int l, int c) {
    final parts = <String>[];
    if (n > 0) parts.add('N×$n');
    if (l > 0) parts.add('L×$l');
    if (c > 0) parts.add('P×$c');
    return parts.join(' ');
  }
}
