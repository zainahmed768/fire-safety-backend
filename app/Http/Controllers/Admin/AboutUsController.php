<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAboutUsRequest;
use App\Models\AboutUs;
use Illuminate\Http\Request;

class AboutUsController extends Controller
{
    public function __construct() {
        $this->middleware('auth:admin');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        // Keep a single About Us row available so the admin page never
        // crashes on a fresh database.
        $records = AboutUs::query()->first() ?? AboutUs::create();
        return view('admin.about-us.index', compact('records'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(UpdateAboutUsRequest $request, $id)
    {
        $records = AboutUs::find($id) ?? AboutUs::create();

        // check logo if exists
        if ($request->hasfile('section_one_image')) {

            //move | upload file on server
            $file      = $request->file('section_one_image');
            $extension = $file->getClientOriginalExtension(); // getting image extension
            $filename  = 'section_one_image-'.time() . '.' . $extension;
            $file->move(uploadsDir('front'), $filename);

            //check if upload successfully
            if (file_exists(uploadsDir('front').$filename)
                && !empty($request->previous_section_one_image && file_exists(uploadsDir('front').$request->previous_section_one_image))
            ) {
                unlink(uploadsDir('front').$request->previous_section_one_image);
            }
        } else {
            $filename = $request->previous_section_one_image;
        }

        // check favicon if exists
        if ($request->hasfile('section_one_image_two')) {

            //move | upload file on server
            $file      = $request->file('section_one_image_two');
            $extension = $file->getClientOriginalExtension(); // getting image extension
            $favefile  = 'section_one_image_two-'.time() . '.' . $extension;
            $file->move(uploadsDir('front'), $favefile);

            //check if upload successfully
            if (!empty($request->previous_section_one_image_two && file_exists(uploadsDir('front').$request->previous_section_one_image_two))
            ) {
                unlink(uploadsDir('front').$request->previous_section_one_image_two);
            }
        } else {
            $favefile = $request->previous_section_one_image_two;
        }
        if ($request->hasfile('section_five_image')) {

            //move | upload file on server
            $file      = $request->file('section_five_image');
            $extension = $file->getClientOriginalExtension(); // getting image extension
            $threefile  = 'section_five_image-'.time() . '.' . $extension;
            $file->move(uploadsDir('front'), $threefile);

            //check if upload successfully
            if (!empty($request->previous_section_five_image && file_exists(uploadsDir('front').$request->previous_section_five_image))
            ) {
                unlink(uploadsDir('front').$request->previous_section_five_image);
            }
        } else {
            $threefile = $request->previous_section_five_image;
        }



        $data = $request->except([
            '_token',
            '_method',
            'previous_section_one_image',
            'previous_section_one_image_two',
            'previous_section_five_image',
            'section_five_image',
            'section_one_image_two',
            'section_one_image'
        ]);

        $data['section_one_image'] = $filename;
        $data['section_one_image_two'] = $favefile;
        $data['section_five_image'] = $threefile;

        $records->update($data);

        return redirect()
            ->route('admin.about-us.index')
            ->with('success', 'About Us was updated successfully!');
    }
}
