<?php declare(strict_types=1);

/**
 * Unit tests for CandidateIdentifierController class
 *
 * PHP Version 8
 *
 * @category Tests
 * @package  Test
 * @author   Jad El Hachem <jad.elhachem@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../php/libraries/IdentifierType.class.inc';
require_once __DIR__ . '/../../php/libraries/IdentifierTypeController.class.inc';
require_once __DIR__
. '/../../php/libraries/CandidateIdentifierController.class.inc';
require_once __DIR__
    . '/../../php/libraries/CandidateIdentifierGenerator.php';

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for CandidateIdentifierController class
 *
 * @category Tests
 * @package  Test
 * @author   Jad El Hachem <jad.elhachem@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
class CandidateIdentifierControllerTest extends TestCase
{
    protected $factory;
    protected $DB;
    protected $config;
    protected $identifierTypeController;
    protected $candidateIdentifierController;

    /**
     * This method is called before each test is executed.
     * Sets up fixtures: factory, config, database
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->factory = NDB_Factory::singleton();
        $this->factory->reset();
        $this->config = $this->factory->Config(CONFIG_XML);

        $this->DB = $this->factory->database();

        $this->DB->setFakeTableData(
            'candidate_identifier_types',
            [
                [
                    'CandidateIdentifierTypeID' => 1,
                    'Name'                      => 'TestID',
                    'Format'                    => '{SEQUENCE:4,FORMAT:numeric}',
                    'IsRequired'                => 1,
                    'IsUnique'                  => 1,
                    'AutoGenerate'              => 1,
                    'AllowMultiple'             => 0,
                    'permID'                    => null,
                ],
            ]
        );

        $this->DB->setFakeTableData(
            'candidate_identifier_types_project_rel',
            []
        );

        $this->DB->setFakeTableData(
            'candidate_identifiers',
            [
                [
                    'CandidateIdentifierID'     => 1,
                    'CandidateID'               => 1,
                    'CandidateIdentifierTypeID' => 1,
                    'Value'                     => '1234',
                    'DateAdded'                 => '2026-01-01 12:00:00',
                    'DateEdited'                => null,
                ],
            ]
        );

        $this->DB->setFakeTableData(
            'candidate',
            [
                [
                    'ID'                    => 1,
                    'RegistrationCenterID'  => 1,
                    'RegistrationProjectID' => 1,
                ],
                [
                    'ID'                    => 2,
                    'RegistrationCenterID'  => 1,
                    'RegistrationProjectID' => 1,
                ],
            ]
        );

        $this->DB->setFakeTableData(
            'psc',
            [
                [
                    'CenterID' => 1,
                    'Alias'    => 'MTL',
                ],
            ]
        );

        $this->DB->setFakeTableData(
            'Project',
            [
                [
                    'ProjectID' => 1,
                    'Name'      => 'Test Project',
                    'Alias'     => 'P1',
                ],
            ]
        );

        $this->identifierTypeController
            = new \LORIS\IdentifierTypeController(
                $this->DB
            );

        $this->candidateIdentifierController
            = new \LORIS\CandidateIdentifierController(
                $this->DB
            );
    }

    /**
     * Tests that a candidate identifier can be retrieved by ID
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::getCandidateIdentifierFromID
     */
    public function testGetCandidateIdentifierFromID(): void
    {
        $candidateIdentifier = $this->candidateIdentifierController
            ->getCandidateIdentifierFromID(1);

        $this->assertSame(
            1,
            $candidateIdentifier->candidateIdentifierID
        );
        $this->assertSame(1, $candidateIdentifier->candidateID);
        $this->assertSame('1234', $candidateIdentifier->value);

        $this->assertSame(
            1,
            $candidateIdentifier->type->candidateIdentifierTypeID
        );
        $this->assertSame('TestID', $candidateIdentifier->type->name);
        $this->assertSame(
            '{SEQUENCE:4,FORMAT:numeric}',
            $candidateIdentifier->type->format
        );
        $this->assertTrue($candidateIdentifier->type->isRequired);
        $this->assertTrue($candidateIdentifier->type->isUnique);
        $this->assertTrue($candidateIdentifier->type->autoGenerate);
        $this->assertFalse($candidateIdentifier->type->allowMultiple);
        $this->assertSame([], $candidateIdentifier->type->projects);
        $this->assertNull($candidateIdentifier->type->permissionID);

        $this->assertSame(
            '2026-01-01 12:00:00',
            $candidateIdentifier->dateAdded
        );
        $this->assertNull($candidateIdentifier->dateEdited);
    }

    /**
     * Tests that retrieving a nonexistent candidate identifier throws NotFound
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::getCandidateIdentifierFromID
     */
    public function testGetCandidateIdentifierFromIDNotFound(): void
    {
        $this->expectException(\NotFound::class);

        $this->candidateIdentifierController
            ->getCandidateIdentifierFromID(999);
    }

    /**
     * Tests that a candidate identifier can be created
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifier(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '5678',
            );

        $created = $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);

        $this->assertNotNull($created->candidateIdentifierID);
        $this->assertSame(2, $created->candidateID);
        $this->assertSame('5678', $created->value);
        $this->assertSame(
            1,
            $created->type->candidateIdentifierTypeID
        );
    }

    /**
     * Tests that multiple values cannot be created when they are not allowed
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifierMultipleNotAllowed(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 1,
                type: $identifierType,
                value: '5678',
            );

        $this->expectException(\InvalidArgumentException::class);

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that a unique value cannot be created for another candidate
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifierDuplicateValue(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '1234',
            );

        $this->expectException(\InvalidArgumentException::class);

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that a unique identifier value cannot be duplicated
     * for the same candidate when multiple values are allowed.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifierDuplicateValueSameCandidate(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            ['AllowMultiple' => 1],
            ['CandidateIdentifierTypeID' => 1]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 1,
                type: $identifierType,
                value: '1234',
            );

        $this->expectException(\InvalidArgumentException::class);

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that an invalid candidate identifier value cannot be created
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifierInvalidFormat(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '12AB',
            );

        $this->expectException(\InvalidArgumentException::class);

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests numeric identifier validation against configured bounds.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::validateIdentifierValue
     */
    public function testValidateIdentifierValueNumericBounds(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format' => '{RANDOM:10,FORMAT:numeric,'
                    . 'MIN:100000,MAX:4294967295}',
            ],
            ['CandidateIdentifierTypeID' => 1]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $cases = [
            ['99999', false],
            ['100000', true],
            ['300001', true],
            ['4294967295', true],
            ['4294967296', false],
            ['ABC123', false],
            ['', false],
        ];

        foreach ($cases as [$value, $expected]) {
            $this->assertSame(
                $expected,
                $this->candidateIdentifierController
                    ->validateIdentifierValue($identifierType, $value),
                "Unexpected validation result for '$value'"
            );
        }
    }

    /**
     * Tests that a manually entered identifier follows its format
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateManualCandidateIdentifier(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format'       => '{NUMERIC:4}',
                'AutoGenerate' => 0,
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '5678',
            );

        $created = $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);

        $this->assertSame('5678', $created->value);
        $this->assertFalse($created->type->autoGenerate);
    }

    /**
     * Tests that an invalid manually entered identifier is rejected
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateManualCandidateIdentifierInvalidFormat(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format'       => '{NUMERIC:4}',
                'AutoGenerate' => 0,
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '12AB',
            );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Identifier 'TestID' has an invalid structure. "
                . "Expected format: {NUMERIC:4}"
        );

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that site and project aliases are resolved in the identifier format
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifierWithAliases(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format' => '{SITE:ALIAS}-{PROJECT:ALIAS}-'
                    . '{SEQUENCE:4,FORMAT:numeric}',
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: 'MTL-P1-5678',
            );

        $created = $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);

        $this->assertSame('MTL-P1-5678', $created->value);
    }

    /**
     * Tests that an incorrect site alias is rejected
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifierWithInvalidAlias(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format' => '{SITE:ALIAS}-{PROJECT:ALIAS}-'
                    . '{SEQUENCE:4,FORMAT:numeric}',
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: 'TOR-P1-5678',
            );

        $this->expectException(\InvalidArgumentException::class);

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that a candidate identifier can be updated
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifier(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: 1,
                candidateID: 1,
                type: $identifierType,
                value: '5678',
            );

        $updated = $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);

        $this->assertSame(1, $updated->candidateIdentifierID);
        $this->assertSame(1, $updated->candidateID);
        $this->assertSame('5678', $updated->value);
        $this->assertSame(
            1,
            $updated->type->candidateIdentifierTypeID
        );
    }

    /**
     * Tests that an existing identifier cannot be moved to another candidate
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifierCannotChangeCandidate(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: 1,
                candidateID: 2,
                type: $identifierType,
                value: '5678',
            );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Cannot change the candidate or identifier type of an existing'
            . ' identifier'
        );

        $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that an existing identifier cannot change its type
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifierCannotChangeType(): void
    {
        $differentType = new \LORIS\IdentifierType(
            candidateIdentifierTypeID: 2,
            name: 'OtherID',
            format: '{SEQUENCE:4,FORMAT:numeric}',
            isRequired: false,
            isUnique: false,
            autoGenerate: false,
            allowMultiple: true,
        );

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: 1,
                candidateID: 1,
                type: $differentType,
                value: '5678',
            );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Cannot change the candidate or identifier type of an existing'
            . ' identifier'
        );

        $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that multiple values cannot be assigned when they are not allowed
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifierMultipleNotAllowed(): void
    {
        $this->DB->insert(
            'candidate_identifiers',
            [
                'CandidateID'               => 1,
                'CandidateIdentifierTypeID' => 1,
                'Value'                     => '5678',
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: 1,
                candidateID: 1,
                type: $identifierType,
                value: '1234',
            );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Candidate already has an identifier of this type'
        );

        $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that a unique value cannot be assigned to another candidate
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifierDuplicateValue(): void
    {
        $this->DB->insert(
            'candidate_identifiers',
            [
                'CandidateID'               => 2,
                'CandidateIdentifierTypeID' => 1,
                'Value'                     => '5678',
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: 1,
                candidateID: 1,
                type: $identifierType,
                value: '5678',
            );

        $this->expectException(\InvalidArgumentException::class);

        $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that a candidate identifier without an ID cannot be updated
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifierWithoutID(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 1,
                type: $identifierType,
                value: '5678',
            );

        $this->expectException(\InvalidArgumentException::class);

        $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that updating a nonexistent candidate identifier throws NotFound
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifierNotFound(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: 999,
                candidateID: 1,
                type: $identifierType,
                value: '5678',
            );

        $this->expectException(\NotFound::class);

        $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that an invalid candidate identifier value cannot be updated
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifierInvalidFormat(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: 1,
                candidateID: 1,
                type: $identifierType,
                value: '12AB',
            );

        $this->expectException(\InvalidArgumentException::class);

        $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that a candidate identifier can be deleted
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::deleteCandidateIdentifier
     */
    public function testDeleteCandidateIdentifier(): void
    {
        $this->candidateIdentifierController
            ->deleteCandidateIdentifier(1);

        $this->expectException(\NotFound::class);

        $this->candidateIdentifierController
            ->getCandidateIdentifierFromID(1);
    }

    /**
     * Tests that deleting a nonexistent candidate identifier throws NotFound
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::deleteCandidateIdentifier
     */
    public function testDeleteCandidateIdentifierNotFound(): void
    {
        $this->expectException(\NotFound::class);

        $this->candidateIdentifierController
            ->deleteCandidateIdentifier(999);
    }

    /**
     * Tests that a candidate identifier can be generated and created
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::generateCandidateIdentifier
     */
    public function testGenerateCandidateIdentifier(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $generated = $this->candidateIdentifierController
            ->generateCandidateIdentifier(
                2,
                $identifierType
            );

        $this->assertNotNull($generated->candidateIdentifierID);
        $this->assertSame(2, $generated->candidateID);
        $this->assertSame('1235', $generated->value);
        $this->assertSame(
            1,
            $generated->type->candidateIdentifierTypeID
        );
    }

    /**
     * Tests that an identifier cannot be generated when automatic generation
     * is disabled
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::generateCandidateIdentifier
     */
    public function testGenerateCandidateIdentifierAutoGenerateDisabled(): void
    {
        $identifierType = new \LORIS\IdentifierType(
            candidateIdentifierTypeID: 1,
            name: 'TestID',
            format: '{SEQUENCE:4,FORMAT:numeric}',
            isRequired: true,
            isUnique: true,
            autoGenerate: false,
            allowMultiple: false,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Identifier type is not configured for automatic generation'
        );

        $this->candidateIdentifierController
            ->generateCandidateIdentifier(
                2,
                $identifierType
            );
    }

    /**
     * Tests that all identifiers for a candidate can be retrieved
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::getCandidateIdentifiers
     */
    public function testGetCandidateIdentifiers(): void
    {
        $identifiers = $this->candidateIdentifierController
            ->getCandidateIdentifiers(1);

        $this->assertCount(1, $identifiers);
        $this->assertSame(
            1,
            $identifiers[0]->candidateIdentifierID
        );
        $this->assertSame(1, $identifiers[0]->candidateID);
        $this->assertSame('1234', $identifiers[0]->value);
        $this->assertSame(
            1,
            $identifiers[0]->type->candidateIdentifierTypeID
        );
    }

    /**
     * Tests that a padded identifier below the minimum cannot be created.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifierBelowMinimum(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format' => '{SEQUENCE:4,MIN:1000,MAX:2000,PADDING:0}',
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '0005',
            );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Identifier 'TestID' has an invalid structure."
        );

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that a padded identifier above the maximum cannot be created.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateCandidateIdentifierAboveMaximum(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format' => '{SEQUENCE:4,MIN:1000,MAX:2000,PADDING:0}',
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '9999',
            );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Identifier 'TestID' has an invalid structure."
        );

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that an unpadded identifier below the minimum cannot be created.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     */
    public function testCreateUnpaddedCandidateIdentifierBelowMinimum(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format' => '{SEQUENCE:4,MIN:1000,MAX:2000}',
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '5',
            );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Identifier 'TestID' has an invalid structure."
        );

        $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that an identifier cannot be updated to a value outside its range.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testUpdateCandidateIdentifierOutsideRange(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format' => '{SEQUENCE:4,MIN:1000,MAX:2000,PADDING:0}',
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: 1,
                candidateID: 1,
                type: $identifierType,
                value: '9999',
            );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Identifier 'TestID' has an invalid structure."
        );

        $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);
    }

    /**
     * Tests that the minimum and maximum identifier values are accepted.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::createCandidateIdentifier
     * @covers \LORIS\CandidateIdentifierController::updateCandidateIdentifier
     */
    public function testCandidateIdentifierRangeBoundaries(): void
    {
        $this->DB->update(
            'candidate_identifier_types',
            [
                'Format' => '{SEQUENCE:4,MIN:1000,MAX:2000,PADDING:0}',
            ],
            [
                'CandidateIdentifierTypeID' => 1,
            ]
        );

        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: null,
                candidateID: 2,
                type: $identifierType,
                value: '1000',
            );

        $created = $this->candidateIdentifierController
            ->createCandidateIdentifier($candidateIdentifier);

        $this->assertSame('1000', $created->value);

        $candidateIdentifier
            = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
                candidateIdentifierID: $created->candidateIdentifierID,
                candidateID: 2,
                type: $identifierType,
                value: '2000',
            );

        $updated = $this->candidateIdentifierController
            ->updateCandidateIdentifier($candidateIdentifier);

        $this->assertSame('2000', $updated->value);
    }

    /**
     * Tests that successful identifier generation commits its transaction.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::generateCandidateIdentifier
     */
    public function testGenerateCandidateIdentifierCommitsTransaction(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $this->assertFalse($this->DB->inTransaction());

        $generated = $this->candidateIdentifierController
            ->generateCandidateIdentifier(2, $identifierType);

        $this->assertFalse($this->DB->inTransaction());
        $this->assertSame('1235', $generated->value);

        $stored = $this->candidateIdentifierController
            ->getCandidateIdentifierFromID(
                $generated->candidateIdentifierID
            );

        $this->assertSame('1235', $stored->value);
        $this->assertSame(2, $stored->candidateID);
    }

    /**
     * Tests that generation preserves a caller-owned transaction.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::generateCandidateIdentifier
     */
    public function testGenerateCandidateIdentifierWithinTransaction(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $this->assertTrue($this->DB->beginTransaction());

        try {
            $generated = $this->candidateIdentifierController
                ->generateCandidateIdentifier(2, $identifierType);

            $this->assertSame('1235', $generated->value);
            $this->assertTrue($this->DB->inTransaction());

            $identifiers = $this->candidateIdentifierController
                ->getCandidateIdentifiers(2);

            $this->assertCount(1, $identifiers);
        } finally {
            if ($this->DB->inTransaction()) {
                $this->DB->rollBack();
            }
        }

        $this->assertFalse($this->DB->inTransaction());

        $identifiers = $this->candidateIdentifierController
            ->getCandidateIdentifiers(2);

        $this->assertCount(0, $identifiers);
    }

    /**
     * Tests that failed identifier generation rolls back its transaction.
     *
     * @return void
     * @covers \LORIS\CandidateIdentifierController::generateCandidateIdentifier
     */
    public function testGenerateCandidateIdentifierRollsBackTransaction(): void
    {
        $identifierType = $this->identifierTypeController
            ->getIdentifierTypeFromID(1);

        $this->assertFalse($this->DB->inTransaction());

        try {
            $this->candidateIdentifierController
                ->generateCandidateIdentifier(1, $identifierType);

            $this->fail('Generation should have failed.');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame(
                'Candidate already has an identifier of this type',
                $e->getMessage()
            );
        }

        $this->assertFalse($this->DB->inTransaction());

        $identifiers = $this->candidateIdentifierController
            ->getCandidateIdentifiers(1);

        $this->assertCount(1, $identifiers);
        $this->assertSame('1234', $identifiers[0]->value);
    }

    /**
     * Tears down the fixture and cleans up temporary tables.
     * This method is called after a test is executed.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $this->DB->run(
            'DROP TEMPORARY TABLE IF EXISTS candidate_identifiers'
        );
        $this->DB->run(
            'DROP TEMPORARY TABLE IF EXISTS '
                . 'candidate_identifier_types_project_rel'
        );
        $this->DB->run(
            'DROP TEMPORARY TABLE IF EXISTS candidate_identifier_types'
        );

        $this->DB->run(
            'DROP TEMPORARY TABLE IF EXISTS candidate'
        );
        $this->DB->run(
            'DROP TEMPORARY TABLE IF EXISTS psc'
        );
        $this->DB->run(
            'DROP TEMPORARY TABLE IF EXISTS Project'
        );

        $this->factory->reset();

        parent::tearDown();
    }
}
