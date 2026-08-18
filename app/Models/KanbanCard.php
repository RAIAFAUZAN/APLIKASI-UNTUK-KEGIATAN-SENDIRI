<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KanbanCard extends Model
{
    use HasFactory;

    protected $table = 'kanban_cards';

    protected $fillable = ['list_id', 'productivity_item_id', 'created_by', 'title', 'description', 'position'];

    public function list()
    {
        return $this->belongsTo(KanbanList::class, 'list_id');
    }

    public function productivityItem()
    {
        return $this->belongsTo(ProductivityItem::class, 'productivity_item_id');
    }
}
