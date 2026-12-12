<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps;

use RuntimeException;

/**
 * A geocoder couldn't answer: the service is down, refused the key or the
 * request timed out. The message never carries the request's URL, which may
 * hold a key.
 */
class GeocodingFailed extends RuntimeException {}
