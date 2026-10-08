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
 * Documents of the document chat. Files are kept in Moodle and indexed in the rag-webservice.
 *
 * @package    mod_openchat
 * @copyright  2025 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . "/externallib.php");

use mod_openchat\local\rag_index;

/**
 * Document web services.
 */
class mod_openchat_documents extends external_api {

    /**
     * Parameters of document_upload.
     *
     * @return external_function_parameters
     */
    public static function document_upload_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'file' => new external_value(PARAM_RAW, 'Base64-encoded file content'),
            'filename' => new external_value(PARAM_FILE, 'Filename'),
            'mimetype' => new external_value(PARAM_RAW, 'MIME type', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Stores a PDF in the activity and adds it to the document index.
     *
     * @param int $cmid
     * @param string $base64file
     * @param string $filename
     * @param string $mimetype
     * @return array
     */
    public static function document_upload($cmid, $base64file, $filename, $mimetype = '') {
        $params = self::validate_parameters(self::document_upload_parameters(), [
            'cmid' => $cmid,
            'file' => $base64file,
            'filename' => $filename,
            'mimetype' => $mimetype,
        ]);
        $cm = get_coursemodule_from_id('openchat', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/openchat:upload', $context);

        $content = base64_decode($params['file'], true);
        if ($content === false || $content === '') {
            throw new invalid_parameter_exception('Failed to decode file content.');
        }
        $filename = clean_param($params['filename'], PARAM_FILE);
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'pdf') {
            throw new moodle_exception('onlypdf', 'mod_openchat');
        }

        $fs = get_file_storage();
        $filerecord = [
            'contextid' => $context->id,
            'component' => 'mod_openchat',
            'filearea'  => 'attachment',
            'itemid'    => $cm->instance,
            'filepath'  => '/',
            'filename'  => $filename,
        ];
        if ($fs->file_exists($context->id, 'mod_openchat', 'attachment', $cm->instance, '/', $filename)) {
            throw new moodle_exception('fileexists', 'mod_openchat', '', $filename);
        }
        $file = $fs->create_file_from_string($filerecord, $content);

        // Only keep the file if it could be indexed, otherwise it would be listed but never be used.
        try {
            rag_index::add($file, (int) $cm->course);
        } catch (Exception $e) {
            $file->delete();
            throw $e;
        }

        return ['success' => true, 'id' => (int) $file->get_id()];
    }

    /**
     * Return structure of document_upload.
     *
     * @return external_single_structure
     */
    public static function document_upload_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Upload success status'),
            'id' => new external_value(PARAM_INT, 'File id'),
        ]);
    }

    /**
     * Parameters of list_documents.
     *
     * @return external_function_parameters
     */
    public static function list_documents_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
        ]);
    }

    /**
     * Lists the documents of the activity.
     *
     * @param int $cmid
     * @return array
     */
    public static function list_documents($cmid) {
        $params = self::validate_parameters(self::list_documents_parameters(), ['cmid' => $cmid]);
        $cm = get_coursemodule_from_id('openchat', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/openchat:view', $context);

        $output = [];
        foreach (rag_index::get_files($context, (int) $cm->instance) as $file) {
            $output[] = [
                'id' => (int) $file->get_id(),
                'filename' => $file->get_filename(),
                'url' => moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    $file->get_component(),
                    $file->get_filearea(),
                    $file->get_itemid(),
                    $file->get_filepath(),
                    $file->get_filename()
                )->out(false),
            ];
        }
        return $output;
    }

    /**
     * Return structure of list_documents.
     *
     * @return external_multiple_structure
     */
    public static function list_documents_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'File id'),
                'filename' => new external_value(PARAM_FILE, 'Name of the file'),
                'url' => new external_value(PARAM_URL, 'Download URL'),
            ])
        );
    }

    /**
     * Parameters of delete_document.
     *
     * @return external_function_parameters
     */
    public static function delete_document_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'id' => new external_value(PARAM_INT, 'File id'),
        ]);
    }

    /**
     * Removes a document from the activity and from the index.
     *
     * @param int $cmid
     * @param int $id
     * @return array
     */
    public static function delete_document($cmid, $id) {
        $params = self::validate_parameters(self::delete_document_parameters(), ['cmid' => $cmid, 'id' => $id]);
        $cm = get_coursemodule_from_id('openchat', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/openchat:upload', $context);

        $files = rag_index::get_files($context, (int) $cm->instance);
        foreach ($files as $file) {
            if ((int) $file->get_id() !== $params['id']) {
                continue;
            }
            // Questions are filtered by the ids of the remaining files, so a failed index cleanup
            // only leaves unused chunks behind and must not block the deletion.
            try {
                rag_index::remove((int) $file->get_id(), (int) $cm->course);
            } catch (moodle_exception $e) {
                debugging('Could not remove document from the RAG index: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
            $file->delete();
            return ['success' => true];
        }
        return ['success' => false];
    }

    /**
     * Return structure of delete_document.
     *
     * @return external_single_structure
     */
    public static function delete_document_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'True if file was deleted'),
        ]);
    }
}
