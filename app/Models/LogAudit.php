<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAudit extends Model
{
    protected $table = 'log_audit';

    protected $fillable = ['admin_id', 'pegawai_id', 'aksi', 'keterangan', 'ip'];
}
