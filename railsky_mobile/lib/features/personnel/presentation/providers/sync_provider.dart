import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../data/repositories/personnel_repository_impl.dart';

part 'sync_provider.g.dart';

/// A provider that triggers the initial data synchronization.
/// It can be called from anywhere in the app to start the sync process.
@riverpod
Future<void> initialSync(InitialSyncRef ref) async {
  await ref.watch(personnelRepositoryProvider).performInitialSync();
}
