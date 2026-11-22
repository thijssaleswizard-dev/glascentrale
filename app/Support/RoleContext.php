<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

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
            ?? User::firstOrCreate(
                ['email' => 'jpsanting@glascentralenoord.nl'],
                [
                    'name' => 'Jan Peter Santing',
                    'password' => Hash::make(Str::random(32)),
                    'role' => 'directie',
                    'avatar_initials' => 'JS',
                ],
            );
    }

    public static function switchTo(User $user): void
    {
        Session::put('active_user_id', $user->id);
    }
}
