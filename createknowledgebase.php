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
 * Creates a new, empty FredKI® knowledge base for the current course.
 *
 * The knowledge base is not connected to any agent. Connecting it is left to
 * FredKI® administrators, for example in FredKI® Commander.
 *
 * @package    mod_fredkisync
 * @copyright  2026 Ralf Hagemeister, LERNSTEINE <https://lernsteine.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_fredkisync\local\ajax_helper;
use mod_fredkisync\local\knowledge_base_name;

// The helper repeats the login, session key and capability checks for the course.
$courseid = required_param('courseid', PARAM_INT);
require_login($courseid);
$context = ajax_helper::require_course_access();
require_capability('mod/fredkisync:createknowledgebase', $context);

try {
    $course = get_course($courseid);
    $name = knowledge_base_name::build($course);
    $modelid = required_param('embeddingmodelid', PARAM_ALPHANUMEXT);
    $client = ajax_helper::client_from_request();

    // Clicking twice, or creating it again in a second activity, reuses the
    // knowledge base of this course instead of creating a duplicate.
    foreach ($client->list_knowledge_bases() as $item) {
        if ($item['name'] === $name) {
            ajax_helper::remember_knowledge_base($courseid, $item['id'], $item['name']);
            ajax_helper::send_json([
                'success' => true,
                'item' => $item,
                'existing' => true,
                'error' => '',
            ]);
        }
    }

    $models = array_column($client->list_embedding_models(), 'id');
    if (!in_array($modelid, $models, true)) {
        throw new moodle_exception('knowledgebasecreatefailed', 'mod_fredkisync');
    }

    $item = $client->create_knowledge_base($name, knowledge_base_name::description($course), $modelid);
    ajax_helper::remember_knowledge_base($courseid, $item['id'], $item['name']);
    ajax_helper::send_json([
        'success' => true,
        'item' => $item,
        'existing' => false,
        'error' => '',
    ]);
} catch (\Throwable $exception) {
    debugging('[mod_fredkisync] Knowledge-base creation failed: ' . get_class($exception), DEBUG_DEVELOPER);
    ajax_helper::send_json([
        'success' => false,
        'error' => get_string('knowledgebasecreatefailed', 'mod_fredkisync'),
    ], 400);
}
