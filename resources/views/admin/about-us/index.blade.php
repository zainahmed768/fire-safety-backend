@extends('admin.layouts.app')

@section('content')
    <form method="POST" action="{{ route('admin.about-us.update', $records->id) }}" class="number-tab-steps wizard-circle" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <section id="number-tabs">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">About Us Content</h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body">
                                <!-- Section One -->
                                <fieldset>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="section_one_image">Section One Image</label>
                                                <input type="file" name="section_one_image" class="form-control">
                                                <input type="hidden" name="previous_section_one_image" value="{{ $records->section_one_image }}" />
                                                @if ($records->section_one_image != '' && file_exists(uploadsDir('front') . $records->section_one_image))
                                                    <div class="avatar mr-1 avatar-xl">
                                                        <img src="{!! asset(uploadsDir('front'). $records->section_one_image) !!}" alt="Image" title="Section One Image" class="img-responsive" />
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_one_title">Section One Title</label>
                                                <input type="text" name="section_one_title" maxlength="190" value="{{ old('section_one_title', $records->section_one_title) }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_one_description">Section One Description</label>
                                                <textarea name="section_one_description" maxlength="65000" class="form-control">{{ old('section_one_description', $records->section_one_description) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_one_title_two">Section One Title Two</label>
                                                <input type="text" name="section_one_title_two" maxlength="190" value="{{ old('section_one_title_two', $records->section_one_title_two) }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_one_description_two">Section One Description Two</label>
                                                <textarea name="section_one_description_two" maxlength="65000" class="form-control">{{ old('section_one_description_two', $records->section_one_description_two) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="section_one_image_two">Section One Image Two</label>
                                                <input type="file" name="section_one_image_two" class="form-control">
                                                <input type="hidden" name="previous_section_one_image_two" value="{{ $records->section_one_image_two }}" />
                                                @if ($records->section_one_image_two != '' && file_exists(uploadsDir('front') . $records->section_one_image_two))
                                                    <div class="avatar mr-1 avatar-xl">
                                                        <img src="{!! asset(uploadsDir('front'). $records->section_one_image_two) !!}" alt="Image" title="Section One Image Two" class="img-responsive" />
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>

                                <!-- Section Two -->
                                <fieldset>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_two_title">Section Two Title</label>
                                                <input name="section_two_title" maxlength="65000" class="form-control" value="{{ old('section_two_title', $records->section_two_title) }}">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_two_description">Section Two Description</label>
                                                <textarea name="section_two_description" maxlength="65000" class="form-control">{{ old('section_two_description', $records->section_two_description) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_two_perc_one">Section Two Percentage One</label>
                                                <input name="section_two_perc_one" maxlength="65000" class="form-control" value="{{ old('section_two_perc_one', $records->section_two_perc_one) }}">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_two_perc_one_description">Section Two Percentage One Description</label>
                                                <textarea name="section_two_perc_one_description" maxlength="65000" class="form-control">{{ old('section_two_perc_one_description', $records->section_two_perc_one_description) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_two_perc_two">Section Two Percentage Two</label>
                                                <input name="section_two_perc_two" maxlength="65000" class="form-control" value="{{ old('section_two_perc_two', $records->section_two_perc_two) }}">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_two_perc_two_description">Section Two Percentage Two Description</label>
                                                <textarea name="section_two_perc_two_description" maxlength="65000" class="form-control">{{ old('section_two_perc_two_description', $records->section_two_perc_two_description) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_two_perc_three">Section Two Percentage Three</label>
                                                <input name="section_two_perc_three" maxlength="65000" class="form-control" value="{{ old('section_two_perc_three', $records->section_two_perc_three) }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="section_two_perc_description">Section Two Percentage Three Description</label>
                                            <textarea name="section_two_perc_description" maxlength="65000" class="form-control">{{ old('section_two_perc_description', $records->section_two_perc_description) }}</textarea>
                                        </div>
                                    </div>
                                </fieldset>

                                <!-- Section Three -->
                                <fieldset>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_three_title">Section Three Title</label>
                                                <textarea name="section_three_title" maxlength="65000" class="form-control">{{ old('section_three_title', $records->section_three_title) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_three_description">Section Three Description</label>
                                                <textarea name="section_three_description" maxlength="65000" class="form-control">{{ old('section_three_description', $records->section_three_description) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>

                                <!-- Section Four -->
                                <fieldset>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_title">Section Four Title</label>
                                                <textarea name="section_four_title" maxlength="65000" class="form-control">{{ old('section_four_title', $records->section_four_title) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_title_one">Section Four Title One</label>
                                                <input type="text" name="section_four_title_one" maxlength="190" value="{{ old('section_four_title_one', $records->section_four_title_one) }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_description_one">Section Four Description One</label>
                                                <textarea name="section_four_description_one" maxlength="65000" class="form-control">{{ old('section_four_description_one', $records->section_four_description_one) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_title_two">Section Four Title Two</label>
                                                <input type="text" name="section_four_title_two" maxlength="190" value="{{ old('section_four_title_two', $records->section_four_title_two) }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_description_two">Section Four Description Two</label>
                                                <textarea name="section_four_description_two" maxlength="65000" class="form-control">{{ old('section_four_description_two', $records->section_four_description_two) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_title_three">Section Four Title Three</label>
                                                <input type="text" name="section_four_title_three" maxlength="190" value="{{ old('section_four_title_three', $records->section_four_title_three) }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_description_three">Section Four Description Three</label>
                                                <textarea name="section_four_description_three" maxlength="65000" class="form-control">{{ old('section_four_description_three', $records->section_four_description_three) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_title_four">Section Four Title Four</label>
                                                <input type="text" name="section_four_title_four" maxlength="190" value="{{ old('section_four_title_four', $records->section_four_title_four) }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_four_description_four">Section Four Description Four</label>
                                                <textarea name="section_four_description_four" maxlength="65000" class="form-control">{{ old('section_four_description_four', $records->section_four_description_four) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>

                                <!-- Section Five -->
                                <fieldset>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_five_title">Section Five Title</label>
                                                <input name="section_five_title" maxlength="65000" class="form-control" value="{{ old('section_five_title', $records->section_five_title) }}">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_five_description">Section Five Description</label>
                                                <textarea name="section_five_description" maxlength="65000" class="form-control">{{ old('section_five_description', $records->section_five_description) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="section_five_image">Section One Image</label>
                                                <input type="file" name="section_five_image" class="form-control">
                                                <input type="hidden" name="previous_section_five_image" value="{{ $records->section_five_image }}" />
                                                @if ($records->section_five_image != '' && file_exists(uploadsDir('front') . $records->section_five_image))
                                                    <div class="avatar mr-1 avatar-xl">
                                                        <img src="{!! asset(uploadsDir('front'). $records->section_five_image) !!}" alt="Image" title="Section One Image" class="img-responsive" />
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>

                                <!-- Section Six -->
                                <fieldset>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_six_title">Section Six Title</label>
                                                <input name="section_six_title" maxlength="65000" class="form-control" value="{{ old('section_six_title', $records->section_six_title) }}">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="section_six_description">Section Six Description</label>
                                                <textarea name="section_six_description" maxlength="65000" class="form-control">{{ old('section_six_description', $records->section_six_description) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-content">
                            <div class="card-body">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary mr-1 mb-1 waves-effect waves-light">Save Changes</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </form>
@endsection

@section('footer-js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $("#page_title").on('blur', function (){
            var value = $(this).val();
            $('#slug').val(slugify(value));
        });

        $(".js-example-tokenizer").select2({
            tags: true,
            tokenSeparators: [',', ' '],
        });
    </script>
@endsection
