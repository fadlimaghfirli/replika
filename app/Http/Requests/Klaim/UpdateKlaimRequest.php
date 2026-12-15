<?php

namespace App\Http\Requests\Klaim;

use App\Http\Requests\IndonesianFormRequest;
use App\Models\Author;

class UpdateKlaimRequest extends IndonesianFormRequest
{
    public function authorize(): bool
    {
        $author = $this->route('author');

        return $author instanceof Author
            && $this->user()?->id === $author->user_id;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'status_klaim' => ['required', 'in:claimed,rejected'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status_klaim' => 'keputusan klaim',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'in' => 'Keputusan klaim harus berupa klaim atau penolakan.',
        ];
    }
}
