<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Session;

class RoleContext
{
    public static function currentUser(): User
    {
        $userId = Session::get('active_user_id');

        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                return $user;
            }
        }

        return User::query()->orderBy('id')->first()
            ?? User::factory()->create([
                'name' => 'Jan Peter Santing',
                'email' => 'jpsanting@glascentralenoord.nl',
                'role' => 'directie',
                'avatar_initials' => 'JS',
            ]);
    }

    public static function switchTo(User $user): void
    {
        Session::put('active_user_id', $user->id);
    }
}
