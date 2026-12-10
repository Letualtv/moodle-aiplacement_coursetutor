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
 * Finds the course passages most relevant to a question.
 *
 * Moodle's AI subsystem does not offer embeddings yet, so ranking is lexical: fragments are split
 * into overlapping passages and scored with Okapi BM25. Text is lower-cased, accents are removed
 * and common Spanish and English stop words are ignored, which is enough for course material
 * where questions tend to reuse the vocabulary of the syllabus.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class retriever {
    /** @var float BM25 term frequency saturation. */
    private const K1 = 1.2;

    /** @var float BM25 length normalisation. */
    private const B = 0.75;

    /** @var int Weight of title terms compared with body terms. */
    private const TITLE_WEIGHT = 2;

    /** @var string[] Words ignored when scoring. */
    private const STOPWORDS = [
        // Spanish.
        'a', 'al', 'algo', 'como', 'con', 'cual', 'cuales', 'cuando', 'de', 'del', 'donde', 'el', 'ella', 'en', 'entre',
        'es', 'esa', 'ese', 'eso', 'esta', 'este', 'esto', 'fue', 'ha', 'hay', 'la', 'las', 'le', 'les', 'lo', 'los',
        'mas', 'me', 'mi', 'muy', 'ni', 'no', 'nos', 'o', 'para', 'pero', 'por', 'porque', 'que', 'quien', 'se', 'ser',
        'si', 'sin', 'sobre', 'son', 'su', 'sus', 'tambien', 'te', 'tiene', 'un', 'una', 'uno', 'unos', 'unas', 'y', 'ya',
        // English.
        'about', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'can', 'do', 'does', 'for', 'from', 'how', 'in', 'is', 'it',
        'its', 'of', 'on', 'or', 'that', 'the', 'this', 'to', 'was', 'what', 'when', 'where', 'which', 'who', 'why',
        'with', 'you',
    ];

    /**
     * Create a retriever.
     *
     * @param int $passagechars Target passage length in characters.
     * @param int $overlapchars Characters shared between consecutive passages of a fragment.
     */
    public function __construct(
        /** @var int Target passage length in characters. */
        private readonly int $passagechars = 1200,
        /** @var int Overlap between consecutive passages. */
        private readonly int $overlapchars = 200,
    ) {
    }

    /**
     * Return the passages that best match a question, within a character budget.
     *
     * @param string $question The user's question.
     * @param fragment[] $fragments Course content the user can see.
     * @param int $maxchars Maximum total characters of the returned passages.
     * @param int $maxpassages Maximum number of passages.
     * @return fragment[] Passages ordered by relevance; only passages sharing a term with the question.
     */
    public function search(string $question, array $fragments, int $maxchars, int $maxpassages = 8): array {
        $queryterms = array_unique($this->tokenize($question));
        if (!$queryterms) {
            return [];
        }

        $passages = [];
        $docs = [];
        foreach ($fragments as $fragment) {
            foreach ($this->split($fragment) as $passage) {
                $passages[] = $passage;
                $terms = $this->tokenize($passage->text);
                foreach ($this->tokenize($passage->title) as $term) {
                    array_push($terms, ...array_fill(0, self::TITLE_WEIGHT, $term));
                }
                $docs[] = $terms;
            }
        }
        if (!$docs) {
            return [];
        }

        $scores = $this->bm25($queryterms, $docs);
        arsort($scores);

        $result = [];
        $used = 0;
        foreach ($scores as $index => $score) {
            if ($score <= 0 || count($result) >= $maxpassages) {
                break;
            }
            $passage = $passages[$index];
            $length = \core_text::strlen($passage->text);
            if ($used + $length > $maxchars) {
                if ($result) {
                    continue;
                }
                // Never return nothing just because the budget is smaller than a passage.
                $passage = new fragment($passage->title, \core_text::substr($passage->text, 0, $maxchars), $passage->url);
                $length = $maxchars;
            }
            $result[] = $passage;
            $used += $length;
        }
        return $result;
    }

    /**
     * Normalise text into scoring terms.
     *
     * @param string $text Any text.
     * @return string[] Terms in order of appearance, duplicates kept.
     */
    public function tokenize(string $text): array {
        $text = \core_text::specialtoascii(\core_text::strtolower($text));
        $words = preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $terms = [];
        foreach ($words as $word) {
            if (strlen($word) < 2 || in_array($word, self::STOPWORDS, true)) {
                continue;
            }
            $terms[] = $this->stem($word);
        }
        return $terms;
    }

    /**
     * Very light stemming: fold common plural endings so "leyes" matches "ley".
     *
     * @param string $word Lower-case ASCII word.
     * @return string
     */
    protected function stem(string $word): string {
        if (strlen($word) > 4 && str_ends_with($word, 'es')) {
            return substr($word, 0, -2);
        }
        if (strlen($word) > 3 && str_ends_with($word, 's')) {
            return substr($word, 0, -1);
        }
        return $word;
    }

    /**
     * Split a fragment into passages of roughly {@see $passagechars}, cutting at whitespace.
     *
     * @param fragment $fragment Fragment to split.
     * @return fragment[] Passages sharing the fragment's title and URL.
     */
    protected function split(fragment $fragment): array {
        $text = $fragment->text;
        $length = \core_text::strlen($text);
        if ($length <= $this->passagechars) {
            return [$fragment];
        }

        $passages = [];
        $start = 0;
        while ($start < $length) {
            $piece = \core_text::substr($text, $start, $this->passagechars);
            $end = $start + \core_text::strlen($piece);
            if ($end < $length) {
                $cut = strrpos($piece, ' ');
                if ($cut !== false && $cut > $this->passagechars / 2) {
                    $piece = substr($piece, 0, $cut);
                    $end = $start + \core_text::strlen($piece);
                }
            }
            $passages[] = new fragment($fragment->title, trim($piece), $fragment->url);
            if ($end >= $length) {
                break;
            }
            $start = max($start + 1, $end - $this->overlapchars);
        }
        return $passages;
    }

    /**
     * Score documents against query terms with Okapi BM25.
     *
     * @param string[] $queryterms Unique query terms.
     * @param string[][] $docs Terms of each document, by index.
     * @return float[] Score per document index.
     */
    protected function bm25(array $queryterms, array $docs): array {
        $count = count($docs);
        $avglength = array_sum(array_map('count', $docs)) / $count ?: 1;

        $docfreq = array_fill_keys($queryterms, 0);
        $termfreqs = [];
        foreach ($docs as $index => $terms) {
            $termfreqs[$index] = array_count_values($terms);
            foreach ($queryterms as $term) {
                if (isset($termfreqs[$index][$term])) {
                    $docfreq[$term]++;
                }
            }
        }

        $scores = [];
        foreach ($docs as $index => $terms) {
            $score = 0.0;
            $norm = self::K1 * (1 - self::B + self::B * count($terms) / $avglength);
            foreach ($queryterms as $term) {
                $tf = $termfreqs[$index][$term] ?? 0;
                if ($tf === 0) {
                    continue;
                }
                $idf = log(1 + ($count - $docfreq[$term] + 0.5) / ($docfreq[$term] + 0.5));
                $score += $idf * ($tf * (self::K1 + 1)) / ($tf + $norm);
            }
            $scores[$index] = $score;
        }
        return $scores;
    }
}
