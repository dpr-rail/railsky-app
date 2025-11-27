import 'dart:io';
import 'package:crypto/crypto.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

part 'certificate_pinning_service.g.dart';

@riverpod
CertificatePinningService certificatePinningService(
  CertificatePinningServiceRef ref,
) {
  return CertificatePinningService();
}

/// Service for SSL Certificate Pinning
///
/// BSI-TR-03185 PROD.DEV.S.7 compliant
/// Prevents Man-in-the-Middle attacks by validating server certificate
class CertificatePinningService {
  // TODO: Replace with actual certificate hash from production server
  // Get hash with:
  // openssl s_client -connect api.railsky.app:443 -showcerts | openssl x509 -pubkey -noout | openssl pkey -pubin -outform der | openssl dgst -sha256 -binary | openssl enc -base64
  static const String _pinnedCertificateHash =
      'YOUR_CERTIFICATE_SHA256_HASH_HERE';

  /// List of domains to apply certificate pinning to
  static const List<String> _pinnedDomains = [
    'railsky.app',
    'api.railsky.app',
  ];

  /// Validate certificate against pinned hash
  ///
  /// Returns true if certificate is valid or domain is not pinned
  /// Returns false if certificate hash doesn't match pinned hash
  bool validateCertificate(X509Certificate cert, String host) {
    // Only pin to railsky.app domains
    if (!_shouldPinDomain(host)) {
      return true; // Allow other domains (for development/testing)
    }

    // Calculate SHA-256 hash of certificate
    final certBytes = cert.der;
    final certHash = sha256.convert(certBytes).toString();

    // Compare with pinned hash
    final isValid = certHash == _pinnedCertificateHash;

    if (!isValid) {
      // Log security event (certificate pinning violation)
      _logPinningViolation(host, certHash);
    }

    return isValid;
  }

  /// Check if domain should be pinned
  bool _shouldPinDomain(String host) {
    return _pinnedDomains.any((domain) => host.contains(domain));
  }

  /// Log certificate pinning violation
  void _logPinningViolation(String host, String actualHash) {
    // TODO: Send to backend security event log
    print('⚠️ SECURITY: Certificate Pinning Violation');
    print('Host: $host');
    print('Expected: $_pinnedCertificateHash');
    print('Got: $actualHash');
    print('Possible MITM attack detected!');
  }

  /// Get pinned certificate hash (for debugging)
  String get pinnedHash => _pinnedCertificateHash;

  /// Check if certificate pinning is enabled
  bool get isEnabled =>
      _pinnedCertificateHash != 'YOUR_CERTIFICATE_SHA256_HASH_HERE';
}
