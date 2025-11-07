import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:railsky_mobile/features/auth/presentation/providers/auth_provider.dart';
import 'package:railsky_mobile/features/dashboard/presentation/pages/dashboard_screen.dart';
import 'package:railsky_mobile/features/onboarding/presentation/pages/onboarding_screen.dart';

class AuthCheckScreen extends ConsumerWidget {
  const AuthCheckScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // Überwacht den asynchronen Authentifizierungsstatus.
    final authState = ref.watch(authStatusProvider);

    return authState.when(
      // Während der Prüfung wird ein Ladebildschirm angezeigt.
      loading: () => const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      ),
      // Bei einem Fehler wird zur Onboarding-Seite navigiert.
      error: (error, stack) {
        // Hier könnte man den Fehler loggen.
        // print('Auth check error: $error');
        return const OnboardingScreen();
      },
      // Wenn die Daten (der AuthStatus) verfügbar sind:
      data: (status) {
        // Je nach Status wird die entsprechende Seite angezeigt.
        // Dies geschieht direkt im Build, was stabiler ist als die Navigation
        // in einem Future.microtask.
        if (status == AuthStatus.authenticated) {
          return const DashboardScreen();
        } else {
          return const OnboardingScreen();
        }
      },
    );
  }
}
