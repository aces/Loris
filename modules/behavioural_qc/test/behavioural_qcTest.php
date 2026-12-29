<?php declare(strict_types=1);

/**
 * Behavioural_QC automated integration tests
 *
 * PHP Version 8
 *
 * @category Test
 * @package  Loris
 * @author   Wang Shen <wangshen.mcin@gmail.com>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */
use Facebook\WebDriver\WebDriverBy;
require_once __DIR__ .
    "/../../../test/integrationtests/LorisIntegrationTest.class.inc";
/**
 * Behavioural_QC automated integration tests
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 */
class Behavioural_QCTest extends LorisIntegrationTest
{
    /**
     * Tests that, when loading the behavioural_qc module, some
     * text appears in the body.
     *
     * @return void
     */
    function testBehaviouralQCDoespageLoad()
    {
        $this->safeGet($this->url . "/behavioural_qc/");
        $bodyText = $this->safeFindElement(
            WebDriverBy::cssSelector("body")
        )->getText();
        $this->assertStringContainsString("Behavioural Quality Control", $bodyText);
        $this->assertStringNotContainsString(
            "You do not have access to this page.",
            $bodyText
        );
        $this->assertStringNotContainsString(
            "An error occured while loading the page.",
            $bodyText
        );
    }

    /**
     * Tests that behavioural_qc does not load with the permission
     *
     * @return void
     */
    function testBehaviouralQCWithoutPermission()
    {
        $this->setupPermissions([]);
        $this->safeGet($this->url . "/behavioural_qc/");
        $this->checkPagePermissions(
            '/behavioural_qc/',
            [],
            "Behavioural Quality Control",
            "You do not have access to this page."
        );
    }

    /**
     * Tests that help editor loads with the permission
     * Ensures that the module loads if and only if the user has one of the
     * module permissions codes.
     *
     * @return void
     */
    public function testPermissions(): void
    {
        $this->setupPermissions(["behavioural_quality_control_view"]);
        $this->safeGet($this->url . "/behavioural_qc/");
        $this->checkPagePermissions(
            '/behavioural_qc/',
            ['behavioural_quality_control_view'],
            "Behavioural Quality Control"
        );
    }

    /**
     * Tests that link to correct directions
     *
     * @return void
     */
    public function testlinks(): void
    {
        $this->safeGet($this->url . "/behavioural_qc/");
        $bodyText = $this->safeFindElement(
            WebDriverBy::cssSelector(
                " #dynamictable >".
                " tbody > tr:nth-child(1) > td:nth-child(2) > a"
            )
        )->getAttribute('href');
        // check     Instrument link
        $this->assertStringContainsString(
            "radiology_review/?candID=300001",
            $bodyText
        );
        $bodyText = $this->safeFindElement(
            WebDriverBy::cssSelector(
                " #dynamictable >".
                " tbody > tr:nth-child(1) > td:nth-child(4) > a"
            )
        )->getAttribute('href');
        // check        Instrument link
        $this->assertStringContainsString(
            "300001",
            $bodyText
        );
        $bodyText = $this->safeFindElement(
            WebDriverBy::cssSelector(
                " #dynamictable >".
                " tbody > tr:nth-child(1) > td:nth-child(4) > a"
            )
        )->getAttribute('href');
        // check        Instrument link
        $this->assertStringContainsString(
            "300001",
            $bodyText
        );
        $bodyText = $this->safeFindElement(
            WebDriverBy::cssSelector(
                " #dynamictable >".
                " tbody > tr:nth-child(1) > td:nth-child(6) > a"
            )
        )->getAttribute('href');
        // check        Instrument link
        $this->assertStringContainsString(
            "instrument_list/?candID=300001",
            $bodyText
        );
    }

    /**
     * Tests that an instrument level feedback link opens the data entry page
     * of that instrument, with the feedback thread visible in the panel.
     *
     * @return void
     */
    public function testInstrumentFeedbackLink(): void
    {
        // The data entry page is only accessible to users of the visit's site.
        $this->DB->insert(
            "user_psc_rel",
            [
                'UserID'   => 999990,
                'CenterID' => 2,
            ]
        );
        $this->safeGet(
            $this->url . "/behavioural_qc/?PSCID=MTL017#tabBehaviouralFeedback"
        );
        $link = $this->safeFindElement(
            WebDriverBy::cssSelector(
                "#tabBehaviouralFeedback #dynamictable" .
                " > tbody > tr:nth-child(1) > td:nth-child(4) > a"
            )
        );
        $this->assertStringEndsWith(
            "/instruments/bmi/?candID=300017&sessionID=17" .
            "&commentID=300017MTL01717221465351037&showFeedback=true",
            $link->getAttribute('href')
        );

        $this->clickToLoadNewPage($link);
        $threads = $this->safeFindElement(
            WebDriverBy::cssSelector(
                "#bvl_feedback_menu.active_panel #current_thread_table"
            )
        )->getText();
        $this->assertStringContainsString("Across All Fields", $threads);
    }

    /**
     * Tests that an instrument level feedback link opens the candidate page
     * when the instrument record of the feedback no longer exists.
     *
     * @return void
     */
    public function testInstrumentFeedbackLinkWithoutInstrument(): void
    {
        $this->DB->insert(
            "feedback_bvl_thread",
            [
                'CandidateID'    => 163,
                'SessionID'      => 2,
                'CommentID'      => 'DeletedInstrument',
                'Feedback_level' => 'instrument',
                'Public'         => 'Y',
                'Status'         => 'opened',
                'Active'         => 'Y',
                'UserID'         => 'UnitTester',
            ]
        );
        $this->safeGet(
            $this->url . "/behavioural_qc/?PSCID=MTL002#tabBehaviouralFeedback"
        );
        $link = $this->safeFindElement(
            WebDriverBy::cssSelector(
                "#tabBehaviouralFeedback #dynamictable" .
                " > tbody > tr:nth-child(1) > td:nth-child(4) > a"
            )
        );
        $this->assertStringEndsWith(
            "/300002/?showFeedback=true",
            $link->getAttribute('href')
        );
    }

    /**
     * Deletes the feedback created by the tests.
     *
     * @return void
     */
    public function tearDown(): void
    {
        $this->DB->delete("feedback_bvl_thread", ['UserID' => 'UnitTester']);
        parent::tearDown();
    }
}
