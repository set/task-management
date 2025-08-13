<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:pending,in_progress,completed',
            'assigned_user_id' => 'nullable|exists:users,id',
            'due_date' => 'nullable|date|after:today',
            'team_id' => 'required|exists:teams,id',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Görev başlığı zorunludur',
            'title.max' => 'Görev başlığı en fazla 255 karakter olabilir',
            'status.in' => 'Geçersiz durum değeri',
            'assigned_user_id.exists' => 'Atanan kullanıcı bulunamadı',
            'due_date.date' => 'Geçerli bir tarih giriniz',
            'due_date.after' => 'Son teslim tarihi bugünden sonra olmalıdır',
            'team_id.required' => 'Takım seçimi zorunludur',
            'team_id.exists' => 'Seçilen takım bulunamadı',
        ];
    }
}
