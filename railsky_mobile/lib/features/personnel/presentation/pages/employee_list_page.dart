import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../providers/employee_provider.dart';
import '../widgets/employee_list_item.dart';

class EmployeeListPage extends ConsumerWidget {
  const EmployeeListPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final employeesAsync = ref.watch(filteredEmployeesProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Mitarbeiter'),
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
                if (employees.isEmpty) {
                  return const Center(
                    child: Text('Keine Mitarbeiter gefunden.'),
                  );
                }
                return ListView.builder(
                  padding: EdgeInsets.only(
                    bottom: MediaQuery.of(context).viewPadding.bottom + 16.0,
                  ),
                  itemCount: employees.length,
                  itemBuilder: (context, index) {
                    final employee = employees[index];
                    return EmployeeListItem(employee: employee);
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
