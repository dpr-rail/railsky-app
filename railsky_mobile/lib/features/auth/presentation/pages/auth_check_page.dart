import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../dashboard/presentation/pages/dashboard_screen.dart';
import '../../../onboarding/presentation/pages/onboarding_screen.dart';
import '../../../modules/presentation/pages/module_selector_screen.dart';
import '../../../modules/presentation/providers/module_provider.dart';
import '../providers/auth_provider.dart';

/// This page is the first screen the user sees.
/// It checks the authentication status and navigates to the appropriate screen.
class AuthCheckPage extends ConsumerStatefulWidget {
  const AuthCheckPage({super.key});

  @override
  ConsumerState<AuthCheckPage> createState() => _AuthCheckPageState();
}

class _AuthCheckPageState extends ConsumerState<AuthCheckPage> {
  @override
  void initState() {
    super.initState();
    ref.listenManual(authStatusProvider, (previous, next) {
      print('AuthCheckPage: authStatus changed from $previous to $next');
      next.whenOrNull(
        data: (status) async {
          if (status == AuthStatus.authenticated) {
            print('AuthCheckPage: Authenticated, initializing modules...');

            // Use return value directly — avoids Riverpod auto-dispose race
            // where the provider is GC'd between await and the subsequent ref.read().
            final availableModules =
                await ref.read(moduleNotifierProvider.notifier).initialize();

            if (!mounted) return;

            print('AuthCheckPage: Available modules: ${availableModules.length}');

            // Introduce a small delay before navigating
            Future.delayed(const Duration(milliseconds: 500), () {
              if (!mounted) return;

              Widget targetScreen;

              if (availableModules.isEmpty) {
                // No modules available - show error or contact admin
                print('AuthCheckPage: No modules available');
                targetScreen = const Scaffold(
                  body: Center(
                    child: Text('Keine Module verfügbar. Bitte kontaktieren Sie den Administrator.'),
                  ),
                );
              } else if (availableModules.length == 1) {
                // Only one module - go directly to dashboard
                print('AuthCheckPage: Single module, navigating to DashboardScreen');
                targetScreen = const DashboardScreen();
              } else {
                // Multiple modules - show selector
                print('AuthCheckPage: Multiple modules, navigating to ModuleSelectorScreen');
                targetScreen = const ModuleSelectorScreen();
              }

              Navigator.of(context).pushAndRemoveUntil(
                MaterialPageRoute(builder: (context) => targetScreen),
                (Route<dynamic> route) => false,
              );
            });
          } else if (status == AuthStatus.unauthenticated) {
            if (mounted) {
              print('AuthCheckPage: Unauthenticated, navigating to OnboardingScreen');
              Navigator.of(context).pushAndRemoveUntil(
                MaterialPageRoute(builder: (context) => const OnboardingScreen()),
                (Route<dynamic> route) => false,
              );
            }
          }
        },
      );
    });
  }

  @override
  Widget build(BuildContext context) {
    // Watch the auth status provider. This will trigger a rebuild when the status changes.
    final authStatus = ref.watch(authStatusProvider);
    print('AuthCheckPage: build method called, authStatus: $authStatus');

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
      // The actual navigation is handled by the ref.listen in initState.
      // Here, we just return a placeholder or the current screen.
      data: (status) {
        if (status == AuthStatus.authenticated) {
          print('AuthCheckPage: Displaying loading indicator for DashboardScreen');
          return const Scaffold(
            body: Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  CircularProgressIndicator(),
                  SizedBox(height: 16),
                  Text('Anmeldung erfolgreich, lade Dashboard...'),
                ],
              ),
            ),
          );
        } else {
          print('AuthCheckPage: Displaying OnboardingScreen');
          return const OnboardingScreen();
        }
      },
    );
  }
}
