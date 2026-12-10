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
 * Strings for component aiplacement_coursetutor, language 'es'.
 *
 * @package    aiplacement_coursetutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['coursetutor:ask'] = 'Preguntar al tutor del curso';
$string['limitreached'] = 'Has llegado al límite de preguntas de hoy. Vuelve a intentarlo mañana.';
$string['maxcontextchars'] = 'Texto máximo del curso por pregunta';
$string['maxcontextchars_desc'] = 'Número máximo de caracteres del contenido del curso que se envían al proveedor de IA con cada pregunta. Un valor mayor da más contexto y cuesta más.';
$string['maxquestionsperday'] = 'Preguntas por usuario y día';
$string['maxquestionsperday_desc'] = 'Cuántas preguntas puede hacer cada usuario al día. 0 significa sin límite.';
$string['pluginname'] = 'Tutor del curso';
$string['privacy:metadata:core_ai'] = 'Las preguntas se envían al subsistema de IA, junto con el contenido del curso usado para responderlas.';
$string['privacy:metadata:log'] = 'Preguntas hechas al tutor del curso.';
$string['privacy:metadata:log:courseid'] = 'El curso en el que se hizo la pregunta.';
$string['privacy:metadata:log:mode'] = 'Cómo se respondió la pregunta.';
$string['privacy:metadata:log:question'] = 'La pregunta.';
$string['privacy:metadata:log:timecreated'] = 'Cuándo se hizo la pregunta.';
$string['privacy:metadata:log:userid'] = 'El usuario que hizo la pregunta.';
$string['tutordisabled'] = 'El tutor del curso no está activado en este sitio.';
