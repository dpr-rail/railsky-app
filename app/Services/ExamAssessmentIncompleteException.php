<?php

namespace App\Services;

/**
 * Thrown when an exam assessment is submitted although required form fields
 * are still empty.
 */
class ExamAssessmentIncompleteException extends \Exception {}
