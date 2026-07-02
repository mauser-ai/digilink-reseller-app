import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';
import '../user_cards/card_detail_screen.dart';

class PublicCardScreen extends StatefulWidget {
  final String identificativo;

  const PublicCardScreen({super.key, required this.identificativo});

  @override
  State<PublicCardScreen> createState() => _PublicCardScreenState();
}

class _PublicCardScreenState extends State<PublicCardScreen> {
  bool _isLoading = true;
  String? _error;
  String _realId = '';
  bool _canEdit = false;
  Map<String, dynamic> _contact = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    final res = await ApiClient.get(
      ApiConstants.publicCard,
      params: {'id': widget.identificativo},
    );
    if (!mounted) return;
    if (res['success'] == true) {
      final data = res['data'] as Map<String, dynamic>? ?? {};
      setState(() {
        _realId = data['identificativo'] as String? ?? widget.identificativo;
        _canEdit = data['can_edit'] == true;
        _contact = _asMap(data['contact']);
        _isLoading = false;
      });
    } else {
      setState(() {
        _error = res['error'] as String? ?? 'Card non disponibile';
        _isLoading = false;
      });
    }
  }

  Map<String, dynamic> _asMap(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    if (value is Map) return Map<String, dynamic>.from(value);
    return {};
  }

  List<Map<String, dynamic>> _toList(dynamic value) {
    if (value is! List) return [];
    return value.map((e) => _asMap(e)).where((e) => e.isNotEmpty).toList();
  }

  String _text(Map<String, dynamic> map, String key) =>
      (map[key] as String? ?? '').trim();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('.card'),
        backgroundColor: AppColors.card,
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: AppColors.indigo))
          : _error != null
              ? _buildError()
              : _buildContent(),
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.credit_card_off_outlined,
                size: 46, color: AppColors.subtext),
            const SizedBox(height: 12),
            Text(
              _error!,
              textAlign: TextAlign.center,
              style: const TextStyle(
                  color: AppColors.subtext, fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 18),
            ElevatedButton(onPressed: _load, child: const Text('Riprova')),
          ],
        ),
      ),
    );
  }

  Widget _buildContent() {
    final anagrafica = _asMap(_contact['anagrafica']);
    final nome = [_text(anagrafica, 'nome'), _text(anagrafica, 'cognome')]
        .where((v) => v.isNotEmpty)
        .join(' ');
    final azienda = _text(anagrafica, 'aziendanome');
    final ruolo = _text(anagrafica, 'ruolo');
    final citazione = _text(anagrafica, 'citazione');
    final profile = _text(anagrafica, 'pic_profile');
    final media = _text(anagrafica, 'media');

    final emails = _toList(_contact['email']);
    final telefoni = _toList(_contact['telefono']);
    final indirizzi = _toList(_contact['indirizzo']);
    final social = _toList(_contact['social']);
    final links = _toList(_contact['links']);
    final extra = _toList(_contact['extra']);

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
      children: [
        _HeaderCard(
          name: nome.isNotEmpty ? nome : 'DigiLink Card',
          role: [ruolo, azienda].where((v) => v.isNotEmpty).join(' - '),
          quote: citazione,
          imageUrl: profile,
        ),
        if (_canEdit) ...[
          const SizedBox(height: 12),
          SizedBox(
            height: 50,
            child: ElevatedButton.icon(
              onPressed: () => Navigator.push(
                context,
                MaterialPageRoute(
                    builder: (_) => CardDetailScreen(identificativo: _realId)),
              ).then((_) => _load()),
              icon: const Icon(Icons.edit_outlined, size: 18),
              label: const Text('Modifica i miei dati'),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.indigo,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(8)),
              ),
            ),
          ),
        ],
        if (emails.isNotEmpty)
          _Section(
              title: 'Email',
              icon: Icons.email_outlined,
              children: emails.map(_emailTile).toList()),
        if (telefoni.isNotEmpty)
          _Section(
              title: 'Telefono',
              icon: Icons.phone_outlined,
              children: telefoni.map(_phoneTile).toList()),
        if (indirizzi.isNotEmpty)
          _Section(
              title: 'Indirizzo',
              icon: Icons.location_on_outlined,
              children: indirizzi.map(_plainTile).toList()),
        if (social.isNotEmpty)
          _Section(
              title: 'Social',
              icon: Icons.share_outlined,
              children: social.map(_socialTile).toList()),
        if (links.isNotEmpty)
          _Section(
              title: 'Link',
              icon: Icons.link_outlined,
              children: links.map(_linkTile).toList()),
        if (extra.isNotEmpty)
          _Section(
              title: 'Extra',
              icon: Icons.add_circle_outline,
              children: extra.map(_plainTile).toList()),
        if (media.isNotEmpty) ...[
          const SizedBox(height: 12),
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: Image.network(
              media,
              height: 220,
              fit: BoxFit.cover,
              errorBuilder: (_, __, ___) => const SizedBox.shrink(),
            ),
          ),
        ],
      ],
    );
  }

  Widget _emailTile(Map<String, dynamic> item) {
    final value = _text(item, 'valore');
    return _ActionTile(
      label: _text(item, 'tipologia').isNotEmpty
          ? _text(item, 'tipologia')
          : 'Email',
      value: value,
      icon: Icons.mail_outline,
      onTap: value.isEmpty
          ? null
          : () => _open(Uri(scheme: 'mailto', path: value)),
    );
  }

  Widget _phoneTile(Map<String, dynamic> item) {
    final value = _text(item, 'valore');
    return _ActionTile(
      label: _text(item, 'tipologia').isNotEmpty
          ? _text(item, 'tipologia')
          : 'Telefono',
      value: value,
      icon: Icons.call_outlined,
      onTap:
          value.isEmpty ? null : () => _open(Uri(scheme: 'tel', path: value)),
    );
  }

  Widget _socialTile(Map<String, dynamic> item) {
    final value = _text(item, 'valore');
    return _ActionTile(
      label: _socialLabel(_text(item, 'tipologia')),
      value: value,
      icon: Icons.open_in_new_rounded,
      onTap: value.isEmpty ? null : () => _openWeb(value),
    );
  }

  Widget _linkTile(Map<String, dynamic> item) {
    final value = _text(item, 'link');
    return _ActionTile(
      label: _text(item, 'nome').isNotEmpty ? _text(item, 'nome') : 'Link',
      value: value,
      icon: Icons.open_in_new_rounded,
      onTap: value.isEmpty ? null : () => _openWeb(value),
    );
  }

  Widget _plainTile(Map<String, dynamic> item) {
    return _ActionTile(
      label: _text(item, 'tipologia').isNotEmpty
          ? _text(item, 'tipologia')
          : 'Dettaglio',
      value: _text(item, 'valore'),
      icon: Icons.info_outline,
    );
  }

  String _socialLabel(String iconClass) {
    if (iconClass.isEmpty) return 'Social';
    final slug = iconClass
        .split(' ')
        .last
        .replaceFirst('bxl-', '')
        .replaceFirst('bx-', '');
    if (slug.isEmpty) return 'Social';
    return slug
        .split('-')
        .map((w) => w.isEmpty ? '' : '${w[0].toUpperCase()}${w.substring(1)}')
        .join(' ');
  }

  Future<void> _openWeb(String raw) async {
    final trimmed = raw.trim();
    final uri =
        Uri.tryParse(trimmed.contains('://') ? trimmed : 'https://$trimmed');
    if (uri != null) await _open(uri);
  }

  Future<void> _open(Uri uri) async {
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }
}

class _HeaderCard extends StatelessWidget {
  final String name;
  final String role;
  final String quote;
  final String imageUrl;

  const _HeaderCard({
    required this.name,
    required this.role,
    required this.quote,
    required this.imageUrl,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        children: [
          ClipOval(
            child: Container(
              width: 74,
              height: 74,
              color: AppColors.indigoMuted,
              child: imageUrl.isEmpty
                  ? const Icon(Icons.person, size: 36, color: AppColors.indigo)
                  : Image.network(
                      imageUrl,
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) => const Icon(Icons.person,
                          size: 36, color: AppColors.indigo),
                    ),
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w900,
                      color: AppColors.text),
                ),
                if (role.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(role,
                      style: const TextStyle(
                          fontSize: 13,
                          color: AppColors.subtext,
                          fontWeight: FontWeight.w600)),
                ],
                if (quote.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(quote,
                      style: const TextStyle(
                          fontSize: 13, color: AppColors.text, height: 1.35)),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Section extends StatelessWidget {
  final String title;
  final IconData icon;
  final List<Widget> children;

  const _Section(
      {required this.title, required this.icon, required this.children});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 12),
      child: Container(
        decoration: BoxDecoration(
          color: AppColors.card,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: AppColors.border),
        ),
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(14, 13, 14, 8),
              child: Row(
                children: [
                  Icon(icon, size: 18, color: AppColors.indigo),
                  const SizedBox(width: 8),
                  Text(title,
                      style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          color: AppColors.text)),
                ],
              ),
            ),
            ...children,
          ],
        ),
      ),
    );
  }
}

class _ActionTile extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final VoidCallback? onTap;

  const _ActionTile({
    required this.label,
    required this.value,
    required this.icon,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    if (value.isEmpty) return const SizedBox.shrink();
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
          child: Row(
            children: [
              Icon(icon,
                  size: 18,
                  color: onTap == null ? AppColors.subtext : AppColors.indigo),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(label,
                        style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: AppColors.subtext)),
                    const SizedBox(height: 2),
                    Text(value,
                        style: const TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w700,
                            color: AppColors.text)),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
