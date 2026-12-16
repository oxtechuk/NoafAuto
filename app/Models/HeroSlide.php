<?php

namespace App\Models;

use App\Casts\AsImageUrl;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class HeroSlide extends Model
{
    use HasTranslations;

    public $translatable = [
        'title',
        'subtitle',
        'description',
        'button_text',
        'badge',
        'secondary_button_text',
        'stage_car_name',
        'stage_car_tag',
        'card_subtitle',
        'card_title',
    ];

    protected $fillable = [
        'title', 'subtitle', 'description', 'image_desktop', 'image_mobile',
        'button_text', 'button_url', 'badge',
        'secondary_button_text', 'secondary_button_url',
        'stage_car_name', 'stage_car_tag',
        'card_subtitle', 'card_title', 'card_monthly_price',
        'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'card_monthly_price' => 'integer',
        'image_desktop' => AsImageUrl::class,
        'image_mobile' => AsImageUrl::class,
    ];

    public function scopeActiveOrdered($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
