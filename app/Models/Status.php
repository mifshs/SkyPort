<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title'])]
class Status extends Model
{
    public const TITLES = ['новая', 'подтверждена', 'услуга оказана', 'отменена'];

    public const NEW = 'новая';

    public const CANCELLED = 'отменена';

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
