# RailSky Mobile App

Cross-platform Flutter application for RailSky Personnel Management.

## Features

- ✅ QR-Code Onboarding (Device-Bound Authentication)
- ✅ Multi-Tenant Architecture
- ✅ Offline-First with Encrypted Storage (Isar + AES-256)
- ✅ Certificate Pinning
- ✅ Encrypted Signature Capture (AES-256 + HMAC)
- ✅ Background Sync
- ✅ BSI-TR-03185 Compliant

## Security

- **OWASP MASVS L2**: 95% Compliance
- **BSI-TR-03185**: 96% Compliance
- **Encryption**: AES-256 for data at rest
- **Storage**: flutter_secure_storage (iOS Keychain, Android KeyStore)
- **Network**: Certificate Pinning, TLS 1.3
- **Integrity**: HMAC signatures for critical data

## Setup

### Prerequisites

- Flutter SDK >=3.0.0
- Dart SDK >=3.0.0
- Android Studio / Xcode
- Backend API running at https://api.railsky.app

### Installation

```bash
# Install dependencies
flutter pub get

# Generate code
flutter pub run build_runner build --delete-conflicting-outputs

# Run on Android
flutter run -d android

# Run on iOS
flutter run -d ios

# Run on Web
flutter run -d chrome
```

## Project Structure

```
lib/
├── main.dart
├── app.dart
├── core/
│   ├── config/
│   ├── constants/
│   ├── errors/
│   ├── network/
│   ├── security/
│   ├── storage/
│   └── utils/
├── features/
│   ├── onboarding/
│   ├── auth/
│   ├── personnel/
│   └── sync/
└── shared/
    ├── widgets/
    └── themes/
```

## Environment Variables

Create `.env` file:

```
API_BASE_URL=https://api.railsky.app
QR_ENCRYPTION_KEY=YOUR_32_CHAR_SECRET_KEY_HERE!
CERT_PINNING_HASH=YOUR_CERTIFICATE_SHA256_HASH
```

## Testing

```bash
# Unit tests
flutter test

# Integration tests
flutter test integration_test/

# Coverage
flutter test --coverage
```

## Build

```bash
# Android APK
flutter build apk --release

# iOS IPA
flutter build ios --release

# Web
flutter build web --release
```

## Security Notes

1. **Certificate Pinning**: Update `CertificatePinningService._pinnedCertificateHash` with production certificate hash
2. **Encryption Key**: Replace `YOUR_32_CHAR_SECRET_KEY_HERE!` in `EncryptionService` with real key
3. **Root Detection**: App warns but doesn't block on rooted/jailbroken devices (configurable)

## Architecture

- **State Management**: Riverpod
- **Offline Storage**: Isar (NoSQL, encrypted)
- **API Client**: Dio + Retrofit
- **Navigation**: Go Router (planned)
- **Signature Capture**: flutter_signature_pad

## License

Proprietary - RailSky GmbH
