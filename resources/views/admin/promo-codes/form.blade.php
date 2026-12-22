@extends('admin.layouts.app')

@section('content')
    <section id="promo-code-form">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">{!! $form['heading'] !!}</h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body">
                            <form method="POST" action="{!! $form['action'] !!}">
                                @csrf
                                <input type="hidden" name="_method" value="{!! $form['method'] !!}">
                                <fieldset>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="code">Promo Code *</label>
                                                <input type="text" id="code" name="code" class="form-control"
                                                    value="{{ old('code', $data->code) }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="discount">Discount *</label>
                                                <input type="number" id="discount" name="discount" class="form-control"
                                                    value="{{ old('discount', $data->discount) }}" min="0"
                                                    step="0.01">
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="max_amount">Min Amount *</label>
                                                <input type="number" id="max_amount" name="max_amount" class="form-control"
                                                    value="{{ old('max_amount', $data->max_amount) }}" min="0"
                                                    step="0.01">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="type">Discount Type *</label>
                                                <select id="type" name="type" class="form-control">
                                                    <option value="fixed"
                                                        {{ old('type', $data->type) === 'fixed' ? 'selected' : '' }}>Fixed
                                                    </option>
                                                    <option value="percentage"
                                                        {{ old('type', $data->type) === 'percentage' ? 'selected' : '' }}>
                                                        Percentage</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="start_date">Start Date</label>
                                                <input type="date" id="start_date" name="start_date" class="form-control"
                                                    value="{{ old('start_date', $data->start_date) }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="end_date">End Date</label>
                                                <input type="date" id="end_date" name="end_date" class="form-control"
                                                    value="{{ old('end_date', $data->end_date) }}">
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="usage_limit">Usage Limit</label>
                                                <input type="number" id="usage_limit" name="usage_limit"
                                                    class="form-control"
                                                    value="{{ old('usage_limit', $data->usage_limit) }}" min="0">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="is_active">Status</label>
                                                <select id="is_active" name="is_active" class="form-control">
                                                    <option value="1"
                                                        {{ old('is_active', $data->is_active) ? 'selected' : '' }}>Active
                                                    </option>
                                                    <option value="0"
                                                        {{ !old('is_active', $data->is_active) ? 'selected' : '' }}>Inactive
                                                    </option>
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
