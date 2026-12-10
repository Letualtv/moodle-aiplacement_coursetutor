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
use stdClass;

/**
 * Collects the text of a course that a given user can see.
 *
 * Visibility is delegated to {@see \course_modinfo} for that user, so hidden sections, hidden
 * activities and access restrictions are honoured the same way the course page honours them.
 *
 * Supported sources: section summaries, pages, labels, book chapters and the description of any
 * other activity that supports one. Files (PDF, documents) are not read.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content_extractor {
    /**
     * Create an extractor.
     *
     * @param \core\clock $clock Clock used for date-dependent visibility (assignment descriptions).
     */
    public function __construct(
        /** @var \core\clock Clock. */
        private readonly \core\clock $clock,
    ) {
    }

    /**
     * Extract the visible content of a course.
     *
     * @param stdClass|int $courseorid Course record or id.
     * @param int $userid User whose visibility rules apply.
     * @return fragment[] Fragments in course order. Empty texts are skipped.
     */
    public function extract(stdClass|int $courseorid, int $userid): array {
        $modinfo = get_fast_modinfo($courseorid, $userid);
        $fragments = [];

        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->uservisible) {
                continue;
            }
            $fragments[] = $this->section_fragment($section, $modinfo);

            $cms = [];
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if ($cm->uservisible && !$cm->deletioninprogress) {
                    $cms[] = $cm;
                }
            }
            foreach ($this->module_fragments($cms, $userid) as $fragment) {
                $fragments[] = $fragment;
            }
        }

        return array_values(array_filter($fragments, fn(?fragment $f) => $f !== null && $f->text !== ''));
    }

    /**
     * Build the fragment for a section summary.
     *
     * @param \section_info $section The section.
     * @param \course_modinfo $modinfo Course modinfo.
     * @return fragment|null
     */
    protected function section_fragment(\section_info $section, \course_modinfo $modinfo): ?fragment {
        if (trim((string) $section->summary) === '') {
            return null;
        }
        $context = \context_course::instance($modinfo->get_course_id());
        return new fragment(
            title: html_entity_decode(get_section_name($modinfo->get_course(), $section), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            text: $this->to_text($section->summary, (int) $section->summaryformat, $context),
            url: new url('/course/section.php', ['id' => $section->id]),
        );
    }

    /**
     * Build fragments for the given visible course modules.
     *
     * Instances are loaded with one query per module type.
     *
     * @param \cm_info[] $cms Visible course modules of one section.
     * @param int $userid User whose capabilities apply.
     * @return fragment[]
     */
    protected function module_fragments(array $cms, int $userid): array {
        global $DB;

        $bytype = [];
        foreach ($cms as $cm) {
            $bytype[$cm->modname][$cm->instance] = $cm;
        }

        $instances = [];
        foreach ($bytype as $modname => $modcms) {
            $fields = $this->instance_fields($modname);
            if ($fields === null) {
                continue;
            }
            $instances[$modname] = $DB->get_records_list($modname, 'id', array_keys($modcms), '', $fields);
        }

        $fragments = [];
        foreach ($cms as $cm) {
            $instance = $instances[$cm->modname][$cm->instance] ?? null;
            if ($instance === null) {
                continue;
            }
            foreach ($this->fragments_for_instance($cm, $instance, $userid) as $fragment) {
                $fragments[] = $fragment;
            }
        }
        return $fragments;
    }

    /**
     * Fields to load for a module type, or null if the module has nothing we can read.
     *
     * @param string $modname Module name.
     * @return string|null
     */
    protected function instance_fields(string $modname): ?string {
        if ($modname === 'page') {
            return 'id, intro, introformat, content, contentformat';
        }
        if ($modname === 'assign') {
            return 'id, intro, introformat, alwaysshowdescription, allowsubmissionsfromdate';
        }
        // Only modules that declare an intro; the default is false so a module without an intro
        // column cannot break extraction for the whole course.
        if (plugin_supports('mod', $modname, FEATURE_MOD_INTRO, false)) {
            return 'id, intro, introformat';
        }
        return null;
    }

    /**
     * Build the fragments of one activity.
     *
     * @param \cm_info $cm Course module.
     * @param stdClass $instance Activity record with the fields from {@see instance_fields()}.
     * @param int $userid User whose capabilities apply.
     * @return fragment[]
     */
    protected function fragments_for_instance(\cm_info $cm, stdClass $instance, int $userid): array {
        $context = $cm->context;
        $title = $cm->get_formatted_name(['escape' => false]);
        $url = $cm->url ?? new url('/course/view.php', ['id' => $cm->course], 'module-' . $cm->id);

        $fragments = [];
        $intro = $this->is_intro_visible($cm, $instance)
            ? $this->to_text((string) $instance->intro, (int) $instance->introformat, $context)
            : '';
        if ($cm->modname === 'page') {
            $content = $this->to_text((string) $instance->content, (int) $instance->contentformat, $context);
            $fragments[] = new fragment($title, trim($intro . "\n\n" . $content), $url);
        } else {
            $fragments[] = new fragment($title, $intro, $url);
        }

        if ($cm->modname === 'book') {
            foreach ($this->book_fragments($cm, $userid) as $fragment) {
                $fragments[] = $fragment;
            }
        }
        return $fragments;
    }

    /**
     * Whether the activity description is visible to students now.
     *
     * Assignments can hide their description until submissions open, as core does in
     * assign_get_coursemodule_info().
     *
     * @param \cm_info $cm Course module.
     * @param stdClass $instance Activity record.
     * @return bool
     */
    protected function is_intro_visible(\cm_info $cm, stdClass $instance): bool {
        if ($cm->modname !== 'assign' || !empty($instance->alwaysshowdescription)) {
            return true;
        }
        return $this->clock->time() > (int) $instance->allowsubmissionsfromdate;
    }

    /**
     * Build one fragment per book chapter the user can see.
     *
     * @param \cm_info $cm Book course module.
     * @param int $userid User whose capabilities apply.
     * @return fragment[]
     */
    protected function book_fragments(\cm_info $cm, int $userid): array {
        global $DB;

        $conditions = ['bookid' => $cm->instance];
        if (!has_capability('mod/book:viewhiddenchapters', $cm->context, $userid)) {
            $conditions['hidden'] = 0;
        }
        $chapters = $DB->get_records('book_chapters', $conditions, 'pagenum', 'id, title, content, contentformat');

        $fragments = [];
        foreach ($chapters as $chapter) {
            $fragments[] = new fragment(
                title: $cm->get_formatted_name(['escape' => false]) . ': '
                    . format_string($chapter->title, true, ['context' => $cm->context, 'escape' => false]),
                text: $this->to_text($chapter->content, (int) $chapter->contentformat, $cm->context),
                url: new url('/mod/book/view.php', ['id' => $cm->id, 'chapterid' => $chapter->id]),
            );
        }
        return $fragments;
    }

    /**
     * Convert stored rich text to normalised plain text.
     *
     * @param string $text Stored text.
     * @param int $format Text format constant.
     * @param \context $context Context used by filters.
     * @return string
     */
    protected function to_text(string $text, int $format, \context $context): string {
        if (trim($text) === '') {
            return '';
        }
        $html = format_text($text, $format, ['context' => $context, 'para' => false]);
        // Keep block boundaries as line breaks, then drop markup. html_to_text() is not used because
        // it rewrites emphasis (for example, bold becomes upper case), which would leak into excerpts.
        $html = preg_replace('~<(br|/p|/div|/li|/h[1-6]|/tr|/blockquote)\b[^>]*>~i', "$0\n", $html);
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/[ \t\x{00A0}]+/u', ' ', $plain);
        $plain = preg_replace('/ *\n */u', "\n", $plain);
        return trim(preg_replace('/\n{3,}/u', "\n\n", $plain));
    }
}
