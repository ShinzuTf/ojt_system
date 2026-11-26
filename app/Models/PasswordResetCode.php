<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PasswordResetCode extends Model
{
    use HasFactory;

    protected $table = 'password_reset_codes';
    protected $fillable = ['email', 'code', 'expires_at'];
    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function isValid()
    {
        return $this->expires_at > now();
    }

    public function isExpired()
    {
        return $this->expires_at <= now();
    }
}
