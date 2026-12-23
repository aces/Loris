<?php declare(strict_types=1);

/**
 * Tests for identifier formats.
 *
 * PHP Version 8
 *
 * @category Test
 * @package  LORIS
 * @author   Jad El Hachem <jad.elhachem@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */

use LORIS\IdentifierFormat;
use PHPUnit\Framework\TestCase;

/**
 * Tests identifier format parsing and validation.
 *
 * @category Test
 * @package  LORIS
 * @author   Jad El Hachem <jad.elhachem@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */
class IdentifierFormatTest extends TestCase
{
    /**
     * Tests numeric range validation with padding.
     *
     * @return void
     * @covers IdentifierFormat::matches
     */
    public function testPaddedNumericRange(): void
    {
        $format = '{SEQUENCE:4,MIN:1000,MAX:2000,PADDING:0}';

        $this->assertFalse(IdentifierFormat::matches($format, '0005'));
        $this->assertFalse(IdentifierFormat::matches($format, '0999'));
        $this->assertTrue(IdentifierFormat::matches($format, '1000'));
        $this->assertTrue(IdentifierFormat::matches($format, '1500'));
        $this->assertTrue(IdentifierFormat::matches($format, '2000'));
        $this->assertFalse(IdentifierFormat::matches($format, '2001'));
        $this->assertFalse(IdentifierFormat::matches($format, '9999'));
    }

    /**
     * Tests numeric range validation without padding.
     *
     * @return void
     * @covers IdentifierFormat::matches
     */
    public function testUnpaddedNumericRange(): void
    {
        $format = '{SEQUENCE:4,MIN:1000,MAX:2000}';

        $this->assertFalse(IdentifierFormat::matches($format, '5'));
        $this->assertFalse(IdentifierFormat::matches($format, '999'));
        $this->assertTrue(IdentifierFormat::matches($format, '1000'));
        $this->assertTrue(IdentifierFormat::matches($format, '1500'));
        $this->assertTrue(IdentifierFormat::matches($format, '2000'));
        $this->assertFalse(IdentifierFormat::matches($format, '2001'));
    }

    /**
     * Tests rejection of unsupported format options.
     *
     * @return void
     * @covers IdentifierFormat::parseGeneration
     */
    public function testInvalidFormat(): void
    {
        $this->expectException(\ConfigurationException::class);

        IdentifierFormat::parseGeneration(
            '{SEQUENCE:4,FORMAT:alphaX,PADDING:0}'
        );
    }

    /**
     * Tests rejection of a suffix after a generation token.
     *
     * @return void
     * @covers IdentifierFormat::parseGeneration
     */
    public function testUnsupportedSuffix(): void
    {
        $this->expectException(\ConfigurationException::class);

        IdentifierFormat::parseGeneration('{SEQUENCE:4,PADDING:0}-X');
    }

    /**
     * Tests rejection of an invalid numeric range.
     *
     * @return void
     * @covers IdentifierFormat::parseGeneration
     */
    public function testInvalidNumericRange(): void
    {
        $this->expectException(\ConfigurationException::class);

        IdentifierFormat::parseGeneration(
            '{SEQUENCE:4,MIN:2000,MAX:1000}'
        );
    }

    /**
     * Tests rejection of multiple generation tokens.
     *
     * @return void
     * @covers IdentifierFormat::parseGeneration
     */
    public function testMultipleGenerationTokens(): void
    {
        $this->expectException(\ConfigurationException::class);

        IdentifierFormat::parseGeneration(
            '{SITE:ALIAS}-{RANDOM:3,FORMAT:alpha,PADDING:A}'
            . '-{SEQUENCE:6,PADDING:0}'
        );
    }

    /**
     * Tests rejection of a nonnumeric minimum.
     *
     * @return void
     * @covers IdentifierFormat::parseGeneration
     */
    public function testInvalidNumericMinimum(): void
    {
        $this->expectException(\ConfigurationException::class);

        IdentifierFormat::parseGeneration(
            '{SEQUENCE:4,MIN:ABCD,PADDING:0}'
        );
    }

    /**
     * Tests rejection of an invalid padding option.
     *
     * @return void
     * @covers IdentifierFormat::parseGeneration
     */
    public function testInvalidPadding(): void
    {
        $this->expectException(\ConfigurationException::class);

        IdentifierFormat::parseGeneration(
            '{SEQUENCE:4,PADDING:00}'
        );
    }

    /**
     * Tests rejection of unknown identifier tokens.
     *
     * @return void
     * @covers IdentifierFormat::toPCRE
     */
    public function testUnknownToken(): void
    {
        $this->expectException(\ConfigurationException::class);

        IdentifierFormat::toPCRE('{UNKNOWN:3}');
    }

    /**
     * Tests rejection of unknown tokens in generation prefixes.
     *
     * @return void
     * @covers IdentifierFormat::parseGeneration
     */
    public function testUnknownGenerationPrefix(): void
    {
        $this->expectException(\ConfigurationException::class);

        IdentifierFormat::parseGeneration(
            '{UNKNOWN:3}{SEQUENCE:4}'
        );
    }

    /**
     * Tests consistent rejection of unsupported identifier formats.
     *
     * @return void
     * @covers IdentifierFormat::toPCRE
     * @covers IdentifierFormat::toPattern
     * @covers IdentifierFormat::matches
     */
    public function testInvalidFormatConsistency(): void
    {
        $formats = [
            '{SITE:ALIAS}-{RANDOM:3,FORMAT:alpha,PADDING:A}'
                . '-{SEQUENCE:6,PADDING:0}',
            '{SEQUENCE:4,PADDING:0}-X',
            '{SEQUENCE:4,FORMAT:alphaX,PADDING:0}',
            '{SEQUENCE:4,PADDING:00}',
            '{UNKNOWN:3}',
            '{UNKNOWN:3}{SEQUENCE:4}',
            '{SEQUENCE:4,MIN:2000,MAX:1000}',
            '{SEQUENCE:4,MIN:ABCD,PADDING:0}',
        ];

        foreach ($formats as $format) {
            $operations = [
                'toPCRE'    => fn() => IdentifierFormat::toPCRE($format),
                'toPattern' => fn() => IdentifierFormat::toPattern($format),
                'matches'   => fn() => IdentifierFormat::matches($format, '0000'),
            ];

            foreach ($operations as $method => $operation) {
                try {
                    $operation();

                    $this->fail(
                        "$method accepted invalid format: $format"
                    );
                } catch (\ConfigurationException $e) {
                    $this->assertInstanceOf(
                        \ConfigurationException::class,
                        $e
                    );
                }
            }
        }
    }
}
