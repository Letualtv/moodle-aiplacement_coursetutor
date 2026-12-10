<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace aiplacement_coursetutor\local;

use core\url;

/**
 * A piece of course content the user is allowed to see, as plain text.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class fragment {
    /**
     * Create a fragment.
     *
     * @param string $title Human readable title, already formatted for display.
     * @param string $text Plain text content.
     * @param url $url Where the user can read the original content.
     */
    public function __construct(
        /** @var string Human readable title. */
        public readonly string $title,
        /** @var string Plain text content. */
        public readonly string $text,
        /** @var url Link to the original content. */
        public readonly url $url,
    ) {
    }
}
