<?php

namespace App\Models;

use App\Traits\HasFanSubmitter;
use App\Utils\ImageUtils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EventPhoto extends Model
{
    use HasFanSubmitter;

    protected $fillable = [
        'event_id',
        'event_part_id',
        'event_date',
        'user_id',
        'guest_name',
        'guest_email',
        'photo_url',
        'is_approved',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
    ];

    protected static function booted()
    {
        static::deleting(function (EventPhoto $photo) {
            $path = $photo->getAttributes()['photo_url'];
            if ($path) {
                if (config('filesystems.default') == 'local') {
                    $path = 'public/'.$path;
                }
                Storage::delete($path);
            }
        });
    }

    public function getPhotoUrlAttribute($value)
    {
        if (! $value) {
            return '';
        }

        return ImageUtils::storedUrl($value);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function eventPart()
    {
        return $this->belongsTo(EventPart::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected function fanContentType(): string
    {
        return 'photo';
    }

    protected function fanContentApiFields(): array
    {
        return [
            'photo_url' => $this->photo_url,
        ];
    }
}
