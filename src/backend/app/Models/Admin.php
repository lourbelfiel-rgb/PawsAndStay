<?php

namespace App\Models;

class Admin extends User
{
    protected $table = 'admins';

    protected $fillable = ['email', 'pw_hash'];
}
