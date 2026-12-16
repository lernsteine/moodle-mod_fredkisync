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
 * Names of knowledge bases created from Moodle.
 *
 * @package    mod_fredkisync
 * @copyright  2026 Ralf Hagemeister, LERNSTEINE <https://lernsteine.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_fredkisync\local;

/**
 * Builds the name and description of a knowledge base created for a course.
 *
 * Names look like "Course name ID-42_sync", so they are easy to spot in FredKI®
 * and never collide with knowledge bases created by FredKI® Kursdaten ("_auto").
 */
final class knowledge_base_name {
    /** @var int Maximum length of a knowledge base name in FredKI®. */
    const MAX_NAME_LENGTH = 150;

    /** @var int Maximum length of a knowledge base description in FredKI®. */
    const MAX_DESCRIPTION_LENGTH = 256;

    /**
     * Returns the plain course name without markup.
     *
     * @param \stdClass $course The course.
     * @return string
     */
    private static function course_name(\stdClass $course): string {
        $context = \context_course::instance($course->id);
        $name = format_string((string)$course->fullname, true, ['context' => $context, 'escape' => false]);
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)));
        return $name !== '' ? $name : (string)$course->shortname;
    }

    /**
     * Returns the name for a new knowledge base of a course.
     *
     * @param \stdClass $course The course.
     * @return string
     */
    public static function build(\stdClass $course): string {
        $suffix = ' ID-' . (int)$course->id . '_sync';
        $maxname = self::MAX_NAME_LENGTH - \core_text::strlen($suffix);
        $name = \core_text::substr(self::course_name($course), 0, $maxname);
        return trim($name) . $suffix;
    }

    /**
     * Returns the description for a new knowledge base of a course.
     *
     * @param \stdClass $course The course.
     * @return string
     */
    public static function description(\stdClass $course): string {
        global $CFG;
        $text = get_string('knowledgebasecreatedesc', 'mod_fredkisync', (object)[
            'course' => self::course_name($course),
            'id' => (int)$course->id,
            'site' => $CFG->wwwroot,
        ]);
        return \core_text::substr($text, 0, self::MAX_DESCRIPTION_LENGTH);
    }
}
