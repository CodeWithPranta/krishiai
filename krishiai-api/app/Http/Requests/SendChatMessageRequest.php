<?php

namespace App\Http\Requests;

use App\PreferredLanguage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendChatMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message_text' => ['nullable', 'string', 'max:2000', 'required_without:image'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'language' => ['sometimes', Rule::enum(PreferredLanguage::class)],
            'session_id' => ['nullable', 'integer', 'exists:chat_sessions,id'],
            'guest_token' => ['nullable', 'string', 'min:8', 'max:64'],
        ];
    }
}
