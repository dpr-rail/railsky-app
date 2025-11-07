import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../../../core/storage/secure_storage_service.dart';

part 'auth_provider.g.dart';

enum AuthStatus { authenticated, unauthenticated }

/// Checks if a user is currently authenticated by looking for an auth token.
///
/// This is a simple check. A more robust implementation would also validate
/// the token against the backend API.
@riverpod
Future<AuthStatus> authStatus(AuthStatusRef ref) async {
  final secureStorage = ref.watch(secureStorageServiceProvider);
  final token = await secureStorage.getAuthToken();

  // For now, we consider the user authenticated if a token exists.
  // In a real app, you'd want to verify this token with the server.
  if (token != null && token.isNotEmpty) {
    return AuthStatus.authenticated;
  }
  return AuthStatus.unauthenticated;
}
