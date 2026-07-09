<?php

namespace App\Services;

use App\Models\DeploymentLocation;
use App\Models\EmployeeFunction;
use App\Models\ExamType;
use App\Models\InfLine;
use App\Models\LearningUnitType;
use App\Models\MedicalExaminationType;
use App\Models\OperationalDivision;
use App\Models\QualificationType;
use App\Models\Settings;
use App\Models\TrainingContentType;
use App\Models\User;

class SettingsCompletionService
{
    public function getAllStatuses(Settings $tenant): array
    {
        return [
            'general' => $this->checkGeneral($tenant),
            'divisions' => $this->checkDivisions($tenant),
            'personnel' => $this->checkPersonnel($tenant),
            'training' => $this->checkTraining($tenant),
            'exams' => $this->checkExams($tenant),
            'infrastructure' => $this->checkInfrastructure($tenant),
        ];
    }

    public function getStatus(Settings $tenant, string $tab): string
    {
        return match ($tab) {
            'general' => $this->checkGeneral($tenant),
            'divisions' => $this->checkDivisions($tenant),
            'personnel' => $this->checkPersonnel($tenant),
            'training' => $this->checkTraining($tenant),
            'exams' => $this->checkExams($tenant),
            'infrastructure' => $this->checkInfrastructure($tenant),
            default => 'complete',
        };
    }

    // Returns: 'complete' | 'incomplete' | 'partial' | 'unavailable'

    private function checkGeneral(Settings $tenant): string
    {
        // In multi-database tenancy, users live in tenant DB — no tenant_id column
        $hasAdmin = User::where('user_type', 'tenant_admin')->exists();

        return $hasAdmin ? 'complete' : 'incomplete';
    }

    private function checkDivisions(Settings $tenant): string
    {
        // Operational divisions are in tenant DB — no tenant_id column
        $hasDivision = OperationalDivision::exists();
        if (! $hasDivision) {
            return 'incomplete';
        }

        $hasDeployment = DeploymentLocation::exists();

        return $hasDeployment ? 'complete' : 'partial';
    }

    private function checkPersonnel(Settings $tenant): string
    {
        if (! $tenant->hasModule('personal_management')) {
            return 'unavailable';
        }

        $hasFunction = EmployeeFunction::exists();
        $hasQualType = QualificationType::exists();

        if (! $hasFunction || ! $hasQualType) {
            return 'incomplete';
        }

        $hasMedType = MedicalExaminationType::exists();

        return $hasMedType ? 'complete' : 'partial';
    }

    private function checkTraining(Settings $tenant): string
    {
        if (! $tenant->hasFeature('training_management')) {
            return 'unavailable';
        }

        $hasContentType = TrainingContentType::exists();
        if (! $hasContentType) {
            return 'incomplete';
        }

        $hasLearningType = LearningUnitType::exists();

        return $hasLearningType ? 'complete' : 'partial';
    }

    private function checkExams(Settings $tenant): string
    {
        if (! $tenant->hasFeature('exam_organization')) {
            return 'unavailable';
        }

        $hasExamType = ExamType::exists();

        return $hasExamType ? 'complete' : 'incomplete';
    }

    private function checkInfrastructure(Settings $tenant): string
    {
        if (! $tenant->hasModule('infrastructure_module')) {
            return 'unavailable';
        }

        // InfLines are global (no tenant_id), check if any exist
        $hasLine = InfLine::exists();

        return $hasLine ? 'complete' : 'incomplete';
    }
}
