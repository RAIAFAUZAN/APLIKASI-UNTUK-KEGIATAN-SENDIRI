<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    use HasFactory;

    protected $fillable = ['productivity_item_id', 'filename', 'path', 'mime', 'size'];

    public function productivityItem(): BelongsTo
    {
        return $this->belongsTo(ProductivityItem::class, 'productivity_item_id');
    }
}
