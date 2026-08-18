<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HabitCompletion extends Model
{
    use HasFactory;

    protected $fillable = ['productivity_item_id', 'completed_at'];

    protected $casts = [
        'completed_at' => 'date',
    ];

    public function productivityItem(): BelongsTo
    {
        return $this->belongsTo(ProductivityItem::class, 'productivity_item_id');
    }
}
