<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Member;
use App\Models\SystemLog;
use App\Traits\LogsSystemActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    use LogsSystemActivity;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Event::query();
    
        if ($request->filled('category')) {
            $query->where('eventType', $request->category);
        }
    
        if ($request->filled('search')) {
            $query->where('eventName', 'like', '%' . $request->search . '%');
        }
        
        $query->where('eventDate', '>=', now()->toDateString());

        $events = $query->paginate(3);
    
        return view('unregistered.events', compact('events'));
    }

    /**
     * Display the specified resource.
     */
    public function show($id, Request $request)
    {
        $event = Event::with('organizer.user')->findOrFail($id);

        $authUser = Auth::user();
        $isRegistered = false;

        if ($authUser && $authUser->member) {
            $isRegistered = $authUser->member->eventParticipants()
                ->where('eventId', $id)
                ->exists();
        }

        if (!Auth::check()) {
            session(['url.intended' => url()->full()]);
        }



        return view('unregistered.event-detail', [
            'event' => $event,
            'isRegistered' => $isRegistered,
            'from' => $request->query('from', 'events'),
        ]);
    }

    public function register(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $user = Auth::user(); 

        // Check if the event is full
        if ($event->eventParticipantNumber >= $event->eventParticipantQuota) {
            return redirect()->back()->with('error', 'This event is fully booked.');
        }

        // Update participant number
        $event->eventParticipantNumber += 1;
        $event->save();

        $member = Member::where('memberId', $user->userId)->first();

        if ($member) {
            $member->memberPoints += $event->eventPoints;
            $member->save();
        }

        $event->eventParticipants()->create([
            'memberId' => $member->memberId,
            'registeredDate' => now(),
        ]);

        // Log system activity
        $this->logActivity(
            'Event',
            'Registered',
            'User ' . $user->userName . ' registered for event: ' . $event->eventName
        );

        return redirect()->route('event.detail', $id)->with('success', 'You have successfully registered for the event.');
    }

    public function registeredEvents()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Please log in to view your registered events.');
        }

        $registeredEvents = $user->member->eventParticipants()
            ->with('event')
            ->get()
            ->map(function ($participation) {
                $event = $participation->event;
                $event->registeredDate = $participation->registeredDate;
                return $event;
            });

        return view('registered.registered-events', compact('registeredEvents'));
    }
}
