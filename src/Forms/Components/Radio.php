<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components;

use Happones\Kinetix\Data\FormFieldData;
use Happones\Kinetix\Forms\Components\Concerns\HasOptionCards;
use Illuminate\Database\Eloquent\Model;

class Radio extends Select
{
    use HasOptionCards;

    protected bool $isInline = false;

    protected function getType(): string
    {
        return 'radio';
    }

    /**
     * Lay the radio options out horizontally instead of stacked.
     */
    public function inline(bool $condition = true): static
    {
        $this->isInline = $condition;

        return $this;
    }

    public function toData(string $operation, ?Model $record = null): ?FormFieldData
    {
        $data = parent::toData($operation, $record);
        if ($data === null) {
            return null;
        }

        $data->isInline = $this->isInline;
        $this->applyOptionCards($data, $record);

        return $data;
    }
}
