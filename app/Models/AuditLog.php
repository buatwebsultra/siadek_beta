<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'tb_audit_log';
    protected $primaryKey = 'log_id';
    protected $guarded = [];
}
