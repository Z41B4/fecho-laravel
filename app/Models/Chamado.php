<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chamado extends Model
{
    protected $guarded = ['id'];

    public function anuncio()
    {
        return $this->belongsTo(Anuncio::class);
    }

    public function autor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
