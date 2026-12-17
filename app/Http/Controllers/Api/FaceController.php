<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\FaceTemplate;
use App\Services\FaceMatcher;
use App\Services\PunchPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaceController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $emp = $this->employee($request);

        return response()->json([
            'enrolled' => $emp->faceTemplates()->exists(),
            'templates' => $emp->faceTemplates()->count(),
            'required' => config('face.min_enroll'),
        ]);
    }

    /** Employee enrolls their own face. Only numeric embeddings are accepted/stored. */
    public function enroll(Request $request): JsonResponse
    {
        $emp = $this->employee($request);

        if ($emp->faceTemplates()->exists()) {
            return response()->json(['message' => 'Face is already enrolled. Ask HR to reset it first.'], 409);
        }

        $data = $request->validate([
            'embeddings' => 'required|array|min:' . config('face.min_enroll') . '|max:' . config('face.max_templates'),
            'embeddings.*' => 'required|array|min:' . config('face.min_dims') . '|max:' . config('face.max_dims'),
            'embeddings.*.*' => 'required|numeric',
            'consent' => 'required|accepted',
            'photo' => 'required|string|max:900000', // the first selfie, kept as the profile picture
        ], ['consent.accepted' => 'You must agree to face data being stored for attendance.']);

        $dims = count($data['embeddings'][0]);
        foreach ($data['embeddings'] as $v) {
            if (count($v) !== $dims) {
                return response()->json(['message' => 'All embeddings must have the same size.'], 422);
            }
        }

        // The selfies must all be the same person: reject if any pair is too different.
        $norm = array_map([FaceMatcher::class, 'normalise'], $data['embeddings']);
        foreach ($norm as $i => $a) {
            foreach ($norm as $j => $b) {
                if ($j > $i && FaceMatcher::similarity($a, $b) < config('face.threshold')) {
                    return response()->json(['message' => 'The selfies do not look like the same person. Please retake them.'], 422);
                }
            }
        }

        try {
            $path = PunchPhoto::store($emp->id, now()->toDateString(), 'profile', $data['photo']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        foreach ($norm as $v) {
            FaceTemplate::create(['employee_id' => $emp->id, 'embedding' => $v]);
        }
        $emp->forceFill(['profile_photo' => $path])->save();

        return response()->json(['message' => 'Face enrolled.', 'templates' => count($norm)], 201);
    }

    /** Admin / HR: clear an employee's face so they can enroll again. */
    public function reset(Request $request, Employee $employee): JsonResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $employee->faceTemplates()->delete();
        PunchPhoto::delete($employee->profile_photo);
        $employee->forceFill(['profile_photo' => null])->save();

        return response()->json(['message' => 'Face data removed.']);
    }

    /** The signed-in employee's own profile picture. */
    public function photo(Request $request)
    {
        return PunchPhoto::response($this->employee($request)->profile_photo);
    }

    private function employee(Request $request): Employee
    {
        $id = $request->user()->employee_id;
        abort_unless($id, 403, 'This login is not linked to an employee record.');

        return Employee::findOrFail($id);
    }
}
