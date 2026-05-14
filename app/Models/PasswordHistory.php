<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Per UMDC-ISP-2026-02 §4.10.f: keep the last 5 password hashes per
 * user and block reuse. This model is append-only (no public update
 * path); old rows are trimmed by PasswordController after each change.
 */
class PasswordHistory extends Model
{
    protected $fillable = ['user_id', 'password_hash'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
