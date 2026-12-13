@qtype @qtype_musictheory @javascript
Feature: Teachers can create music theory questions in the question bank
  In order to use the music theory question types
  As a teacher
  I need to be able to create the different subtypes

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email |
      | teacher1 | Teacher | 1 | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format |
      | Course 1 | C1 | weeks |
    And the following "course enrolments" exist:
      | user | course | role |
      | teacher1 | C1 | editingteacher |
    And the following "activities" exist:
      | activity | name | course | idnumber |
      | qbank | Qbank 1 | C1 | qbank1 |
    And the following "question categories" exist:
      | contextlevel | reference | name |
      | Activity module | qbank1 | Test questions |
    And I am on the "Qbank 1" "core_question > question bank" page logged in as "teacher1"
    And I apply question bank filter "Category" with value "Test questions"

  Scenario: Create a note writing question
    When I add a music theory "note-write" question filling the form with:
      | Question name | Note writing question |
      | Question text | Write the following note |
    Then I should see "Note writing question"

  Scenario: Create an aural note identification question
    When I add a music theory "note-aural-identify" question filling the form with:
      | Question name | Note ear question |
      | Question text | Listen and identify the note |
    Then I should see "Note ear question"

  Scenario: Create an aural chord writing question
    When I add a music theory "chord-aural-write" question filling the form with:
      | Question name | Chord ear question |
      | Question text | Listen and notate the chord |
    Then I should see "Chord ear question"

  Scenario: Create a rhythm dictation question
    When I add a music theory "rhythm-write" question filling the form with:
      | Question name | Rhythm question |
      | Question text | Listen and notate the rhythm |
    Then I should see "Rhythm question"

  Scenario: Create a random melody dictation question
    When I add a music theory "melody-write-random" question filling the form with:
      | Question name | Melody question |
      | Question text | Listen and notate the melody |
    Then I should see "Melody question"

  Scenario: Create a chord progression dictation question
    When I add a music theory "chordprogression-write" question filling the form with:
      | Question name | Chord progression question |
      | Question text | Listen and notate the chord progression |
      | Chord progression | C4+E4+G4:q,F4+A4+C5:q,G4+B4+D5:q,C4+E4+G4:q |
    Then I should see "Chord progression question"
