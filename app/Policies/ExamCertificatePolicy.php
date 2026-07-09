<?php

namespace App\Policies;

use App\Models\ExamCertificate;
use App\Models\User;

class ExamCertificatePolicy
{
    /**
     * Determine whether the user can view the certificate.
     */
    public function view(User $user, ExamCertificate $certificate): bool
    {
        // Tenant admin can view all certificates
        if ($user->isTenantAdmin()) {
            return true;
        }

        // User can view their own certificates
        if ($user->employee && $user->employee->id === $certificate->employee_id) {
            return true;
        }

        // Exam organization managers can view all certificates
        // TODO: Implement proper role checking when role system is in place

        return false;
    }

    /**
     * Determine whether the user can download the certificate.
     */
    public function download(User $user, ExamCertificate $certificate): bool
    {
        return $this->view($user, $certificate);
    }

    /**
     * Determine whether the user can create certificates.
     */
    public function create(User $user): bool
    {
        // Only exam organization managers can create certificates
        // TODO: Implement proper role checking
        return $user->isTenantAdmin();
    }

    /**
     * Determine whether the user can update the certificate.
     */
    public function update(User $user, ExamCertificate $certificate): bool
    {
        // Only exam organization managers can update certificates
        // TODO: Implement proper role checking
        return $user->isTenantAdmin();
    }

    /**
     * Determine whether the user can delete the certificate.
     */
    public function delete(User $user, ExamCertificate $certificate): bool
    {
        // Only tenant admin can delete certificates
        return $user->isTenantAdmin();
    }
}
