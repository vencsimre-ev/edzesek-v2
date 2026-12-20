<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'email', 'phone', 'notes'])]
class Participant extends Model
{
    use SoftDeletes;

    public function firstNamePrefix(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name));
        $firstName = end($parts);
        $nickname = trim($this->user?->nickname ?? '');

        // Fordított névsorrendnél a névvel pontosan egyező becenév segít.
        if ($nickname !== '' && mb_strtolower($parts[0]) === mb_strtolower($nickname)) {
            $firstName = $parts[0];
        }

        return mb_convert_case(mb_substr($firstName, 0, 1), MB_CASE_TITLE);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
