<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodeChunk extends Model
{
    protected $fillable = [
        'project_path',
        'path',
        'start_line',
        'end_line',
        'content',
        'embedding',
    ];

    protected $casts = [
        'embedding' => 'array',
    ];
}
