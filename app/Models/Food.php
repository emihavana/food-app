<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Food extends Model
{
    use SoftDeletes;

    public const CATEGORIES = ['Breakfast', 'Lunch', 'Snacks', 'Drinks'];

    protected $table = 'foods'; // "food" is uncountable, so name the table explicitly

    protected $fillable = ['name', 'category', 'description', 'price', 'image', 'is_available'];

    protected $casts = [
        'price' => 'integer',
        'is_available' => 'boolean',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
