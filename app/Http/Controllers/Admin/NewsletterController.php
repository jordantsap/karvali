<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Newsletter;

class NewsletterController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'from', 'to']);
        $query = Newsletter::query();
        DashboardFilters::search($query, $filters, ['name', 'email'], false);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $newsletters = $query->latest()->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [DashboardFilters::field('search', 'panel.filter_search'), ...DashboardFilters::dateFields()];
        return view('admin.newsletters.index', compact('newsletters', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.newsletters.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
      $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
      $this->validate($request,[
          'email' =>'required|string|email|max:255|unique:newsletters,email',
          'name' =>'required|string|max:255',
          ]);
      $newsletter = new Newsletter;
      $newsletter->name = $request->name;
      $newsletter->email = $request->email;

      $newsletter->save();

      $notification = ChangeNotification::created('newsletter', $newsletter, ['email']);
      return redirect(route('admin.newsletters.index'))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
      $newsletter = Newsletter::findOrFail($id);
        return view('admin.newsletters.newsletter', compact('newsletter'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $newsletter = Newsletter::findOrFail($id);

        return view('admin.newsletters.edit', compact('newsletter'));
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
      $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
      $this->validate($request,[
          'email' =>'required|email|max:255|unique:newsletters,email,' . $id,
          'name' =>'required|string|max:255',
          ]);

      $newsletter = Newsletter::findOrFail($id);
        $beforeNotification = ChangeNotification::snapshot($newsletter);
      $newsletter->email = $request->email;
      $newsletter->name = $request->name;

      $newsletter->save();

      $notification = ChangeNotification::updated('newsletter', $beforeNotification ?? [], $newsletter);
      return redirect(route('admin.newsletters.index'))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $newsletter = \App\Models\Newsletter::find($id); $beforeNotification = ChangeNotification::snapshot($newsletter);
        Newsletter::findOrFail($id)->delete();
        $notification = ChangeNotification::deleted('newsletter', $newsletter, $beforeNotification ?? null);
        return redirect(route('admin.newsletters.index'))->with($notification);
    }
}
