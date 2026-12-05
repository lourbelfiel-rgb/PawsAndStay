<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const UPDATED_AT = null;

    protected $fillable = ['first_name', 'last_name', 'email', 'phone', 'address', 'pw_hash'];

    protected $hidden = ['pw_hash', 'remember_token'];

    public function getAuthPasswordName(): string
    {
        return 'pw_hash';
    }
}
