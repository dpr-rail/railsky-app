import 'package:dartz/dartz.dart';

import '../../../../core/errors/failures.dart';

abstract class PersonnelRepository {
  Future<Either<Failure, void>> performInitialSync();
}
