<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class ReportTemplate extends Model
{
    use HasUuid;

    protected $fillable = [
        'code', 'name', 'output_formats', 'description',
    ];
}
