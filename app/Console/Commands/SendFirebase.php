<?php

namespace App\Console\Commands;

use App\Models\Push;
use Illuminate\Console\Command;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;

class SendFirebase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-firebase';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $notifications = Push::join('users', 'pushs.user_id', 'users.id')
            ->select(
                'pushs.id',
                'pushs.title',
                'pushs.content',
                'users.device_token'
            )
            ->where('status', Push::STATUS_WAIT)
            ->orderBy('pushs.id', 'DESC')->get();
        if (!$notifications) {
            return null;
        }

        $firebaseService = new FirebaseService();
        foreach ($notifications as $notify) {
            $sendFCM = $firebaseService->sendFCM(
                $notify->content,
                $notify->device_token
            );
            if ($sendFCM) {
                DB::table('pushs')->where('id', $notify->id)
                    ->update([
                        'status' => Push::STATUS_DONE
                    ]);
                continue;
            }
            DB::table('pushs')->where('id', $notify->id)
                ->update([
                    'status' => Push::STATUS_FAIL
                ]);
        }
    }
}
