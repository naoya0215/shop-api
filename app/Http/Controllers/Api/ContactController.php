<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'category' => 'required|string|in:product,order,shipping,payment,return,technical,other',
            'message' => 'required|string|max:5000',
        ], [
            'name.required' => 'お名前は必須です',
            'email.required' => 'メールアドレスは必須です',
            'email.email' => '正しいメールアドレスを入力してください',
            'category.required' => 'お問い合わせの種類を選択してください',
            'message.required' => 'お問い合わせ内容は必須です',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $contact = Contact::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'category' => $request->category,
                'message' => $request->message,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'お問い合わせを送信しました。2営業日以内にご回答いたします。',
                'data' => [
                    'id' => $contact->id,
                    'created_at' => $contact->created_at->format('Y-m-d H:i:s'),
                ]
            ], 201);

        } catch (\Exception $e) {
            $e->getMessage();
            
            return response()->json([
                'success' => false,
                'message' => '送信中にエラーが発生しました。時間をおいて再度お試しください。'
            ], 500);
        }
    }
}