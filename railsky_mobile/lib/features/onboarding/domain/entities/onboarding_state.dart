import 'package:freezed_annotation/freezed_annotation.dart';
import '../../../auth/data/models/auth_response_model.dart';

part 'onboarding_state.freezed.dart';

/// Onboarding state for QR-Code onboarding flow
@freezed
class OnboardingState with _$OnboardingState {
  const factory OnboardingState.initial() = _Initial;
  const factory OnboardingState.loading() = _Loading;
  const factory OnboardingState.success(AuthResponseModel authResponse) = _Success;
  const factory OnboardingState.error(String message) = _Error;
}
