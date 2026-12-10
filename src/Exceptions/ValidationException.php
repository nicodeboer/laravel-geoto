<?php

namespace Geoto\Laravel\Exceptions;

/** 422: the request parameters were rejected. */
class ValidationException extends GeotoException
{
    /** @return array<string, list<string>> field => messages */
    public function errors(): array
    {
        $errors = $this->response?->json('errors');

        return is_array($errors) ? $errors : [];
    }
}
