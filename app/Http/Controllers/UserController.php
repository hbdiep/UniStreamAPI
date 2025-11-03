<?php

namespace App\Http\Controllers;
use Carbon\Carbon;

use App\Models\Live;
use App\Models\User;
use App\Models\Push;
use App\Models\Follow;
use App\Helpers\Common;
use App\Helpers\ResponseApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\YoutubeLiveService;
use Illuminate\Support\Facades\Auth;
use App\Models\Comment;
use App\Services\GoogleSpreadSheetService;

class UserController extends Controller
{
    private $responseApi;

    public function __construct()
    {
        $this->responseApi = new ResponseApi();

    }
    public function index(Request $request)
    {
        $param = $request->all();
        $userId = Auth::id();
        $responseData = [];
        $responseData['my_live'] = Live::join('users', 'lives.streamer_id', 'users.id')
            ->select(
                'lives.id', 'users.name as streamer', 'users.avatar',
                'lives.thumbnail', 'lives.title', 'lives.time_start'
            )->where('lives.streamer_id', $userId)
            ->orderBy('lives.time_start', 'DESC')
            ->first();
        $responseData['my_live'] = Common::updateLiveInfo($responseData['my_live']);
        $responseData['list_live'] = Live::join('users', 'lives.streamer_id', 'users.id')
            ->select(
                'lives.id', 'users.name as streamer', 'users.avatar',
                'lives.thumbnail', 'lives.title', 'lives.time_start'
            )->where('lives.streamer_id', '<>', $userId)
            ->orderBy('lives.time_start', 'DESC')
            ->limit(config('const.live_limit'))
            ->get();
        foreach ($responseData['list_live'] as $live) {
            $live = Common::updateLiveInfo($live);
        }    
        return $this->responseApi->success($responseData);
    }
    /**
     * Controller method render Google Auth URL
     * 
     * @param \Illuminate\Http\Request $request
     * @return bool|string auth url
     */
    public function getGoogleLiveAuthURL(Request $request)
    {
        $youtubeLiveService = new YoutubeLiveService();
        //Response redirect url to client
        return $this->responseApi->success(
            $youtubeLiveService->redirectAuthGoogle() // Client using this url access and get code
        );
    }
    public function renderToken(Request $request) 
    {
        $param = $request->all();
        $streamerId = Auth::id();
        //Render token data
        $youtubeLiveService = new YoutubeLiveService();
        $liveTokenData = $youtubeLiveService->renderToken($param['code'], $streamerId);
        //Save token to DB
        try {
            DB::table('users')->where('id', $streamerId)->update([
                'google_token' => $liveTokenData['google_live_token']
            ]);
            return $this->responseApi->success($streamerId);
        } catch (\Exception $e) {
            Log::error($e);
            return $this->responseApi->InternalServerError();
        }
    }
    public function googleRegisterLive(Request $request) 
    {
        $param = $request->all();
        $fileName = '';
        //Check file thumbnail upload
        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $fileName = md5(date('Y-m-d h:i:s')) . '.' . $file->getClientOriginalExtension();
            //Save to public folder
            $file->move(public_path('uploads/thumbnails/'), $fileName);
        }
        //Query Google live token
        $googleLiveToken = User::select('google_token')->where('id', Auth::id())->first();
        if (is_null($googleLiveToken->google_token)) {
            return $this->responseApi->UnAuthorization();
        }
        $youtubeLiveService = new YoutubeLiveService();
        
        $liveSession = $youtubeLiveService->createLiveStream(
            $param['title'],
            $googleLiveToken->google_token
        );
        if ($liveSession == 'Token expired') {
            return $this->responseApi->UnAuthorization();
        }
        //Save to DB
        $live = new Live();
        $live->streamer_id = Auth::id();
        $live->title = $param['title'];
        $live->thumbnail = $fileName;
        $live->time_start = $param['start_time'];
        $live->time_end = Carbon::create($param['start_time'])->addHours(2);
        $live->stream_url = $liveSession['stream_url'];
        $live->stream_key = $liveSession['stream_key'];
        $live->watch_url = $liveSession['watch_url'];
        $live->embed_url = $liveSession['embed_url'];
        $live->save();
        //Create noti to all user follow me!
        //Get all user follow me
        $followMe = Follow::where('follow_id', Auth::id())
            ->select('user_id')->get();
        foreach ($followMe as $follow) {
            //Save to pushs table
            DB::table('pushs')->insert([
                'title' => $param['title'],
                'content' => Auth::user()->name . 'vừa tạo phiên live',
                'status' => Push::STATUS_WAIT,
                'user_id' => $follow->user_id,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ]);
        }  
        return $this->responseApi->success($live);
    }

    public function liveDetail(Request $request) {
        $param = $request->all();
        $currentLive = Live::join('users', 'lives.streamer_id', 'users.id')
            ->with('streamer', 'streamer.follows')
            ->select(
                'lives.id', 'users.name as streamer_name', 'users.avatar',
                'lives.thumbnail', 'lives.title', 'lives.time_start',
                'lives.watch_url', 'lives.embed_url', 'lives.stream_url',
                'lives.stream_key',
                'users.id', 'lives.streamer_id'
            )->where('lives.id', $param['live_id'])
            ->first();
        $isFollow = Follow::NOT_FOLLOW;
        if (!is_null($currentLive->streamer->follows)) {
            foreach ($currentLive->streamer->follows as $follow) {
                if ($follow->user_id == Auth::id()) {
                    $isFollow = Follow::FOLLOWED;
                }
            }
        } 
        //View my live has followed
        if ($currentLive->streamer_id == Auth::id()) {
            $isFollow = Follow::OWNER;
        }  
        $currentLive->follow  = $isFollow;
        unset($currentLive->streamer);   
        $listLive = Live::join('users', 'lives.streamer_id', 'users.id')
            ->select(
                'lives.id', 'users.name as streamer_name', 'users.avatar',
                'lives.thumbnail', 'lives.title', 'lives.time_start'
            )->where('lives.id', '<>', $param['live_id'])
            ->limit(config('recommendation_limit'))->get()
            ->map(function ($item) {
                return Common::updateLiveInfo($item);
            });
        $currentLive = Common::updateLiveInfo($currentLive);
        return $this->responseApi->success([
            'live'=>$currentLive,
            'list_live' => $listLive
        ]);
    }

    /**
     * 
     */
    public function follows(Request $request)
    {
        $param = $request->all();
        $userId = Auth::id();
        if ($param['type'] == 'follow') {
            //Follow and insert to table
            DB::table('follows')->insert([
                'user_id'=>$userId,
                'follow_id'=>$param['follow_id']
            ]);
        } else {
            //Unfollow and remove record in DB
            DB::table('follows')->where('user_id', $userId)
                ->where('follow_id', $param['follow_id'])
                ->delete();
        }
        return $this->responseApi->success();
    }
    /**
     * Controller method comment and response data to socket.io
     * 
     * @param \Illuminate\Http\Request $request
     * @return bool|string
     */

    public function comment(Request $request){
        $param = $request->all();
        $userId = Auth::id();
        //Insert to db
        $store = Comment::create([
            'user_id' => $userId,
            'comment' => $param['comment'],
            'live_id' => $param['live_id'],
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now()
        ]);
        //append data and send to cli
        $store->avatar = Auth::user()->avatar;
        $store->name = Auth::user()->name;
        $store->type = 'comment';
        $store->action = 'comment';
        return $this->responseApi->success($store);
    }
    /**
     * Controller method list comment  of live
     * 
     * @param \Illuminate\Http\Request $request
     * @return bool|string
     */

    public function comments(Request $request){
        $param = $request->all();
        $comments = Comment::join('users', 'comments.user_id', 'users.id')
            ->select(
                    'comments.id', 'comments.comment', 'users.avatar', 'users.name',
                    'comments.created_at', 'comments.updated_at', 'comments.live_id' 
            )->where('live_id', $param['live_id'])
            ->orderBy('created_at', 'ASC')
            ->get()->map(function($item) {
                $item->type ='comment';
                $item->action='comment';
                return $item;
            });
        return $this->responseApi->success($comments);    
    }
    public function reports(Request $request)
    {
        $param = $request->all();
        $googleSpreadSheetService = new GoogleSpreadSheetService();
        $report = $googleSpreadSheetService->writeSheet('reports', [
            "values" => [
                $param['live_id'],
                $param['report_content'],
            ]

        ]);
        return $this->responseApi->success($report);
    }
}
