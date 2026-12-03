<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SttsRealisasi extends Model
{
    protected $table = 'stts_realisasi';

    public $timestamps = false;

    protected $fillable = ['name'];
}
