<?php

namespace Database\Seeders;

use App\Models\MedicalExaminationType;
use Illuminate\Database\Seeder;

class MedicalExaminationTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'code' => 'TfV',
                'name' => 'TfV',
                'name_de' => 'TfV',
                'description' => 'Tauglichkeitsuntersuchung für Triebfahrzeugführer nach TfV (Triebfahrzeugführerscheinverordnung)',
                'description_de' => 'Tauglichkeitsuntersuchung für Triebfahrzeugführer nach TfV (Triebfahrzeugführerscheinverordnung)',
                'type' => 'medical',
                'validity_months' => 36,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 55, 'interval_months' => 36], // 3 Jahre bis 55
                    ['min_age' => 55, 'max_age' => 99, 'interval_months' => 12], // 1 Jahr ab 55
                ],
                'renewal_reminder_days' => 60,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'code' => 'G25',
                'name' => 'G25 - Fahr-, Steuer- und Überwachungstätigkeiten',
                'name_de' => 'G25 - Fahr-, Steuer- und Überwachungstätigkeiten',
                'description' => 'Ärztliche Untersuchung für Triebfahrzeugführer und andere sicherheitsrelevante Tätigkeiten',
                'description_de' => 'Ärztliche Untersuchung für Triebfahrzeugführer und andere sicherheitsrelevante Tätigkeiten',
                'type' => 'medical',
                'validity_months' => 36,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 54, 'interval_months' => 36], // 3 Jahre bis 55
                    ['min_age' => 55, 'max_age' => 99, 'interval_months' => 12], // 1 Jahr ab 55
                ],
                'renewal_reminder_days' => 90,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 10,
            ],
            [
                'code' => 'G37',
                'name' => 'G37 - Bildschirmarbeitsplätze',
                'name_de' => 'G37 - Bildschirmarbeitsplätze',
                'description' => 'Ärztliche Untersuchung für Bildschirmarbeit',
                'description_de' => 'Ärztliche Untersuchung für Bildschirmarbeit',
                'type' => 'medical',
                'validity_months' => 36,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 39, 'interval_months' => 60], // 5 Jahre bis 40
                    ['min_age' => 40, 'max_age' => 99, 'interval_months' => 36], // 3 Jahre ab 40
                ],
                'renewal_reminder_days' => 60,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 20,
            ],
            [
                'code' => 'G41',
                'name' => 'G41 - Arbeiten mit Absturzgefahr',
                'name_de' => 'G41 - Arbeiten mit Absturzgefahr',
                'description' => 'Ärztliche Untersuchung für Arbeiten mit Absturzgefahr',
                'description_de' => 'Ärztliche Untersuchung für Arbeiten mit Absturzgefahr',
                'type' => 'medical',
                'validity_months' => 36,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 49, 'interval_months' => 36], // 3 Jahre bis 50
                    ['min_age' => 50, 'max_age' => 99, 'interval_months' => 24], // 2 Jahre ab 50
                ],
                'renewal_reminder_days' => 90,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 30,
            ],
            [
                'code' => 'G20',
                'name' => 'G20 - Lärm',
                'name_de' => 'G20 - Lärm',
                'description' => 'Ärztliche Untersuchung bei Lärmexposition',
                'description_de' => 'Ärztliche Untersuchung bei Lärmexposition',
                'type' => 'medical',
                'validity_months' => 36,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 39, 'interval_months' => 60], // 5 Jahre bis 40
                    ['min_age' => 40, 'max_age' => 99, 'interval_months' => 36], // 3 Jahre ab 40
                ],
                'renewal_reminder_days' => 60,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 40,
            ],
            [
                'code' => 'G24',
                'name' => 'G24 - Hauterkrankungen',
                'name_de' => 'G24 - Hauterkrankungen',
                'description' => 'Ärztliche Untersuchung bei hautgefährdenden Stoffen',
                'description_de' => 'Ärztliche Untersuchung bei hautgefährdenden Stoffen',
                'type' => 'medical',
                'validity_months' => 36,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 99, 'interval_months' => 36], // 3 Jahre für alle
                ],
                'renewal_reminder_days' => 60,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 50,
            ],
            [
                'code' => 'G35',
                'name' => 'G35 - Arbeitsaufenthalt im Ausland',
                'name_de' => 'G35 - Arbeitsaufenthalt im Ausland',
                'description' => 'Ärztliche Untersuchung für Auslandsaufenthalte',
                'description_de' => 'Ärztliche Untersuchung für Auslandsaufenthalte',
                'type' => 'medical',
                'validity_months' => 12,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 99, 'interval_months' => 12], // 1 Jahr für alle
                ],
                'renewal_reminder_days' => 30,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 60,
            ],
            [
                'code' => 'G42',
                'name' => 'G42 - Infektionsgefährdung',
                'name_de' => 'G42 - Infektionsgefährdung',
                'description' => 'Ärztliche Untersuchung bei Infektionsgefährdung',
                'description_de' => 'Ärztliche Untersuchung bei Infektionsgefährdung',
                'type' => 'medical',
                'validity_months' => 36,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 99, 'interval_months' => 36], // 3 Jahre für alle
                ],
                'renewal_reminder_days' => 60,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 70,
            ],
            [
                'code' => 'PSYCHO',
                'name' => 'Psychologische Eignungsuntersuchung',
                'name_de' => 'Psychologische Eignungsuntersuchung',
                'description' => 'Psychologische Eignungsuntersuchung für sicherheitsrelevante Tätigkeiten',
                'description_de' => 'Psychologische Eignungsuntersuchung für sicherheitsrelevante Tätigkeiten',
                'type' => 'psychological',
                'validity_months' => 60,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 39, 'interval_months' => 60], // 5 Jahre bis 40
                    ['min_age' => 40, 'max_age' => 54, 'interval_months' => 36], // 3 Jahre bis 55
                    ['min_age' => 55, 'max_age' => 99, 'interval_months' => 24], // 2 Jahre ab 55
                ],
                'renewal_reminder_days' => 120,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 80,
            ],
            [
                'code' => 'DRUG',
                'name' => 'Drogentest',
                'name_de' => 'Drogentest',
                'description' => 'Drogenscreening für sicherheitsrelevante Tätigkeiten',
                'description_de' => 'Drogenscreening für sicherheitsrelevante Tätigkeiten',
                'type' => 'medical',
                'validity_months' => 12,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 99, 'interval_months' => 12], // 1 Jahr für alle
                ],
                'renewal_reminder_days' => 30,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 90,
            ],
            [
                'code' => 'ALCOHOL',
                'name' => 'Alkoholtest',
                'name_de' => 'Alkoholtest',
                'description' => 'Alkoholscreening für sicherheitsrelevante Tätigkeiten',
                'description_de' => 'Alkoholscreening für sicherheitsrelevante Tätigkeiten',
                'type' => 'medical',
                'validity_months' => 12,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 99, 'interval_months' => 12], // 1 Jahr für alle
                ],
                'renewal_reminder_days' => 30,
                'is_mandatory' => true,
                'is_active' => true,
                'sort_order' => 100,
            ],
            [
                'code' => 'GENERAL',
                'name' => 'Allgemeine Untersuchung',
                'name_de' => 'Allgemeine Untersuchung',
                'description' => 'Allgemeine arbeitsmedizinische Untersuchung',
                'description_de' => 'Allgemeine arbeitsmedizinische Untersuchung',
                'type' => 'medical',
                'validity_months' => 24,
                'age_requirements' => [
                    ['min_age' => 18, 'max_age' => 49, 'interval_months' => 36], // 3 Jahre bis 50
                    ['min_age' => 50, 'max_age' => 99, 'interval_months' => 24], // 2 Jahre ab 50
                ],
                'renewal_reminder_days' => 60,
                'is_mandatory' => false,
                'is_active' => true,
                'sort_order' => 110,
            ],
        ];

        foreach ($types as $typeData) {
            MedicalExaminationType::updateOrCreate(
                ['code' => $typeData['code']],
                $typeData
            );
        }
    }
}
