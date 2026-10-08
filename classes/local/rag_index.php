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

namespace mod_openchat\local;

/**
 * Keeps the documents of an openchat instance in sync with the rag-webservice index.
 *
 * Every PDF in the instance's "attachment" file area is indexed as its own activity
 * (activity_type "activity_pdf", activity_id = Moodle file id), so that single documents can be
 * removed again and questions are answered from the documents of this activity only.
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rag_index {

    /** @var string Activity type under which openchat documents are indexed. */
    const ACTIVITY_TYPE = 'activity_pdf';

    /**
     * Identifier of this Moodle site in the rag-webservice index.
     *
     * @return string
     */
    public static function system_name(): string {
        global $SITE;
        return $SITE->shortname;
    }

    /**
     * Returns the documents of an openchat instance.
     *
     * @param \context_module $context
     * @param int $instanceid
     * @return \stored_file[]
     */
    public static function get_files(\context_module $context, int $instanceid): array {
        return get_file_storage()->get_area_files($context->id, 'mod_openchat', 'attachment', $instanceid, 'filename', false);
    }

    /**
     * Adds a stored file to the index.
     *
     * @param \stored_file $file
     * @param int $courseid
     */
    public static function add(\stored_file $file, int $courseid): void {
        service_client::rag()->post_multipart('documents/create_index', [
            ['name' => 'file', 'contents' => $file->get_content(), 'filename' => $file->get_filename()],
            ['name' => 'system', 'contents' => self::system_name()],
            ['name' => 'course_id', 'contents' => (string) $courseid],
            ['name' => 'activity_type', 'contents' => self::ACTIVITY_TYPE],
            ['name' => 'activity_id', 'contents' => (string) $file->get_id()],
            ['name' => 'activity_name', 'contents' => $file->get_filename()],
        ]);
    }

    /**
     * Removes a stored file from the index.
     *
     * @param int $fileid
     * @param int $courseid
     */
    public static function remove(int $fileid, int $courseid): void {
        service_client::rag()->post_json('documents/delete_index', [
            'system' => self::system_name(),
            'course_id' => $courseid,
            'activity_type' => self::ACTIVITY_TYPE,
            'activity_id' => $fileid,
        ]);
    }

    /**
     * Metadata filter that restricts a question to the documents of one openchat instance.
     *
     * @param \context_module $context
     * @param int $instanceid
     * @param int $courseid
     * @return array|null Null if the instance has no documents.
     */
    public static function filter(\context_module $context, int $instanceid, int $courseid): ?array {
        $fileids = array_map(fn(\stored_file $file) => (int) $file->get_id(), array_values(self::get_files($context, $instanceid)));
        if (!$fileids) {
            return null;
        }
        return [
            'system' => [self::system_name()],
            'courses' => [$courseid],
            self::ACTIVITY_TYPE => $fileids,
        ];
    }
}
