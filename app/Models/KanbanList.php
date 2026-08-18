<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KanbanList extends Model
{
    use HasFactory;

    protected $table = 'kanban_lists';

    protected $fillable = ['board_id', 'title', 'position'];

    public function board()
    {
        return $this->belongsTo(KanbanBoard::class, 'board_id');
    }

    public function cards()
    {
        return $this->hasMany(KanbanCard::class, 'list_id')->orderBy('position');
    }
}
