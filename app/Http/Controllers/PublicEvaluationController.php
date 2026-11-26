<?php

namespace App\Http\Controllers;

use App\Http\Requests\EvaluationSubmitRequest;
use App\Models\Evaluation;
use App\Services\EvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The customer's side of evaluations. No login: the secret token in the URL identifies the booking.
 */
class PublicEvaluationController extends Controller
{
    public function __construct(private EvaluationService $evaluations) {}

    /** Show the form, or the thank-you message when already answered. */
    public function show(string $token): View
    {
        return view('evaluations.public', ['evaluation' => $this->find($token)]);
    }

    /** Record the answer. */
    public function submit(EvaluationSubmitRequest $request, string $token): RedirectResponse
    {
        $this->evaluations->submit($this->find($token), $request->validated());

        return redirect()
            ->route('evaluations.public.show', $token)
            ->with('success', 'Thank you for your feedback!');
    }

    /** An unknown token is a 404, so nobody can probe for valid ones. */
    private function find(string $token): Evaluation
    {
        return Evaluation::where('token', $token)
            ->with(['booking.customer', 'booking.trip.destination'])
            ->firstOrFail();
    }
}
