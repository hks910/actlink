<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    public function index(){          
        // Fetch the latest 5 events
        $latestEvents = Event::orderBy('eventDate', 'asc')
        ->with('organizer.user')
        ->take(3)
        ->get();
        
        $largestParticipantEvents = Event::orderBy('eventParticipantNumber', 'desc')
            ->with('organizer.user')
            ->take(3)
            ->get();

            $user = Auth::user(); 
        
        return view('registered.home', compact('latestEvents', 'largestParticipantEvents', 'user'));
    }

    public function leaderboard() {
        $members = Member::with('user:userId,userName')
            ->orderByPoints('desc')
            ->get()
            ->map(function ($member) {
                return (object) [
                    'userName' => $member->user->userName,
                    'memberPoints' => $member->memberPoints,
                ];
            });

        return view('unregistered.leaderboard', compact('members'));
    }
}
