<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class EditorialIntegration extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'name', 'secret_hash', 'may_publish', 'expires_at'];

    protected $hidden = ['secret_hash'];

    protected function casts(): array
    {
        return ['may_publish' => 'boolean', 'expires_at' => 'datetime'];
    }
}
