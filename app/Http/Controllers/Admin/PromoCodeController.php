<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;

class PromoCodeController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth:admin');
    }
    public function index()
    {
        $promoCodes = PromoCode::all();
        return view('admin.promo-codes.index', compact('promoCodes'));
    }

    public function create()
    {
        $form = [
            'type' => 'create',
            'heading' => 'Add Promo Code',
            'method' => 'POST',
            'action' => route('admin.promo-codes.store'),
            'cancel_url' => route('admin.promo-codes.index'),
        ];
        $data = new PromoCode();
        return view('admin.promo-codes.form', compact('form', 'data'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|unique:promo_codes,code',
            'discount' => 'required|numeric|min:0',
            'max_amount' => 'required|numeric|min:0',
            'type' => 'required|in:percentage,fixed',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'usage_limit' => 'nullable|integer|min:0',
            'is_active' => 'required',
        ]);

        if ($validated['max_amount'] < $validated['discount']) {
            return redirect()->back()->with('error', 'Max amount should be greater than or equal to discount amount!');
        }

        PromoCode::create($validated);
        return redirect()->route('admin.promo-codes.index')->with('success', 'Promo code added successfully!');
    }

    public function edit(PromoCode $promoCode)
    {
        $form = [
            'type' => 'edit',
            'heading' => 'Edit Promo Code',
            'method' => 'PUT',
            'action' => route('admin.promo-codes.update', $promoCode->id),
            'cancel_url' => route('admin.promo-codes.index'),
        ];
        $data = $promoCode;
        return view('admin.promo-codes.form', compact('form', 'data'));
    }

    public function update(Request $request, PromoCode $promoCode)
    {
        $validated = $request->validate([
            'code' => 'required|unique:promo_codes,code,' . $promoCode->id,
            'discount' => 'required|numeric|min:0',
            'max_amount' => 'required|numeric|min:0',
            'type' => 'required|in:percentage,fixed',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'usage_limit' => 'nullable|integer|min:0',
            'is_active' => 'nullable',
        ]);

        if ($validated['max_amount'] < $validated['discount']) {
            return redirect()->back()->with('error', 'Max amount should be greater than or equal to discount amount!');
        }

        $promoCode->update($validated);
        return redirect()->route('admin.promo-codes.index')->with('success', 'Promo code updated successfully!');
    }

    public function destroy(PromoCode $promoCode)
    {
        $promoCode->delete();
        return redirect()->route('admin.promo-codes.index')->with('success', 'Promo code deleted successfully!');
    }
}
