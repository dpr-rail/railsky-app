<?php

namespace App\Services;

use App\Models\TrainingContentLearningRecord;
use App\Models\TrainingContentType;
use App\Models\TrainingFeedbackForm;
use App\Models\TrainingFeedbackResponse;
use Illuminate\Http\UploadedFile;

class TrainingFeedbackService
{
    /**
     * Submit feedback for a learning record
     */
    public function submitFeedback(
        $learningRecord,
        int $formId,
        array $responses,
        int $submittedByEmployeeId,
        string $responderType
    ): TrainingFeedbackResponse {
        $form = TrainingFeedbackForm::findOrFail($formId);

        // Validate responses against schema
        $this->validateResponses($responses, $form->schema);

        // Determine which type of learning record
        $isContentRecord = $learningRecord instanceof TrainingContentLearningRecord;

        // Create feedback response
        $feedbackResponse = TrainingFeedbackResponse::create([
            'training_content_learning_record_id' => $isContentRecord ? $learningRecord->id : null,
            'training_route_location_learning_record_id' => ! $isContentRecord ? $learningRecord->id : null,
            'training_feedback_form_id' => $formId,
            'submitted_by_employee_id' => $submittedByEmployeeId,
            'responder_type' => $responderType,
            'responses' => $responses,
            'uploaded_files' => [],
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Check for bad results
        $this->processBadResults($feedbackResponse, $form);

        // Send notifications
        $this->notifyRelevantParties($feedbackResponse);

        return $feedbackResponse;
    }

    /**
     * Validate responses against form schema
     */
    protected function validateResponses(array $responses, array $schema): void
    {
        foreach ($schema as $field) {
            $key = $field['key'];
            $required = $field['required'] ?? false;

            if ($required && ! isset($responses[$key])) {
                throw new \Exception("Field {$key} is required but not provided.");
            }

            // Type-specific validation
            if (isset($responses[$key])) {
                $value = $responses[$key];
                $type = $field['type'];

                switch ($type) {
                    case 'number':
                        if (! is_numeric($value)) {
                            throw new \Exception("Field {$key} must be a number.");
                        }
                        break;

                    case 'date':
                        if (! strtotime($value)) {
                            throw new \Exception("Field {$key} must be a valid date.");
                        }
                        break;

                    case 'likert':
                        $min = $field['min'] ?? 1;
                        $max = $field['max'] ?? 5;
                        if (! is_numeric($value) || $value < $min || $value > $max) {
                            throw new \Exception("Field {$key} must be between {$min} and {$max}.");
                        }
                        break;

                    case 'dropdown':
                    case 'select':
                        if (isset($field['options']) && ! in_array($value, $field['options'])) {
                            throw new \Exception("Field {$key} has an invalid value.");
                        }
                        break;
                }
            }
        }
    }

    /**
     * Process bad results detection
     */
    protected function processBadResults(TrainingFeedbackResponse $response, TrainingFeedbackForm $form): void
    {
        $badResults = $form->identifyBadResults($response->responses);

        if (! empty($badResults)) {
            $response->update([
                'has_bad_results' => true,
                'bad_result_fields' => $badResults,
            ]);
        }
    }

    /**
     * Notify relevant parties about feedback submission
     */
    protected function notifyRelevantParties(TrainingFeedbackResponse $response): void
    {
        // Get the learning record to find trainee and trainer
        $learningRecord = $response->trainingContentLearningRecord
            ?? $response->trainingRouteLocationLearningRecord;

        if (! $learningRecord) {
            return;
        }

        $trainee = $learningRecord->assignment->employee;
        $trainer = $learningRecord->trainer;

        // If bad results detected, notify trainee, trainer, and training manager
        if ($response->has_bad_results) {
            // Notify trainee
            if ($trainee->user) {
                // TODO: Create BadResultsDetected notification
                // $trainee->user->notify(new BadResultsDetected($response));
            }

            // Notify trainer
            if ($trainer && $trainer->user) {
                // TODO: Create BadResultsDetected notification
                // $trainer->user->notify(new BadResultsDetected($response));
            }

            // Notify training manager
            $trainingManager = $learningRecord->assignment->trainingManager;
            if ($trainingManager && $trainingManager->employee && $trainingManager->employee->user) {
                // TODO: Create BadResultsDetected notification
                // $trainingManager->employee->user->notify(new BadResultsDetected($response));
            }
        }

        // If trainer must confirm trainee feedback
        if ($response->responder_type === 'trainee') {
            $contentTypeId = $learningRecord->assignment->contentItems->first()?->training_content_type_id;

            if ($contentTypeId) {
                $pivot = $response->trainingFeedbackForm->trainingContentTypes()
                    ->where('training_content_type_id', $contentTypeId)
                    ->first()
                    ?->pivot;

                if ($pivot && $pivot->trainer_must_confirm_trainee_feedback) {
                    if ($trainer && $trainer->user) {
                        // TODO: Create TraineeFeedbackNeedsConfirmation notification
                        // $trainer->user->notify(new TraineeFeedbackNeedsConfirmation($response));
                    }
                }
            }
        }
    }

    /**
     * Confirm feedback response (by trainer)
     */
    public function confirmFeedback(int $responseId, int $confirmingUserId): void
    {
        $response = TrainingFeedbackResponse::findOrFail($responseId);

        // Verify confirming user is the trainer
        $learningRecord = $response->trainingContentLearningRecord
            ?? $response->trainingRouteLocationLearningRecord;

        if (! $learningRecord || ! $learningRecord->trainer) {
            throw new \Exception('Only the trainer can confirm feedback.');
        }

        if ($learningRecord->trainer->user_id !== $confirmingUserId) {
            throw new \Exception('You are not authorized to confirm this feedback.');
        }

        $response->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    /**
     * Upload feedback file
     */
    public function uploadFeedbackFile(UploadedFile $file, int $responseId, string $fieldKey): string
    {
        $response = TrainingFeedbackResponse::findOrFail($responseId);

        // Validate file against schema
        $schema = $response->trainingFeedbackForm->schema;
        $fieldSchema = collect($schema)->firstWhere('key', $fieldKey);

        if (! $fieldSchema || $fieldSchema['type'] !== 'file') {
            throw new \Exception('Invalid field key or field is not a file type.');
        }

        // Check allowed extensions
        if (isset($fieldSchema['allowed_extensions'])) {
            $extension = $file->getClientOriginalExtension();
            if (! in_array($extension, $fieldSchema['allowed_extensions'])) {
                throw new \Exception('File type not allowed. Allowed types: '.implode(', ', $fieldSchema['allowed_extensions']));
            }
        }

        // Check file size
        if (isset($fieldSchema['max_size_mb'])) {
            $maxSizeBytes = $fieldSchema['max_size_mb'] * 1024 * 1024;
            if ($file->getSize() > $maxSizeBytes) {
                throw new \Exception('File size exceeds maximum allowed size of '.$fieldSchema['max_size_mb'].'MB.');
            }
        }

        // Store file
        $path = $file->store('training_feedback_files', 'private');

        // Update response uploaded_files
        $uploadedFiles = $response->uploaded_files ?? [];
        $uploadedFiles[$fieldKey] = $path;

        $response->update(['uploaded_files' => $uploadedFiles]);

        return $path;
    }

    /**
     * Get feedback visibility settings for a content type
     */
    public function getFeedbackVisibilitySettings(int $contentTypeId, int $feedbackFormId): array
    {
        $contentType = TrainingContentType::findOrFail($contentTypeId);
        $pivot = $contentType->feedbackForms()
            ->where('training_feedback_form_id', $feedbackFormId)
            ->first()
            ?->pivot;

        if (! $pivot) {
            return [];
        }

        return [
            'trainee_must_complete' => $pivot->trainee_must_complete,
            'trainer_must_complete' => $pivot->trainer_must_complete,
            'trainee_can_see_trainer_feedback' => $pivot->trainee_can_see_trainer_feedback,
            'trainer_can_see_trainee_feedback' => $pivot->trainer_can_see_trainee_feedback,
            'trainer_must_confirm_trainee_feedback' => $pivot->trainer_must_confirm_trainee_feedback,
        ];
    }
}
