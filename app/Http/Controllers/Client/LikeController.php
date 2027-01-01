<?php

namespace App\Http\Controllers\Client;

use App\Services\ChangeNotification;

use App\Http\Controllers\Controller;
use App\Models\Like;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Support\MorphType;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class LikeController extends Controller
{
    // public function __construct()
    //  {
    //      $this->middleware('customerauth');
    //  }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return redirect()->back()->with('warning', 'You have to be logged in as a Customer to like!');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
      // Πραγματική ροή: σύνδεση User (Customer role/social). Ο παλιός
      // πίνακας customers/guard δεν έχει login πουθενά στο site.
      if (!auth()->check()) {
        $notification = array(
          'message' => 'Only loggedin Customers can like this!',
          'alert-type' => 'warning'
        );
        return redirect()->back()->with($notification);
      }
      if (method_exists(auth()->user(), 'hasRole')
          && auth()->user()->hasRole(['Super-Admin', 'Admin'])) {
        $notification = array(
          'message' => 'Administrators cannot like!',
          'alert-type' => 'warning'
        );
        return redirect()->back()->with($notification);
      }

      // Παλιό/σύντομο όνομα -> κανονικό, μόνο whitelist τύποι.
      // Το user_id έρχεται πάντα από το session, ποτέ από τη φόρμα.
      $request->merge(['likeable_type' => MorphType::normalize($request->input('likeable_type'))]);
      $this->validate($request, array(
        'likeable_id' => 'required|integer|min:1',
        'likeable_type' => 'required|in:' . implode(',', MorphType::ALLOWED),
      ));
      if (!MorphType::targetExists($request->likeable_type, $request->likeable_id)) {
          throw ValidationException::withMessages(['likeable_id' => __('validation.exists', ['attribute' => 'likeable_id'])]);
      }

      $attributes = [
          'user_id' => auth()->id(),
          'likeable_id' => (int) $request->input('likeable_id'),
          'likeable_type' => $request->input('likeable_type'),
      ];
      try {
          // Ένα like ανά χρήστη/αντικείμενο: διπλό πάτημα δεν μετράει ξανά.
          // Υπάρχει και unique index στη βάση (migration) για ταυτόχρονες αιτήσεις.
          $like = Like::firstOrCreate($attributes);
      } catch (QueryException $e) {
          if (!Like::where($attributes)->exists()) {
              throw $e;
          }
          $like = Like::where($attributes)->first();
      }

      $notification = ChangeNotification::payload(__($like->wasRecentlyCreated ? 'notifications.like_created' : 'notifications.like_exists'), 'info');
      return back()->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Like  $like
     * @return \Illuminate\Http\Response
     */
    public function show(Like $like)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Like  $like
     * @return \Illuminate\Http\Response
     */
    public function edit(Like $like)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Like  $like
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Like $like)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Like  $like
     * @return \Illuminate\Http\Response
     */
    public function destroy(Like $like)
    {
        //
    }
}
