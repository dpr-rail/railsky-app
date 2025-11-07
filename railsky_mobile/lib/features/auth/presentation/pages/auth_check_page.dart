import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../dashboard/presentation/pages/dashboard_screen.dart';
import '../../../onboarding/presentation/pages/onboarding_screen.dart';
import '../providers/auth_provider.dart';

/// This page is the first screen the user sees.
/// It checks the authentication status and navigates to the appropriate screen.
class AuthCheckPage extends ConsumerWidget {
  const AuthCheckPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // Watch the auth status provider. This will trigger a rebuild when the status changes.
    final authStatus = ref.watch(authStatusProvider);

    return authStatus.when(
      // While checking, show a loading indicator.
      loading: () => const Scaffold(
        body: Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              CircularProgressIndicator(),
              SizedBox(height: 16),
              Text('Anmeldestatus wird geprüft...'),
            ],
          ),
        ),
      ),
      // If there's an error (e.g., network issue, invalid token),
      // or if the user is unauthenticated, show the onboarding screen.
      error: (error, stackTrace) {
        // Log the error for debugging
        print('Auth check error: $error');
        return const OnboardingScreen();
      },
      // If the user is authenticated, navigate to the dashboard.
      data: (status) {
        if (status == AuthStatus.authenticated) {
          return const DashboardScreen();
        } else {
          return const OnboardingScreen();
        }
      },
    );
  }
}
