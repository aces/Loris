<?php declare(strict_types=1);

/**
 * Unit test for NDB_BVL_Instrument class
 *
 * PHP Version 8
 *
 * @category Tests
 * @package  Main
 * @author   Dave MacFarlane <david.macfarlane2@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
namespace Loris\Tests;
use \LORIS\Data\Scope;
use \LORIS\Data\Cardinality;
set_include_path(get_include_path().":" .  __DIR__  . "/../../php/libraries:");
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../modules/instruments/php/dictionaryitem.class.inc';
require_once __DIR__ . '/../../php/libraries/NDB_BVL_Instrument.class.inc';
require_once 'Smarty_hook.class.inc';
require_once 'NDB_Config.class.inc';
require_once 'SessionID.php';
/**
 * Unit test for NDB_BVL_Instrument class
 *
 * PHP Version 8
 *
 * @category Tests
 * @package  Main
 * @author   Dave MacFarlane <david.macfarlane2@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
class NDB_BVL_Instrument_Test extends TestCase
{
    /**
     * The instrument (or instrument mock) being tested.
     *
     * @var \NDB_BVL_Instrument
     *      | \PHPUnit\Framework\MockObject\MockObject&\NDB_BVL_Instrument
     */
    private $_instrument;

    private $_factory;
    private $_mockConfig;

    /**
     * Mock for testing database calls
     *
     * @var \Database | \PHPUnit\Framework\MockObject\MockObject
     */
    private $_mockDB;

    private $_factoryForDB;
    private $_config;
    private $_DB;

    protected $quickForm;

    /**
     * The State object for this session
     *
     * @var \State
     */
    protected $session;

    /**
     * A Mock SinglePointLogin object
     *
     * @var \SinglePointLogin
     */
    protected $mockSinglePointLogin;

    /**
     * Set up sets a fake $_SESSION object that we can use for
     * assertions
     *
     * @return void
     */
    function setUp(): void
    {
        global $_SESSION;
        if (!defined("UNIT_TESTING")) {
            define("UNIT_TESTING", true);
        }
        date_default_timezone_set("UTC");

        $s = $this->getMockBuilder(\State::class)
            ->onlyMethods(['setUsername','getUsername','setProperty','getProperty'])
            ->getMock();

        $spe = $this->getMockBuilder('SinglePointLogin')
            ->getMock();

        $s->method("getProperty")
            ->willReturn($spe);

        '@phan-var \State $s';
        $this->session = $s;

        '@phan-var \SinglePointLogin $spe';
        $this->mockSinglePointLogin = $spe;

        $_SESSION = [
            'State' => $this->session
        ];

        $this->_factory = \NDB_Factory::singleton();

        $mockDB     = $this->getMockBuilder("\Database")->getMock();
        $mockConfig = $this->getMockBuilder("\NDB_Config")->getMock();

        '@phan-var \Database $mockDB';
        '@phan-var \NDB_Config $mockConfig';

        $this->_mockDB     = $mockDB;
        $this->_mockConfig = $mockConfig;

        $this->_factory->setDatabase($this->_mockDB);
        $this->_factory->setConfig($this->_mockConfig);

        $this->quickForm = new \LorisForm();

        $dictionaryItem = new \LORIS\instruments\DictionaryItem(
            'Test_Date_taken',
            'Date of Administration',
            new Scope(Scope::SESSION),
            new \LORIS\Data\Types\DateType(),
            new Cardinality(Cardinality::SINGLE),
            'Date_taken',
        );

        $instrument = $this->getMockBuilder(\NDB_BVL_Instrument::class)
            ->disableOriginalConstructor()
            ->onlyMethods(
                ["getFullName", "getSubtestList", "getDataDictionary"]
            )->getMock();

        $instrument->method('getFullName')->willReturn("Test Instrument");
        $instrument->method('getSubtestList')->willReturn([]);
        $instrument->method('getDataDictionary')->willReturn([$dictionaryItem]);

        '@phan-var \NDB_BVL_Instrument $instrument';

        $instrument->form     = $this->quickForm;
        $instrument->testName = "Test";
        $instrument->name     = "Test";

        // Use reflection to set the internal
        // loris object that should have been
        // set by the instrument constructor,
        // if PHPunit hadn't disabled the constructor
        $ref = new \ReflectionProperty(get_class($instrument), 'loris');
        $ref->setValue(
            $instrument,
            new \LORIS\LorisInstance(
                $mockDB,
                $mockConfig,
                [],
            )
        );

        $this->_instrument = $instrument;
    }

    /**
     * Helper function to use for creating stubs that stub out everything except
     * the method being tested
     *
     * @param $methods The method being tested
     *
     * @return array
     */
    function _getAllMethodsExcept($methods)
    {
        $AllMethods = get_class_methods('NDB_BVL_Instrument');

        return array_diff($AllMethods, $methods);
    }

    /**
     * Test that the toJSON method returns the correct metadata
     *
     * @covers NDB_BVL_Instrument::toJSON
     * @return void
     */
    function testMetaData()
    {
        $this->_setUpMockDB();

        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $ExpectedMeta = [
            'InstrumentVersion'       => "1l",
            'InstrumentFormatVersion' => "v0.0.1a-dev",
            "ShortName"               => "Test",
            "LongName"                => "Test Instrument",
            "IncludeMetaDataFields"   => "true",
        ];
        $this->assertEquals($ExpectedMeta, $outArray['Meta']);
    }

    /**
     * Test that addSelect and addElement add the correct information
     * and that toJSON returns this data
     *
     * @covers NDB_BVL_Instrument::toJSON
     * @return void
     */
    function testSelectElement()
    {
        $this->_setUpMockDB();

        $value        = ['value' => "Option"];
        $not_answered = ['value' => 'Option', 'not_answered' => 'Not Answered'];
        $this->_instrument->addSelect("FieldName", "Field Description", $value);
        $this->_instrument->addSelect(
            "FieldName2",
            "Field Description 2",
            $not_answered
        );
        $this->_instrument->form->addElement(
            'select',
            "multiselect1",
            "Test Question",
            $value,
            ["multiple" => 'multiple']
        );
        $this->_instrument->form->addElement(
            'select',
            "multiselect2",
            "Test Question",
            $not_answered,
            ['multiple' => "multiple"]
        );

        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $selectElement  = $outArray['Elements'][0];
        $selectElement2 = $outArray['Elements'][1];

        $multiselectElement  = $outArray['Elements'][2];
        $multiselectElement2 = $outArray['Elements'][3];

        $this->assertEquals(
            $selectElement,
            [
                'Type'        => "select",
                "Name"        => "FieldName",
                "Description" => "Field Description",
                "Options"     => [
                    "Values"          => [
                        "value" => "Option"
                    ],
                    "RequireResponse" => false
                ],
            ]
        );
        $this->assertEquals(
            $selectElement2,
            [
                'Type'        => "select",
                "Name"        => "FieldName2",
                "Description" => "Field Description 2",
                "Options"     => [
                    "Values"          => [
                        "value"        => "Option",
                        "not_answered" => "Not Answered",
                    ],
                    "RequireResponse" => false
                ],
            ]
        );

        $this->assertEquals(
            $multiselectElement,
            [
                'Type'        => "select",
                "Name"        => "multiselect1",
                "Description" => "Test Question",
                "Options"     => [
                    "Values"          => [
                        "value" => "Option"
                    ],
                    "RequireResponse" => false,
                ],
            ]
        );

        $this->assertEquals(
            $multiselectElement2,
            [
                'Type'        => "select",
                "Name"        => "multiselect2",
                "Description" => "Test Question",
                "Options"     => [
                    "Values"          => [
                        "value"        => "Option",
                        "not_answered" => "Not Answered",
                    ],
                    "RequireResponse" => false,
                ],
            ]
        );
    }

    /**
     * Test that addTextElement and addTextAreaElement adds the correct data to
     * the instrument
     *
     * @covers NDB_BVL_Instrument::addTextElement
     * @covers NDB_BVL_Instrument::toJSON
     * @return void
     */
    function testTextElement()
    {
        $this->_setUpMockDB();
        $this->_instrument->addTextElement(
            "FieldName",
            "Field Description for Text",
            ["value" => "Option"]
        );

        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $textElement = $outArray['Elements'][0];

        $this->assertEquals(
            $textElement,
            [
                'Type'        => "text",
                "Name"        => "FieldName",
                "Description" => "Field Description for Text",
                "Options"     => [
                    "Type"            => "small",
                    "RequireResponse" => true
                ]
            ]
        );

        $textRules = $this->_instrument->XINRules['FieldName'];
        $this->assertEquals(
            $textRules,
            [
                'message' => 'This field is required.',
                'group'   => 'FieldName_group',
                'rules'   => ['FieldName_status{@}=={@}', 'Option']
            ]
        );
    }

    /**
     * Test that addTextAreaElementRD adds a group element to the instrument
     *
     * @covers NDB_BVL_Instrument::addTextAreaElementRD
     * @return void
     */
    function testAddTextAreaElementRD()
    {
        $this->_setUpMockDB();
        $this->_instrument->addTextAreaElementRD(
            "FieldName1",
            "Field Description1",
            ["value" => "Option"]
        );
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $this->assertEquals(
            $outArray['Elements'][0],
            ['Type' => "Group", 'Error' => "Unimplemented"]
        );
        $groupEl = $this->_instrument->form->form['FieldName1_group'];
        $this->assertEquals(
            $groupEl,
            [
                'type'      => 'group',
                'name'      => 'FieldName1_group',
                'elements'  => [
                    ['label' => null,
                        'name'  => 'FieldName1',
                        'type'  => 'textarea',
                        'html'  => $this->_instrument->form
                            ->renderElement($groupEl['elements'][0])
                    ],
                    ['label' => '',
                        'name'    => 'FieldName1_status',
                        'class'   => 'form-control input-sm',
                        'type'    => 'select',
                        'options' => ['' => '',
                            '88_refused'     => '88 Refused',
                            '99_do_not_know' => '99 Do not know',
                            'not_answered'   => 'Not Answered'
                        ],
                        'html'    => $this->_instrument->form
                            ->renderElement($groupEl['elements'][1])
                    ],
                ],
                'label'     => 'Field Description1',
                'delimiter' => ' ',
                'options'   => false,
                'html'      => $this->_instrument->form->groupHTML($groupEl)
            ]
        );
        $textRules = $this->_instrument->XINRules['FieldName1'];
        $this->assertEquals(
            $textRules,
            [
                'message' => 'You must specify or select from the drop-down',
                'group'   => 'FieldName1_group',
                'rules'   => ['FieldName1_status{@}=={@}', 'Option']
            ]
        );
    }

    /**
     * Test that addHourMinElement returns a group element with the correct
     * data and sets an appropriate XINRule
     *
     * @covers NDB_BVL_Instrument::addHourMinElement
     * @return void
     */
    function testAddHourMinElement()
    {
        $this->_setUpMockDB();
        $this->_instrument->addHourMinElement(
            "hourMinField",
            "hourMinLabel",
            ["value" => "Option"],
            "Rule_message"
        );
        $this->_instrument->form->setDefaults(['hourMinField' => '0']);

        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $this->assertEquals(
            $outArray['Elements'][0],
            ['Type' => "Group", 'Error' => "Unimplemented"]
        );
        $groupEl = $this->_instrument->form->form['hourMinField_group'];
        $this->assertEquals(
            $groupEl,
            [
                'type'      => 'group',
                'name'      => 'hourMinField_group',
                'elements'  => [
                    ['label' => null,
                        'name'  => 'hourMinField',
                        'type'  => 'time',
                        'html'  => $this->_instrument->form
                            ->renderElement($groupEl['elements'][0])
                    ],
                    ['label' => '',
                        'name'    => 'hourMinField_status',
                        'class'   => 'form-control input-sm not-answered',
                        'type'    => 'select',
                        'options' => [
                            ''             => '',
                            'dnk'          => 'DNK',
                            'refusal'      => 'Refusal',
                            'not_answered' => 'Not Answered',
                        ],
                        'html'    => $this->_instrument->form
                            ->renderElement($groupEl['elements'][1])
                    ]
                ],
                'label'     => 'hourMinLabel',
                'delimiter' => ' ',
                'options'   => null,
                'html'      => $this->_instrument->form->groupHTML($groupEl)
            ]
        );
        $rules = $this->_instrument->XINRules['hourMinField'];
        $this->assertEquals(
            $rules,
            [
                'message' => 'Rule_message',
                'group'   => 'hourMinField_group',
                'rules'   => ['Option', 'hourMinField_status{@}=={@}']
            ]
        );
    }

    /**
     * Test that addMonthYear creates a date element with the correct data
     * and that it adds the element name to the monthYearFields array.
     *
     * @covers NDB_BVL_Instrument::addMonthYear
     * @return void
     */
    function testMonthYearElement()
    {
        $this->_instrument->addMonthYear("Field1", "Label 1", ['value' => 'Option']);
        $this->assertEquals(
            $this->_instrument->form->form["Field1"],
            [
                'label'   => 'Label 1',
                'name'    => 'Field1',
                'type'    => 'date',
                'options' => ['value' => 'Option',
                    'format' => 'YM'
                ]
            ]
        );
    }

    /**
     * Test that addCustomDateElement creates a group element with
     * the correct data and sets a XINRule
     *
     * @covers NDB_BVL_Instrument::addCustomDateElement
     * @return void
     */
    function testAddCustomDateElement()
    {
        $this->_setUpMockDB();
        $this->_instrument->addCustomDateElement(
            "CustomName",
            "Date Label",
            ["value" => "Option"]
        );
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $this->assertEquals(
            $outArray['Elements'][0],
            ['Type' => "Group", 'Error' => "Unimplemented"]
        );
        $groupEl = $this->_instrument->form->form['CustomName_date_group'];
        $this->assertEquals(
            $groupEl,
            [
                'type'      => 'group',
                'name'      => 'CustomName_date_group',
                'elements'  => [
                    [
                        'label'   => null,
                        'name'    => 'CustomName_date',
                        'class'   => 'form-control input-sm',
                        'type'    => 'date',
                        'html'    => $this->_instrument->form
                            ->renderElement($groupEl['elements'][0]),
                        'options' => [
                            'value'   => 'Option',
                            'maxYear' => '9999'
                        ]
                    ],
                    [
                        'label'   => null,
                        'name'    => 'CustomName_date_status',
                        'class'   => 'form-control input-sm',
                        'type'    => 'select',
                        'options' => [
                            ''               => '',
                            '88_refused'     => "88 Refused",
                            '99_do_not_know' => "99 Do not know",
                            'not_answered'   => "Not Answered"
                        ],
                        'html'    => $this->_instrument->form
                            ->renderElement($groupEl['elements'][1])
                    ]
                ],
                'label'     => 'Date Label',
                'delimiter' => "</td>\n<td>",
                'options'   => false,
                'html'      => $this->_instrument->form->groupHTML($groupEl)
            ]
        );
        $rule1 = $this->_instrument->XINRules['CustomName_date'];
        $this->assertEquals(
            $rule1,
            [
                'message' => "You must specify or select from the drop-down",
                'group'   => 'CustomName_date_group',
                'rules'   => ['CustomName_date_status{@}=={@}']
            ]
        );
        $rule2 = $this->_instrument->XINRules['CustomName_date_status'];
        $this->assertEquals(
            $rule2,
            [
                'message' => "You must specify or select from the drop-down",
                'group'   => 'CustomName_date_group',
                'rules'   => ['CustomName_date{@}=={@}']
            ]
        );
    }

    /**
     * Test that addNumericElement adds the correct data to the instrument
     *
     * @covers NDB_BVL_Instrument::addNumericElement
     * @covers NDB_BVL_Instrument::toJSON
     * @return void
     */
    function testNumericElement()
    {
        $this->_setUpMockDB();
        $this->_instrument->addNumericElement("TestElement", "Test Description");
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $numericElement = $outArray['Elements'][0];

        $this->assertEquals(
            $numericElement,
            [
                "Type"        => "numeric",
                "Name"        => "TestElement",
                "Description" => "Test Description",
                "Options"     => [
                    "NumberType" => "decimal"
                ]
            ]
        );
    }

    /**
     * Test that addNumericElementRD correctly creates a group element
     * and sets a XINRule with the proper data
     *
     * @covers NDB_BVL_Instrument::addNumericElementRD
     * @return void
     */
    function testNumericElementRD()
    {
        $this->_setUpMockDB();
        $this->_instrument->addNumericElementRD("TestElement", "Test Description");
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $numericElement = $outArray['Elements'][0];
        $this->assertEquals(
            $numericElement,
            ['Type' => "Group", 'Error' => "Unimplemented"]
        );
        $groupEl = $this->_instrument->form->form['TestElement_group'];
        $this->assertEquals(
            $groupEl,
            [
                'type'      => 'group',
                'name'      => 'TestElement_group',
                'elements'  => [
                    [
                        'type'       => 'text',
                        'name'       => 'TestElement',
                        'label'      => 'Test Description',
                        'class'      => 'form-control input-sm',
                        'numeric'    => true,
                        'numericMsg' => 'Numbers only, please',
                        'html'       => $this->_instrument->form
                            ->renderElement($groupEl['elements'][0])
                    ],
                    [
                        'type'    => 'select',
                        'name'    => 'TestElement_status',
                        'label'   => null,
                        'class'   => 'form-control input-sm not-answered',
                        'options' => [
                            ''               => '',
                            '88_refused'     => '88 Refused',
                            '99_do_not_know' => '99 Do not know',
                            'not_answered'   => 'Not Answered'
                        ],
                        'html'    => $this->_instrument->form
                            ->renderElement($groupEl['elements'][1])
                    ]
                ],
                'label'     => 'Test Description',
                'delimiter' => ' ',
                'options'   => false,
                'numeric'   => [0],
                'html'      => $this->_instrument->form->groupHTML($groupEl)
            ]
        );
        $rule = $this->_instrument->XINRules['TestElement'];
        $this->assertEquals(
            $rule,
            [
                'message' => 'This field is required',
                'group'   => 'TestElement_group',
                'rules'   => ['TestElement_status{@}=={@}']
            ]
        );
    }

    /**
     * Test that addScoreColumn (from NDB_Page) adds the data to the
     * instrument object
     *
     * @covers NDB_Page::addScoreColumn
     * @covers NDB_BVL_Instrument::toJSON
     * @return void
     */
    function testScoreElement()
    {
        $this->_setUpMockDB();
        $this->_instrument->addScoreColumn(
            "FieldName",
            "Field Description",
            "45"
        );
        $this->_instrument->addScoreColumn(
            "FieldName2",
            "",
        );
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $scoreElement  = $outArray['Elements'][0];
        $scoreElement2 = $outArray['Elements'][1];

        $this->assertEquals(
            $scoreElement,
            [
                'Type'        => "score",
                "Name"        => "FieldName",
                "Description" => "Field Description",
            ]
        );
        $this->assertEquals(
            $scoreElement2,
            [
                'Type' => "score",
                "Name" => "FieldName2",
            ]
        );

    }

    /**
     * Test that when a header element is added, the toJSON method returns the
     * element in the correct format
     *
     * @covers NDB_BVL_Instrument::toJSON
     * @return void
     */
    function testHeaderElement()
    {
        // Since QuickForm arbitrarily decides to split things into "sections"
        // when there's a header, the header test adds 2 headers to ensure that
        // the JSON serialization was done according to spec, and not according
        // to QuickForm's whims.
        // The first "section" has no elements, and the second one, to make sure
        // that the serialization won't die on a 0 element "section"
        $this->_setUpMockDB();
        $this->_instrument->form->addElement(
            "header",
            '',
            "I am your test header"
        );
        $this->_instrument->form->addElement(
            "header",
            '',
            "I am another test header"
        );
        $this->_instrument->addScoreColumn(
            "FieldName2",
            "Field Description",
            "45"
        );
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $headerElement  = $outArray['Elements'][0];
        $headerElement2 = $outArray['Elements'][1];

        $this->assertEquals(
            $headerElement,
            [
                'Type'        => "header",
                "Description" => "I am your test header",
                "Options"     => [
                    "Level" => 1
                ]
            ]
        );
        $this->assertEquals(
            $headerElement2,
            [
                'Type'        => "header",
                "Description" => "I am another test header",
                "Options"     => [
                    "Level" => 1
                ]
            ]
        );

        $this->assertEquals(count($outArray['Elements']), 3);
    }

    /**
     * Test that addLabel (from NDB_Page) adds the label element
     * to the instrument object
     *
     * @covers NDB_Page::addLabel
     * @covers NDB_BVL_Instrument::toJSON
     * @return void
     */
    function testLabelElement()
    {
        $this->_setUpMockDB();
        $this->_instrument->addLabel("I am a label");
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $labelElement = $outArray['Elements'][0];

        $this->assertEquals(
            $labelElement,
            [
                'Type'        => "label",
                "Description" => "I am a label"
            ]
        );
        $this->assertEquals(count($outArray['Elements']), 1);
    }

    /**
     * Test that toJSON gets the subtest list and full name elements of
     * the instrument
     *
     * @covers NDB_BVL_Instrument::toJSON
     * @return void
     */
    function testPageGroup()
    {
        $this->_setUpMockDB();
        $i = $this->getMockBuilder(\NDB_BVL_Instrument::class)
            ->disableOriginalConstructor()
            ->onlyMethods(
                [
                    "getFullName",
                    "getSubtestList",
                    "getDataDictionary"
                ]
            )->getMock();
        $i->method('getFullName')->willReturn("Test Instrument");
        $i->method('getSubtestList')->willReturn(
            [
                ['Name' => 'Page 1', 'Description' => 'The first page'],
                ['Name' => 'Page 2', 'Description' => 'The second page'],
            ]
        );
        $i->method('getDataDictionary')->willReturn([]);

        '@phan-var \NDB_BVL_Instrument $i';
        $i->form     = $this->quickForm;
        $i->testName = "Test";

        $json     = $i->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));

        $page1 = $outArray['Elements'][0];
        $page2 = $outArray['Elements'][1];

        $this->assertEquals(
            $page1,
            [
                'Type'        => 'ElementGroup',
                'GroupType'   => 'Page',
                'Elements'    => [],
                'Description' => 'The first page'
            ]
        );

        $this->assertEquals(
            $page2,
            [
                'Type'        => 'ElementGroup',
                'GroupType'   => 'Page',
                'Elements'    => [],
                'Description' => 'The second page'
            ]
        );
    }

    /**
     * Test that setup correctly sets the commentID and page values of the
     * instrument and that getCommentID returns the commentID value.
     *
     * @covers NDB_BVL_Instrument::setup
     * @covers NDB_BVL_Instrument::getCommentID
     * @return void
     */
    function testSetup()
    {
        $this->_instrument->setup("commentID", "page");
        $this->assertEquals("commentID", $this->_instrument->getCommentID());
        $this->assertEquals("page", $this->_instrument->page);

    }

    /**
     * Test that calculateAgeMonths returns the correct number of months
     * for the given age array.
     *
     * @covers NDB_BVL_Instrument::calculateAgeMonths
     * @return void
     */
    function testCalculateAgeMonths()
    {
        $age    = ['year' => 3, 'mon' => 4, 'day' => 23];
        $months = $this->_instrument->calculateAgeMonths($age);
        $this->assertEquals(40.8, $months);
    }

    /**
     * Test that calculateAgeDays returns the correct number of days
     * for the given age array
     *
     * @covers NDB_BVL_Instrument::calculateAgeDays
     * @return void
     */
    function testCalculateAgeDays()
    {
        $age  = ['year' => 3, 'mon' => 4, 'day' => 23];
        $days = $this->_instrument->calculateAgeDays($age);
        $this->assertEquals(1238, $days);
    }

    /**
     * Test that addYesNoElement adds an element to the instrument with
     * yes/no options
     *
     * @covers NDB_BVL_Instrument::addYesNoElement
     * @return void
     */
    function testAddYesNoElement()
    {
        $this->_setUpMockDB();
        $this->_instrument->addYesNoElement("field1", "label1");
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $this->assertEquals(
            $outArray['Elements'][0],
            ['Type' => 'select',
                'Name'        => 'field1',
                'Description' => 'label1',
                'Options'     => ['Values' => ['' => '',
                    'yes'          => 'Yes',
                    'no'           => 'No',
                    'not_answered' => 'Not Answered',
                ],
                    'RequireResponse' => false
                ]
            ]
        );
    }

    /**
     * Test that addYesNoElement adds an element and registers a XIN rule
     * if specified.
     *
     * @covers NDB_BVL_Instrument::addYesNoElementWithRules
     * @return void
     */
    function testAddYesNoElementWithRules()
    {
        $this->_setUpMockDB();
        $this->_instrument->addYesNoElement(
            "field1",
            "label1",
            ["rule1"],
            "Rule message"
        );
        $json     = $this->_instrument->toJSON();
        $outArray = json_decode($json, true);
        assert(is_array($outArray));
        $this->assertEquals(
            $outArray['Elements'][0],
            ['Type' => 'select',
                'Name'        => 'field1',
                'Description' => 'label1',
                'Options'     => ['Values' => ['' => '',
                    'yes'          => 'Yes',
                    'no'           => 'No',
                    'not_answered' => 'Not Answered'
                ],
                    'RequireResponse' => false
                ]
            ]
        );
        $rules = $this->_instrument->XINRules["field1"];
        $this->assertEquals(
            $rules,
            ['message' => 'Rule message',
                'group'   => '',
                'rules'   => ['rule1']
            ]
        );
    }

    /**
     * Test that getCommentID returns the correct string
     *
     * @covers NDB_BVL_Instrument::getCommentID
     * @return void
     */
    function testGetCommentID()
    {
        $this->_instrument->commentID = 'commentID1';
        $this->assertEquals("commentID1", $this->_instrument->getCommentID());
    }

    /**
     * Test that getSessionID gets the correct data from the database
     *
     * @covers NDB_BVL_Instrument::getSessionID
     * @return void
     */
    function testGetSessionID()
    {
        $this->_instrument->commentID = 'commentID1';

        $this->_mockDB->expects($this->once())->method('pselectOne')
            ->with(
                "SELECT SessionID FROM flag WHERE CommentID = :CID",
                ['CID' => 'commentID1']
            )
            ->willReturn('123');
        $this->assertEquals(
            new \SessionID('123'),
            $this->_instrument->getSessionID()
        );
    }

    /**
     * Test that getSessionID will return null if nothing was found in the
     * database for the given commentID
     *
     * @covers NDB_BVL_Instrument::getSessionID
     * @return void
     */
    function testGetSessionIDReturnsNegative()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID3';
        $this->assertNull($this->_instrument->getSessionID());
    }

    /**
     * Test that getVisitLabel returns the correct visit label
     * for the given session ID
     *
     * @covers NDB_BVL_Instrument::getVisitLabel
     * @return void
     */
    function testGetVisitLabel()
    {
        $this->_instrument->commentID = 'commentID1';
        $this->_mockDB->expects($this->atLeastOnce())->method('pselectOne')
            ->willReturn('123');
        $this->_mockDB->method('pselectRow')
            ->willReturn(
                ['CohortID' => '2', 'ProjectID' => 1,
                    'Visit_label' => 'V1', 'CandID' => '300123'
                ]
            );
        $this->assertEquals("V1", $this->_instrument->getVisitLabel());
    }

    /**
     * Test that getCohortID returns the correct value
     * for the given session ID
     *
     * @covers NDB_BVL_Instrument::getCohortID
     * @return void
     */
    function testGetCohortID()
    {
        $this->_instrument->commentID = 'commentID1';
        $this->_mockDB->expects($this->atLeastOnce())->method('pselectOne')
            ->with(
                "SELECT SessionID FROM flag WHERE CommentID = :CID",
                ['CID' => 'commentID1']
            )
            ->willReturn('123');
        $this->_mockDB->method('pselectRow')
            ->willReturn(
                [
                    'CohortID'  => '2',
                    'ProjectID' => '1',
                    'CandID'    => '300123'
                ]
            );
        $this->assertEquals(2, $this->_instrument->getCohortID());
    }

    /**
     * Test that getDoB returns the correct date of birth from the database
     *
     * @covers NDB_BVL_Instrument::getDoB
     * @return void
     */
    function testGetDoB()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->assertEquals('1999-01-01', $this->_instrument->getDoB());
    }

    /**
     * Test that getDoD returns the correct date of death from the database
     *
     * @covers NDB_BVL_Instrument::getDoD
     * @return void
     */
    function testGetDoD()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->assertEquals('2016-01-01', $this->_instrument->getDoD());
    }

    /**
     * Test that getPSCID returns the correct data from the database
     *
     * @covers NDB_BVL_Instrument::getPSCID
     * @return void
     */
    function testGetPSCID()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->assertEquals('345', $this->_instrument->getPSCID());
    }

    /**
     * Test that getInstanceData returns data from the correct database
     *
     * @covers NDB_BVL_Instrument::getInstanceData
     * @return void
     */
    function testGetInstanceData()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'flag';
        $defaults = $this->_instrument->getInstanceData();
        $defaults['Testdate'] = '2020-01-01 00:00:00';
        $this->assertEquals(
            $defaults,
            [
                'ID'                          => 1000,
                'SessionID'                   => 123,
                'TestID'                      => 1000,
                'Data_entry'                  => '',
                'Required_elements_completed' => 'N',
                'Administration'              => '',
                'Validity'                    => '',
                'Exclusion'                   => null,
                'Testdate'                    => '2020-01-01 00:00:00',
                'DataID'                      => null,
            ]
        );
    }

    /**
     * Test that getFieldValue returns the correct data from the table
     *
     * @covers NDB_BVL_Instrument::getFieldValue
     * @return void
     */
    function testGetFieldValue()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->assertEquals(
            '2010-05-05',
            $this->_instrument->getFieldValue('Date_taken')
        );
    }

    /**
     * Test that getCandidateAge returns the age from DoB to the date the
     * instrument was taken if the DoD of the candidate is after the date taken
     *
     * @covers NDB_BVL_Instrument::getCandidateAge
     * @return void
     */
    function testGetCandidateAgeDoDAfterDateTaken()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->assertEquals(
            ['year' => 11, 'mon' => 4, 'day' => 4],
            $this->_instrument->getCandidateAge()
        );
    }

    /**
     * Test that getCandidateAge returns the age from DoB to the date taken
     * if the DoD of the candidate is empty
     *
     * @covers NDB_BVL_Instrument::getCandidateAge
     * @return void
     */
    function testGetCandidateAgeNoDoD()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_DB->run("UPDATE candidate SET DoD=null WHERE ID=1");
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->assertEquals(
            ['year' => 11, 'mon' => 4, 'day' => 4],
            $this->_instrument->getCandidateAge()
        );
    }

    /**
     * Test that getCandidateAge returns the age from DoB to DoD if the
     * DoD of the candidate is before the date taken of the instrument
     *
     * @covers NDB_BVL_Instrument::getCandidateAge
     * @return void
     */
    function testGetCandidateAgeWithDoD()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_DB->run("UPDATE candidate SET DoD='2005-06-02' WHERE ID=1");
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->assertEquals(
            ['year' => 6, 'mon' => 5, 'day' => 1],
            $this->_instrument->getCandidateAge()
        );
    }

    /**
     * Test that getCandidateAge returns the age from DoB to the given date
     *
     * @covers NDB_BVL_Instrument::getCandidateAge
     * @return void
     */
    function testGetCandidateAgeWithDateGiven()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->assertEquals(
            ['year' => 4, 'mon' => 8, 'day' => 3],
            $this->_instrument->getCandidateAge('2003-09-04')
        );
    }

    /**
     * Test that _setDefaultsArray changes the candidate age
     *
     * @covers NDB_BVL_Instrument::_setDefaultsArray
     * @return void
     */
    function testSetDefaultsArray()
    {
        $defaults = ['Test' => 'Test1',
            'Window_Difference' => 1,
            'Candidate_Age'     => '2020-01-01'
        ];
        $result   = $this->_instrument->_setDefaultsArray($defaults);
        $defaults['Candidate_Age'] = '2020-01-01 (Age out of range)';
        $this->assertEquals($defaults, $result);
    }

    /**
     * Test that _saveCandidateAge calculates the candidate age and
     * window difference values and saves them to the database
     *
     * @covers NDB_BVL_Instrument::_saveCandidateAge
     * @return void
     */
    function testSaveCandidateAge()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->_instrument->testName  = 'Test';
        $values = ['Date_taken' => '2005-06-06'];
        $this->_instrument->_saveCandidateAge($values);
        $this->assertEquals(
            $values,
            [
                'Date_taken'        => '2005-06-06',
                'Candidate_Age'     => 77.2,
                'Window_Difference' => 0
            ]
        );
    }

    /**
     * Test that _nullStatus sets the value of a field to empty if its
     * correlated status field has a value set
     *
     * @covers NDB_BVL_Instrument::_nullStatus
     * @return void
     */
    function testNullStatus()
    {
        $values = ['Test1' => 'field1',
            'Test2'        => 'field2',
            'Test3'        => 'field3',
            'Test1_status' => 'status1',
            'Test2_status' => 'status2',
            'Test3_status' => ''
        ];
        $this->_instrument->_nullStatus($values);
        $this->assertEquals(
            $values,
            [
                'Test1'        => '',
                'Test2'        => '',
                'Test3'        => 'field3',
                'Test1_status' => 'status1',
                'Test2_status' => 'status2',
                'Test3_status' => ''
            ]
        );
    }

    /**
     * Test that _saveValues correctly preprocesses the given array and
     * then updates the instrument table in the database accordingly
     *
     * @covers NDB_BVL_Instrument::_saveValues
     * @covers NDB_BVL_Instrument::_save
     * @return void
     */
    function testSaveValueAndSave()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID     = 'commentID1';
        $this->_instrument->table         = 'medical_history';
        $this->_instrument->testName      = 'Test';
        $this->_instrument->formType      = "XIN";
        $this->_instrument->DataEntryType = "normal";
        $values = ['Date_taken' => '2005-06-06',
            'arthritis_age'        => 2,
            'arthritis_age_status' => 'status'
        ];
        $this->_instrument->_saveValues($values);
        $dbData = iterator_to_array(
            $this->_DB->pselect("SELECT * FROM medical_history", [])
        );
        $this->assertEquals('77.2', $dbData[0]['Candidate_Age']);
        $this->assertEquals('0', $dbData[0]['Window_Difference']);
        $this->assertEquals(null, $dbData[0]['arthritis_age']);
        $this->assertEquals('', $dbData[0]['arthritis_age_status']);
    }

    /**
     * Test that freeze correctly freezes the form related to the instrument
     *
     * @covers NDB_BVL_Instrument::freeze
     * @return void
     */
    function testFreeze()
    {
        $this->_instrument->freeze();
        $this->assertTrue($this->_instrument->form->frozen);
    }

    /**
     * Test that getDateOfAdministration gets the Date_taken
     * from the instrument table
     *
     * @covers NDB_BVL_Instrument::getDateOfAdministration
     * @return void
     */
    function testGetDateOfAdministration()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->assertEquals(
            '2010-05-05',
            $this->_instrument->getDateOfAdministration()
        );
    }

    /**
     * Test that XINValidate returns true if there are no errors
     * for the given elements array
     *
     * @covers NDB_BVL_Instrument::XINValidate
     * @return void
     */
    function testXINValidatNoErrors()
    {
        $elements = ['el1' => 'val1',
            'el2' => 'val2'
        ];
        $this->assertTrue($this->_instrument->XINValidate($elements));
    }

    /**
     * Test that XINRegisterRule sets the values in the XINRules
     * array for the appropriate element name
     *
     * @covers NDB_BVL_Instrument::XINRegisterRule
     * @return void
     */
    function testXINRegisterRule()
    {
        $this->_instrument->XINRegisterRule(
            'elname1',
            ['rule1', 'rule2'],
            'message1',
            'group1'
        );
        $this->assertEquals(
            $this->_instrument->XINRules['elname1'],
            [
                'message' => 'message1',
                'group'   => 'group1',
                'rules'   => ['rule1', 'rule2']
            ]
        );
    }

    /**
     * Test that the progress of data entry completion is 100 and that the status is
     * 'Complete' if the _requiredElements array is empty
     *
     * @covers NDB_BVL_Instrument::determineDataEntryCompletionProgress
     * @covers NDB_BVL_Instrument::_determineRequiredElementsCompletedFlag
     * @return void
     */
    function testDetermineDataEntryCompletionProgressNoRequiredEl()
    {
        $this->_instrument->_requiredElements = [];
        $this->assertEquals(
            100,
            $this->_instrument->determineDataEntryCompletionProgress()
        );
        $this->assertEquals(
            'Y',
            $this->_instrument->_determineRequiredElementsCompletedFlag()
        );
    }

    /**
     * Test that the progress of data entry completion is 0 and that the status is
     * 'Incomplete' if the _requiredElements field and status field are not set
     *
     * @covers NDB_BVL_Instrument::determineDataEntryCompletionProgress
     * @covers NDB_BVL_Instrument::_determineRequiredElementsCompletedFlag
     * @return void
     */
    function testDetermineDataEntryCompletionProgressWithUnanswered()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->_DB->run(
            "UPDATE medical_history SET arthritis_age=null
                WHERE CommentID='commentID1'"
        );
        $this->_DB->run(
            "UPDATE medical_history SET arthritis_age_status=null
                WHERE CommentID='commentID1'"
        );
        $this->_instrument->_requiredElements = ['arthritis_age'];
        $this->assertEquals(
            0,
            $this->_instrument->determineDataEntryCompletionProgress()
        );
        $this->assertEquals(
            'N',
            $this->_instrument->_determineRequiredElementsCompletedFlag()
        );
    }

    /**
     * Test that the progress of data entry completion is 100 and that the status is
     * 'Complete' if the _requiredElements field and status field have set values
     *
     * @covers NDB_BVL_Instrument::determineDataEntryCompletionProgress
     * @covers NDB_BVL_Instrument::_determineRequiredElementsCompletedFlag
     * @return void
     */
    function testDetermineDataEntryCompletionProgressWithAnswered()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->_DB->run(
            "UPDATE medical_history SET arthritis_age=60
                WHERE CommentID='commentID1'"
        );
        $this->_DB->run(
            "UPDATE medical_history SET arthritis_age_status='done'
                WHERE CommentID='commentID1'"
        );
        $this->_instrument->_requiredElements = ['arthritis_age'];
        $this->assertEquals(
            100,
            $this->_instrument->determineDataEntryCompletionProgress()
        );
        $this->assertEquals(
            'Y',
            $this->_instrument->_determineRequiredElementsCompletedFlag()
        );
    }

    /**
     * Test that getRequiredElementsCompletedFlag returns the correct data
     * from the database
     *
     * @covers NDB_BVL_Instrument::getRequiredElementsCompleted
     * @return void
     */
    function testGetRequiredElementsCompletedFlag()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->assertEquals(
            'N',
            $this->_instrument->getRequiredElementsCompletedFlag()
        );
    }

    /**
     * Test that _setRequiredElementsCompleted correctly sets the
     * 'Requires_elements_completed' value
     *
     * @covers NDB_BVL_Instrument::_setRequiredElementsCompleted
     * @return void
     */
    function testSetRequiredElementsCompletedFlag()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->_instrument->_setRequiredElementsCompletedFlag('Y');
        $status = $this->_instrument->getRequiredElementsCompletedFlag();
        $this->assertEquals('Y', $status);
    }

    /**
     * Test that _setRequiredElementsCompletedFlag throws an exception if
     * the given status is not 'Complete' or 'Incomplete'
     *
     * @covers NDB_BVL_Instrument::_setRequiredElementsCompletedFlag
     * @return void
     */
    function testSetRequiredElementsCompletedFlagThrowsException()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->expectException('Exception');
        $this->_instrument->_setRequiredElementsCompletedFlag('BadString');
    }

    /**
     * Test that nullScores sets the value for the given key-value pair
     * to null in the instrument table
     *
     * @covers NDB_BVL_Instrument::_nullScores
     * @return void
     */
    function testNullScores()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->_instrument->_nullScores(['Examiner']);
        $data = $this->_instrument->getInstanceData();
        $this->assertEquals(null, $data['Examiner']);
    }

    /**
     * Test that diff returns an array highlighting the differences between
     * two instruments
     *
     * @covers NDB_BVL_Instrument::diff
     * @return void
     */
    function testDiff()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $otherInstrument = $this
            ->getMockBuilder(\NDB_BVL_Instrument::class)
            ->disableOriginalConstructor()
            ->onlyMethods(
                ["getFullName", "getSubtestList", "getDataDictionary"]
            )->getMock();

        // Use reflection to set the internal
        // loris object that should have been
        // set by the instrument constructor,
        // if PHPunit hadn't disabled the constructor
        $ref = new \ReflectionProperty(get_class($otherInstrument), 'loris');
        $ref->setValue(
            $otherInstrument,
            new \LORIS\LorisInstance(
                $this->_DB,
                $this->_mockConfig,
                [],
            )
        );

        '@phan-var \NDB_BVL_Instrument $otherInstrument';
        $otherInstrument->commentID = 'commentID2';
        $otherInstrument->table     = 'medical_history';
        $this->assertEquals(
            $this->_instrument->diff($otherInstrument),
            [
                [
                    'TestName'       => 'Test',
                    'ExtraKeyColumn' => null,
                    'ExtraKey1'      => ' ',
                    'ExtraKey2'      => ' ',
                    'FieldName'      => 'Examiner',
                    'CommentId1'     => 'commentID1',
                    'Value1'         => 'Test Examiner1',
                    'CommentId2'     => 'commentID2',
                    'Value2'         => 'Test Examiner2'
                ]
            ]
        );
    }

    /**
     * Test that clearInstrument clears all relevant instrument data and removes
     * instrument data from the conflicts_unresolved table
     *
     * @covers NDB_BVL_Instrument::clearInstrument
     * @return void
     */
    function testClearInstrument()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $conflicts_data = [
            [
                'ConflictID'     => '123',
                'TestName'       => '',
                'ExtraKeyColumn' => null,
                'ExtraKey1'      => '',
                'ExtraKey2'      => '',
                'FieldName'      => '',
                'CommentId1'     => 'commentID1',
                'Value1'         => null,
                'CommentId2'     => '',
                'Value2'         => null
            ]
        ];
        $this->_DB->setFakeTableData(
            "conflicts_unresolved",
            $conflicts_data
        );
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $conflictsBefore = iterator_to_array(
            $this->_DB->pselect(
                "SELECT * FROM conflicts_unresolved",
                []
            )
        );
        $this->_instrument->clearInstrument();
        $data           = $this->_instrument->getInstanceData();
        $conflictsAfter = iterator_to_array(
            $this->_DB->pselect(
                "SELECT * FROM conflicts_unresolved",
                []
            )
        );
        $this->_DB->run("DROP TEMPORARY TABLE IF EXISTS conflicts_unresolved");
        $this->assertEquals(null, $data['Examiner']);
        $status = $this->_instrument->getRequiredElementsCompletedFlag();
        $this->assertEquals('N', $status);
        $this->assertEquals(
            $conflicts_data,
            $conflictsBefore
        );
        $this->assertEquals([], $conflictsAfter);
    }

    /**
     * Test that determineDataEntryAllowed returns true if the Data_entry is anything
     * but 'Complete' and returns false if Data_entry is 'Complete.
     *
     * @covers NDB_BVL_Instrument::determineDataEntryAllowed
     *
     * @return void
     */
    public function testDetermineDataEntryAllowed()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->_instrument->table     = 'medical_history';
        $this->assertTrue($this->_instrument->determineDataEntryAllowed());
        $this->_instrument->commentID = 'commentID2';
        $this->assertFalse($this->_instrument->determineDataEntryAllowed());
    }

    /**
     * Test that check validation method with received data.
     * Empty array parameter case.
     *
     * @covers NDB_BVL_Instrument::validate
     *
     * @return void
     */
    public function testValidateEmptyParameter(): void
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->table     = 'medical_history';
        $this->_instrument->commentID = 'commentID1';
        $this->expectException("LorisException");
        $this->expectExceptionMessage("No data provided.");
        $this->_instrument->validate([]);
    }

    /**
     * Test that check validation method with received data.
     * Keys validation case - missing keys
     *
     * @covers NDB_BVL_Instrument::validate
     *
     * @phan-suppress PhanUndeclaredProperty
     * @phan-suppress PhanUndeclaredMethod
     *
     * @return void
     */
    public function testValidateMissingRequiredKeys(): void
    {
        $this->_setUpMockDB();
        $this->_setTableData();

        /**
          * Phan-var
          *
          * @phan-var \NDB_BVL_Instrument $instrument
          */

        $instrument = $this->getMockBuilder(
            \NDB_BVL_Instrument::class
        )->disableOriginalConstructor()
            ->onlyMethods(
                ["getFullName",
                    "getSubtestList",
                    "getDataDictionary"
                ]
            )->getMock();

        $instrument->method('getDataDictionary')->willReturn(
            [
                (object)['fieldname' => 'arthritis'],
                (object)['fieldname' => 'hypertension'],
                (object)['fieldname' => 'concussion_or_head_trauma'],
            ]
        );

        // Stub abstract methods so PHPUnit can instantiate the mock
        $instrument->method('getFullName')->willReturn('Test Instrument');
        $instrument->method('getSubtestList')->willReturn([]);
        // phan-suppress-next-line PhanUndeclaredProperty
        $instrument->_requiredElements = ['arthritis', 'hypertension'];

        // Now call validate with data missing required fields
        $this->expectException(\LorisException::class);
        $this->expectExceptionMessageMatches(
            '/arthritis.*hypertension|hypertension.*arthritis/'
        );

        // phan-suppress-next-line PhanUndeclaredMethod
        $instrument->validate(
            [
                'concussion_or_head_trauma' => null,
            ]
        );
    }

    /**
     * Test that check validation method with received data.
     * Keys validation case - additional keys.
     *
     * @covers NDB_BVL_Instrument::validate
     *
     * @return void
     */
    public function testValidateAdditionalKeys(): void
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->table     = 'medical_history';
        $this->_instrument->commentID = 'commentID1';

        // using factory to init the instrument
        // not doing doe snot pass the comparison
        // (not the full list of fields)

        // data - complete keys + empty values
        $instrumentQuestions = [
            // p1
            "arthritis"                       => null, // required
            "arthritis_age"                   => null,
            "pulmonary_issues"                => null,
            "pulmonary_issues_specific"       => null,
            // p2
            "hypertension"                    => null, // required
            "hypertension_while_pregnant"     => null,
            "hypertension_while_pregnant_age" => null,
            // p3
            "concussion_or_head_trauma"       => null, // required
            "concussion_1_description"        => null,
            "concussion_1_hospitalized"       => null,
            "concussion_1_age"                => null,
            "concussion_2_description"        => null,
            "concussion_2_hospitalized"       => null,
            "concussion_2_age"                => null,
            "concussion_3_description"        => null,
            "concussion_3_hospitalized"       => null,
            "concussion_3_age"                => null,
            "current_concussion_symptoms"     => null,
        ];

        // additional keys, adding two new unexpected keys
        $instrumentQuestions["aaa"] = 123;
        $instrumentQuestions["bbb"] = "a text";

        // expect error on these 2 additional fields
        $this->expectException("LorisException");
        $this->expectExceptionMessageMatches(
            '/Additional field\(s\) not permitted:.*aaa,bbb/'
        );
        // phan-suppress-next-line PhanUndeclaredMethod
        $this->_instrument->validate($instrumentQuestions);
    }

    /**
     * Test that check validation method with received data.
     * Values validation case.
     *
     * @covers NDB_BVL_Instrument::validate
     *
     * @phan-suppress PhanUndeclaredProperty
     * @phan-suppress PhanUndeclaredMethod
     * @return        void
     */
    public function testValidateValues(): void
    {
        $this->_setUpMockDB();
        $this->_setTableData();

        $this->_instrument = $this->getMockBuilder(
            \NDB_BVL_Instrument::class
        )
            ->disableOriginalConstructor()
            ->onlyMethods(["getFullName", "getSubtestList", "getDataDictionary"])
            ->getMock();
        // phan-suppress-next-line PhanUndeclaredProperty
        $this->_instrument->_requiredElements = [
            'arthritis', 'hypertension', 'concussion_or_head_trauma'
        ];

        $instrumentQuestions = [
        // p1
            "arthritis"                       => 'string', // required
            "arthritis_age"                   => 'string',
            "pulmonary_issues"                => 'string',
            "pulmonary_issues_specific"       => 'string',
        // p2
            "hypertension"                    => 'string', // required
            "hypertension_while_pregnant"     => 'string',
            "hypertension_while_pregnant_age" => 'string',
        // p3
            "concussion_or_head_trauma"       => 'string', // required
            "concussion_1_description"        => 'string',
            "concussion_1_hospitalized"       => 'string',
            "concussion_1_age"                => 'string',
            "concussion_2_description"        => 'string',
            "concussion_2_hospitalized"       => 'string',
            "concussion_2_age"                => 'string',
            "concussion_3_description"        => 'string',
            "concussion_3_hospitalized"       => 'string',
            "concussion_3_age"                => 'string',
            "current_concussion_symptoms"     => 'string',
        ];

        $this->_instrument->method('getDataDictionary')->willReturn(
            array_map(
                fn($field) => new class($field) {
                public string $fieldname;

                /**
                 * Constructor.
                 *
                 * @param {string} $field field
                 *
                 * @return void
                 */
                public function __construct($field)
                {
                                $this->fieldname = $field;
                }

                /**
                 * GetDataType.
                 *
                 * @return \LORIS\Data\Types\StringType
                 */
                public function getDataType()
                {
                                return new \LORIS\Data\Types\StringType();

                }
                },
                array_keys($instrumentQuestions)
            )
        );
        // phan-suppress-next-line PhanUndeclaredProperty
        $this->_instrument->table = 'medical_history';
        // phan-suppress-next-line PhanUndeclaredProperty
        $this->_instrument->commentID = 'commentID1';

        $mockConfig = $this->createMock(\NDB_Config::class);
        $mockConfig->method('getSetting')->with(
            'dateDisplayFormat'
        )->willReturn('Y-m-d');

        $mockLoris = $this->createMock(\LORIS\LorisInstance::class);
        $mockLoris->method('getConfiguration')->willReturn($mockConfig);

        $ref = new \ReflectionProperty(get_class($this->_instrument), 'loris');
        $ref->setValue($this->_instrument, $mockLoris);
        // phan-suppress-next-line PhanUndeclaredMethod
        $this->_instrument->validate($instrumentQuestions);

    }

    /**
     * Test that getFlags returns an \InstrumentFlags object
     *
     * @covers NDB_BVL_Instrument::getFlags
     * @return void
     */
    function testGetFlags()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID1';
        $this->assertEquals(
            new \InstrumentFlags(null, null, null),
            $this->_instrument->getFlags()
        );
    }

    /**
     * Test that _toJSONParseSmarty returns an array with the
     * correct information for a date type element.
     *
     * @covers NDB_BVL_Instrument::_toJSONParseSmarty
     * @return void
     */
    function testToJsonParseSmartyDateType()
    {
        $el     = ['type' => 'date',
            'name' => 'test'
        ];
        $result = ['type' => 'date',
            'name'       => 'test',
            'options'    => ['mindate' => "1990-01-01",
                'maxdate'         => "2000-12-31",
                'RequireResponse' => false
            ],
            'NoResponse' => true
        ];
        $this->assertEquals($result, $this->_instrument->_toJSONParseSmarty($el));
    }

    /**
     * Test that _toJSONParseSmarty returns an array with the
     * correct information
     *
     * @covers NDB_BVL_Instrument::_toJSONParseSmarty
     * @return void
     */
    function toJsonParseSmartySelectType()
    {
        $select = ['type' => 'select',
            'multiple' => 'multiple',
            'option'   => ['value' => 'not_answered']
        ];
        $html   = $this->_instrument->form->renderElement($select);
        $el     = ['type' => 'select', 'html' => $html];
        $this->assertEquals($el, $this->_instrument->_toJSONParseSmarty($select));
    }

    /**
     * Test that usesJSONData returns false
     *
     * @covers NDB_BVL_Instrument::usesJSONData
     * @return void
     */
    function testUsesJSONData()
    {
        $this->assertFalse($this->_instrument->usesJSONData());
    }

    /**
     * Test that display returns an html with an expected hidden element. The HTML
     * value returned is too long to be compared.
     *
     * @covers NDB_BVL_Instrument::display
     * @return void
     */
    function testDisplay()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->setup("commentID1", "page");
        $this->_instrument->table         = 'medical_history';
        $this->_instrument->DataEntryType = "normal";
        $this->assertStringContainsString(
            "<input  name=\"candID\" value=\"\" type=\"hidden\">\n",
            $this->_instrument->display()
        );
    }

    /**
     * Test that save returns false if the instrument cannot be validated
     * and saved
     *
     * @covers NDB_BVL_Instrument::save
     * @return void
     */
    function testSaveFalse()
    {
        $this->_setUpMockDB();
        $this->_setTableData();
        $this->_instrument->commentID = 'commentID2';
        $this->_instrument->table     = 'medical_history';

        $mockform = $this->getMockBuilder("\LorisForm")->getMock();

        $mockform->method('getSubmitValues')->willReturn(['1', '2']);
        '@phan-var \LorisForm $mockform';

        $this->_instrument->form = $mockform;

        $this->assertFalse($this->_instrument->save());
    }

    /**
     * Test that XINRunRuleFunction throws a LorisException if the operator
     * is unsupported (not == or !=)
     *
     * @covers NDB_BVL_Instrument::XINRunRuleFunction
     * @return void
     */
    function testXINRunRuleFunctionThrowsException()
    {
        $this->expectException('\LorisException');
        $this->_instrument->XINRunRuleFunction("controller", ["1"], "&&");
    }

    /**
     * Private function to set fake table data to be tested
     *
     * @return void
     */
    private function _setTableData()
    {
        $this->_DB->run("DROP TEMPORARY TABLE IF EXISTS flag");
        $this->_DB->run("DROP TEMPORARY TABLE IF EXISTS session");
        $this->_DB->run("DROP TEMPORARY TABLE IF EXISTS candidate");
        $this->_DB->run("DROP TEMPORARY TABLE IF EXISTS medical_history");
        $this->_DB->run("DROP TEMPORARY TABLE IF EXISTS test_battery");
        $this->_DB->run("DROP TEMPORARY TABLE IF EXISTS parameter_type");
        $this->_DB->setFakeTableData(
            "test_names",
            [
                [
                    'ID'            => '1000',
                    'Test_name'     => 'Test_name',
                    'Full_name'     => 'Test Test',
                    'Sub_group'     => '1',
                    'IsDirectEntry' => '0',
                ],
                [
                    'ID'            => '1001',
                    'Test_name'     => 'Test_name2',
                    'Full_name'     => 'Test Test 2',
                    'Sub_group'     => '1',
                    'IsDirectEntry' => '0',
                ],
            ]
        );
        $this->_DB->setFakeTableData(
            "flag",
            [
                [
                    'ID'                          => '1000',
                    'SessionID'                   => '123',
                    'CommentID'                   => 'commentID1',
                    'TestID'                      => '1000',
                    'Data_entry'                  => 'Incomplete',
                    'Administration'              => 'admin1',
                    'Validity'                    => 'valid1',
                    'Required_elements_completed' => 'N'
                ],
                [
                    'ID'                          => '2000',
                    'SessionID'                   => '234',
                    'CommentID'                   => 'commentID2',
                    'TestID'                      => '1001',
                    'Data_entry'                  => 'Complete',
                    'Administration'              => 'admin2',
                    'Validity'                    => 'valid2',
                    'Required_elements_completed' => 'Y'
                ],
            ]
        );
        $this->_DB->setFakeTableData(
            "candidate",
            [
                [
                    'ID'     => 1,
                    'CandID' => 100000,
                    'DoB'    => '1999-01-01',
                    'DoD'    => '2016-01-01',
                    'PSCID'  => '345'
                ],
                [
                    'ID'     => 2,
                    'CandID' => 100001,
                    'DoB'    => '1999-01-01',
                    'DoD'    => '2016-01-01',
                    'PSCID'  => '346'
                ]
            ]
        );
        $this->_DB->setFakeTableData(
            "session",
            [
                [
                    'ID'          => '123',
                    'CandidateID' => 1,
                    'CohortID'    => '12'
                ],
                [
                    'ID'          => '234',
                    'CandidateID' => 2,
                    'CohortID'    => '12'
                ]
            ]
        );
        $this->_DB->setFakeTableData(
            "medical_history",
            [
                [
                    'CommentID'  => 'commentID1',
                    'Examiner'   => 'Test Examiner1',
                    'Date_taken' => '2010-05-05'
                ],
                [
                    'CommentID'  => 'commentID2',
                    'Examiner'   => 'Test Examiner2',
                    'Date_taken' => '2010-05-05'
                ],
            ]
        );
        $this->_DB->setFakeTableData(
            "test_battery",
            [
                [
                    'Active'                 => 'Y',
                    'Test_name'              => 'TestName1_proband',
                    'CohortID'               => '12',
                    'AgeMinDays'             => 0,
                    'AgeMaxDays'             => 100,
                    'DoubleDataEntryEnabled' => 'Y'
                ]
            ]
        );
        $this->_DB->setFakeTableData(
            "parameter_type",
            [
                [
                    'Name'        => 'name 1',
                    'Description' => 'description 1',
                    'SourceField' => 'Not validity',
                    'SourceFrom'  => 'Testname1'
                ],
                [
                    'Name'        => 'name 2',
                    'Description' => 'description 2',
                    'SourceField' => 'Validity',
                    'SourceFrom'  => 'Testname1'
                ]
            ]
        );
    }

    /**
     * Private function to set up the mock DB used for testing
     *
     * @return void
     */
    private function _setUpMockDB()
    {
        $this->_factoryForDB = \NDB_Factory::singleton();
        $this->_factoryForDB->reset();

        $this->_config = $this->_factoryForDB->Config(CONFIG_XML);
        $database      = $this->_config->getSetting('database');
        $this->_DB     = $this->_factoryForDB->database(
            $database['database'],
            $database['username'],
            $database['password'],
            $database['host'],
            true,
        );

        $this->_factoryForDB->setDatabase($this->_DB);
        $this->_factoryForDB->setConfig($this->_config);

        $ref = new \ReflectionProperty(get_class($this->_instrument), 'loris');
        $ref->setValue(
            $this->_instrument,
            new \LORIS\LorisInstance(
                $this->_DB,
                $this->_config,
                [],
            )
        );
    }

    /**
     * Test LegacyInstrumentTrait::getFullName returns the database Full_name
     * when present and null when missing from test_names.
     *
     * @return void
     */
    public function testLegacyGetFullName(): void
    {
        $mockDB = $this->createMock(\Database::class);
        $mockDB->method('pselectOne')
            ->willReturnOnConsecutiveCalls('Medical History', null);

        $loris = $this->createMock(\LORIS\LorisInstance::class);
        $loris->method('getDatabaseConnection')->willReturn($mockDB);

        $instrument = new class($loris) {
            use \LegacyInstrumentTrait;

            /**
             * Constructor.
             *
             * @param \LORIS\LorisInstance $loris LORIS instance
             */
            public function __construct(\LORIS\LorisInstance $loris)
            {
                $this->loris    = $loris;
                $this->testName = 'medical_history';
            }
        };

        $this->assertSame('Medical History', $instrument->getFullName());
        $this->assertNull($instrument->getFullName());
    }

    /**
     * Test LegacyInstrumentTrait::getFullName returns a translated name when
     * a translation exists in the instrument's gettext domain.
     *
     * @return void
     */
    public function testLegacyGetFullNameTranslated(): void
    {
        $locale = setlocale(
            LC_MESSAGES,
            'fr_FR.UTF-8',
            'fr_FR.utf8',
            'en_US.UTF-8',
            'en_US.utf8'
        );
        if ($locale === false || trim((string) shell_exec('which msgfmt')) === '') {
            $this->markTestSkipped(
                'A non-C UTF-8 locale and msgfmt are required for gettext test.'
            );
        }

        $tmpDir = sys_get_temp_dir() . '/loris_legacy_i18n_' . uniqid();
        mkdir($tmpDir . '/fr/LC_MESSAGES', 0777, true);
        $po  = "msgid \"\"\nmsgstr \"Content-Type: text/plain; charset=UTF-8\\n\"\n";
        $po .= "msgid \"Medical History\"\nmsgstr \"Historique Medical\"\n";
        file_put_contents($tmpDir . '/medical_history.po', $po);
        exec(
            'msgfmt -o '
            . escapeshellarg($tmpDir . '/fr/LC_MESSAGES/medical_history.mo')
            . ' ' . escapeshellarg($tmpDir . '/medical_history.po')
        );

        $origLang     = getenv('LANG');
        $origLanguage = getenv('LANGUAGE');
        try {
            putenv('LANGUAGE=fr');
            bindtextdomain('medical_history', $tmpDir);
            bind_textdomain_codeset('medical_history', 'UTF-8');

            $mockDB = $this->createMock(\Database::class);
            $mockDB->method('pselectOne')->willReturn('Medical History');

            $loris = $this->createMock(\LORIS\LorisInstance::class);
            $loris->method('getDatabaseConnection')->willReturn($mockDB);

            $instrument = new class($loris) {
                use \LegacyInstrumentTrait;

                /**
                 * Constructor.
                 *
                 * @param \LORIS\LorisInstance $loris LORIS instance
                 */
                public function __construct(\LORIS\LorisInstance $loris)
                {
                    $this->loris    = $loris;
                    $this->testName = 'medical_history';
                }
            };

            $this->assertSame('Historique Medical', $instrument->getFullName());
        } finally {
            putenv($origLang !== false ? "LANG=$origLang" : 'LANG');
            putenv($origLanguage !== false ? "LANGUAGE=$origLanguage" : 'LANGUAGE');
            setlocale(LC_MESSAGES, '');
            @unlink($tmpDir . '/fr/LC_MESSAGES/medical_history.mo');
            @unlink($tmpDir . '/medical_history.po');
            @rmdir($tmpDir . '/fr/LC_MESSAGES');
            @rmdir($tmpDir . '/fr');
            @rmdir($tmpDir);
        }
    }

    /**
     * Test NDB_BVL_Instrument::getInstrumentNamesList returns instrument full
     * names and handles null full names safely.
     *
     * @covers NDB_BVL_Instrument::getInstrumentNamesList
     * @return void
     */
    public function testGetInstrumentNamesList(): void
    {
        $tmpDir = sys_get_temp_dir() . '/loris_inst_list_' . uniqid();
        mkdir($tmpDir . '/project/instruments', 0777, true);
        file_put_contents(
            $tmpDir . '/project/instruments/inst_alpha.linst',
            "table{@}inst_alpha\ntitle{@}Alpha Instrument\n"
        );
        file_put_contents(
            $tmpDir . '/project/instruments/inst_notitle.linst',
            "table{@}inst_notitle\n"
        );

        $mockDB = $this->createMock(\Database::class);
        $mockDB->method('pselectCol')->willReturn(['inst_alpha', 'inst_notitle']);

        $mockConfig = $this->createMock(\NDB_Config::class);
        $mockConfig->method('getSetting')
            ->willReturnCallback(
                function ($key) use ($tmpDir) {
                    return $key === 'base' ? $tmpDir . '/' : null;
                }
            );

        $factory = \NDB_Factory::singleton();
        $factory->reset();
        $factory->setConfig($mockConfig);
        $factory->setDatabase($mockDB);

        $loris = $this->createMock(\LORIS\LorisInstance::class);
        $loris->method('getDatabaseConnection')->willReturn($mockDB);
        $loris->method('getModule')->willReturn(
            $this->createMock(\Module::class)
        );

        try {
            $names = \NDB_BVL_Instrument::getInstrumentNamesList($loris);
            $this->assertSame(
                [
                    'inst_notitle' => null,
                    'inst_alpha'   => 'Alpha Instrument',
                ],
                $names
            );
        } finally {
            $factory->reset();
            @unlink($tmpDir . '/project/instruments/inst_alpha.linst');
            @unlink($tmpDir . '/project/instruments/inst_notitle.linst');
            @rmdir($tmpDir . '/project/instruments');
            @rmdir($tmpDir . '/project');
            @rmdir($tmpDir);
        }
    }
}
