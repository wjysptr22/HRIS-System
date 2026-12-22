<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'candidate_name', 'candidate_email', 'candidate_phone', 'position_applied',
    'interviewer_name', 'interview_date', 'start_time', 'end_time', 'interview_type',
    'location', 'status', 'result', 'score', 'feedback', 'notes',
])]
class InterviewSession extends Model
{
    protected function casts(): array
    {
        return [
            'interview_date' => 'date',
            'score' => 'decimal:2',
        ];
    }
}
