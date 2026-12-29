<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFieldRequest;
use App\Http\Requests\UpdateFieldRequest;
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

        toastr()->addSuccess('Field was saved successfully.');

        return redirect(route('admin.fields.index'));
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

        $field->update($request->all());

        $field->save();

        toastr()->addSuccess('Field Updated successfully.');

        return redirect(route('admin.fields.show', $field->id));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Field  $field
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Field::where('id',$id)->delete();
        $notification = array(
            'message' => 'Field deleted successfully',
            'alert-type' => 'success'
        );
        return redirect(route('admin.fields.index'))->with($notification);
    }
}
