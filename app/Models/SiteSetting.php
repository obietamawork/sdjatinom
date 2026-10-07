<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'setting_key',
        'school_name',
        'school_short_name',
        'tagline',
        'principal_name',
        'address',
        'phone',
        'email',
        'office_hours',
        'maps_url',
        'maps_embed_url',
        'facebook_url',
        'instagram_url',
        'youtube_url',
        'meta_description',
        'footer_text',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
