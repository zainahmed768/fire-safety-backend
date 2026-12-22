<?php

namespace App\Http\Controllers\Api\Chat;

use App\Http\Controllers\Api\BaseController;
use App\Events\ChatEvent;
use App\Events\MessageEvent;
use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class ChatController extends BaseController
{

        public function store(Request $request)
        {
            try {
                DB::beginTransaction();
                $validator = $this->responseValidation($request->all(), [
                    'user_id' => 'required',
                    //                'attachment' => 'nullable|mimes:jpeg,png,jpg,webp,mp4,m4a,mp3,flv,MP4,MP3'
                ], []);
                if ($validator->fails()) {
                    return $this->respondBadRequest($validator->errors());
                }

                $checkUserExits = User::find($request->user_id);
                if (!$checkUserExits) {
                    return $this->respondBadRequest([], false, 'User Not Found');
                }

                if ($checkUserExits->id == $request->user()->id) {
                    return $this->respondBadRequest([], false, 'You Cant chat with your own account');
                }

                $checkIfChatExits = Chat::findIfChatExits($request->user()->id, $request->user_id, $request)->first();
                if (!$checkIfChatExits) {
                    $checkIfChatExits = Chat::creatChat($request->user()->id, $request->user_id);
                }

                $message = [
                    'chat_id' => $checkIfChatExits->id,
                    'receiver_id' => $request->user_id,
                    'sender_id' => $request->user()->id,
                    'type' => 'message',
                    'attachment' => null,
                    'attachment_type' => null,
                    'message' => $request->message,
                    'is_read_by_first_user' => '1'
                ];

                $createMessage = ChatMessage::create($message);

                if ($createMessage) {
                    DB::commit();
                    $checkIfChatExits->update([
                        'last_message_type' => 'message',
                        'last_message' => ($request->message) ? $request->message : null,
                        'last_message_date_time' => (!empty($createMessage->created_at)) ? $createMessage->created_at : null,
                        'last_message_sender_id' => (!empty($createMessage->sender_id)) ? $createMessage->sender_id : null,
                        'is_deleted_by' => null,
                    ]);
                    broadcast(new ChatEvent($checkIfChatExits, $createMessage, $checkIfChatExits->id,$request->user()))->toOthers();

                    $msg = $request->user()->first_name . ':';
                    $body = "sent you a message";
                    $screen = $request->message;
                    $this->notification(
                        $request->user()->id,
                        $createMessage->id,
                        'App\\Models\\ChatMessage',
                        $request->user_id,
                        'Messages',
                        $msg,
                        $body
                    );
                    //commenting it because firebase not implemented and sendMessage doesnt exists
                    // if (!empty($checkUserExits->device_id)) {
                    //     $this->sendMessage($checkUserExits->device_id, $msg, $body, $message);
                    // }
                    $insertRecord = User::find($request->input('user_id'));
                    broadcast(new MessageEvent($insertRecord, $request->input('user_id')))->toOthers();

                    return $this->respond($createMessage, [], true, 'Message Send');
                }
                return $this->respondInternalError(__('responseMessages.errorOccurred'));
            } catch (\Exception $e) {
                DB::rollBack();
                return $this->respondInternalError($e->getMessage());
            }
        }

        public function index(Request $request)
        {
            try {
                $getChatData = Chat::where(function ($query) use ($request) {
                    $query->where('is_deleted_by', '!=', $request->user()->id)
                        ->orWhereNull('is_deleted_by');
                })
                    // ->whereHas('messages', function ($query) {
                    //     $query->orderBY('created_at', 'DESC');
                    // })
                    ->where(function ($query) use ($request) {
                        $query->where('first_user_id', $request->user()->id)
                            ->orWhere('second_user_id', $request->user()->id);
                    })
                    ->orderBy('last_message_date_time', 'DESC')
                    ->paginate(20)->makeVisible(['unread']);
                foreach ($getChatData as $kk => $vv) {
                    if ($request->user()->id == $vv->first_user_id) {
                        $getChatData[$kk]->talking_to = User::find($vv->second_user_id);
                    } elseif ($request->user()->id == $vv->second_user_id) {
                        $getChatData[$kk]->talking_to = User::find($vv->first_user_id);
                    }
                }
                return $this->respond($getChatData, [], true, 'Success');
            } catch (\Exception $e) {
                return $this->respondInternalError($e->getMessage());
            }
        }

        public function unreadChats(Request $request)
        {
            try {
                $getChatData = Chat::where(function ($query) use ($request) {
                    $query->where('first_user_id', $request->user()->id)
                        ->whereHas('messages', function ($query) use ($request) {
                            $query->where(function ($query) use ($request) {
                                $query->where('is_read_by_first_user', '0');
                            });
                        });
                })->orWhere(function ($query) use ($request) {
                    $query->where('second_user_id', $request->user()->id)
                        ->whereHas('messages', function ($query) use ($request) {
                            $query->where(function ($query) use ($request) {
                                $query->where('is_read_by_second_user', '0');
                            });
                        });
                })
                    // ->withCount('unreadChat as unread_chats')
                    ->where(function ($query) use ($request) {
                        $query->where('is_deleted_by', '!=', $request->user()->id)
                            ->orWhereNull('is_deleted_by');
                    })
                    ->orderBy('last_message_date_time', 'DESC')
                    ->paginate(10)->appends(['unread']);
                return $this->respond($getChatData, [], true, 'Success');
                // foreach ($getChatData as $kk => $vv) {
                //     if ($request->user()->id == $vv->first_user_id) {
                //         $getChatData[$kk]->talking_to = User::find($vv->second_user_id);
                //     } elseif ($request->user()->id == $vv->second_user_id) {
                //         $getChatData[$kk]->talking_to = User::find($vv->first_user_id);
                //     }
                // }
                // if (count($getChatData) > 0 && !empty($getChatData)) {
                //     return $this->respond($getChatData, [], true, __('responseMessages.dataRetrieved'));
                // }
            } catch (\Exception $e) {
                return $this->respondInternalError($e->getMessage());
            }
        }

    public function updateReadStatus(Request $request)
    {
        try {
            $validator = $this->responseValidation($request->all(), [
                'chat_id' => 'required'
            ], []);
            if ($validator->fails()) {
                return $this->respondBadRequest($validator->errors());
            }
            $chat = Chat::find($request->chat_id);
            if (!$chat)
                return $this->respondBadRequest([], false, 'Chat Not Found');

            $fieldToUpdate = '';
            if ($chat->first_user_id == $request->user()->id) {
                $fieldToUpdate = 'is_read_by_first_user';
            } elseif ($chat->second_user_id == $request->user()->id) {
                $fieldToUpdate = 'is_read_by_second_user';
            }

            ChatMessage::where('chat_id', $request->chat_id)->where('receiver_id', $request->user()->id)->update(['is_read_by_second_user' => true]);

            return $this->respondSuccess('Read Status Updated');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    // public function deleteChat(Request $request)
    // {
    //     try {
    //         DB::beginTransaction();

    //         $validator = $this->responseValidation($request->all(), [
    //             'chat_id' => 'required'
    //         ],[]);
    //         if ($validator->fails()) {
    //             return $this->respondBadRequest($validator->errors());
    //         }
    //         $chat = Chat::find($request->chat_id);
    //         if (!$chat)
    //             return $this->respondBadRequest([], false, __('responseMessages.dataNotFound'));

    //         $fieldToUpdate = '';
    //         if ($chat->first_user_id == $request->user()->id) {
    //             $fieldToUpdate = 'is_read_by_first_user';
    //         } elseif ($chat->second_user_id == $request->user()->id) {
    //             $fieldToUpdate = 'is_read_by_second_user';
    //         }

    //         ChatMessage::where('chat_id', $request->chat_id)->update([$fieldToUpdate => true]);
    //         DB::commit();
    //         return $this->respondSuccess(__('responseMessages.chat_update'));
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return $this->respondInternalError($e->getMessage());
    //     }
    // }

    public function deleteMessage(Request $request)
    {
        try {
            $validator = $this->responseValidation($request->all(), [
                'message_id' => 'required'
            ], []);
            if ($validator->fails()) {
                return $this->respondBadRequest($validator->errors());
            }
            $message = ChatMessage::find($request->message_id);
            if (!$message)
                return $this->respondBadRequest([], false, 'Message Not Found');

            $fieldToUpdate = '';
            if ($message->sender_id == $request->user()->id) {
                $fieldToUpdate = 'is_deleted_by_first_user';
            } elseif ($message->receiver_id == $request->user()->id) {
                $fieldToUpdate = 'is_deleted_by_second_user';
            } else {
                return $this->respondSuccess('Invalid User');
            }

            $message->update([$fieldToUpdate => true]);
            return $this->respondSuccess('Message Deleted');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }

    public function showSingleChat(Request $request)
    {
        try {
            $validator = $this->responseValidation($request->all(), [
                'chat_id' => 'required|numeric'
            ], []);

            if ($validator->fails()) {
                return $this->respondBadRequest($validator->errors());
            }
            $user = $request->user();
            $chat = Chat::findOrFail($request->chat_id);
            $fieldToCheck = "";
            if ($chat->first_user_id == $user->id) {
                $fieldToCheck = "is_deleted_by_first_user";
            } elseif ($chat->second_user_id == $user->id) {
                $fieldToCheck = "is_deleted_by_second_user";
            }
            $messages = ChatMessage::with('sender')->where('chat_id', '=', $chat->id)
                //                ->where(function ($q) use ($fieldToCheck) {
                //                    $q->where($fieldToCheck, '=', null)->orWhere($fieldToCheck, '=', false)->orWhere($fieldToCheck, '=', '');
                //                })
                ->orderBy("created_at", "DESC")
                ->paginate(20);
            return $this->respond($messages, [], true, 'Success');
        } catch (\Exception $e) {
            return $this->respondInternalError($e->getMessage());
        }
    }
}
