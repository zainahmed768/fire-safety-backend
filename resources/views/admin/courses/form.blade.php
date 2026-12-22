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
                                enctype="multipart/form-data" id="course-form">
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
                                                <input type="text" id="slug" name="slug"
                                                    value="{!! old('slug', $data->slug) !!}" readonly class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="course_img">Course Image</label>
                                                <input type="file" name="course_img" class="form-control">
                                                <input type="hidden" name="previous_course_img"
                                                    value="{{ $data->course_img }}" />
                                                @if (isset($data['course_img']) && $data['course_img'])
                                                    <div class="avatar mr-1 avatar-xl">
                                                        <img src="{{ $data['course_img'] }}" alt="Image"
                                                            title="Section One Image" class="img-responsive" />
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <div class="row">
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <label for="short_des">Short Description</label>
                                                <textarea type="text" name="short_des" maxlength="190" class="form-control">{{ old('short_des', $data->short_des) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <label for="description">Description</label>
                                                <textarea id="course-description" type="text" name="description" class="form-control">{{ old('description', $data->description) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <label for="requirements">Requirements</label>
                                                <textarea type="text" name="requirements" maxlength="500" class="form-control">{{ old('requirements', $data->requirements) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <label for="price">Price</label>
                                                <input type="text" id="price" name="price"
                                                    value="{!! old('price', $data->price) !!}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <div id="what-you-will-learn-section">
                                                    <label for="whatYouWillLearn">What You Will Learn:</label>

                                                    <!-- Container for dynamic inputs -->
                                                    <div id="whatYouWillLearnList">
                                                        @if (!empty(json_decode($data['what_you_will_learn'])))
                                                            <!-- Loop through existing values if they are available -->
                                                            @foreach (json_decode($data['what_you_will_learn']) as $index => $item)
                                                                <div id="whatYouWillLearnItem{{ $index }}"
                                                                    class="align-items-center mb-1">
                                                                    <input type="text" name="what_you_will_learn[]"
                                                                        value="{{ $item }}" class="form-control"
                                                                        placeholder="Enter what you will learn">
                                                                    <button type="button"
                                                                        class="btn btn-danger mr-1 mb-0 waves-effect waves-light"
                                                                        style="height: 45px;"
                                                                        onclick="removeItem({{ $index }})">Remove</button>
                                                                </div>
                                                            @endforeach
                                                        @else
                                                            <!-- Show one input field by default if no existing values are present -->
                                                            <div id="whatYouWillLearnItem0">
                                                                <input type="text" name="what_you_will_learn[]"
                                                                    class="form-control my-2"
                                                                    placeholder="Enter what you will learn">
                                                            </div>
                                                        @endif
                                                    </div>

                                                    <!-- Button to add new items -->
                                                    <button type="button"
                                                        class="btn btn-primary mr-1 mb-1 waves-effect waves-light"
                                                        onclick="addNewItem()">Add New Item</button>
                                                </div>

                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                                <fieldset class="mb-2">
                                    <div class="row">
                                        <div class="col-lg-12 mb-2">
                                            <label for="jobtitle">What this course includes</label>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <label>
                                                <input type="checkbox" name="course_includes[]"
                                                    value="22 hours on-demand video"
                                                    {{ in_array('22 hours on-demand video', json_decode($data['course_includes'] ?? '[]')) ? 'checked' : '' }}>
                                                22 hours on-demand video
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="course_includes[]"
                                                    value="Access on Mobile and TV"
                                                    {{ in_array('Access on Mobile and TV', json_decode($data['course_includes'] ?? '[]')) ? 'checked' : '' }}>
                                                Access on Mobile and TV
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="course_includes[]" value="16 Articles"
                                                    {{ in_array('16 Articles', json_decode($data['course_includes'] ?? '[]')) ? 'checked' : '' }}>
                                                16 Articles
                                            </label><br>
                                        </div>
                                        <div class="col-md-4">
                                            <label>
                                                <input type="checkbox" name="course_includes[]"
                                                    value="22 Written exercises"
                                                    {{ in_array('22 Written exercises', json_decode($data['course_includes'] ?? '[]')) ? 'checked' : '' }}>
                                                22 Written exercises
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="course_includes[]"
                                                    value="Full Lifetime Access"
                                                    {{ in_array('Full Lifetime Access', json_decode($data['course_includes'] ?? '[]')) ? 'checked' : '' }}>
                                                Full Lifetime Access
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="course_includes[]"
                                                    value="Certificate Of Completion"
                                                    {{ in_array('Certificate Of Completion', json_decode($data['course_includes'] ?? '[]')) ? 'checked' : '' }}>
                                                Certificate Of Completion
                                            </label><br>
                                        </div>
                                        <div class="col-md-4">
                                            <label>
                                                <input type="checkbox" name="course_includes[]"
                                                    value="Tutor: Jordan Gilbert"
                                                    {{ in_array('Tutor: Jordan Gilbert', json_decode($data['course_includes'] ?? '[]')) ? 'checked' : '' }}>
                                                Tutor: Jordan Gilbert
                                            </label><br>
                                            <label>
                                                <input type="checkbox" name="course_includes[]"
                                                    value="Last Update: 22 Jan 2024"
                                                    {{ in_array('Last Update: 22 Jan 2024', json_decode($data['course_includes'] ?? '[]')) ? 'checked' : '' }}>
                                                Last Update: 22 Jan 2024
                                            </label><br>
                                        </div>
                                    </div>

                                </fieldset>
                                <fieldset id="introductory-video-container">
                                    <div class="row">
                                        <div class="col-md-6" style="{{ old('is_document', $data->is_document ?? false) ? 'display:none;' : '' }}" id="introductory-video-column">
                                            {{-- <div class="form-group">
                                                <label for="video">Introductory Video</label>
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
                                            </div> --}}
                                            <div class="form-group">
                                                <label for="video">Introductory Video</label>
                                                <input type="file" id="video" name="video"
                                                    class="form-control">

                                                <!-- Video Upload Status -->
                                                <div id="video-upload-status" style="display: none; margin-top: 10px;">
                                                    <img src="{{ asset('loading-gif.gif') }}" alt="Uploading..."
                                                        width="30">
                                                    <p>Uploading...</p>
                                                </div>

                                                <!-- Hidden Field for Uploaded Video -->
                                                <input type="hidden" id="uploaded-video" name="introductory_video"
                                                    value="{{ $data->introductory_video ?? '' }}">

                                                <!-- Display Uploaded Video -->
                                                @if (!empty($data->introductory_video))
                                                    <video width="200" controls style="margin-top: 10px;">
                                                        <source
                                                            src="{{ asset('uploads/front/' . $data->introductory_video) }}"
                                                            type="video/mp4">
                                                        Your browser does not support the video tag.
                                                    </video>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="thumbnail">Thumbnail Image</label>
                                                <input type="file" name="thumbnail" class="form-control">
                                                <input type="hidden" name="previous_thumbnail"
                                                    value="{{ $data->thumbnail }}" />
                                                @if (isset($data['thumbnail']) && $data['thumbnail'])
                                                    <div class="avatar mr-1 avatar-xl">
                                                        <img src="{{ $data['thumbnail'] }}" alt="Image"
                                                            title="Section One Image" class="img-responsive" />
                                                    </div>
                                                @endif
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
                                    <button type="submit" id="submit"
                                        class="btn btn-primary mr-1 mb-1 waves-effect waves-light">Save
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
    <script>
        var submitBtn = document.getElementById('submit');
        const documentFormatToggle = document.getElementById('is_document');
        const introductoryVideoFieldset = document.getElementById('introductory-video-column');
        const introductoryVideoInput = document.getElementById('video');
        const uploadedVideoInput = document.getElementById('uploaded-video');

        function updateDocumentFormat() {
            const isDocument = documentFormatToggle.checked;
            introductoryVideoFieldset.style.display = isDocument ? 'none' : '';
            introductoryVideoInput.disabled = isDocument;
            uploadedVideoInput.disabled = isDocument;
        }

        documentFormatToggle.addEventListener('change', updateDocumentFormat);
        updateDocumentFormat();

        function updateCourseDescriptionEditor() {
            if (documentFormatToggle.checked) {
                if (!tinymce.get('course-description')) {
                    tinymce.init({
                        selector: '#course-description',
                        height: 300,
                        menubar: true,
                        plugins: 'lists link table code',
                        toolbar: 'blocks | bold italic underline | bullist numlist | link table | undo redo | code',
                        block_formats: 'Paragraph=p;Heading 1=h1;Heading 2=h2;Heading 3=h3',
                    });
                }
            } else if (tinymce.get('course-description')) {
                tinymce.get('course-description').remove();
            }
        }

        window.addEventListener('load', updateCourseDescriptionEditor);
        documentFormatToggle.addEventListener('change', updateCourseDescriptionEditor);

        document.getElementById('video').addEventListener('change', function() {
            const videoFile = this.files[0];
            if (!videoFile) return;

            const formData = new FormData();
            formData.append('video', videoFile);
            formData.append('_token', '{{ csrf_token() }}');

            const uploadStatus = document.getElementById('video-upload-status');
            uploadStatus.style.display = 'block';

            fetch('{{ route('admin.courses.upload-video') }}', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    uploadStatus.style.display = 'none';

                    if (data.success) {
                        document.getElementById('uploaded-video').value = data.filename;
                        alert('Video uploaded successfully!');

                    } else {
                        alert(data.message || 'Video upload failed!');
                    }
                })
                .catch(error => {
                    uploadStatus.style.display = 'none';
                    console.error('Error uploading video:', error);
                    alert('An error occurred during the upload.');
                });
        });

        // Form Submission
        document.getElementById('course-form').addEventListener('submit', function(event) {
            if (!documentFormatToggle.checked && !uploadedVideoInput.value) {
                event.preventDefault();
                alert('Please upload a video before submitting.');
            }
        });
    </script>
@endsection
