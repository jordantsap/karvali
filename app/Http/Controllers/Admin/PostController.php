<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostType;
use Illuminate\Support\Str;
use Intervention\Image\ImageManagerStatic as Image;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
      $posts = Post::when(auth()->user()->hasRole('Blogger'), fn ($q) => $q->where('user_id', auth()->id()))
          ->orderBy('id', 'DESC')->paginate(10);
      return view('admin.posts.index', compact('posts'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
      $this->authorize('create-posts', 'App\Models\Post');
        $categories = PostType::all();
        return view('admin.posts.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
      $this->validate($request,[
          'title' =>'required|max:100',
          'image' =>'nullable',
          'meta_description' =>'max:160',
          'meta_keywords' =>'',
          'post_type'=>'required',
          'description' =>'required',
          'active' => '',
          ]);
      $post = new Post;
      $post->title = $request->title;
      $post->meta_description = $request->input('meta_description');
      $post->meta_keywords = $request->input('meta_keywords');
      $post->slug = Str::slug($post->title);
      $post->image = $request->image;
      $post->post_type = $request->post_type;
      $post->active = $request->input('active');
      $post->description = $request->description;
      $post->user_id = Auth::user()->id;

      if ($request->hasFile('image')) {
          $image = $request->file('image');
          $filename = \App\Services\SafeUpload::filename($image);
          $location = public_path("images/posts/" . $filename);
          Image::make($image)->resize(800, 400)->save($location);
          $post->image = $filename;
        }
      $post->save();
      $notification = ChangeNotification::created('post', $post, ['active']);
      return redirect(route('admin.posts.index'))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    private function authorizePost($post): void
    {
        abort_unless(auth()->user()->hasAnyRole(['Super-Admin', 'Admin'])
            || (int) $post->user_id === (int) auth()->id(), 403);
    }

    public function show($id)
    {
      $this->authorize('view-posts', 'App\Models\Post');
      $post = Post::findOrFail($id);
      $this->authorizePost($post);
      $category = $post->category;
        return view('admin.posts.post', compact('post', 'category'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
      $this->authorize('update-posts', App\Models\Post::class);
      $categories = PostType::all();
      $post = Post::findOrFail($id);
      $this->authorizePost($post);
        return view('admin.posts.edit', compact('post','categories'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
      $request->validate([
     'title'=>'required|max:100',
     'description' => 'required',
     'meta_description' =>'max:160',
     'meta_keywords' =>'',
     'post_type'=> 'required|integer',
     'active' => 'nullable',
     'image'=> 'image',
     ]);

     $post = Post::findOrFail($id);
        $beforeNotification = ChangeNotification::snapshot($post);
     $this->authorizePost($post);
     $post->title = $request->title;
     $post->meta_description = $request->input('meta_description');
     $post->meta_keywords = $request->input('meta_keywords');
     $post->slug = Str::slug($post->title);
     $post->post_type = $request->post_type;
     $post->active = $request->input('active');
     $post->description = $request->description;

     if ($request->hasFile('image')) {
       //add new photo
         $image = $request->file('image');
         $filename = \App\Services\SafeUpload::filename($image);
         $location = public_path("images/posts/" . $filename);
         $oldfile = public_path("images/posts/" . $post->image);
         // dd($oldfile);
         if(File::exists($oldfile))
         {
            File::delete($oldfile);
          }
          Image::make($image)->resize(800, 400)->save($location);
         $post->image = $filename;
       }
     $post->save();

     $notification = ChangeNotification::updated('post', $beforeNotification ?? [], $post);
     return redirect(route('admin.posts.show', $post->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
      $post = Post::findOrFail($id);
        $beforeNotification = ChangeNotification::snapshot($post);
      abort_unless(auth()->user()->can('delete-posts')
          || (int) $post->user_id === (int) auth()->id(), 403);
       $post->delete();
       $notification = ChangeNotification::deleted('post', $post, $beforeNotification ?? null);
       return back()->with($notification);
    }
}
