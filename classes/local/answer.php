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

/**
 * Result of a question to the course tutor.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class answer {
    /** @var string The AI wrote an answer from the passages. */
    public const MODE_AI = 'ai';

    /** @var string No AI answer (no provider, provider error or not found); passages are returned to read. */
    public const MODE_SEARCH = 'search';

    /** @var string Nothing in the course matched the question. */
    public const MODE_NOSOURCES = 'nosources';

    /** @var string Logged while the question is being answered; stays if answering failed. */
    public const MODE_PENDING = 'pending';

    /**
     * Create an answer.
     *
     * @param string $mode One of the MODE_ constants.
     * @param string $text Answer text (Markdown) for MODE_AI, empty otherwise.
     * @param fragment[] $sources Passages used or suggested, numbered from 1 in this order.
     * @param int $remaining Questions left today, or {@see question_limiter::UNLIMITED}.
     */
    public function __construct(
        /** @var string Answer mode. */
        public readonly string $mode,
        /** @var string Answer text. */
        public readonly string $text,
        /** @var fragment[] Sources. */
        public readonly array $sources,
        /** @var int Remaining questions today. */
        public readonly int $remaining,
    ) {
    }
}
