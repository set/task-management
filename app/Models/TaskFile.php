<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaskFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'filename',
        'original_name',
        'file_path',
    ];

    // Relationships
    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
