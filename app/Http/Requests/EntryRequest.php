<?php

namespace App\Http\Requests;

use App\Enums\Medium;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isInterlude = $this->input('medium') === Medium::Interlude->value;
        $isOnTheGo = ! $isInterlude && $this->input('status') === 'started';

        return [
            'medium' => ['required', Rule::enum(Medium::class)],
            'title' => [$isInterlude ? 'nullable' : 'required_without:note', 'nullable', 'string', 'max:500'],
            'url' => ['nullable', 'url:http,https', 'max:2000'],
            'status' => ['nullable', Rule::in(['finished', 'started'])],
            'date' => [$isOnTheGo ? 'nullable' : 'required', 'date'],
            'date_is_approximate' => ['boolean'],
            'started_on' => $isOnTheGo
                ? ['required', 'date', 'before_or_equal:today']
                : ['nullable', 'date', 'before_or_equal:date'],
            'author' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'emoji' => ['nullable', 'string', 'max:16'],
            'abandoned' => ['boolean'],
            'starred' => ['boolean'],
            'quote' => ['nullable', 'string', 'max:20000'],
            'thought' => ['nullable', 'string', 'max:20000'],
            'body' => ['nullable', 'string', 'max:20000'],
            'image' => [$isInterlude && ! $this->route('entry') && ! $this->filled('body') ? 'required' : 'nullable', 'image', 'max:25600'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required_without' => 'Give it a title.',
            'image.required' => 'Pick an image, or paste an embed below.',
            'started_on.before_or_equal' => 'The start date has to be on or before the finish date.',
            'started_on.required' => 'When did you start it?',
            'date.required' => 'When did you finish it?',
        ];
    }
}
