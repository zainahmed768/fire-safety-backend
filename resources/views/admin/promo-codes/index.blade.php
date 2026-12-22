@extends('admin.layouts.app')

@section('content')
    <section id="column-selectors">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Promo Codes</h4>
                        <div class="float-end">
                            <a href="{{ route('admin.promo-codes.create') }}"
                                class="btn btn-primary btn waves-effect waves-light">Add Promo Code</a>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="card-body card-dashboard">
                            <div class="table-responsive">
                                <table class="table table-striped" id="datatable">
                                    <thead>
                                        <tr>
                                            <th>Code</th>
                                            <th>Discount</th>
                                            <th>Type</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Usage Limit</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($promoCodes as $promoCode)
                                            <tr>
                                                <td>{{ $promoCode->code }}</td>
                                                <td>
                                                    {{ $promoCode->type === 'percentage' ? $promoCode->discount . '%' : '$' . $promoCode->discount }}
                                                </td>
                                                <td>{{ ucfirst($promoCode->type) }}</td>
                                                <td>{{ $promoCode->start_date ? $promoCode->start_date : 'N/A' }}
                                                </td>
                                                <td>{{ $promoCode->end_date ? $promoCode->end_date : 'N/A' }}
                                                </td>
                                                <td>{{ $promoCode->usage_limit ?? 'Unlimited' }}</td>
                                                <td>
                                                    <small>
                                                        <span
                                                            class="badge badge-{{ $promoCode->is_active ? 'success' : 'danger' }}">
                                                            {{ $promoCode->is_active ? 'Active' : 'Inactive' }}
                                                        </span>
                                                    </small>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.promo-codes.edit', $promoCode->id) }}"
                                                        class="btn btn-info btn-sm waves-effect waves-light">
                                                        <i class="feather icon-edit"></i>
                                                    </a>

                                                    <button type="button"
                                                        class="btn btn-danger btn-sm waves-effect waves-light"
                                                        onclick="deleteConfirmation({{ $promoCode->id }})">
                                                        <i class="feather icon-trash"></i>
                                                    </button>

                                                    <form
                                                        action="{{ URL::route('admin.promo-codes.destroy', $promoCode->id) }}"
                                                        method="POST" id="deleteForm{{ $promoCode->id }}">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('footer-js')
    <script>
        $('#datatable').DataTable({
            "order": [
                [1, "asc"]
            ] // Sort by the second column (code) in ascending order
        });

        function deleteConfirmation(id) {
            if (confirm('Are you sure you want to delete this promo code?')) {
                document.getElementById('deleteForm' + id).submit();
            }
        }
    </script>
@endsection
