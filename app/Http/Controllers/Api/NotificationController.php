<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class NotificationController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $getRecord = Notification::where('send_to', $request->user()->id)->with('user')->orderBy('created_at', 'DESC')->get();
            return $this->respond($getRecord, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
    public function read(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            Notification::where('id', $id)->update(['is_read' => 1]);
            DB::commit();
            return $this->respondSuccess('Notification Read Successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function readAll(Request $request)
    {
        try {
            DB::beginTransaction();
            Notification::where('user_id', $request->user()->id)->update(['is_read' => 1]);
            DB::commit();
            return $this->respondSuccess('Notification Read Successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondInternalError($e->getMessage());
        }
    }
}
