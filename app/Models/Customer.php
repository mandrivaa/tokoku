<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    protected $table = 'tbl_pelanggan';
    protected $primaryKey = 'id_pelanggan';
    public $timestamps = false;

    protected $fillable = ['nama_pelanggan', 'kota', 'phone', 'email'];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function membership(): HasOne
    {
        return $this->hasOne(Membership::class, 'customer_id', 'id_pelanggan');
    }
}
