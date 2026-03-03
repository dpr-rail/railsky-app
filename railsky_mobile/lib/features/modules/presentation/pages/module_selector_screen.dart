import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../providers/module_provider.dart';
import '../../../dashboard/presentation/pages/dashboard_screen.dart';

/// Screen for selecting a module when multiple modules are available
class ModuleSelectorScreen extends ConsumerWidget {
  const ModuleSelectorScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final moduleState = ref.watch(moduleNotifierProvider);

    if (moduleState.isLoading) {
      return const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }

    final availableModules = moduleState.availableModules;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Modul auswählen'),
        automaticallyImplyLeading: false, // No back button
      ),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Header
              const Icon(
                Icons.apps,
                size: 64,
                color: Color(0xFF1976D2),
              ),
              const SizedBox(height: 16),
              const Text(
                'Wählen Sie ein Modul',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 24,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'Sie haben Zugriff auf ${availableModules.length} Modul${availableModules.length > 1 ? 'e' : ''}',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 16,
                  color: Colors.grey.shade600,
                ),
              ),
              const SizedBox(height: 32),

              // Module list
              Expanded(
                child: ListView.builder(
                  itemCount: availableModules.length,
                  itemBuilder: (context, index) {
                    final module = availableModules[index];
                    return _buildModuleCard(context, ref, module);
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildModuleCard(BuildContext context, WidgetRef ref, AppModule module) {
    IconData icon;
    Color color;

    switch (module) {
      case AppModule.personnel:
        icon = Icons.people;
        color = const Color(0xFF1976D2); // Blue
        break;
      case AppModule.infrastructure:
        icon = Icons.train;
        color = const Color(0xFF388E3C); // Green
        break;
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 16),
      elevation: 2,
      child: InkWell(
        onTap: () async {
          await ref.read(moduleNotifierProvider.notifier).switchModule(module);
          if (context.mounted) {
            // Navigate to dashboard
            Navigator.of(context).pushReplacement(
              MaterialPageRoute(
                builder: (_) => const DashboardScreen(),
              ),
            );
          }
        },
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.all(20.0),
          child: Row(
            children: [
              // Icon
              Container(
                width: 64,
                height: 64,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  icon,
                  size: 32,
                  color: color,
                ),
              ),
              const SizedBox(width: 20),

              // Text content
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      module.name,
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      module.description,
                      style: TextStyle(
                        fontSize: 14,
                        color: Colors.grey.shade600,
                      ),
                    ),
                  ],
                ),
              ),

              // Arrow icon
              Icon(
                Icons.arrow_forward_ios,
                color: Colors.grey.shade400,
                size: 20,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
