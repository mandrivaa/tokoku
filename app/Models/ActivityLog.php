<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $table = 'tbl_activity_log';

    protected $fillable = [
        'tanggal',
        'rfid_uid',
        'hasil',
        'keterangan',
        'user_id',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
