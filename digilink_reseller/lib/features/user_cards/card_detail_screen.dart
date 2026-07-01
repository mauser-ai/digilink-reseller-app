import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';

// ─── Social network definitions (mirrors social_icon DB table) ──────────────
class _SocialDef {
  final String name;
  final String bxClass; // stored as tipologia in contatti.social
  final Color color;
  const _SocialDef(this.name, this.bxClass, this.color);
}

const _kSocials = <_SocialDef>[
  _SocialDef('Instagram',   'bx bxl-instagram-alt', Color(0xFFE1306C)),
  _SocialDef('Instagram',   'bx bxl-instagram',     Color(0xFFE1306C)),
  _SocialDef('LinkedIn',    'bx bxl-linkedin',      Color(0xFF0A66C2)),
  _SocialDef('Facebook',    'bx bxl-facebook',      Color(0xFF1877F2)),
  _SocialDef('X / Twitter', 'bx bxl-twitter',       Color(0xFF1DA1F2)),
  _SocialDef('YouTube',     'bx bxl-youtube',       Color(0xFFFF0000)),
  _SocialDef('TikTok',      'bx bxl-tiktok',        Color(0xFF010101)),
  _SocialDef('WhatsApp',    'bx bxl-whatsapp',      Color(0xFF25D366)),
  _SocialDef('Telegram',    'bx bxl-telegram',      Color(0xFF2CA5E0)),
  _SocialDef('Snapchat',    'bx bxl-snapchat',      Color(0xFFFFD700)),
  _SocialDef('Pinterest',   'bx bxl-pinterest',     Color(0xFFE60023)),
  _SocialDef('GitHub',      'bx bxl-github',        Color(0xFF181717)),
  _SocialDef('Behance',     'bx bxl-behance',       Color(0xFF1769FF)),
  _SocialDef('Spotify',     'bx bxl-spotify',       Color(0xFF1DB954)),
  _SocialDef('Sito Web',    'bx bx-globe',          Color(0xFF5156BE)),
];

_SocialDef? _socialByClass(String cls) {
  if (cls.isEmpty) return null;
  // exact match first
  for (final s in _kSocials) { if (s.bxClass == cls) return s; }
  // fuzzy: match by the icon slug (e.g. "instagram" from "bx bxl-instagram-alt")
  final slug = cls.split(' ').last
      .replaceFirst('bxl-', '')
      .replaceFirst('bx-', '')
      .replaceAll('-alt', '');
  for (final s in _kSocials) {
    final sSlug = s.bxClass.split(' ').last
        .replaceFirst('bxl-', '')
        .replaceFirst('bx-', '')
        .replaceAll('-alt', '');
    if (sSlug == slug) return s;
  }
  return null;
}

// Human-readable fallback when no _SocialDef matches
String _socialLabel(String cls) {
  if (cls.isEmpty) return 'Social';
  final icon = cls.split(' ').last
      .replaceFirst('bxl-', '')
      .replaceFirst('bx-', '');
  if (icon.isEmpty) return 'Social';
  // capitalize first letter of each word
  return icon.split('-').map((w) => w.isEmpty ? '' : '${w[0].toUpperCase()}${w.substring(1)}').join(' ');
}

// ─── Screen ─────────────────────────────────────────────────────────────────
class CardDetailScreen extends StatefulWidget {
  final String identificativo;
  const CardDetailScreen({super.key, required this.identificativo});

  @override
  State<CardDetailScreen> createState() => _CardDetailScreenState();
}

class _CardDetailScreenState extends State<CardDetailScreen> {
  bool _isLoading  = true;
  bool _isSaving   = false;
  bool _uploading  = false;
  String? _error;

  // anagrafica
  String _picProfile = '';
  String _mediaUrl   = '';
  final _nomeCtrl       = TextEditingController();
  final _cognomeCtrl    = TextEditingController();
  final _aziendaCtrl    = TextEditingController(); // key: aziendanome
  final _ruoloCtrl      = TextEditingController();
  final _citazioneCtrl  = TextEditingController();

  // multi-value lists
  List<Map<String, dynamic>> _emails    = []; // {tipologia, valore}
  List<Map<String, dynamic>> _telefoni  = []; // {tipologia, valore}
  List<Map<String, dynamic>> _indirizzi = []; // {tipologia, valore}
  List<Map<String, dynamic>> _social    = []; // {tipologia, valore, colore}
  List<Map<String, dynamic>> _links     = []; // {nome, link}
  List<Map<String, dynamic>> _extra     = []; // {tipologia, valore}

  static const _phoneTypes = ['Cellulare', 'Telefono', 'Casa', 'Ufficio', 'Fax', 'Principale', 'Altro'];
  static const _emailTypes = ['Email', 'Personale', 'Lavoro', 'Altro'];
  static const _addrTypes  = ['Casa', 'Ufficio', 'Lavoro', 'Altro'];
  static const _extraTypes = ['Note', 'Sito Web', 'Codice fiscale', 'P. IVA', 'Altro'];

  final _picker = ImagePicker();

  @override
  void initState() { super.initState(); _load(); }

  @override
  void dispose() {
    _nomeCtrl.dispose(); _cognomeCtrl.dispose(); _aziendaCtrl.dispose();
    _ruoloCtrl.dispose(); _citazioneCtrl.dispose();
    super.dispose();
  }

  // ── Load ────────────────────────────────────────────────────────────────
  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    try {
      final res = await ApiClient.get(
        '${ApiConstants.userCardDetail}?id=${widget.identificativo}',
      );
      if (!mounted) return;
      if (res['success'] == true) {
        final data       = res['data'];
        final rawContact = (data is Map) ? data['contact'] : null;
        final contact    = (rawContact is Map)
            ? Map<String, dynamic>.from(rawContact as Map)
            : <String, dynamic>{};
        _populateFields(contact);
        setState(() => _isLoading = false);
      } else {
        setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
      }
    } catch (e) {
      if (mounted) setState(() { _error = e.toString(); _isLoading = false; });
    }
  }

  Map<String, dynamic> _asMap(dynamic v) {
    if (v is Map<String, dynamic>) return v;
    if (v is Map) return Map<String, dynamic>.from(v);
    return {};
  }

  List<Map<String, dynamic>> _toList(dynamic raw) {
    if (raw is! List) return [];
    return raw.map<Map<String, dynamic>>((e) {
      if (e is Map<String, dynamic>) return Map<String, dynamic>.from(e);
      if (e is Map) return Map<String, dynamic>.from(e);
      return {};
    }).toList();
  }

  void _populateFields(Map<String, dynamic> contact) {
    final ana = _asMap(contact['anagrafica']);
    _picProfile       = ana['pic_profile'] as String? ?? '';
    _mediaUrl         = ana['media']       as String? ?? '';
    _nomeCtrl.text    = ana['nome']        as String? ?? '';
    _cognomeCtrl.text = ana['cognome']     as String? ?? '';
    _aziendaCtrl.text = ana['aziendanome'] as String? ?? '';
    _ruoloCtrl.text   = ana['ruolo']       as String? ?? '';
    _citazioneCtrl.text = ana['citazione'] as String? ?? '';

    _emails    = _toList(contact['email']);
    _telefoni  = _toList(contact['telefono']);
    _indirizzi = _toList(contact['indirizzo']);
    _social    = _toList(contact['social']);
    _links     = _toList(contact['links']);
    _extra     = _toList(contact['extra']);
  }

  Map<String, dynamic> _buildPayload() => {
    'anagrafica': {
      'nome':        _nomeCtrl.text.trim(),
      'cognome':     _cognomeCtrl.text.trim(),
      'aziendanome': _aziendaCtrl.text.trim(),
      'ruolo':       _ruoloCtrl.text.trim(),
      'citazione':   _citazioneCtrl.text.trim(),
      'pic_profile': _picProfile,
      'media':       _mediaUrl,
    },
    'email':     _emails,
    'telefono':  _telefoni,
    'indirizzo': _indirizzi,
    'social':    _social,
    'links':     _links,
    'extra':     _extra,
  };

  // ── Save ────────────────────────────────────────────────────────────────
  Future<void> _save() async {
    setState(() => _isSaving = true);
    try {
      final res = await ApiClient.post(ApiConstants.userCardDetail, {
        'id':      widget.identificativo,
        'contact': _buildPayload(),
      });
      if (!mounted) return;
      setState(() => _isSaving = false);
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Card salvata'),
          backgroundColor: AppColors.success,
          behavior: SnackBarBehavior.floating,
        ));
        Navigator.pop(context);
      } else {
        _showError(res['error'] as String? ?? 'Errore nel salvataggio');
      }
    } catch (e) {
      if (mounted) { setState(() => _isSaving = false); _showError(e.toString()); }
    }
  }

  void _showError(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text(msg),
      backgroundColor: AppColors.error,
      behavior: SnackBarBehavior.floating,
    ));
  }

  // ── Upload ───────────────────────────────────────────────────────────────
  Future<void> _pickAndUpload(String type) async {
    try {
      XFile? file;
      if (type == 'profile') {
        file = await _picker.pickImage(source: ImageSource.gallery, imageQuality: 80);
      } else {
        final choice = await showModalBottomSheet<String>(
          context: context,
          shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
          builder: (_) => SafeArea(
            child: Column(mainAxisSize: MainAxisSize.min, children: [
              const SizedBox(height: 12),
              Container(width: 40, height: 4, decoration: BoxDecoration(color: AppColors.border, borderRadius: BorderRadius.circular(2))),
              const SizedBox(height: 16),
              ListTile(leading: const Icon(Icons.image_outlined), title: const Text('Scegli immagine'),
                  onTap: () => Navigator.pop(context, 'image')),
              ListTile(leading: const Icon(Icons.videocam_outlined), title: const Text('Scegli video'),
                  onTap: () => Navigator.pop(context, 'video')),
              const SizedBox(height: 8),
            ]),
          ),
        );
        if (!mounted || choice == null) return;
        file = choice == 'image'
            ? await _picker.pickImage(source: ImageSource.gallery, imageQuality: 80)
            : await _picker.pickVideo(source: ImageSource.gallery);
      }
      if (file == null) return;
      setState(() => _uploading = true);
      final bytes    = await file.readAsBytes();
      final filename = file.name.isEmpty ? 'upload.${file.path.split('.').last}' : file.name;
      final res = await ApiClient.uploadFile(
        ApiConstants.userUpload, bytes, filename,
        {'card_id': widget.identificativo, 'type': type},
      );
      if (!mounted) return;
      setState(() => _uploading = false);
      if (res['success'] == true) {
        final url = res['data']?['url'] as String? ?? '';
        setState(() { if (type == 'profile') _picProfile = url; else _mediaUrl = url; });
      } else {
        _showError(res['error'] as String? ?? 'Upload fallito');
      }
    } catch (e) {
      if (mounted) { setState(() => _uploading = false); _showError(e.toString()); }
    }
  }

  // ── Build ────────────────────────────────────────────────────────────────
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: Text(widget.identificativo, style: const TextStyle(fontSize: 13)),
        backgroundColor: AppColors.card,
        actions: [
          if (!_isLoading && _error == null)
            TextButton(
              onPressed: _isSaving ? null : _save,
              child: _isSaving
                  ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.indigo))
                  : const Text('Salva', style: TextStyle(color: AppColors.indigo, fontWeight: FontWeight.w700, fontSize: 15)),
            ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: AppColors.indigo))
          : _error != null ? _buildError() : _buildForm(),
    );
  }

  Widget _buildError() => Center(
    child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
      const Icon(Icons.error_outline, size: 48, color: AppColors.subtext),
      const SizedBox(height: 12),
      Text(_error!, style: const TextStyle(color: AppColors.subtext), textAlign: TextAlign.center),
      const SizedBox(height: 20),
      ElevatedButton(
        onPressed: _load,
        style: ElevatedButton.styleFrom(backgroundColor: AppColors.indigo),
        child: const Text('Riprova'),
      ),
    ]),
  );

  Widget _buildForm() {
    return Stack(
      children: [
        ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 100),
          children: [
            _buildProfilePhoto(),
            const SizedBox(height: 16),
            _buildAnagrafica(),
            const SizedBox(height: 16),
            _buildTypedList(
              title: 'Email', icon: Icons.email_outlined,
              items: _emails,
              typeOptions: _emailTypes,
              typeKey: 'tipologia', valueKey: 'valore',
              addLabel: 'Aggiungi email', valuePlaceholder: 'indirizzo@email.com',
              onAdd: () => setState(() => _emails.add({'tipologia': 'Email', 'valore': ''})),
              onRemove: (i) => setState(() => _emails.removeAt(i)),
              onTypeChange: (i, v) => setState(() => _emails[i]['tipologia'] = v),
              onValueChange: (i, v) => setState(() => _emails[i]['valore'] = v),
            ),
            const SizedBox(height: 16),
            _buildTypedList(
              title: 'Telefono', icon: Icons.phone_outlined,
              items: _telefoni,
              typeOptions: _phoneTypes,
              typeKey: 'tipologia', valueKey: 'valore',
              addLabel: 'Aggiungi telefono', valuePlaceholder: '+39 000 000 0000',
              onAdd: () => setState(() => _telefoni.add({'tipologia': 'Cellulare', 'valore': ''})),
              onRemove: (i) => setState(() => _telefoni.removeAt(i)),
              onTypeChange: (i, v) => setState(() => _telefoni[i]['tipologia'] = v),
              onValueChange: (i, v) => setState(() => _telefoni[i]['valore'] = v),
            ),
            const SizedBox(height: 16),
            _buildTypedList(
              title: 'Indirizzo', icon: Icons.location_on_outlined,
              items: _indirizzi,
              typeOptions: _addrTypes,
              typeKey: 'tipologia', valueKey: 'valore',
              addLabel: 'Aggiungi indirizzo', valuePlaceholder: 'Via Roma 1, 00100 Roma',
              onAdd: () => setState(() => _indirizzi.add({'tipologia': 'Casa', 'valore': ''})),
              onRemove: (i) => setState(() => _indirizzi.removeAt(i)),
              onTypeChange: (i, v) => setState(() => _indirizzi[i]['tipologia'] = v),
              onValueChange: (i, v) => setState(() => _indirizzi[i]['valore'] = v),
            ),
            const SizedBox(height: 16),
            _buildSocialSection(),
            const SizedBox(height: 16),
            _buildLinksSection(),
            const SizedBox(height: 16),
            _buildTypedList(
              title: 'Extra', icon: Icons.add_circle_outline,
              items: _extra,
              typeOptions: _extraTypes,
              typeKey: 'tipologia', valueKey: 'valore',
              addLabel: 'Aggiungi campo', valuePlaceholder: 'Valore',
              onAdd: () => setState(() => _extra.add({'tipologia': 'Note', 'valore': ''})),
              onRemove: (i) => setState(() => _extra.removeAt(i)),
              onTypeChange: (i, v) => setState(() => _extra[i]['tipologia'] = v),
              onValueChange: (i, v) => setState(() => _extra[i]['valore'] = v),
            ),
            const SizedBox(height: 16),
            _buildMediaSection(),
          ],
        ),
        if (_uploading)
          Container(
            color: Colors.black26,
            child: const Center(child: CircularProgressIndicator(color: AppColors.indigo)),
          ),
      ],
    );
  }

  // ── Profile photo ────────────────────────────────────────────────────────
  Widget _buildProfilePhoto() {
    return Center(
      child: GestureDetector(
        onTap: () => _pickAndUpload('profile'),
        child: Stack(
          alignment: Alignment.bottomRight,
          children: [
            Container(
              width: 90, height: 90,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: AppColors.indigoMuted,
                border: Border.all(color: AppColors.border, width: 2),
              ),
              child: ClipOval(
                child: _picProfile.isNotEmpty
                    ? Image.network(
                        _picProfile,
                        width: 90, height: 90,
                        fit: BoxFit.cover,
                        errorBuilder: (_, __, ___) =>
                            const Icon(Icons.person, size: 44, color: AppColors.indigo),
                        loadingBuilder: (_, child, progress) => progress == null
                            ? child
                            : const Center(child: SizedBox(width: 24, height: 24,
                                child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.indigo))),
                      )
                    : const Icon(Icons.person, size: 44, color: AppColors.indigo),
              ),
            ),
            Container(
              padding: const EdgeInsets.all(5),
              decoration: const BoxDecoration(shape: BoxShape.circle, color: AppColors.indigo),
              child: const Icon(Icons.camera_alt, size: 14, color: Colors.white),
            ),
          ],
        ),
      ),
    );
  }

  // ── Anagrafica ───────────────────────────────────────────────────────────
  Widget _buildAnagrafica() {
    return _card(
      title: 'Anagrafica',
      icon: Icons.badge_outlined,
      children: [
        _field('Nome',    _nomeCtrl),
        _field('Cognome', _cognomeCtrl),
        _field('Azienda / Brand', _aziendaCtrl),
        _field('Ruolo',   _ruoloCtrl),
        _field('Citazione', _citazioneCtrl, maxLines: 2),
      ],
    );
  }

  // ── Typed list (email / telefono / indirizzo / extra) ────────────────────
  Widget _buildTypedList({
    required String title,
    required IconData icon,
    required List<Map<String, dynamic>> items,
    required List<String> typeOptions,
    required String typeKey,
    required String valueKey,
    required String addLabel,
    required String valuePlaceholder,
    required VoidCallback onAdd,
    required ValueChanged<int> onRemove,
    required void Function(int, String) onTypeChange,
    required void Function(int, String) onValueChange,
  }) {
    return _card(
      title: title,
      icon: icon,
      children: [
        ...List.generate(items.length, (i) {
          final item     = items[i];
          final curType  = item[typeKey] as String? ?? typeOptions.first;
          final curValue = item[valueKey] as String? ?? '';
          return Padding(
            key: ValueKey('${title}_$i'),
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(
              children: [
                SizedBox(
                  width: 120,
                  child: DropdownButtonFormField<String>(
                    key: ValueKey('${title}_type_$i'),
                    value: typeOptions.contains(curType) ? curType : typeOptions.first,
                    isExpanded: true,
                    decoration: const InputDecoration(contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 10)),
                    style: const TextStyle(fontSize: 12, color: AppColors.text),
                    items: typeOptions.map((t) => DropdownMenuItem(value: t, child: Text(t, style: const TextStyle(fontSize: 12)))).toList(),
                    onChanged: (v) { if (v != null) onTypeChange(i, v); },
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: TextFormField(
                    key: ValueKey('${title}_val_$i'),
                    initialValue: curValue,
                    decoration: InputDecoration(
                      hintText: valuePlaceholder,
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                    style: const TextStyle(fontSize: 13, color: AppColors.text),
                    onChanged: (v) => onValueChange(i, v),
                  ),
                ),
                const SizedBox(width: 6),
                _removeBtn(() => onRemove(i)),
              ],
            ),
          );
        }),
        _addBtn(addLabel, onAdd),
      ],
    );
  }

  // ── Social ───────────────────────────────────────────────────────────────
  Widget _buildSocialSection() {
    return _card(
      title: 'Social',
      icon: Icons.share_outlined,
      children: [
        ...List.generate(_social.length, (i) {
          final item     = _social[i];
          final tipologia = item['tipologia'] as String? ?? '';
          final def       = _socialByClass(tipologia);
          final color     = def?.color ?? AppColors.subtext;
          final name      = def?.name  ?? _socialLabel(tipologia);
          return Padding(
            key: ValueKey('social_$i'),
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(
              children: [
                GestureDetector(
                  onTap: () => _pickSocial(i),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
                    decoration: BoxDecoration(
                      color: color.withAlpha(26),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: color.withAlpha(76)),
                    ),
                    child: Row(mainAxisSize: MainAxisSize.min, children: [
                      Container(width: 8, height: 8, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
                      const SizedBox(width: 5),
                      Text(name, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color)),
                      const SizedBox(width: 3),
                      Icon(Icons.expand_more, size: 14, color: color),
                    ]),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: TextFormField(
                    key: ValueKey('social_val_$i'),
                    initialValue: item['valore'] as String? ?? '',
                    decoration: const InputDecoration(
                      hintText: 'URL o username',
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                    style: const TextStyle(fontSize: 13, color: AppColors.text),
                    onChanged: (v) => setState(() => _social[i]['valore'] = v),
                  ),
                ),
                const SizedBox(width: 6),
                _removeBtn(() => setState(() => _social.removeAt(i))),
              ],
            ),
          );
        }),
        _addBtn('Aggiungi social', () {
          setState(() => _social.add({
            'tipologia': _kSocials.first.bxClass,
            'valore':    '',
            'colore':    '#${_kSocials.first.color.value.toRadixString(16).substring(2).toUpperCase()}',
          }));
        }),
      ],
    );
  }

  Future<void> _pickSocial(int index) async {
    final def = await showModalBottomSheet<_SocialDef>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (_) => DraggableScrollableSheet(
        initialChildSize: 0.6,
        minChildSize: 0.4,
        maxChildSize: 0.85,
        expand: false,
        builder: (_, ctrl) => Column(children: [
          const SizedBox(height: 12),
          Container(width: 40, height: 4, decoration: BoxDecoration(color: AppColors.border, borderRadius: BorderRadius.circular(2))),
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 16),
            child: Text('Scegli social', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.text)),
          ),
          Expanded(
            child: GridView.builder(
              controller: ctrl,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 3, childAspectRatio: 1.4, mainAxisSpacing: 10, crossAxisSpacing: 10),
              itemCount: _kSocials.length,
              itemBuilder: (_, j) {
                final s = _kSocials[j];
                return GestureDetector(
                  onTap: () => Navigator.pop(_, s),
                  child: Container(
                    decoration: BoxDecoration(
                      color: s.color.withAlpha(20),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: s.color.withAlpha(60)),
                    ),
                    child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                      Container(width: 10, height: 10, decoration: BoxDecoration(color: s.color, shape: BoxShape.circle)),
                      const SizedBox(height: 6),
                      Text(s.name, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: s.color), textAlign: TextAlign.center),
                    ]),
                  ),
                );
              },
            ),
          ),
        ]),
      ),
    );
    if (def == null || !mounted) return;
    setState(() {
      _social[index]['tipologia'] = def.bxClass;
      _social[index]['colore']    = '#${def.color.value.toRadixString(16).substring(2).toUpperCase()}';
    });
  }

  // ── Links ────────────────────────────────────────────────────────────────
  Widget _buildLinksSection() {
    return _card(
      title: 'Link',
      icon: Icons.link_outlined,
      children: [
        ...List.generate(_links.length, (i) {
          final item = _links[i];
          return Padding(
            key: ValueKey('link_$i'),
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(
              children: [
                SizedBox(
                  width: 110,
                  child: TextFormField(
                    key: ValueKey('link_nome_$i'),
                    initialValue: item['nome'] as String? ?? '',
                    decoration: const InputDecoration(
                      hintText: 'Etichetta',
                      contentPadding: EdgeInsets.symmetric(horizontal: 10, vertical: 10),
                    ),
                    style: const TextStyle(fontSize: 12, color: AppColors.text),
                    onChanged: (v) => setState(() => _links[i]['nome'] = v),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: TextFormField(
                    key: ValueKey('link_url_$i'),
                    initialValue: item['link'] as String? ?? '',
                    decoration: const InputDecoration(
                      hintText: 'https://...',
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                    keyboardType: TextInputType.url,
                    style: const TextStyle(fontSize: 13, color: AppColors.text),
                    onChanged: (v) => setState(() => _links[i]['link'] = v),
                  ),
                ),
                const SizedBox(width: 6),
                _removeBtn(() => setState(() => _links.removeAt(i))),
              ],
            ),
          );
        }),
        _addBtn('Aggiungi link', () => setState(() => _links.add({'nome': '', 'link': ''}))),
      ],
    );
  }

  // ── Media ─────────────────────────────────────────────────────────────────
  Widget _buildMediaSection() {
    final hasMedia = _mediaUrl.isNotEmpty;
    final isVideo  = hasMedia && RegExp(r'\.(mp4|mov|avi|mkv)$', caseSensitive: false).hasMatch(_mediaUrl);

    return _card(
      title: 'Media',
      icon: Icons.perm_media_outlined,
      children: [
        if (hasMedia) ...[
          ClipRRect(
            borderRadius: BorderRadius.circular(10),
            child: isVideo
                ? Container(
                    height: 160,
                    color: Colors.black,
                    child: const Center(
                      child: Icon(Icons.play_circle_outline, size: 56, color: Colors.white70),
                    ),
                  )
                : Image.network(
                    _mediaUrl,
                    height: 180,
                    width: double.infinity,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => const Icon(Icons.broken_image, size: 48, color: AppColors.subtext),
                  ),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => _pickAndUpload('media'),
                  icon: const Icon(Icons.swap_horiz, size: 16),
                  label: const Text('Cambia', style: TextStyle(fontSize: 13)),
                  style: OutlinedButton.styleFrom(foregroundColor: AppColors.indigo, side: const BorderSide(color: AppColors.indigo)),
                ),
              ),
              const SizedBox(width: 8),
              OutlinedButton.icon(
                onPressed: () => setState(() => _mediaUrl = ''),
                icon: const Icon(Icons.delete_outline, size: 16),
                label: const Text('Rimuovi', style: TextStyle(fontSize: 13)),
                style: OutlinedButton.styleFrom(foregroundColor: AppColors.error, side: const BorderSide(color: AppColors.error)),
              ),
            ],
          ),
        ] else
          GestureDetector(
            onTap: () => _pickAndUpload('media'),
            child: Container(
              height: 100,
              decoration: BoxDecoration(
                color: AppColors.indigoMuted,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.indigo.withAlpha(60), width: 1.5),
              ),
              child: const Center(
                child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                  Icon(Icons.add_photo_alternate_outlined, size: 32, color: AppColors.indigo),
                  SizedBox(height: 6),
                  Text('Carica immagine o video', style: TextStyle(fontSize: 13, color: AppColors.indigo, fontWeight: FontWeight.w600)),
                ]),
              ),
            ),
          ),
      ],
    );
  }

  // ── Helpers ───────────────────────────────────────────────────────────────
  Widget _card({required String title, required IconData icon, required List<Widget> children}) {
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
            Icon(icon, size: 15, color: AppColors.indigo),
            const SizedBox(width: 7),
            Text(title, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.text)),
          ]),
          const SizedBox(height: 14),
          ...children,
        ],
      ),
    );
  }

  Widget _field(String label, TextEditingController ctrl, {int maxLines = 1}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: TextField(
        controller: ctrl,
        maxLines: maxLines,
        decoration: InputDecoration(labelText: label),
        style: const TextStyle(fontSize: 14, color: AppColors.text),
      ),
    );
  }

  Widget _removeBtn(VoidCallback onTap) => GestureDetector(
    onTap: onTap,
    child: Container(
      padding: const EdgeInsets.all(6),
      decoration: BoxDecoration(color: AppColors.errorBg, borderRadius: BorderRadius.circular(8)),
      child: const Icon(Icons.close, size: 14, color: AppColors.error),
    ),
  );

  Widget _addBtn(String label, VoidCallback onTap) => TextButton.icon(
    onPressed: onTap,
    icon: const Icon(Icons.add, size: 16),
    label: Text(label, style: const TextStyle(fontSize: 13)),
    style: TextButton.styleFrom(foregroundColor: AppColors.indigo),
  );
}
