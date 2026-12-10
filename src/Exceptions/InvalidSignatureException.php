<?php

namespace Geoto\Laravel\Exceptions;

/** A webhook request whose Geoto-Signature is missing, wrong or too old. */
class InvalidSignatureException extends GeotoException {}
