<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;

use App\Http\Controllers\Controller;
use App\Models\Field;
use App\Models\ProductType;
use Illuminate\Http\RedirectResponse as RedirectResponseAlias;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FieldController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $fields = Field::with('productType')->paginate();

        return view('admin.fields.index', compact('fields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $productTypes =ProductType::all();

        return view('admin.fields.create', compact('productTypes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreFieldRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        Field::create($request->all());

        $notification = ChangeNotification::created('field', $field, []);

        return redirect(route('admin.fields.index'))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Field  $field
     * @return \Illuminate\Http\Response
     */
    public function show(Field $field)
    {
        $field = Field::find($field->id);

        return view('admin.fields.show', compact('field'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Field  $field
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $field = Field::find($id);
        $productTypes =ProductType::all();

        return view('admin.fields.edit', compact('field', 'productTypes'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateFieldRequest  $request
     * @param  \App\Models\Field  $field
     * @return \Illuminate\Contracts\Foundation\Application|RedirectResponseAlias|\Illuminate\Routing\Redirector
     */
    public function update(Request $request, Field $field)
    {
        $beforeNotification = ChangeNotification::snapshot($field);

        $field->update($request->all());

        $field->save();

        $notification = ChangeNotification::updated('field', $beforeNotification ?? [], $field);

        return redirect(route('admin.fields.show', $field->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Field  $field
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $field = \App\Models\Field::find($id); $beforeNotification = ChangeNotification::snapshot($field);
        Field::where('id',$id)->delete();
        $notification = ChangeNotification::deleted('field', $field, $beforeNotification ?? null);
        return redirect(route('admin.fields.index'))->with($notification);
    }
}
