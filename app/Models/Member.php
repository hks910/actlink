<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    protected $table = 'members';
    protected $primaryKey = 'memberId';
    public $timestamps = false;

    protected $fillable = [
        'memberDOB',
        'memberPoints'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'memberId', 'userId');
    }

    public function eventParticipants()
    {
        return $this->hasMany(EventParticipant::class, 'memberId', 'memberId');
    }

    /**
     * Scope to order members by points descending.
     */
    public function scopeOrderByPoints($query, $direction = 'desc')
    {
        return $query->orderBy('memberPoints', $direction);
    }
}
