<?php

namespace App\Http\Controllers;

use App\Models\CollegeMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MembershipController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user_id' => $user->id,
            'memberships' => $user->availableMemberships()->orderBy('college_id')->get()
                ->map($this->summary(...)),
        ], 200, ['Cache-Control' => 'no-store']);
    }

    public function current(Request $request): JsonResponse
    {
        $membership = $request->attributes->get('membership');

        return response()->json($this->summary($membership), 200, ['Cache-Control' => 'no-store']);
    }

    private function summary(CollegeMembership $membership): array
    {
        return [
            'college_id' => $membership->college_id,
            'college_name' => $membership->college->name,
            'membership_id' => $membership->id,
            'roles' => $membership->roles->pluck('role')->sort()->values(),
            // Профиль появится в A. Идентификатор членства его не заменяет.
            'profile_id' => null,
        ];
    }
}
