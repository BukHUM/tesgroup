<?php

namespace App\Http\Controllers;

use App\Models\CollectionSatisfaction;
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
            $existing = CollectionSatisfaction::query()
                ->where('transaction_id', $transaction->id)
                ->withCount('media')
                ->first();

            return view('survey.show', [
                'state' => 'submitted',
                'hospitalName' => $transaction->hospital?->hospital_name,
                'refNo' => $transaction->display_ref_no,
                'submittedScore' => $existing?->score,
                'submittedAt' => $existing?->submitted_at,
                'mediaCount' => $existing?->media_count ?? 0,
            ]);
        }

        if (! $this->survey->canSubmit($transaction)) {
            return view('survey.show', ['state' => 'expired']);
        }

        return view('survey.show', [
            'state' => 'form',
            'token' => $token,
            'hospitalName' => $transaction->hospital?->hospital_name,
            'refNo' => $transaction->display_ref_no,
            'scoreMin' => (int) config('line.survey.score_min', 1),
            'scoreMax' => (int) config('line.survey.score_max', 5),
            'maxMedia' => (int) config('survey.media.max_items', 6),
        ]);
    }

    public function store(Request $request, string $token)
    {
        $transaction = $this->survey->findByToken($token);

        if (! $transaction) {
            return response()->json(['ok' => false, 'message' => 'ไม่พบลิงก์ประเมิน'], 404);
        }

        $maxMedia = (int) config('survey.media.max_items', 6);

        $request->validate([
            'score' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
            'media' => 'nullable|array|max:'.$maxMedia,
            'media.*' => 'file|max:51200',
        ]);

        $mediaFiles = $request->file('media', []);
        if (! is_array($mediaFiles)) {
            $mediaFiles = $mediaFiles ? [$mediaFiles] : [];
        }

        $result = $this->survey->submit(
            $transaction,
            (int) $request->input('score'),
            $request->input('comment'),
            null,
            $mediaFiles,
        );

        if (! $result['ok']) {
            $status = str_contains($result['message'] ?? '', 'ส่งแบบประเมินแล้ว') ? 409 : 422;

            return response()->json($result, $status);
        }

        return response()->json($result);
    }
}
