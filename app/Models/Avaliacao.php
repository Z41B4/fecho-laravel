<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Avaliacao extends Model
{
    protected $table = 'avaliacoes';

    protected $guarded = ['id'];

    public function autor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
