<?php

namespace Geoto\Laravel\Exceptions;

/** No API key configured: set GEOTO_API_KEY or call Geoto::withKey(). */
class MissingApiKeyException extends GeotoException {}
