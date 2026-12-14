<?php
/**
 * Container exception.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container;

use LogicException;

/**
 * Thrown for wiring mistakes. These are code bugs, not runtime conditions to recover from.
 */
final class ContainerException extends LogicException {
}
