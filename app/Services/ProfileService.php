<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class ProfileService
{
    public function updateProfile(User $user, array $data): User
    {
        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $user->refresh();
    }

    public function deleteProfile(User $user): void
    {
        if($user->stockMovements()->exists()){
            throw ValidationException::withMessages([
                'user' => 'User can not be deleted because they have recorded stock movements.'
            ]);    
        }

        $user->delete();
    }

    public function getProfilePageData(User $user): array
    {
        return ['user' => $user];
    }
}
