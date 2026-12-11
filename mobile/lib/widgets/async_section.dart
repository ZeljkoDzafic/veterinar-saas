import 'package:flutter/material.dart';

import '../api/portal_api.dart';
import '../l10n/app_localizations.dart';
import '../theme/vet_tokens.dart';
import 'owner_scope.dart';

/// Učitava podatke, prikazuje indikator / grešku sa "Pokušaj ponovo" i podržava povlačenje za
/// osvježavanje. 401 odjavljuje korisnika (istekao token); ostale greške ostaju na ekranu.
class AsyncSection<T> extends StatefulWidget {
  const AsyncSection({super.key, required this.load, required this.builder});

  final Future<T> Function(PortalApi api) load;
  final Widget Function(BuildContext context, T data) builder;

  @override
  State<AsyncSection<T>> createState() => _AsyncSectionState<T>();
}

class _AsyncSectionState<T> extends State<AsyncSection<T>> {
  Future<T>? _future;
  OwnerScope? _scope;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final OwnerScope scope = OwnerScope.of(context);
    if (_scope?.api != scope.api) {
      _scope = scope;
      _future = _start(scope);
    }
  }

  Future<T> _start(OwnerScope scope) async {
    try {
      return await widget.load(scope.api);
    } on PortalApiException catch (e) {
      if (e.isUnauthorized) await scope.session.expire();
      rethrow;
    }
  }

  Future<void> _reload() async {
    final Future<T> next = _start(_scope!);
    setState(() {
      _future = next;
    });
    try {
      await next;
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<T>(
      future: _future,
      builder: (BuildContext context, AsyncSnapshot<T> snap) {
        if (snap.connectionState != ConnectionState.done) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snap.hasError) {
          return LoadError(onRetry: _reload);
        }
        return RefreshIndicator(onRefresh: _reload, child: widget.builder(context, snap.requireData));
      },
    );
  }
}

class LoadError extends StatelessWidget {
  const LoadError({super.key, required this.onRetry});

  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceLg),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Icon(Icons.cloud_off_rounded, size: 40, color: Theme.of(context).colorScheme.outline),
            const SizedBox(height: VetTokens.spaceSm),
            Text(l10n.loadFailed, textAlign: TextAlign.center),
            const SizedBox(height: VetTokens.spaceMd),
            FilledButton.tonal(onPressed: onRetry, child: Text(l10n.retry)),
          ],
        ),
      ),
    );
  }
}
