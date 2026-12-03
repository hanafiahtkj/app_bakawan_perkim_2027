<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SttsVerif extends Model
{
    protected $table = 'stts_verif';

    public $timestamps = false;

    protected $fillable = ['name'];
}
