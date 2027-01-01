<?php

namespace App\Http\Controllers\Client;

use App\Services\ChangeNotification;

use App\Models\Comment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Auth;
use App\Support\MorphType;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->only(['store', 'update', 'destroy']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return redirect()->back();
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('#comment', ['comment' => $comment]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
      // Παλιό/σύντομο όνομα (App\Company, Company) -> κανονικό App\Models\Company.
      $request->merge(['commentable_type' => MorphType::normalize($request->input('commentable_type'))]);
     $this->validate($request, array(
        'comment' => 'required|min:5|max:500',
        'commentable_id' => 'required|integer|min:1',
        'commentable_type' => 'required|in:' . implode(',', MorphType::ALLOWED),
      ));
      if (!MorphType::targetExists($request->commentable_type, $request->commentable_id)) {
          throw ValidationException::withMessages(['commentable_id' => __('validation.exists', ['attribute' => 'commentable_id'])]);
      }
      //dd($request->all());

        $comment = new Comment;

        $comment->user_id = auth()->id();
        $comment->comment = $request->input('comment');
        $comment->commentable_id = $request->commentable_id;
        $comment->commentable_type = $request->commentable_type;

        $comment->save();

        $notification = ChangeNotification::payload(__('notifications.comment_created', ['comment' => \Illuminate\Support\Str::limit($comment->comment, 80)]));
      return back()->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Comment  $comment
     * @return \Illuminate\Http\Response
     */
    public function show(Comment $comment)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Comment  $comment
     * @return \Illuminate\Http\Response
     */
    public function edit(Comment $comment)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Comment  $comment
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Comment $comment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Comment  $comment
     * @return \Illuminate\Http\Response
     */
    public function destroy(Comment $comment)
    {
        //
    }
}
