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
 * Tests for the names of knowledge bases created from Moodle.
 *
 * @package    mod_fredkisync
 * @category   test
 * @copyright  2026 Ralf Hagemeister, LERNSTEINE <https://lernsteine.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_fredkisync;

use mod_fredkisync\local\knowledge_base_name;

/**
 * Tests for knowledge_base_name.
 *
 * @covers \mod_fredkisync\local\knowledge_base_name
 */
final class knowledge_base_name_test extends \advanced_testcase {
    /**
     * The name is the course name with the course ID and "_sync".
     */
    public function test_build(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Einführung <b>Projektarbeit</b>']);
        $this->assertSame('Einführung Projektarbeit ID-' . $course->id . '_sync', knowledge_base_name::build($course));
    }

    /**
     * Long course names are shortened, the ending stays.
     */
    public function test_build_long_name(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['fullname' => str_repeat('Ä', 300)]);
        $name = knowledge_base_name::build($course);
        $this->assertSame(knowledge_base_name::MAX_NAME_LENGTH, \core_text::strlen($name));
        $this->assertStringEndsWith(' ID-' . $course->id . '_sync', $name);
    }

    /**
     * The description names the course and the site and fits into FredKI®.
     */
    public function test_description(): void {
        global $CFG;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Testkurs']);
        $description = knowledge_base_name::description($course);
        $this->assertStringContainsString('Testkurs', $description);
        $this->assertStringContainsString('ID ' . $course->id, $description);
        $this->assertStringContainsString($CFG->wwwroot, $description);
        $this->assertLessThanOrEqual(knowledge_base_name::MAX_DESCRIPTION_LENGTH, \core_text::strlen($description));
    }
}
