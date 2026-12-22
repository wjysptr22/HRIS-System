<?php

namespace App\Http\Controllers;

use App\Models\InterviewSession;
use Illuminate\Http\Request;

class InterviewSessionController extends Controller
{
    public function index(Request $request)
    {
        $interviews = InterviewSession::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('candidate_name', 'like', "%$search%")
                        ->orWhere('position_applied', 'like', "%$search%")
                        ->orWhere('interviewer_name', 'like', "%$search%");
                });
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderBy('interview_date', 'desc')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'total' => InterviewSession::count(),
            'scheduled' => InterviewSession::where('status', 'scheduled')->count(),
            'completed' => InterviewSession::where('status', 'completed')->count(),
            'cancelled' => InterviewSession::where('status', 'cancelled')->count(),
        ];

        return view('interview-sessions.index', compact(
            'interviews',
            'counts'
        ));
    }

    public function create()
    {
        return view('interview-sessions.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'candidate_name' => 'required|string|max:150',
            'candidate_email' => 'nullable|email|max:150',
            'candidate_phone' => 'nullable|string|max:30',
            'position_applied' => 'required|string|max:150',
            'interviewer_name' => 'required|string|max:150',
            'interview_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'interview_type' => 'required|in:onsite,online',
            'location' => 'nullable|string|max:255',
            'status' => 'required|in:scheduled,completed,cancelled,rescheduled',
            'result' => 'nullable|in:passed,failed,pending',
            'score' => 'nullable|numeric|min:0|max:100',
            'feedback' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        InterviewSession::create($validated);

        return redirect()
            ->route('interview-sessions.index')
            ->with('success', 'Interview berhasil ditambahkan.');
    }

    public function edit(InterviewSession $interviewSession)
    {
        return view('interview-sessions.edit', compact('interviewSession'));
    }

    public function update(Request $request, InterviewSession $interviewSession)
    {
        $validated = $request->validate([
            'candidate_name' => 'required|string|max:150',
            'candidate_email' => 'required|email|max:150',
            'candidate_phone' => 'required|string|max:30',
            'position_applied' => 'required|string|max:150',
            'interviewer_name' => 'required|string|max:150',
            'interview_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'interview_type' => 'required|in:onsite,online',
            'location' => 'required|string|max:255',
            'status' => 'required|in:scheduled,completed,cancelled,rescheduled',
            'result' => 'nullable|in:passed,failed,pending',
            'score' => 'nullable|numeric|min:0|max:100',
            'feedback' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $interviewSession->update($validated);

        return redirect()
            ->route('interview-sessions.index')
            ->with('success', 'Interview berhasil diperbarui.');
    }

    public function destroy(InterviewSession $interviewSession)
    {
        $interviewSession->delete();

        return redirect()
            ->route('interview-sessions.index')
            ->with('success', 'Interview berhasil dihapus.');
    }
}
