<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Organizer;
use App\Models\ShopItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Traits\LogsSystemActivity;
use App\Traits\HandlesImages;


class OrganizerController extends Controller
{
    use LogsSystemActivity, HandlesImages;
    public function index(Request $request)
    {
        $user = Auth::user();
    
        $organizer = Organizer::where('organizerId', $user->userId)->first();
    
        $query = Event::where('organizerId', $user->userId);
    

        if ($request->has('search') && !empty($request->get('search'))) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('eventName', 'like', "%$search%")
                  ->orWhere('eventDescription', 'like', "%$search%")
                  ->orWhere('eventLocation', 'like', "%$search%");
            });
        }
    
        if ($request->has('category') && !empty($request->get('category'))) {
            $query->where('eventType', $request->get('category'));
        }
    
        $events = $query->orderBy('eventDate', 'asc')->paginate(3);
    
        return view('organizer.organizer', compact('user', 'organizer', 'events'));
    }
    

    public function waitingAccept()
    {
        $user = Auth::user();

        // Ensure the logged-in user is an organizer
        if ($user && $user->userType === 'organizer' && $user->organizer->activeFlag == 0) {
            return view('organizer.waiting'); // Organizer's waiting page view
        }


        return redirect()->route('organizer.organizer');
    }


    public function updateProfile(Request $request)
    {
        $user = Auth::user(); 
        $organizer = Organizer::where('organizerId', $user->userId)->first();

        return view('organizer.updateProfile', compact('user', 'organizer'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $organizer = Organizer::where('organizerId', $user->userId)->first();

        // Validate the input
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,userEmail,' . $user->userId . ',userId',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:10240',
            'phone' => 'nullable|string|max:15',
            'address' => 'nullable|string|max:255',
            'sosmed' => 'nullable|string|max:255',
        ]);

        $base64Image = $this->convertImageToBase64($request->file('image'));

        // Update the user data
        $user->userName = $request->name;
        $user->userImage = $base64Image;
        $user->userEmail = $request->email;
        $user->userPhoneNumber = $request->phone;
        $user->save();

        // Update the organizer data
        if ($organizer) {
            $organizer->organizerAddress = $request->address;
            $organizer->officialSocialMedia = $request->sosmed;
            $organizer->save();
        }

        
        $user = $organizer->user;

        $this->logActivity(
            'Organizer',
            'Updated', 
            'Updated organizer: ' . $user->userName 
        );

        // Redirect to the profile edit page with success message
        return redirect()->route('organizer.home')->with('success', 'Profile updated successfully!');
    }

    public function manageEvent(){

        $eventOrg = Auth::user(); 
        $events = Event::where('organizerId', $eventOrg->userId)->paginate(6); 
         

        return view('organizer.manage-event', compact('events' ));
    }

    public function createEvent(){

        return view('organizer.create-event');
    }

    public function create(Request $request){
        $user = Auth::user();
        $request->validate([
            'event-name' => 'required|string|max:255|min:5',
            'event-description' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:10240',
            'event-date' => 'required|date',
            'event-location' => 'required|string|max:255',
            'event-quota' => 'required|integer',
            'event-points' => 'required|integer',
            'event-type' => 'required|string',
        ]);
       
        $base64Image = $this->convertImageToBase64($request->file('image'));
        
        $event = Event::create([
            'eventName' => $request->input('event-name'),
            'eventDescription' => $request->input('event-description'),
            'eventImage' => $base64Image,
            'eventDate' => $request->input('event-date'),
            'eventLocation' => $request->input('event-location'),
            'isHeld' => 0,
            'eventParticipantQuota' => $request->input('event-quota'),
            'eventPoints' => $request->input('event-points'),
            'eventType' => $request->input('event-type'),
            'organizerId' => $user->userId
        ]);
        
        $this->logActivity(
            'Event',
            'Created',
            'Created event: ' . $event->eventName . ' by organizer: ' . $user->userName
        );

        return redirect('organizer/manage-event');

    }

    public function detail($id){
        $event = Event::with('organizer.user')->findOrFail($id);

        return view('organizer.event-detail', compact('event'));
    }

    public function editEvent($id){
        $event = Event::with('organizer.user')->findOrFail($id);
        return view('organizer.event-edit', compact('event'));
    }

    public function edit($id, Request $request)
{
    $event = Event::with('organizer.user')->findOrFail($id);

    // Update validation rules to allow null values
    $validatedData = $request->validate([
        'event-name' => 'nullable|string|max:255|min:5',
        'event-description' => 'nullable|string|max:255',
        'image' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
        'event-date' => 'nullable|date',
        'event-location' => 'nullable|string|max:255',
        'event-quota' => 'nullable|integer',
        'event-points' => 'nullable|integer',
        'event-type' => 'nullable|string',
        'event-update' => 'nullable|string',
    ]);

    // Handle the optional image file
    if ($request->hasFile('image')) {
        $event->eventImage = $this->convertImageToBase64($request->file('image'));
    }

    // Map form field names to model attributes
    $fieldMapping = [
        'event-name' => 'eventName',
        'event-description' => 'eventDescription',
        'event-date' => 'eventDate',
        'event-location' => 'eventLocation',
        'event-quota' => 'eventParticipantQuota',
        'event-points' => 'eventPoints',
        'event-type' => 'eventType',
        'event-update' => 'eventUpdates',
    ];

    // Update fields only if they are provided
    foreach ($fieldMapping as $requestField => $modelField) {
        if ($request->filled($requestField)) {
            $event->$modelField = $request->input($requestField);
        }
    }

    // Save the updated event
    $event->save();

    return redirect('organizer/manage-event');
    }

    
    public function viewParticipant($id){
        $participants = EventParticipant::where('eventId', $id)
            ->with('member.user:userId,userName,userEmail,userPhoneNumber,userImage')
            ->get()
            ->map(function ($participant) {
                return (object) [
                    'eventParticipantId' => $participant->eventParticipantId,
                    'memberId' => $participant->memberId,
                    'eventId' => $participant->eventId,
                    'registeredDate' => $participant->registeredDate,
                    'userName' => $participant->member->user->userName,
                    'userEmail' => $participant->member->user->userEmail,
                    'userPhoneNumber' => $participant->member->user->userPhoneNumber,
                    'userImage' => $participant->member->user->userImage,
                ];
            });

        return view('organizer.event-participant', compact('participants'));
    }

    public function searchParticipant(Request $request)
    {
        $searchTerm = $request->input('searchTerm');
    
        $query = EventParticipant::with('member.user:userId,userName,userEmail,userPhoneNumber,userImage')
            ->whereHas('member.user', function ($q) use ($searchTerm) {
                if (!empty($searchTerm)) {
                    $q->where('userName', 'LIKE', '%' . $searchTerm . '%');
                }
            });
    
        $participants = $query->get()
            ->unique('memberId')
            ->map(function ($participant) {
                $age = $participant->member->memberDOB 
                    ? \Carbon\Carbon::parse($participant->member->memberDOB)->age 
                    : null;
                
                return (object) [
                    'userId' => $participant->member->user->userId,
                    'userName' => $participant->member->user->userName,
                    'userEmail' => $participant->member->user->userEmail,
                    'userPhoneNumber' => $participant->member->user->userPhoneNumber,
                    'userImage' => $participant->member->user->userImage,
                    'memberDOB' => $participant->member->memberDOB,
                    'age' => $age,
                ];
            });
    
        return view('organizer.event-participant', compact('participants'));
    }
    
    public function createProduct(){

        return view('organizer.add-product');
    }

    public function addProduct(Request $request){

        $request->validate([
            'product-name' => 'required|string|max:255|min:5',
            'product-description' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpeg,png,jpg',
            'product-price' => 'required|integer',
            'product-quantity' => 'required|integer',
        ]);

        $base64Image = $this->convertImageToBase64($request->file('image'));

        $product = ShopItem::create([
            'name' => $request->input('product-name'),
            'description' => $request->input('product-description'),
            'price' => $request->input('product-price'),
            'quantity' => $request->input('product-quantity'),
            'image' => $base64Image
        ]);
        return redirect('organizer/home');
    }

    public function viewProducts()
    {
        $products = ShopItem::all();
        return view('organizer.view-products', compact('products'));
    }
}
