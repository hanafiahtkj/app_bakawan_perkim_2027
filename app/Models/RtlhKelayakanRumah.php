<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class RtlhKelayakanRumah extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'rtlh_kelayakan_rumah';

    public $timestamps = false;

    protected $fillable = [
        'id_rtlh',
        'pondasi',
        'kondisi_kolom',
        'kondisi_konstruksi',
        'jendela',
        'ventilasi',
        'stts_wc',
        'jarak_air_tpa',
        'sumber_air_minum',
        'sumber_listrik',
        'panjang',
        'lebar',
        'material_atap',
        'kondisi_atap',
        'material_dinding',
        'kondisi_dinding',
        'material_lantai',
        'kondisi_lantai',
        'jenis_kloset',
        'jenis_tpa',
        'kondisi_plafon',
        'kondisi_balok',
        'kondisi_sloof',
        'fungsi_ruang',
    ];

    public function rtlh(): BelongsTo
    {
        return $this->belongsTo(Rtlh::class, 'id_rtlh');
    }
}
