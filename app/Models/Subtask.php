<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subtask extends Model
{
    use HasFactory;

    protected $fillable = ['productivity_item_id', 'title', 'is_done', 'position'];

    protected $casts = [
        'is_done' => 'boolean',
    ];

    public function productivityItem(): BelongsTo
    {
        return $this->belongsTo(ProductivityItem::class, 'productivity_item_id');
    }
}
