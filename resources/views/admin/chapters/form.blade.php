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
                            @if (session('error'))
                                <div class="alert alert-danger">{{ session('error') }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <form method="POST" action="{!! $form['action'] !!}" class="number-tab-steps wizard-circle"
                                enctype="multipart/form-data" id="chapter-form">
                                <input type="hidden" name="id" value="{{ $data->id }}">
                                @csrf
                                <input type="hidden" name="_method" value="{!! $form['method'] !!}">
                                <fieldset>
                                    <div class="row">
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <label for="is_document">Is this course Document Format?</label>
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="is_document"
                                                        name="is_document" value="1"
                                                        {{ old('is_document', $data->is_document ?? false) ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="is_document">Document format</label>
                                                </div>
                                            </div>
                                        </div>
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
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <label for="description">Description</label>
                                                <textarea id="chapter-description" type="text" name="description" class="form-control">{{ old('description', $data->description) }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>

                                <fieldset>
                                    <div class="row">
                                        <div class="col-md-6" id="chapter-video-field" style="{{ old('is_document', $data->is_document ?? false) ? 'display:none;' : '' }}">
                                            <div class="form-group">
                                                <label for="video">Video</label>
                                                <input type="file" accept="video" name="video" id="video"
                                                    class="form-control">
                                            </div>
                                            <div class="form-group d-flex">
                                                <div class="single-image position-relative">
                                                    <button id="video" type="button"
                                                        class="btn btn-danger position-absolute "
                                                        style="display: none;border-radius:50%;padding: 5px; top: 3px; right:3px"><i
                                                            class="fa fa-close"></i></button>

                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="content">Select Course *</label>
                                                <select name="course_id" id="course" class="form-control">
                                                    <option value="">Select Course</option>
                                                    @foreach ($courses as $item)
                                                        <option value="{{ $item->id }}" {!! matchSelected($item->id, $selectedCourseId ?? '') !!}>
                                                            {{ $item->title }}
                                                        </option>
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

        const chapterDocumentToggle = document.getElementById('is_document');
        const chapterVideoField = document.getElementById('chapter-video-field');
        const chapterVideoInput = document.getElementById('video');

        function updateChapterDocumentFormat() {
            chapterVideoField.style.display = chapterDocumentToggle.checked ? 'none' : '';
            chapterVideoInput.disabled = chapterDocumentToggle.checked;
        }

        chapterDocumentToggle.addEventListener('change', updateChapterDocumentFormat);
        updateChapterDocumentFormat();

        function updateChapterDescriptionEditor() {
            if (chapterDocumentToggle.checked) {
                if (!tinymce.get('chapter-description')) {
                    tinymce.init({
                        selector: '#chapter-description',
                        height: 300,
                        menubar: true,
                        plugins: 'lists link table code',
                        toolbar: 'blocks | bold italic underline | bullist numlist | link table | undo redo | code',
                        block_formats: 'Paragraph=p;Heading 1=h1;Heading 2=h2;Heading 3=h3',
                    });
                }
            } else if (tinymce.get('chapter-description')) {
                tinymce.get('chapter-description').remove();
            }
        }

        window.addEventListener('load', updateChapterDescriptionEditor);
        chapterDocumentToggle.addEventListener('change', updateChapterDescriptionEditor);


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
