import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../providers/employee_provider.dart';
import '../widgets/employee_list_item.dart';
import '../../../modules/presentation/providers/module_provider.dart';

class EmployeeListPage extends ConsumerWidget {
  const EmployeeListPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final selectedDivisionId =
        ref.watch(moduleNotifierProvider).selectedDivisionId;
    final selectedDivisionName =
        ref.watch(moduleNotifierProvider).selectedDivisionName;

    final employeesAsync = ref.watch(filteredEmployeesProvider);

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Mitarbeiter', style: TextStyle(fontSize: 16)),
            if (selectedDivisionId != null)
              Text(
                selectedDivisionName ?? 'Betriebsteil $selectedDivisionId',
                style: TextStyle(
                  fontSize: 12,
                  color: Theme.of(context)
                      .colorScheme
                      .onPrimary
                      .withValues(alpha: 0.8),
                ),
              ),
          ],
        ),
      ),
      body: Column(
        children: [
          // Search Bar
          Padding(
            padding: const EdgeInsets.all(16.0),
            child: TextField(
              decoration: InputDecoration(
                hintText: 'Suchen nach Name, Personalnummer...',
                prefixIcon: const Icon(Icons.search),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12.0),
                ),
              ),
              onChanged: (value) {
                ref.read(employeeSearchQueryProvider.notifier).update(value);
              },
            ),
          ),

          // Employee List
          Expanded(
            child: employeesAsync.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (err, stack) => Center(
                child: Padding(
                  padding: const EdgeInsets.all(16.0),
                  child: Text('Fehler beim Laden der Mitarbeiter: $err'),
                ),
              ),
              data: (employees) {
                // Filter by division if selected
                final filtered = selectedDivisionId != null
                    ? employees
                        .where((e) => e.divisionId == selectedDivisionId)
                        .toList()
                    : employees;

                if (filtered.isEmpty) {
                  return const Center(
                    child: Text('Keine Mitarbeiter gefunden.'),
                  );
                }
                return ListView.builder(
                  padding: EdgeInsets.only(
                    bottom: MediaQuery.of(context).viewPadding.bottom + 16.0,
                  ),
                  itemCount: filtered.length,
                  itemBuilder: (context, index) {
                    return EmployeeListItem(employee: filtered[index]);
                  },
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
