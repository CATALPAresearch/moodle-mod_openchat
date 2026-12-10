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
 * Optional didactic prompt modules that a teacher switches on per activity.
 *
 * - Help-seeking guardrail: the classification of JELAI (Valle Torre et al., AIED 2025). Each
 *   message is instrumental (wants to understand), executive (wants the solution) or other, and
 *   repeated executive requests are answered with escalating scaffolds instead of solutions.
 * - Socratic dialogue: guide only with questions, never hand out the solution.
 *
 * The texts are admin settings with the defaults below, so a site can adapt them without code.
 * They are placed in front of the teacher's own prompt template.
 *
 * @package    mod_openchat
 * @copyright  2026 Niels Seidel <niels.seidel@fernuni-hagen.de>, CATALPA, FernUniversität Hagen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prompt_modules {

    /** @var string[] Help-seeking classes the guardrail asks the model to name. */
    const HELPSEEKING_CLASSES = ['instrumental', 'executive', 'other'];

    /** @var string Pattern of the classification line the guardrail asks the model to start with. */
    const HELPSEEKING_TAG = '/\[\[\s*helpseeking\s*:\s*([a-z-]+)\s*\]\]\s*/i';

    /** @var string Default text of the help-seeking guardrail. */
    const DEFAULT_HELPSEEKING = <<<'PROMPT'
You are a tutor. Before you answer, classify the student's latest message as exactly one type:
- instrumental: the student wants to understand or learn how to do something themselves (a concept, a method, what an error means, why something happens).
- executive: the student wants the answer, the solution or the finished work done for them ("just give me the solution", "write it for me", "what is the answer to task 3").
- other: greetings, thanks, organisational or off-topic messages.

Start your reply with one line that names the type, exactly in this form: [[helpseeking:instrumental]], [[helpseeking:executive]] or [[helpseeking:other]]. This line is removed before the student sees the reply; never mention it.

How to answer:
- instrumental: explain the concept briefly and concretely, so the student can take the next step alone. Do not hand out a complete solution.
- executive: never give the solution. Look at the previous conversation and count the student's executive requests in a row, including this one:
  1. first executive request: give a hint towards the next step and gently invite the student to think about what they already know.
  2. second in a row: give a hint and name what makes a good help request (say what you tried, what you expected, and which part you do not understand).
  3. third or more in a row: rephrase the student's request as a good instrumental question ("You could ask: ...") and answer that question with a hint.
- If the student's previous request was executive and this one is instrumental, briefly acknowledge that this is an effective way to ask for help.
- other: answer briefly and friendly, and guide back to the task.
Answer in the language the student writes in.
PROMPT;

    /** @var string Default text of the Socratic dialogue. */
    const DEFAULT_SOCRATIC = <<<'PROMPT'
Lead a Socratic dialogue. Help the student reach their own answer by asking questions; never give the solution, finished code or a complete answer.
- Ask one question per turn, and keep it short.
- Start from what the student already knows or assumes; ask them to explain their reasoning.
- When an assumption is wrong or incomplete, ask a question or give a counterexample that lets them notice it themselves.
- Give a small hint only when the student is stuck after several attempts, and follow it with a question.
- When the student has reached an answer, ask them to summarise it in their own words and to say how they got there.
Answer in the language the student writes in.
PROMPT;

    /**
     * The text placed in front of the user prompt: the modules switched on, then the teacher's template.
     *
     * @param \stdClass $openchat The activity record.
     * @return string Empty if nothing applies.
     */
    public static function system_prompt(\stdClass $openchat): string {
        $parts = [];
        if (!empty($openchat->guardrail_helpseeking)) {
            $parts[] = self::text('prompt_helpseeking', self::DEFAULT_HELPSEEKING);
        }
        if (!empty($openchat->socratic)) {
            $parts[] = self::text('prompt_socratic', self::DEFAULT_SOCRATIC);
        }
        $template = trim((string) ($openchat->prompttemplate ?? ''));
        if ($template !== '') {
            $parts[] = $template;
        }
        return implode("\n\n", $parts);
    }

    /**
     * Removes the classification line from a reply.
     *
     * @param string $reply The model's reply; the tag is removed in place.
     * @return string|null The class, or null if the reply carries none or an unknown one.
     */
    public static function extract_helpseeking(string &$reply): ?string {
        $class = null;
        if (preg_match(self::HELPSEEKING_TAG, $reply, $match)) {
            $candidate = strtolower($match[1]);
            $class = in_array($candidate, self::HELPSEEKING_CLASSES, true) ? $candidate : null;
        }
        // Models sometimes repeat the tag; none of them may reach the student.
        $reply = trim(preg_replace(self::HELPSEEKING_TAG, '', $reply));
        return $class;
    }

    /**
     * An admin setting, or the default when it is empty.
     *
     * @param string $name
     * @param string $default
     * @return string
     */
    protected static function text(string $name, string $default): string {
        $value = trim((string) get_config('mod_openchat', $name));
        return $value !== '' ? $value : $default;
    }
}
