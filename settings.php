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

/**
 * Admin settings for aiplacement_coursetutor.
 *
 * Included by \core\plugininfo\aiplacement::load_settings(), which provides $settings.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings->add(new admin_setting_configtext(
        'aiplacement_coursetutor/maxquestionsperday',
        new lang_string('maxquestionsperday', 'aiplacement_coursetutor'),
        new lang_string('maxquestionsperday_desc', 'aiplacement_coursetutor'),
        20,
        PARAM_INT,
    ));
    $settings->add(new admin_setting_configtext(
        'aiplacement_coursetutor/maxcontextchars',
        new lang_string('maxcontextchars', 'aiplacement_coursetutor'),
        new lang_string('maxcontextchars_desc', 'aiplacement_coursetutor'),
        6000,
        PARAM_INT,
    ));
}
