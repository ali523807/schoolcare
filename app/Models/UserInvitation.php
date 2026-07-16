<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class UserInvitation extends Model
{
    use BelongsToTenant;

    protected $fillable = ['department_id', 'name', 'email', 'role', 'token_hash', 'invited_by_id', 'expires_at', 'accepted_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'accepted_at' => 'datetime'];
    }
}
