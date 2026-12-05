<?php

namespace Metribay\Core\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Metribay\Core\Services\UserPreferences;

/** Saves display preferences on the signed-in account. Any subset of the scalar preferences, or one project's folded groups. */
class PreferenceController
{
    public function __invoke(Request $request): JsonResponse
    {
        $rules = ['folded' => ['sometimes', 'array:project,groups'], 'folded.project' => ['required_with:folded', 'integer', 'min:1'], 'folded.groups' => ['present_with:folded', 'array', 'max:40'], 'folded.groups.*' => ['string', 'max:40']];
        foreach (UserPreferences::CHOICES as $key => $choices) {
            $rules[$key] = ['sometimes', 'string', Rule::in($choices)];
        }
        $values = $request->validate($rules);
        abort_if($values === [], 422);
        foreach (array_keys(UserPreferences::CHOICES) as $key) {
            if (isset($values[$key])) {
                UserPreferences::set($request->user(), $key, $values[$key]);
            }
        }
        if (isset($values['folded'])) {
            UserPreferences::setFolded($request->user(), (int) $values['folded']['project'], $values['folded']['groups'] ?? []);
        }

        return response()->json(UserPreferences::all($request->user())['values']);
    }
}
