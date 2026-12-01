<?php

namespace App\Http\Controllers\EmailMarketing;

use App\Http\Controllers\Controller;
use App\Models\EmailSequence;
use App\Models\EmailSequenceStep;
use App\Services\EmailSequenceEnroller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SequenceController extends Controller
{
    public function __construct(private readonly EmailSequenceEnroller $enroller) {}

    /**
     * Create a drip sequence.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $sequence = $profile->emailSequences()->create([
            'name' => $data['name'],
            'is_active' => true,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Sequence created. Add the first email and everyone on your list will start it.'),
        ]);

        return back()->with('sequence_id', $sequence->id);
    }

    /**
     * Pause, resume or rename a sequence.
     */
    public function update(Request $request, EmailSequence $sequence): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($sequence->profile_id === $profile->id, 404);

        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'name' => ['sometimes', 'string', 'max:80'],
        ]);

        $sequence->update($data);

        if (($data['is_active'] ?? false) === true) {
            $this->enroller->enrollAll($sequence);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => ($data['is_active'] ?? false)
                ? __('Sequence is running. Current subscribers were enrolled.')
                : __('Sequence updated.'),
        ]);

        return back();
    }

    /**
     * Delete a sequence and its history.
     */
    public function destroy(Request $request, EmailSequence $sequence): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($sequence->profile_id === $profile->id, 404);

        $sequence->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sequence deleted.')]);

        return back();
    }

    /**
     * Add an email to a sequence.
     */
    public function storeStep(Request $request, EmailSequence $sequence): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($sequence->profile_id === $profile->id, 404);

        $data = $this->validateStep($request);
        $isFirstStep = $sequence->steps()->count() === 0;

        $sequence->steps()->create([
            ...$data,
            'position' => (int) ($sequence->steps()->max('position') ?? -1) + 1,
        ]);

        if ($isFirstStep && $sequence->is_active) {
            $this->enroller->enrollAll($sequence);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Step added.')]);

        return back();
    }

    /**
     * Update one step.
     */
    public function updateStep(Request $request, EmailSequence $sequence, EmailSequenceStep $step): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($sequence->profile_id === $profile->id, 404);
        abort_unless($step->email_sequence_id === $sequence->id, 404);

        $step->update($this->validateStep($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Step updated.')]);

        return back();
    }

    /**
     * Remove one step and keep the remaining order gapless.
     */
    public function destroyStep(Request $request, EmailSequence $sequence, EmailSequenceStep $step): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($sequence->profile_id === $profile->id, 404);
        abort_unless($step->email_sequence_id === $sequence->id, 404);

        $step->delete();

        $sequence->steps()->get()->each(function (EmailSequenceStep $remaining, int $index): void {
            if ($remaining->position !== $index) {
                $remaining->update(['position' => $index]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Step removed.')]);

        return back();
    }

    /**
     * Validate one sequence email.
     *
     * @return array{delay_hours: int, subject: string, body: string}
     */
    private function validateStep(Request $request): array
    {
        $data = $request->validate([
            'delay_hours' => ['required', 'integer', 'min:0', 'max:720'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        return [
            'delay_hours' => (int) $data['delay_hours'],
            'subject' => $data['subject'],
            'body' => $data['body'],
        ];
    }
}
