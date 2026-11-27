<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A 128-number face descriptor computed in the browser.
 * Only numbers are accepted, never an image.
 */
class FaceDescriptorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['required', 'numeric', 'between:-2,2'],
            'liveness' => ['required', 'accepted'],
        ];

        if ($this->routeIs('face.enroll.store')) {
            $rules['consent'] = ['required', 'accepted'];
            $rules['adult'] = ['required', 'accepted'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'descriptor.*' => 'No usable face reading was received. Try again with the face centered and well lit.',
            'liveness.accepted' => 'The blink check was not completed.',
            'consent.accepted' => 'The visitor must give consent before enrollment.',
            'adult.accepted' => 'Only adults (18+) may be enrolled.',
        ];
    }
}
