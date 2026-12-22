@extends('admin.layouts.app')

@section('content')
    <section id="number-tabs">
        <div class="row">
            {{-- @dd($data) --}}
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">{!! $form['heading'] !!}</h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <form method="POST" action="{!! $form['action'] !!}" class="number-tab-steps wizard-circle"
                                enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="id" value="{{ old('id', $data->id) }}">
                                <input type="hidden" name="_method" value="{!! $form['method'] !!}">

                                <fieldset>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="content">Select Quiz *</label>
                                                <select name="quiz_id" id="quiz" class="form-control" required>
                                                    @foreach ($quizes as $quiz)
                                                        <option value="{{ $quiz->id }}"
                                                            {{ $data->quiz_id == $quiz->id ? 'selected' : '' }}>
                                                            {{ $quiz->title }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('quiz_id')
                                                    <span class="text-danger">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>

                                <!-- Questions Section -->
                                {{-- <div id="questions-container">
                                    @forelse (old('questions', $data->questions ?? []) as $index => $question)
                                        <div class="question-item">
                                            <fieldset>
                                                <div class="row">
                                                    <div class="col-sm-6">
                                                        <div class="form-group">
                                                            <label for="question">Question *</label>
                                                            <input type="text"
                                                                name="questions[{{ $index }}][question]"
                                                                class="form-control"
                                                                value="{{ old('questions.' . $index . '.question', $question['question'] ?? '') }}"
                                                                required>
                                                            @error("questions.$index.question")
                                                                <span class="text-danger">{{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="form-group">
                                                            <label for="answer">Answer *</label>
                                                            <input type="text"
                                                                name="questions[{{ $index }}][answer]"
                                                                class="form-control"
                                                                value="{{ old('questions.' . $index . '.answer', $question['answer'] ?? '') }}"
                                                                required>
                                                            @error("questions.$index.answer")
                                                                <span class="text-danger">{{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                </div>
                                            </fieldset>

                                            <fieldset>
                                                <label for="options">Enter Options:</label>
                                                <div class="options-container">
                                                    @foreach (old("questions.$index.options", $question['options'] ?? []) as $optionIndex => $option)
                                                        <div class="option-item">
                                                            <input type="text"
                                                                name="questions[{{ $index }}][options][]"
                                                                class="form-control mb-1" value="{{ $option }}"
                                                                placeholder="Enter your Option">
                                                            @error("questions.$index.options.$optionIndex")
                                                                <span class="text-danger">{{ $message }}</span>
                                                            @enderror
                                                            <button type="button"
                                                                class="btn btn-danger remove-option-btn mb-1">
                                                                <i class="feather icon-x"></i>
                                                            </button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button type="button" class="btn btn-primary add-option-btn mb-2">Add
                                                    Option</button>
                                            </fieldset>

                                            <fieldset>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="marks">Marks *</label>
                                                            <input type="number"
                                                                name="questions[{{ $index }}][marks]"
                                                                class="form-control"
                                                                value="{{ old('questions.' . $index . '.marks', $question['marks'] ?? '') }}"
                                                                required>
                                                            @error("questions.$index.marks")
                                                                <span class="text-danger">{{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                </div>
                                            </fieldset>

                                            <button type="button" class="btn btn-danger remove-question-btn my-1">Remove
                                                Question</button>
                                        </div>
                                    @empty
                                        <div class="question-item">
                                            <!-- Default empty question template -->
                                            <fieldset>
                                                <div class="row">
                                                    <div class="col-sm-6">
                                                        <div class="form-group">
                                                            <label for="question">Question *</label>
                                                            <input type="text" name="questions[0][question]"
                                                                class="form-control" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="form-group">
                                                            <label for="answer">Answer *</label>
                                                            <input type="text" name="questions[0][answer]"
                                                                class="form-control" required>
                                                        </div>
                                                    </div>
                                                </div>
                                            </fieldset>

                                            <fieldset>
                                                <label for="options">Enter Options:</label>
                                                <div class="options-container">
                                                    <!-- Options will be added here dynamically -->
                                                </div>
                                                <button type="button" class="btn btn-primary add-option-btn mb-2">Add
                                                    Option</button>
                                            </fieldset>

                                            <fieldset>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="marks">Marks *</label>
                                                            <input type="number" name="questions[0][marks]"
                                                                class="form-control" required>
                                                        </div>
                                                    </div>
                                                </div>
                                            </fieldset>

                                            <button type="button" class="btn btn-danger remove-question-btn my-1">Remove
                                                Question</button>
                                        </div>
                                    @endforelse
                                </div> --}}

                                <div id="question-container">
                                    <div class="question-item">
                                        <fieldset>
                                            <div class="row">
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label for="question">Question *</label>
                                                        <input type="text" name="question" class="form-control"
                                                            value="{{ old('question', $data->question ?? '') }}" required>
                                                        @error('question')
                                                            <span class="text-danger">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label for="answer">Answer *</label>
                                                        <input type="text" name="answer" class="form-control"
                                                            value="{{ old('answer', $data->answerValue?->value) }}"
                                                            required>
                                                        @error('answer')
                                                            <span class="text-danger">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </fieldset>

                                        <fieldset>
                                            <label for="options">Enter Options:</label>
                                            <div class="options-container">
                                                @foreach ($data->options ?? [] as $optionIndex => $option)
                                                    <div class="option-item row">
                                                        <div class="col-md-10">
                                                            <input type="text" name="options[{{ $optionIndex }}]"
                                                                class="form-control mb-1" value="{{ $option['value'] }}"
                                                                placeholder="Enter your Option" required>
                                                            @error("options[{{ $optionIndex }}]")
                                                                <span class="text-danger">{{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                        <div class="col-md-2">
                                                            <button type="button"
                                                                class="btn-sm btn-danger remove-option-btn mb-1">
                                                                <i class="feather icon-x"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <button type="button" class="btn-sm btn-primary add-option-btn mb-2">Add
                                                Option</button>
                                        </fieldset>

                                        <fieldset>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="marks">Marks *</label>
                                                        <input type="number" name="marks" class="form-control"
                                                            value="{{ old('marks', $data->marks ?? '') }}" required>
                                                        @error('marks')
                                                            <span class="text-danger">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </fieldset>
                                    </div>
                                </div>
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

        // Initialize the question index based on existing questions
        let questionIndex = document.querySelectorAll('.question-item').length - 1;

        // Add a new option to a specific question
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('add-option-btn')) {
                const optionsContainer = event.target.previousElementSibling;
                const parentQuestion = event.target.closest('.question-item');
                const currentIndex = Array.from(document.querySelectorAll('.question-item')).indexOf(
                    parentQuestion);

                const options = parentQuestion.querySelectorAll('.option-item'); // Get current options

                if (options.length < 4) { // Only allow adding option if less than 4
                    const optionItem = document.createElement('div');
                    optionItem.classList.add('option-item');
                    optionItem.classList.add('row');
                    optionItem.innerHTML = `
                    <div class="col-md-10">
                        <input type="text" name="options[]" class="form-control mb-1" placeholder="Enter your Option">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn-sm btn-danger remove-option-btn mb-1"><i class="feather icon-x"></i></button>
                    </div>
            `;

                    optionsContainer.appendChild(optionItem);
                } else {
                    alert('You can only add up to 4 options.');
                }
            }
        });

        // Remove an option
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('remove-option-btn')) {
                const optionItem = event.target.closest('.option-item');
                optionItem.remove();
            }
        });

        // Remove a question
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('remove-question-btn')) {
                const questionItem = event.target.closest('.question-item');
                questionItem.remove();
                toggleRemoveButtons();
            }
        });

        // Toggle "Remove Question" button states
        function toggleRemoveButtons() {
            const questions = document.querySelectorAll('.question-item');
            const removeButtons = document.querySelectorAll('.remove-question-btn');

            if (questions.length === 1) {
                removeButtons.forEach(button => button.disabled = true);
            } else {
                removeButtons.forEach(button => button.disabled = false);
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleRemoveButtons();

            // Ensure the first question has one option field when the page loads
            const firstQuestion = document.querySelector('.question-item');
            if (firstQuestion) {
                const optionsContainer = firstQuestion.querySelector('.options-container');
                if (optionsContainer && optionsContainer.children.length === 0) {
                    // Add the first option to the first question
                    optionsContainer.innerHTML = `
                <div class="option-item row">
                    <div class="col-md-10">
                        <input type="text" name="options[]" class="form-control mb-1" placeholder="Enter your Option">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn-sm btn-danger remove-option-btn mb-1"><i class="feather icon-x"></i></button>
                    </div>
                </div>
            `;
                }
            }

            // Handle "old" values for dynamically created inputs
            document.querySelectorAll('.question-item').forEach((item, index) => {
                const questionInputs = item.querySelectorAll('input');
                questionInputs.forEach(input => {
                    const originalValue = document.querySelector(`[name="${input.name}"]`)?.value ||
                        '';
                    input.value = originalValue;
                });
            });
        });
    </script>
@endsection
