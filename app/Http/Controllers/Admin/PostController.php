<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Models\User;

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
    public function index(Request $request)
    {
      // Admin/Super-Admin και Blogger βλέπουν όλα τα posts.
      // Ο Blogger επεμβαίνει (edit/update/delete) μόνο στα δικά του.
        $filters = DashboardFilters::values($request, ['search', 'active', 'post_type', 'user_id', 'from', 'to']);
        $query = Post::with(['translations', 'user']);
        DashboardFilters::search($query, $filters);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['post_type' => 'post_type', 'user_id' => 'user_id']);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $posts = $query->orderBy('id', 'DESC')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::activeField(),
            DashboardFilters::field('post_type', 'panel.filter_category', 'select', DashboardFilters::titleOptions(PostType::with('translations')->get())),
            DashboardFilters::field('user_id', 'panel.user', 'select', DashboardFilters::userOptions(User::orderBy('username')->get())),
            ...DashboardFilters::dateFields(),
        ];
        return view('admin.posts.index', compact('posts', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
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
    private function authorizeOwnPost($post): void
    {
        abort_unless((int) $post->user_id === (int) auth()->id(),
            403, __('panel.post_owner_forbidden'));
    }

    public function show($id)
    {
      $post = Post::findOrFail($id);
      // Προβολή: Admin/Super-Admin/Blogger βλέπουν κάθε post.
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin', 'Admin', 'Blogger']), 403);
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
      $categories = PostType::all();
      $post = Post::findOrFail($id);
      $this->authorizeOwnPost($post);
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
      $post = Post::findOrFail($id);
      $this->authorizeOwnPost($post);
      $request->validate([
     'title'=>'required|max:100',
     'description' => 'required',
     'meta_description' =>'max:160',
     'meta_keywords' =>'',
     'post_type'=> 'required|integer',
     'active' => 'nullable',
     'image'=> 'image',
     ]);

        $beforeNotification = ChangeNotification::snapshot($post);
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
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin', 'Admin'])
          || (int) $post->user_id === (int) auth()->id(), 403);
       $post->delete();
       $notification = ChangeNotification::deleted('post', $post, $beforeNotification ?? null);
       return back()->with($notification);
    }
}
