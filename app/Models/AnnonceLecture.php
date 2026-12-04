<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnnonceLecture extends Model
{
    public $timestamps = false;

    protected $fillable = ['annonce_id', 'user_id', 'lu_le'];

    protected function casts(): array
    {
        return ['lu_le' => 'datetime'];
    }
}
