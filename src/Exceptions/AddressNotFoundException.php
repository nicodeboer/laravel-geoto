<?php

namespace Geoto\Laravel\Exceptions;

/** 404: the address does not exist in the BAG, or nothing lies within the search radius. */
class AddressNotFoundException extends GeotoException {}
