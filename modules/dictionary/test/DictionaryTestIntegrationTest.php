<?php declare(strict_types=1);

/**
 * Datadict automated integration tests
 *
 * PHP Version 8
 *
 * @category Test
 * @package  Loris
 * @author   Ted Strauss <ted.strauss@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
require_once __DIR__ .
             "/../../../test/integrationtests/LorisIntegrationTest.class.inc";
/**
 * Datadict automated integration tests
 *
 * PHP Version 8
 *
 * @category Test
 * @package  Loris
 * @author   Ted Strauss <ted.strauss@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */
class DictionaryTestIntegrationTest extends LorisIntegrationTest
{
    /**
     * UI elements and locations
     * breadcrumb - 'Access Profile'
     * Table headers
     */
    protected $loadingUI = [
        'Data Dictionary'  => '#bc2 > a:nth-child(2) > div',
        'Module'           => '#dynamictable > thead > tr > th:nth-child(2)',
        'Field Name'       => '#dynamictable > thead > tr > th:nth-child(3)',
        'Description'      => '#dynamictable > thead > tr > th:nth-child(4)',
        'Data Scope'       => '#dynamictable > thead > tr > th:nth-child(5)',
        'Data Type'        => '#dynamictable > thead > tr > th:nth-child(6)',
        'Data Cardinality' => '#dynamictable > thead > tr > th:nth-child(7)',
    ];

    /**
     * Inserting testing data
     *
     * @return void
     */
    function setUp() : void
    {
        parent::setUp();
        $this->DB->insert(
            "parameter_type",
            [
                'Name'        => 'TestParameterNotRealMAGICNUMBER335',
                'Type'        => 'varchar(255)',
                'Description' => 'I am a fake description used only for testing'.
                                      ' you should not see me. MAGICNUMBER335',
                'SourceFrom'  => 'nowhere',
                'SourceField' => 'imaginary',
                'Queryable'   => true,
                'IsFile'      => 0,
            ]
        );
    }

    /**
     * Deleting testing data
     *
     * @return void
     */
    function tearDown() : void
    {
        parent::tearDown();
        $this->DB->delete(
            'parameter_type',
            ['Name' => 'TestParameterNotRealMAGICNUMBER335']
        );
    }

    /**
     * Tests that, when loading the datadict module, some
     * text appears in the body.
     *
     * @return void
     */
    function testDictionaryDoespageLoad()
    {
        $this->webDriver->get($this->url . "/dictionary/");

        $this->webDriver->wait(120, 1000)->until(
            WebDriverExpectedCondition::presenceOfElementLocated(
                WebDriverBy::Name("Name")
            )
        );

        $bodyText = $this->safeFindElement(
            WebDriverBy::cssSelector("body")
        )->getText();
        $this->assertStringContainsString("Data Dictionary", $bodyText);
    }

    /**
     * Testing UI elements when page loads
     *
     * @return void
     */
    function testPageUIs()
    {
        $this->safeGet($this->url . "/dictionary/");
        foreach ($this->loadingUI as $key => $value) {
            $text = $this->safeFindElement(
                WebDriverBy::cssSelector($value)
            )->getText();
            $this->assertStringContainsString($key, $text);
        }
    }

    /**
     * Test that data types and cardinalities are translated
     *
     * @return void
     */
    function testDataTypeAndCardinalityTranslation()
    {
        $this->safeGet(
            $this->url . "/dictionary/?lang=fr_CA&Name=flagged_caveatemptor"
        );
        $row = $this->safeFindElement(
            WebDriverBy::cssSelector("#dynamictable > tbody > tr")
        )->getText();
        $this->assertStringContainsString("énumération(true,false)", $row);
        $this->assertStringContainsString("Une seule valeur", $row);
    }

    /**
     * Test the data type and cardinality filters in another language
     *
     * @return void
     */
    function testTranslatedDataTypeAndCardinalityFilters()
    {
        $this->safeGet(
            $this->url . "/dictionary/?lang=ja_JP&Module=candidate_parameters"
            . "&datatype=文字列&cardinality=single"
        );
        $row = $this->safeFindElement(
            WebDriverBy::cssSelector("#dynamictable > tbody > tr")
        )->getText();
        $this->assertStringContainsString("flagged_reason", $row);
        $this->assertStringContainsString("文字列", $row);
    }
}

