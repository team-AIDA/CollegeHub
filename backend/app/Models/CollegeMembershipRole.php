<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollegeMembershipRole extends Model
{
    public function membership(): BelongsTo
    {
        return $this->belongsTo(CollegeMembership::class, 'membership_id');
    }
}
