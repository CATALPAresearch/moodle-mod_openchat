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

namespace mod_openchat\event;

/**
 * A chat message was classified by the help-seeking guardrail.
 *
 * other['classification'] is instrumental, executive or other.
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class helpseeking_classified extends \core\event\base {

    /**
     * Init.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'openchat';
    }

    /**
     * Name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_helpseeking_classified', 'mod_openchat');
    }

    /**
     * Description.
     *
     * @return string
     */
    public function get_description() {
        $class = $this->other['classification'] ?? '';
        return "The message of the user with id '{$this->userid}' in the openchat activity with course module id " .
            "'{$this->contextinstanceid}' was classified as '{$class}' help-seeking.";
    }

    /**
     * URL.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/openchat/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Validates the data.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['classification'])) {
            throw new \coding_exception('The \'classification\' value must be set in other.');
        }
    }

    /**
     * Object id mapping for restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'openchat', 'restore' => 'openchat'];
    }

    /**
     * Other mapping for restore.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
