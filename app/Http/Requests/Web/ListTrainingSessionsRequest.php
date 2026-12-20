<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\ListTrainingSessionsRequest as BaseListTrainingSessionsRequest;

class ListTrainingSessionsRequest extends BaseListTrainingSessionsRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'history_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
