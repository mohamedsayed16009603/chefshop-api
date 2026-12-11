<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'name' => $this->name,
            'email' => $this->email,
            'emailVerified' => $this->email_verified_at !== null,
            'role' => $this->role,
            'picture' => $this->picture ?? '',
            'cardLast4' => $this->card_last4 ?? '',
            'cardHolder' => $this->card_holder ?? '',
            'preferences' => [
                'theme' => $this->theme,
                'newsletter' => (bool) $this->newsletter,
                'favoriteCategory' => $this->favorite_category,
            ],
        ];
    }
}