<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registro extends Model
{
    protected $guarded = ['id'];

    public function autor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function negocio()
    {
        return $this->belongsTo(Negocio::class);
    }
}
