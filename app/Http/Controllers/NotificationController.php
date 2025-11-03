<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Push;
use App\Helpers\Common;
use App\Helpers\ResponseApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class NotificationController extends Controller
{
    private $responseApi;

    public function __construct()
    {
        $this->responseApi = new ResponseApi();

    }
    
    public function listNotification (Request $request)
    {
        $param = $request->all();
        $push = Push::select(
            'id', 'title', 'content', 'status', 'user_id', 'created_at'
        )->where('user_id', Auth::user()->id)
        ->orderBy('created_at', 'DESC')
        ->skip($param['offset'])->take($param['limit'])
        ->get()->map(function ($noti) {
            $noti->time_ago = Common::parseTimeAgo($noti->created_at);
            return $noti;
        });
        return $this->responseApi->success($push);
    }

    public function setDeviceToken (Request $request)
    {
        $param = $request->all();
        $user = Auth::user();
        $user->update([
            'device_token' => $param['fcmToken']
        ]);
        return $this->responseApi->success($user);
    }


}
