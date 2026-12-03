<?php declare(strict_types=1);

/**
 * PHP Version 8
 *
 * @category ApiViews
 * @package  Loris
 * @author   Xavier Lecours Boucher <xavier.lecours@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */

namespace LORIS\api\Views\Visit;

use \LORIS\Data\Models\ImageDTO;
/**
 * Creates a representation of a visit images following the api response
 * specifications.
 *
 * @category ApiViews
 * @package  Loris
 * @author   Xavier Lecours Boucher <xavier.lecours@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */

class Images_0_0_4_Dev
{
    private $_timepoint;
    private $_images;

    /**
     * Constructor which sets the instance variables based on the provided timepoint
     *
     * @param \Timepoint $timepoint The timepoint to represent
     * @param ImageDTO   ...$images An array of images
     */
    public function __construct(\Timepoint $timepoint, ImageDTO ...$images)
    {
        $this->_timepoint = $timepoint;
        $this->_images    = $images;
    }

    /**
     * Creates an serializable array of this object's data
     *
     * @return array
     */
    public function toArray(): array
    {
        $meta = [
            'CandID' => $this->_timepoint->getCandID()->value,
            'Visit'  => $this->_timepoint->getVisitLabel(),
        ];

        $imagesdata = array_map(
            function ($image) {
                return [
                    'OutputType'      => $image->getOutputType(),
                    'Filename'        => $image->getFilename(),
                    'AcquisitionType' => $image->getAcquisitionprotocol(),
                    'IsPhantom'       => $image->isPhantom(),
                ];
            },
            $this->_images
        );

        return [
            'Meta'  => $meta,
            'Files' => $imagesdata,
        ];
    }
}
