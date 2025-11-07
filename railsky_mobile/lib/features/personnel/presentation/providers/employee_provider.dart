import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:isar/isar.dart';

import '../../../../core/storage/isar_service.dart';
import '../../data/models/employee_model.dart';

part 'employee_provider.g.dart';

/// Holds the current search query string for the employee list.
@riverpod
class EmployeeSearchQuery extends _$EmployeeSearchQuery {
  @override
  String build() => '';

  void update(String query) {
    state = query;
  }
}

/// Provides a filtered list of employees based on the search query.
///
/// Fetches all employees from the local Isar database and filters them
/// by last name, first name, or personnel number.
@riverpod
Future<List<EmployeeModel>> filteredEmployees(FilteredEmployeesRef ref) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final searchQuery = ref.watch(employeeSearchQueryProvider);

  var queryBuilder = isar.employeeModels.where();

  if (searchQuery.isEmpty) {
    // No search query, return all employees sorted by last name.
    return queryBuilder.sortByLastName().findAll();
  }

  // Apply filter for the search query.
  return queryBuilder
      .filter()
      .group((q) => q
          .firstNameContains(searchQuery, caseSensitive: false)
          .or()
          .lastNameContains(searchQuery, caseSensitive: false)
          .or()
          .operatingUnitNameContains(searchQuery, caseSensitive: false)
          .or()
          .divisionNameContains(searchQuery, caseSensitive: false))
      .sortByLastName()
      .findAll();
}
