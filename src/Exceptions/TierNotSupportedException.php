<?php

namespace Geoto\Laravel\Exceptions;

/** 403: this endpoint is not available for your key's tier (e.g. details on the free tier). */
class TierNotSupportedException extends GeotoException {}
