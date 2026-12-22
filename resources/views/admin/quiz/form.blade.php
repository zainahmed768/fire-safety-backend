@extends('admin.layouts.app')

@section('content')
    <section id="number-tabs">
        <div class="row">

            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">{!! $form['heading'] !!}</h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <form method="POST" action="{!! $form['action'] !!}" class="number-tab-steps wizard-circle"
                                enctype="multipart/form-data">
                                <input type="hidden" name="id" value="{{ $data->id }}">
                                @csrf
                                <input type="hidden" name="_method" value="{!! $form['method'] !!}">
                                <fieldset>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="title">Title *</label>
                                                <input type="text" id="title" name="title"
                                                    value="{{ old('title', $data->title) }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="slug">Slug *</label>
                                                <input type="text" id="slug" name="slug" readonly
                                                    value="{!! old('slug', $data->slug) !!}" class="form-control">
                                            </div>
                                        </div>

                                    </div>
                                </fieldset>


                                <fieldset>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="title">Duration * (In Minutes)</label>
                                                <input type="text" id="duration" name="duration"
                                                    value="{{ old('duration', $data->duration) }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="title">Total Marks *</label>
                                                <input type="text" id="total_marks" name="total_marks"
                                                    value="{{ old('total_marks', $data->total_marks) }}"
                                                    class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="content">Select Chapter *</label>
                                                <select name="chapter_id" id="chapter" class="form-control">

                                                    @foreach ($chapters as $val => $chapter)
                                                        <option value="{!! $chapter->id !!}"
                                                            {{ matchSelected($chapter->id, $data->chapter_id ?? '') }}>
                                                            {!! $chapter->title !!}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>


                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="content">Status</label>
                                                <select name="status" id="status" class="form-control">
                                                    @foreach (pageStatuses() as $val => $label)
                                                        <option value="{!! $val !!}" {!! matchSelected($val, $data->status ?? '') !!}>
                                                            {!! $label !!}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary mr-1 mb-1 waves-effect waves-light">Save
                                        Changes</button>
                                    <a href="{!! $form['cancel_url'] !!}"
                                        class="btn btn-danger mr-1 mb-1 waves-effect waves-light"
                                        style="color: white">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
@section('footer-js')
    <script>
        $("#title").on('blur', function() {
            var value = $(this).val();
            $('#slug').val(slugify(value));
        });


        let itemCount = document.querySelectorAll('#whatYouWillLearnList div').length;

        function addNewItem() {
            itemCount++;

            const listItem = document.createElement("div");
            listItem.setAttribute("id", `whatYouWillLearnItem${itemCount}`);
            listItem.innerHTML = `
        <input type="text" class="form-control" name="what_you_will_learn[]" placeholder="Enter what you will learn">
        <button type="button" class="btn btn-danger mr-1 mb-1 waves-effect waves-light" onclick="removeItem(${itemCount})">Remove</button>
    `;

            document.getElementById("whatYouWillLearnList").appendChild(listItem);
        }

        function removeItem(id) {
            const item = document.getElementById(`whatYouWillLearnItem${id}`);
            item.parentNode.removeChild(item);

            // Ensure at least one input field remains
            if (document.querySelectorAll('#whatYouWillLearnList div').length === 0) {
                addNewItem(); // Add a new item if no fields are left
            }
        }
    </script>
@endsection
