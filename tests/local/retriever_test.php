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
 * Tests for the passage retriever.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\aiplacement_coursetutor\local\retriever::class)]
final class retriever_test extends \basic_testcase {
    /**
     * Shortcut to build a fragment.
     *
     * @param string $title
     * @param string $text
     * @return fragment
     */
    private function fragment(string $title, string $text): fragment {
        return new fragment($title, $text, new url('/course/view.php', ['id' => 1]));
    }

    public function test_tokenize_folds_case_accents_plurals_and_stopwords(): void {
        $terms = (new retriever())->tokenize('¿Cuáles son las LEYES de la Constitución?');
        $this->assertSame(['ley', 'constitucion'], $terms);
    }

    public function test_most_relevant_passage_comes_first(): void {
        $fragments = [
            $this->fragment('Tema 1', 'La Constitución española de 1978 establece los derechos fundamentales.'),
            $this->fragment('Tema 2', 'El procedimiento administrativo común regula los plazos de recurso.'),
            $this->fragment('Tema 3', 'Los plazos de recurso de alzada son de un mes; el recurso de reposición también.'),
        ];

        $result = (new retriever())->search('¿Qué plazo tiene el recurso de alzada?', $fragments, 10000);

        $this->assertSame('Tema 3', $result[0]->title);
        $this->assertSame('Tema 2', $result[1]->title);
        $this->assertCount(2, $result);
    }

    public function test_title_terms_count(): void {
        $fragments = [
            $this->fragment('Contratos del sector público', 'Introducción general.'),
            $this->fragment('Otro tema', 'Texto sin relación.'),
        ];

        $result = (new retriever())->search('contratos', $fragments, 10000);

        $this->assertCount(1, $result);
        $this->assertSame('Contratos del sector público', $result[0]->title);
    }

    public function test_no_shared_terms_returns_nothing(): void {
        $fragments = [$this->fragment('Tema 1', 'Derecho administrativo.')];

        $this->assertSame([], (new retriever())->search('fotosíntesis', $fragments, 10000));
        $this->assertSame([], (new retriever())->search('¿y eso qué es?', $fragments, 10000));
    }

    public function test_long_fragments_are_split_with_overlap(): void {
        $words = [];
        for ($i = 0; $i < 400; $i++) {
            $words[] = 'palabra' . $i;
        }
        $fragment = $this->fragment('Largo', implode(' ', $words));

        $result = (new retriever(passagechars: 500, overlapchars: 100))->search('palabra399', [$fragment], 10000);

        $this->assertCount(1, $result);
        $this->assertLessThanOrEqual(500, \core_text::strlen($result[0]->text));
        $this->assertStringContainsString('palabra399', $result[0]->text);
        $this->assertSame('Largo', $result[0]->title);
    }

    public function test_budget_smaller_than_a_passage_still_returns_the_best_one(): void {
        $fragments = [$this->fragment('Tema 1', str_repeat('recurso de alzada ', 20))];

        $result = (new retriever())->search('alzada', $fragments, 50);

        $this->assertCount(1, $result);
        $this->assertSame(50, \core_text::strlen($result[0]->text));
    }

    public function test_character_budget_and_passage_limit(): void {
        $fragments = [];
        for ($i = 1; $i <= 10; $i++) {
            $fragments[] = $this->fragment("Tema $i", str_repeat('recurso ', 25));
        }

        $retriever = new retriever();
        $this->assertCount(3, $retriever->search('recurso', $fragments, 3 * 200));
        $this->assertCount(4, $retriever->search('recurso', $fragments, 10000, 4));
    }
}
