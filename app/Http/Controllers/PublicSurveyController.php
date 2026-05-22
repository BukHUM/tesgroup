<?php

namespace App\Http\Controllers;

use App\Services\CollectionSurveyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSurveyController extends Controller
{
    public function __construct(
        private readonly CollectionSurveyService $survey,
    ) {}

    public function show(string $token): View
    {
        $transaction = $this->survey->findByToken($token);

        if (! $transaction) {
            return view('survey.show', ['state' => 'not_found']);
        }

        if ($this->survey->hasSubmitted($transaction)) {
            return view('survey.show', [
                'state' => 'submitted',
                'hospitalName' => $transaction->hospital?->hospital_name,
            ]);
        }

        if (! $this->survey->canSubmit($transaction)) {
            return view('survey.show', ['state' => 'expired']);
        }

        return view('survey.show', [
            'state' => 'form',
            'token' => $token,
            'hospitalName' => $transaction->hospital?->hospital_name,
            'refNo' => $transaction->ref_no,
            'scoreMin' => (int) config('line.survey.score_min', 1),
            'scoreMax' => (int) config('line.survey.score_max', 5),
        ]);
    }

    public function store(Request $request, string $token)
    {
        $transaction = $this->survey->findByToken($token);

        if (! $transaction) {
            return response()->json(['ok' => false, 'message' => 'ไม่พบลิงก์ประเมิน'], 404);
        }

        $request->validate([
            'score' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $result = $this->survey->submit(
            $transaction,
            (int) $request->input('score'),
            $request->input('comment'),
        );

        if (! $result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json($result);
    }
}
