<?php

namespace Tests\Feature;

use App\Models\InterviewSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InterviewSessionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'role_id' => Role::firstOrCreate(['name' => 'admin'])->id,
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'candidate_name' => 'Jane Candidate',
            'candidate_email' => 'jane@example.com',
            'candidate_phone' => '081200000000',
            'position_applied' => 'Backend Developer',
            'interviewer_name' => 'Mr. HR',
            'interview_date' => '2026-06-01',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'interview_type' => 'onsite',
            'status' => 'scheduled',
        ], $overrides);
    }

    public function test_index_renders_for_admin(): void
    {
        $this->actingAs($this->admin())
            ->get('/interview-sessions')
            ->assertOk()
            ->assertSee('Interview List');
    }

    public function test_can_create_update_and_delete_interview(): void
    {
        $this->actingAs($this->admin())
            ->post('/interview-sessions', $this->payload())
            ->assertRedirect(route('interview-sessions.index'));

        $interview = InterviewSession::where('candidate_name', 'Jane Candidate')->first();
        $this->assertNotNull($interview);

        $this->put("/interview-sessions/{$interview->id}", $this->payload(['status' => 'completed', 'result' => 'passed', 'score' => 88]))
            ->assertRedirect(route('interview-sessions.index'));

        $interview->refresh();
        $this->assertSame('completed', $interview->status);
        $this->assertSame('passed', $interview->result);

        $this->delete("/interview-sessions/{$interview->id}")->assertRedirect(route('interview-sessions.index'));
        $this->assertDatabaseMissing('interview_sessions', ['id' => $interview->id]);
    }

    public function test_end_time_must_be_after_start(): void
    {
        $this->actingAs($this->admin())
            ->from('/interview-sessions/create')
            ->post('/interview-sessions', $this->payload(['start_time' => '10:00', 'end_time' => '09:00']))
            ->assertSessionHasErrors('end_time');
    }

    public function test_search_filters_by_candidate_name(): void
    {
        InterviewSession::create($this->payload(['candidate_name' => 'Alice Finder', 'position_applied' => 'QA']));
        InterviewSession::create($this->payload(['candidate_name' => 'Bob Other', 'position_applied' => 'Dev']));

        $this->actingAs($this->admin())
            ->get('/interview-sessions?search=Alice')
            ->assertOk()
            ->assertSee('Alice Finder')
            ->assertDontSee('Bob Other');
    }
}
