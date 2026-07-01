import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';
import '../auth/auth_provider.dart';

class UserAccountScreen extends StatefulWidget {
  const UserAccountScreen({super.key});

  @override
  State<UserAccountScreen> createState() => _UserAccountScreenState();
}

class _UserAccountScreenState extends State<UserAccountScreen> {
  bool _isLoading = true;
  bool _isSaving  = false;
  String? _error;

  final _nomeCtrl     = TextEditingController();
  final _cognomeCtrl  = TextEditingController();
  final _telefonoCtrl = TextEditingController();
  String _email = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _nomeCtrl.dispose();
    _cognomeCtrl.dispose();
    _telefonoCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.userAccount);
    if (!mounted) return;
    if (res['success'] == true) {
      final user = (res['data'] as Map<String, dynamic>?)?['user'] as Map<String, dynamic>? ?? {};
      setState(() {
        _email              = user['email']   as String? ?? '';
        _nomeCtrl.text    = user['nome']    as String? ?? '';
        _cognomeCtrl.text = user['cognome'] as String? ?? '';
        _telefonoCtrl.text = user['telefono'] as String? ?? '';
        _isLoading = false;
      });
    } else {
      setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
    }
  }

  Future<void> _save() async {
    setState(() => _isSaving = true);
    final res = await ApiClient.post(ApiConstants.userAccount, {
      'nome':     _nomeCtrl.text.trim(),
      'cognome':  _cognomeCtrl.text.trim(),
      'telefono': _telefonoCtrl.text.trim(),
    });
    if (!mounted) return;
    setState(() => _isSaving = false);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['success'] == true ? 'Profilo aggiornato' : (res['error'] as String? ?? 'Errore')),
        backgroundColor: res['success'] == true ? AppColors.success : AppColors.error,
      ),
    );
  }

  Future<void> _logout() async {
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
    if (confirmed == true && mounted) {
      context.read<AuthProvider>().logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('.account'),
        backgroundColor: AppColors.card,
        actions: [
          TextButton(
            onPressed: _logout,
            child: const Text('Esci', style: TextStyle(color: AppColors.error, fontWeight: FontWeight.w700)),
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: AppColors.indigo))
          : _error != null
              ? _buildError()
              : _buildForm(),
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

  Widget _buildForm() {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: AppColors.card,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.border),
          ),
          child: Column(
            children: [
              Container(
                width: 64, height: 64,
                decoration: BoxDecoration(
                  color: AppColors.indigoMuted,
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.person, size: 32, color: AppColors.indigo),
              ),
              const SizedBox(height: 12),
              Text(_email,
                  style: const TextStyle(fontSize: 13, color: AppColors.subtext, fontWeight: FontWeight.w500)),
            ],
          ),
        ),
        const SizedBox(height: 16),
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.card,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Informazioni personali',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.text)),
              const SizedBox(height: 14),
              _field('Nome',     _nomeCtrl),
              _field('Cognome',  _cognomeCtrl),
              _field('Telefono', _telefonoCtrl, type: TextInputType.phone),
            ],
          ),
        ),
        const SizedBox(height: 20),
        SizedBox(
          width: double.infinity,
          child: ElevatedButton(
            onPressed: _isSaving ? null : _save,
            child: _isSaving
                ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                : const Text('Salva modifiche'),
          ),
        ),
        const SizedBox(height: 32),
      ],
    );
  }

  Widget _field(String label, TextEditingController ctrl, {TextInputType type = TextInputType.text}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: TextField(
        controller: ctrl,
        keyboardType: type,
        decoration: InputDecoration(labelText: label),
        style: const TextStyle(fontSize: 14, color: AppColors.text),
      ),
    );
  }
}
