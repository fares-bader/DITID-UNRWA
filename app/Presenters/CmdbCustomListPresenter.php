<?php

namespace App\Presenters;

class CmdbCustomListPresenter extends Presenter
{
    public function valuesPreview(): string
    {
        return implode(' · ', array_slice($this->model->values ?? [], 0, 5));
    }
}
