import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../../models/animal.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';
import 'owner_home_screen.dart';
import 'pet_detail_screen.dart';

/// Ljubimci vlasnika kao ID kartice.
class PetsTab extends StatelessWidget {
  const PetsTab({super.key});

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AsyncSection<List<Animal>>(
      load: (api) => api.getAnimals(),
      builder: (BuildContext context, List<Animal> pets) {
        if (pets.isEmpty) {
          return SilhouetteEmpty(title: l10n.petNoPets, message: l10n.petNoPetsMessage, kind: PetSilhouette.cat);
        }
        return ListView.separated(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          itemCount: pets.length,
          separatorBuilder: (_, __) => const SizedBox(height: VetTokens.spaceMd),
          itemBuilder: (BuildContext context, int i) => PetIdCard(
            animal: pets[i],
            onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
              builder: (BuildContext _) => OwnerScopeBridge(from: context, child: PetDetailScreen(animal: pets[i])),
            )),
          ),
        );
      },
    );
  }
}
