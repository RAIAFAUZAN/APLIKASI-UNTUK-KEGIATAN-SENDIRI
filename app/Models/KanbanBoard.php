<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KanbanBoard extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title'];

    public function lists()
    {
        return $this->hasMany(KanbanList::class, 'board_id')->orderBy('position');
    }
}
