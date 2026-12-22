@php($session = $interviewSession ?? null)

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Candidate Name <span class="text-danger">*</span></label>
        <input type="text" name="candidate_name" class="form-control" value="{{ old('candidate_name', $session->candidate_name ?? '') }}" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Candidate Email</label>
        <input type="email" name="candidate_email" class="form-control" value="{{ old('candidate_email', $session->candidate_email ?? '') }}" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input type="text" name="candidate_phone" class="form-control" value="{{ old('candidate_phone', $session->candidate_phone ?? '') }}" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Position Applied <span class="text-danger">*</span></label>
        <input type="text" name="position_applied" class="form-control" value="{{ old('position_applied', $session->position_applied ?? '') }}" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Interviewer Name <span class="text-danger">*</span></label>
        <input type="text" name="interviewer_name" class="form-control" value="{{ old('interviewer_name', $session->interviewer_name ?? '') }}" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Interview Date <span class="text-danger">*</span></label>
        <input type="date" name="interview_date" class="form-control" value="{{ old('interview_date', $session?->interview_date?->format('Y-m-d')) }}" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Start Time <span class="text-danger">*</span></label>
        <input type="time" name="start_time" class="form-control" value="{{ old('start_time', $session ? substr((string) $session->start_time, 0, 5) : '') }}" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">End Time <span class="text-danger">*</span></label>
        <input type="time" name="end_time" class="form-control" value="{{ old('end_time', $session ? substr((string) $session->end_time, 0, 5) : '') }}" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Interview Type <span class="text-danger">*</span></label>
        <select name="interview_type" class="form-select" required>
            <option value="onsite" @selected(old('interview_type', $session->interview_type ?? 'onsite') == 'onsite')>Onsite</option>
            <option value="online" @selected(old('interview_type', $session->interview_type ?? '') == 'online')>Online</option>
        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label">Location / Meeting Link</label>
        <input type="text" name="location" class="form-control" value="{{ old('location', $session->location ?? '') }}">
    </div>

    <div class="col-md-6">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select" required>
            @foreach (['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'rescheduled' => 'Rescheduled'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $session->status ?? 'scheduled') == $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label">Result</label>
        <select name="result" class="form-select">
            <option value="">Not set</option>
            @foreach (['passed' => 'Passed', 'failed' => 'Failed', 'pending' => 'Pending'] as $value => $label)
                <option value="{{ $value }}" @selected(old('result', $session->result ?? '') == $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label">Score (0-100)</label>
        <input type="number" name="score" class="form-control" min="0" max="100" step="0.01" value="{{ old('score', $session->score ?? '') }}">
    </div>

    <div class="col-12">
        <label class="form-label">Feedback</label>
        <textarea name="feedback" class="form-control" rows="3">{{ old('feedback', $session->feedback ?? '') }}</textarea>
    </div>

    <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $session->notes ?? '') }}</textarea>
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ route('interview-sessions.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ $buttonText }}</button>
</div>
