<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Unit tests for the ABC notation importer.
 *
 * @package    qtype_musictheory
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_musictheory;

use Abc;
use advanced_testcase;


defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/rendererbase.php');
require_once($CFG->dirroot . '/question/type/musictheory/question.php');

/**
 * Unit tests for the ABC notation importer.
 *
 * @covers \Abc
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class abc_test extends advanced_testcase {
    /**
     * Beats to token mapping.
     */
    public function test_beats_to_token(): void {
        $this->assertEquals('w', Abc::beats_to_token(4));
        $this->assertEquals('h.', Abc::beats_to_token(3));
        $this->assertEquals('h', Abc::beats_to_token(2));
        $this->assertEquals('q.', Abc::beats_to_token(1.5));
        $this->assertEquals('q', Abc::beats_to_token(1));
        $this->assertEquals('e', Abc::beats_to_token(0.5));
        $this->assertNull(Abc::beats_to_token(0.3));
    }

    /**
     * ABC to rhythm tokens.
     */
    public function test_to_rhythm(): void {
        $this->assertEquals('q,q,h,rh', Abc::to_rhythm('L:1/4 C D E2 z2'));
        $this->assertEquals('q.,e', Abc::to_rhythm('L:1/4 C. D/2'));
        $this->assertEquals('q,q,q,q', Abc::to_rhythm('L:1/4 CDEF'));
        $this->assertNull(Abc::to_rhythm(''));

        // Tuplets: three eighths in the time of two.
        $this->assertEquals('e*2/3,e*2/3,e*2/3,h', Abc::to_rhythm('L:1/4 (3C/2 D/2 E/2 D2'));
    }

    /**
     * ABC to melody tokens.
     */
    public function test_to_melody(): void {
        $this->assertEquals('Cn4:q,Dn4:q,En4:h,R:h', Abc::to_melody('L:1/4 C D E2 z2'));
        $this->assertEquals('C#4:q,Cn5:q', Abc::to_melody('^C c'));
        $this->assertEquals('Bb4:q,Cn4:q', Abc::to_melody('_B =C'));
        $this->assertEquals('Cn4:q,Dn4:q,En4:q,Fn4:q', Abc::to_melody('CDEF'));
        $this->assertEquals(
            'Cn4:e*2/3,Dn4:e*2/3,En4:e*2/3,Fn4:h',
            Abc::to_melody('L:1/4 (3C/2 D/2 E/2 F2')
        );
    }

    /**
     * ABC to chord progression tokens.
     */
    public function test_to_progression(): void {
        $this->assertEquals(
            'Cn4+En4+Gn4:q,Fn4+An4+Cn5:h',
            Abc::to_progression('L:1/4 [CEG] [FAc]2')
        );
        $this->assertEquals('Cn4:q,Dn4:q,R:q', Abc::to_progression('L:1/4 C D z'));
        $this->assertNull(Abc::to_progression(''));
    }

    /**
     * Strict conversion rejects tokens that the non-strict parser would skip.
     */
    public function test_strict_conversion_rejects_unsupported_tokens(): void {
        $this->assertEquals('q,q,q,q', Abc::to_rhythm('L:1/4 C D E F', true));
        $this->assertNull(Abc::to_rhythm('L:1/4 C D X F', true));
        $this->assertNull(Abc::to_melody('C D E/3 F', true));
        $this->assertNull(Abc::to_melody('C? D E F', true));
        $this->assertNull(Abc::to_progression('[CEG] D/3 z F', true));
        $this->assertNull(Abc::to_progression('[CEG]? D E F', true));
    }
}
